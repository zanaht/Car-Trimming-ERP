<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Encargo;
use App\Models\InteraccionCrm;
use App\Models\Presupuesto;
use App\Models\SolicitudPresupuesto;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\EmpresaRoleService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrmModuleTest extends TestCase
{
    use RefreshDatabase;

    private function crearTallerConRol(string $nombre, string $rol = 'owner'): array
    {
        $empresa = Empresa::factory()->create(['nombre' => $nombre]);
        app(EmpresaRoleService::class)->provisionForEmpresa($empresa);

        $user = User::factory()->create([
            'empresa_id' => $empresa->id,
            'role' => in_array($rol, ['owner', 'admin'], true) ? 'admin' : 'user',
            'is_approved' => true,
        ]);

        setPermissionsTeamId($empresa->id);
        $user->assignRole($rol);

        return [$empresa, $user];
    }

    public function test_comercial_puede_crear_concesionario_b2b_y_filtrar_por_tipo(): void
    {
        [$empresa, $comercial] = $this->crearTallerConRol('Tapicería Pro', 'comercial');

        $this->actingAs($comercial);
        setPermissionsTeamId($empresa->id);

        $this->post(route('clientes.store'), [
            'tipo_cliente' => 'concesionario',
            'razon_social' => 'Autos Girona S.L.',
            'nif_cif' => 'B17654321',
            'nombre' => 'Marta',
            'apellido' => null,
            'telefono' => '972112233',
            'correo' => 'compras@autosgirona.test',
            'direccion_fiscal' => 'Polígono Industrial 8',
            'ciudad' => 'Girona',
            'codigo_postal' => '17003',
            'origen' => 'concesionario',
            'notas_crm' => '15% descuento por volumen',
        ])->assertRedirect();

        $cliente = Cliente::firstOrFail();
        $this->assertSame('concesionario', $cliente->tipo_cliente);
        $this->assertSame('Autos Girona S.L.', $cliente->nombre_mostrado);

        $this->get(route('clientes.index', ['tipo' => 'concesionario']))
            ->assertOk()
            ->assertSee('Autos Girona S.L.')
            ->assertSee('B17654321');
    }

    public function test_flujo_completo_de_lead_a_cliente_vehiculo_y_encargo(): void
    {
        [$empresa, $comercial] = $this->crearTallerConRol('Tapicería Pro', 'comercial');

        $this->actingAs($comercial);
        setPermissionsTeamId($empresa->id);

        $this->post(route('solicitudes.store'), [
            'nombre_contacto' => 'Javier Ruiz',
            'telefono' => '644555666',
            'correo' => 'javier@cliente.test',
            'canal_origen' => 'whatsapp',
            'vehiculo_texto' => 'BMW E46 Coupé',
            'servicio_solicitado' => 'techo',
            'descripcion' => 'Techo descolgado en Alcántara antracita',
            'importe_estimado' => 280.00,
            'fecha_proximo_seguimiento' => now()->addDays(2)->toDateString(),
        ])->assertRedirect();

        $solicitud = SolicitudPresupuesto::firstOrFail();
        $this->assertSame('nuevo', $solicitud->etapa);

        // Registrar seguimiento CRM en el lead
        $this->post(route('interacciones.store'), [
            'solicitud_id' => $solicitud->id,
            'tipo' => 'whatsapp',
            'resumen' => 'Enviado presupuesto y fotos de muestra',
            'fecha_recordatorio' => now()->addDays(1)->toDateString(),
        ])->assertRedirect();

        $this->assertSame(1, InteraccionCrm::count());

        // Convertir el lead en Cliente + Vehículo + Encargo + Presupuesto
        $this->post(route('solicitudes.convertir', $solicitud->id), [
            'marca' => 'BMW',
            'modelo' => 'Serie 3 E46',
            'matricula' => '4567klm',
            'precio_estimado' => 280.00,
        ])->assertRedirect();

        $solicitud->refresh();
        $this->assertSame('ganado', $solicitud->etapa);
        $this->assertNotNull($solicitud->cliente_id);
        $this->assertNotNull($solicitud->encargo_id);

        $this->assertDatabaseHas('vehiculos', [
            'cliente_id' => $solicitud->cliente_id,
            'matricula' => '4567KLM',
        ]);
        $this->assertSame(1, Encargo::count());
        $this->assertSame(1, Presupuesto::count());
    }

    public function test_aislamiento_y_permisos_de_leads_e_interacciones_entre_talleres(): void
    {
        [$empresaA] = $this->crearTallerConRol('Taller A', 'owner');
        [$empresaB, $ownerB] = $this->crearTallerConRol('Taller B', 'owner');

        $solicitudA = TenantContext::runAs($empresaA, function () {
            $cliente = Cliente::create([
                'nombre' => 'PrivadoA',
                'telefono' => '611000111',
            ]);

            return SolicitudPresupuesto::create([
                'cliente_id' => $cliente->id,
                'nombre_contacto' => 'Lead Secreto A',
                'canal_origen' => 'telefono',
                'servicio_solicitado' => 'volante',
                'descripcion' => 'Volante cuero perforado',
                'etapa' => 'nuevo',
            ]);
        });

        // Taller B no puede ver, convertir ni añadir notas a la solicitud del Taller A
        $this->actingAs($ownerB);
        setPermissionsTeamId($empresaB->id);

        $this->get(route('solicitudes.show', $solicitudA->id))->assertNotFound();
        $this->post(route('interacciones.store'), [
            'solicitud_id' => $solicitudA->id,
            'tipo' => 'nota',
            'resumen' => 'Intento de inyección',
        ])->assertSessionHasErrors('solicitud_id');

        // Un operario de Taller A no tiene permiso para crear solicitudes CRM
        $operarioA = User::factory()->create([
            'empresa_id' => $empresaA->id,
            'role' => 'user',
            'is_approved' => true,
        ]);
        setPermissionsTeamId($empresaA->id);
        $operarioA->assignRole('operario');

        $this->actingAs($operarioA);
        $this->post(route('solicitudes.store'), [
            'nombre_contacto' => 'No permitido',
            'canal_origen' => 'web',
            'servicio_solicitado' => 'techo',
            'descripcion' => 'Prueba',
        ])->assertForbidden();
    }
}
