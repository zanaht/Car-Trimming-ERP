<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Empresa;
use App\Models\Encargo;
use App\Models\Factura;
use App\Models\InteraccionCrm;
use App\Models\Material;
use App\Models\Proveedor;
use App\Models\SolicitudPresupuesto;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\EmpresaRoleService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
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

    public function test_dashboard_muestra_metricas_financieras_crm_y_stock_aisladas_por_taller(): void
    {
        [$empresaA, $ownerA] = $this->crearTallerConRol('Tapicería Alfa', 'owner');
        [$empresaB, $ownerB] = $this->crearTallerConRol('Tapicería Beta', 'owner');

        // Datos secretos en Taller A que no deben verse en Taller B
        TenantContext::runAs($empresaA, function () {
            $cliA = Cliente::create(['nombre' => 'ClienteSecretoA', 'telefono' => '600000111']);
            $vehA = Vehiculo::create(['cliente_id' => $cliA->id, 'marca' => 'Porsche', 'modelo' => '911', 'matricula' => '9999AAA']);
            $encA = Encargo::create(['vehiculo_id' => $vehA->id, 'descripcion' => 'Interior completo', 'estado' => 'Entregado']);

            Factura::create([
                'encargo_id' => $encA->id,
                'codigo' => 'A-00001',
                'importe_total' => 2500.00,
                'total_pagado' => 2500.00,
                'pagado' => true,
                'estado' => 'pagada',
                'fecha_emision' => now()->toDateString(),
            ]);

            SolicitudPresupuesto::create([
                'nombre_contacto' => 'Lead Secreto A',
                'canal_origen' => 'whatsapp',
                'servicio_solicitado' => 'asientos',
                'descripcion' => 'Asientos A',
                'etapa' => 'nuevo',
                'importe_estimado' => 1200,
                'fecha_proximo_seguimiento' => now()->toDateString(),
            ]);
        });

        // Datos propios de Taller B
        TenantContext::runAs($empresaB, function () {
            $cliB = Cliente::create(['nombre' => 'CarlosBeta', 'telefono' => '611222333']);
            $vehB = Vehiculo::create(['cliente_id' => $cliB->id, 'marca' => 'Seat', 'modelo' => 'Leon', 'matricula' => '1234BBB']);
            $encB = Encargo::create([
                'vehiculo_id' => $vehB->id,
                'descripcion' => 'Techo caído',
                'estado' => 'Cita Agendada',
                'cita_revision' => now()->toDateString(),
                'hora_cita' => '10:30:00',
            ]);

            Factura::create([
                'encargo_id' => $encB->id,
                'codigo' => 'B-00001',
                'importe_total' => 500.00,
                'total_pagado' => 200.00,
                'pagado' => false,
                'estado' => 'parcial',
                'fecha_emision' => now()->toDateString(),
            ]);

            $provB = Proveedor::create(['nombre' => 'Telas Beta']);
            Compra::create([
                'proveedor_id' => $provB->id,
                'codigo' => 'CMP-00001',
                'fecha_pedido' => now()->toDateString(),
                'fecha_recepcion' => now()->toDateString(),
                'estado' => 'recibido',
                'subtotal' => 100.00,
                'iva_total' => 21.00,
                'total' => 121.00,
            ]);

            Material::create([
                'nombre' => 'Pegamento Contacto',
                'tipo' => 'Adhesivos y selladores',
                'unidad' => 'litros',
                'precio_unitario' => 25,
                'stock' => 1,
                'stock_minimo' => 3,
            ]);

            $leadB = SolicitudPresupuesto::create([
                'nombre_contacto' => 'Laura Lead Beta',
                'canal_origen' => 'web',
                'servicio_solicitado' => 'techo',
                'descripcion' => 'Techo Golf',
                'etapa' => 'nuevo',
                'importe_estimado' => 300,
                'fecha_proximo_seguimiento' => now()->toDateString(),
            ]);

            InteraccionCrm::create([
                'cliente_id' => $cliB->id,
                'solicitud_id' => $leadB->id,
                'tipo' => 'llamada',
                'resumen' => 'Llamar para confirmar cita',
                'fecha_recordatorio' => now()->toDateString(),
                'completada' => false,
            ]);
        });

        $this->actingAs($ownerB);
        setPermissionsTeamId($empresaB->id);

        $response = $this->get(route('dashboard-analytics'));
        $response->assertOk();

        // Verifica aislamiento: ve lo suyo y nada del Taller A
        $response->assertSee('Tapicería Beta');
        $response->assertSee('200.00'); // cobrado real
        $response->assertSee('300.00'); // pendiente cobro
        $response->assertSee('121.00'); // compras recibidas
        $response->assertSee('79.00');  // balance neto (200 - 121)
        $response->assertSee('Stock Crítico');
        $response->assertSee('Laura Lead Beta');
        $response->assertSee('Llamar para confirmar cita');
        $response->assertSee('B-00001');

        $response->assertDontSee('ClienteSecretoA');
        $response->assertDontSee('Lead Secreto A');
        $response->assertDontSee('A-00001');
        $response->assertDontSee('2,500.00');
    }

    public function test_operario_en_dashboard_no_ve_finanzas_ni_leads_crm(): void
    {
        [$empresa, $owner] = $this->crearTallerConRol('Tapicería Taller', 'owner');

        $operario = User::factory()->create([
            'empresa_id' => $empresa->id,
            'role' => 'user',
            'is_approved' => true,
        ]);
        setPermissionsTeamId($empresa->id);
        $operario->assignRole('operario');

        TenantContext::runAs($empresa, function () {
            $cli = Cliente::create(['nombre' => 'Cliente Test', 'telefono' => '600111222']);
            $veh = Vehiculo::create(['cliente_id' => $cli->id, 'marca' => 'Audi', 'modelo' => 'A4', 'matricula' => '4444CCC']);
            $enc = Encargo::create(['vehiculo_id' => $veh->id, 'descripcion' => 'Volante', 'estado' => 'En Produccion']);

            Factura::create([
                'encargo_id' => $enc->id,
                'codigo' => 'F-00099',
                'importe_total' => 777.00,
                'total_pagado' => 777.00,
                'pagado' => true,
                'estado' => 'pagada',
            ]);
        });

        $this->actingAs($operario);
        setPermissionsTeamId($empresa->id);

        $response = $this->get(route('dashboard-analytics'));
        $response->assertOk();
        $response->assertSee('Encargos Activos');
        $response->assertSee('Audi A4');
        $response->assertDontSee('Cobrado Real');
        $response->assertDontSee('F-00099');
        $response->assertDontSee('Leads Activos CRM');
    }
}
