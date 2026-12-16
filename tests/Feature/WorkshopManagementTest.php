<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Encargo;
use App\Models\Factura;
use App\Models\Material;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\EmpresaRoleService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkshopManagementTest extends TestCase
{
    use RefreshDatabase;

    private function crearTallerConOwner(string $nombre): array
    {
        $empresa = Empresa::factory()->create(['nombre' => $nombre]);
        app(EmpresaRoleService::class)->provisionForEmpresa($empresa);

        $owner = User::factory()->create([
            'empresa_id' => $empresa->id,
            'role' => 'admin',
            'is_approved' => true,
        ]);

        setPermissionsTeamId($empresa->id);
        $owner->assignRole('owner');

        return [$empresa, $owner];
    }

    public function test_dueno_puede_dar_de_alta_trabajador_y_asignarle_rol(): void
    {
        [$empresa, $owner] = $this->crearTallerConOwner('Tapicería Norte');

        $this->actingAs($owner);
        setPermissionsTeamId($empresa->id);

        $response = $this->post(route('usuarios.store'), [
            'name' => 'Miguel Tapicero',
            'email' => 'miguel@norte.test',
            'role' => 'operario',
            'password' => 'Tapicero#2026',
            'password_confirmation' => 'Tapicero#2026',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $empleado = User::where('email', 'miguel@norte.test')->firstOrFail();
        $this->assertSame($empresa->id, (int) $empleado->empresa_id);
        $this->assertSame('user', $empleado->role);
        $this->assertTrue($empleado->is_approved);

        setPermissionsTeamId($empresa->id);
        $this->assertTrue($empleado->hasRole('operario'));

        // El operario no puede entrar a Usuarios ni a Configuración del Taller
        $this->actingAs($empleado);
        $this->get(route('usuarios.index'))->assertRedirect();
        $this->get(route('empresa.edit'))->assertRedirect();
    }

    public function test_dueno_puede_actualizar_configuracion_de_su_taller(): void
    {
        [$empresa, $owner] = $this->crearTallerConOwner('Tapicería Sur');

        $this->actingAs($owner);
        setPermissionsTeamId($empresa->id);

        $this->get(route('empresa.edit'))->assertOk()->assertSee('Tapicería Sur');

        $response = $this->put(route('empresa.update'), [
            'nombre' => 'Tapicería Sur Premium',
            'nif' => 'B99887766',
            'email' => 'hola@surpremium.es',
            'telefono' => '612345678',
            'direccion' => 'Calle Motor 12',
            'ciudad' => 'Girona',
            'codigo_postal' => '17001',
            'moneda' => 'EUR',
            'iva_defecto' => 21,
            'serie_factura' => 'ts',
            'siguiente_numero_factura' => 42,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $empresa->refresh();
        $this->assertSame('Tapicería Sur Premium', $empresa->nombre);
        $this->assertSame('B99887766', $empresa->nif);
        $this->assertSame('TS', $empresa->serie_factura);
        $this->assertSame(42, $empresa->siguiente_numero_factura);
    }

    public function test_no_se_pueden_vincular_claves_foraneas_de_otro_taller(): void
    {
        [$empresaA] = $this->crearTallerConOwner('Taller A');
        [$empresaB, $ownerB] = $this->crearTallerConOwner('Taller B');

        $datosA = TenantContext::runAs($empresaA, function () {
            $cliente = Cliente::create([
                'nombre' => 'ClienteA',
                'apellido' => 'Privado',
                'telefono' => '600000001',
                'correo' => 'a@taller.test',
            ]);

            $vehiculo = Vehiculo::create([
                'cliente_id' => $cliente->id,
                'marca' => 'Audi',
                'modelo' => 'A3',
                'matricula' => '9999XYZ',
            ]);

            $encargo = Encargo::create([
                'vehiculo_id' => $vehiculo->id,
                'descripcion' => 'Volante en piel',
                'estado' => 'En Revision',
            ]);

            return compact('cliente', 'encargo');
        });

        $this->actingAs($ownerB);
        setPermissionsTeamId($empresaB->id);

        // Intento de crear vehículo en Taller B usando cliente_id de Taller A
        $this->post(route('vehiculos.store'), [
            'cliente_id' => $datosA['cliente']->id,
            'marca' => 'Seat',
            'modelo' => 'Leon',
            'matricula' => '1111AAA',
        ])->assertSessionHasErrors('cliente_id');

        // Intento de crear presupuesto en Taller B usando encargo_id de Taller A
        $this->post(route('presupuestos.store'), [
            'encargo_id' => $datosA['encargo']->id,
            'precio_materiales' => 100,
            'precio_horas' => 50,
        ])->assertSessionHasErrors('encargo_id');

        // Intento de crear factura en Taller B usando encargo_id de Taller A
        $this->post(route('facturas.store'), [
            'encargo_id' => $datosA['encargo']->id,
            'importe_total' => 150,
        ])->assertSessionHasErrors('encargo_id');

        $this->assertSame(0, Vehiculo::count());
        $this->assertSame(0, Factura::count());
    }

    public function test_buscadores_internos_de_materiales_facturas_y_clientes_respetan_aislamiento(): void
    {
        [$empresaA] = $this->crearTallerConOwner('Taller A');
        [$empresaB, $ownerB] = $this->crearTallerConOwner('Taller B');

        TenantContext::runAs($empresaA, function () {
            $cliente = Cliente::create([
                'nombre' => 'Oculto',
                'apellido' => 'BuscadoPorApellido',
                'telefono' => '688999000',
                'correo' => 'oculto@a.test',
            ]);

            $vehiculo = Vehiculo::create([
                'cliente_id' => $cliente->id,
                'marca' => 'BMW',
                'modelo' => 'E46',
                'matricula' => '5555BBB',
            ]);

            $encargo = Encargo::create([
                'vehiculo_id' => $vehiculo->id,
                'descripcion' => 'Asientos cuero',
                'estado' => 'Entregado',
            ]);

            Factura::create([
                'encargo_id' => $encargo->id,
                'importe_total' => 987.65,
                'pagado' => true,
            ]);

            Material::create([
                'nombre' => 'Cuero Secreto',
                'tipo' => 'PielEspecialA',
                'unidad' => 'm2',
                'precio_unitario' => 80,
                'stock' => 10,
                'stock_minimo' => 2,
            ]);
        });

        $this->actingAs($ownerB);
        setPermissionsTeamId($empresaB->id);

        // API buscarCliente (orWhere apellido/telefono)
        $this->getJson(route('api.clientes.buscar', ['q' => 'BuscadoPorApellido']))
            ->assertOk()
            ->assertExactJson([]);

        // API buscar material (orWhere tipo)
        $this->getJson(route('api.materiales.buscar', ['q' => 'PielEspecialA']))
            ->assertOk()
            ->assertExactJson([]);

        // Facturas index (orWhere importe_total)
        $this->get(route('facturas.index', ['search' => '987.65']))
            ->assertOk()
            ->assertDontSee('Oculto');
    }
}
