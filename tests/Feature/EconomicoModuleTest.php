<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Encargo;
use App\Models\Factura;
use App\Models\Material;
use App\Models\PagoFactura;
use App\Models\Presupuesto;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\EmpresaRoleService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EconomicoModuleTest extends TestCase
{
    use RefreshDatabase;

    private function crearTallerConRol(string $nombre, string $rol = 'owner', array $empresaOverrides = []): array
    {
        $empresa = Empresa::factory()->create(array_merge(['nombre' => $nombre], $empresaOverrides));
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

    public function test_presupuesto_por_partidas_calcula_iva_y_genera_factura_correlativa_al_entregar(): void
    {
        [$empresa, $owner] = $this->crearTallerConRol('Tapicería Central', 'owner', [
            'serie_factura' => 'TC',
            'siguiente_numero_factura' => 1,
            'iva_defecto' => 21.00,
        ]);

        $this->actingAs($owner);
        setPermissionsTeamId($empresa->id);

        $cliente = Cliente::create(['nombre' => 'Mario', 'apellido' => 'Sánchez', 'telefono' => '600123456']);
        $vehiculo = Vehiculo::create(['cliente_id' => $cliente->id, 'marca' => 'Seat', 'modelo' => 'Ibiza', 'matricula' => '1122ABC']);
        $encargo = Encargo::create(['vehiculo_id' => $vehiculo->id, 'descripcion' => 'Tapizado techo', 'estado' => 'En Revision']);
        $material = Material::create([
            'nombre' => 'Alcántara Gris',
            'tipo' => 'Tejidos',
            'unidad' => 'm2',
            'precio_unitario' => 50.00,
            'stock' => 10,
            'stock_minimo' => 2,
        ]);

        // Crear presupuesto con 2 partidas: 2*50=100 y 3*40 con 10% dto=108 -> subtotal 208, IVA 43.68, total 251.68
        $this->post(route('presupuestos.store'), [
            'encargo_id' => $encargo->id,
            'aceptado' => '1',
            'lineas' => [
                [
                    'tipo' => 'material',
                    'material_id' => $material->id,
                    'concepto' => 'Alcántara Gris 2m2',
                    'cantidad' => 2,
                    'precio_unitario' => 50,
                    'descuento' => 0,
                    'iva_porcentaje' => 21,
                ],
                [
                    'tipo' => 'mano_obra',
                    'concepto' => 'Desmontaje y tapizado techo',
                    'cantidad' => 3,
                    'precio_unitario' => 40,
                    'descuento' => 10,
                    'iva_porcentaje' => 21,
                ],
            ],
        ])->assertRedirect();

        $presupuesto = Presupuesto::with('lineas')->firstOrFail();
        $this->assertSame('PRE-00001', $presupuesto->numero);
        $this->assertEquals(208.00, (float) $presupuesto->subtotal);
        $this->assertEquals(43.68, (float) $presupuesto->iva_total);
        $this->assertEquals(251.68, (float) $presupuesto->total);
        $this->assertCount(2, $presupuesto->lineas);

        // Avanzamos el encargo hasta Entregado para disparar facturación automática
        $this->postJson(route('encargos.updateStatus', $encargo->id), ['estado' => 'En Produccion'])->assertOk();
        $this->postJson(route('encargos.updateStatus', $encargo->id), ['estado' => 'Esperando Recogida'])->assertOk();
        $this->postJson(route('encargos.updateStatus', $encargo->id), ['estado' => 'Entregado'])->assertOk();

        $factura = Factura::with('lineas')->firstOrFail();
        $this->assertSame('TC', $factura->serie);
        $this->assertSame(1, $factura->numero);
        $this->assertSame('TC-00001', $factura->codigo);
        $this->assertEquals(251.68, (float) $factura->importe_total);
        $this->assertCount(2, $factura->lineas);

        $empresa->refresh();
        $this->assertSame(2, $empresa->siguiente_numero_factura);
    }

    public function test_senales_y_pagos_parciales_actualizan_estado_de_factura(): void
    {
        [$empresa, $contable] = $this->crearTallerConRol('Tapicería Sur', 'contable', [
            'serie_factura' => 'F',
            'siguiente_numero_factura' => 10,
        ]);

        $this->actingAs($contable);
        setPermissionsTeamId($empresa->id);

        $cliente = Cliente::create(['nombre' => 'Elena', 'telefono' => '699888777']);
        $vehiculo = Vehiculo::create(['cliente_id' => $cliente->id, 'marca' => 'VW', 'modelo' => 'Golf', 'matricula' => '3344DEF']);
        $encargo = Encargo::create(['vehiculo_id' => $vehiculo->id, 'descripcion' => 'Asientos cuero', 'estado' => 'En Produccion']);

        $this->post(route('facturas.store'), [
            'encargo_id' => $encargo->id,
            'tipo' => 'ordinaria',
            'lineas' => [
                [
                    'tipo' => 'servicio',
                    'concepto' => 'Tapizado asientos delanteros',
                    'cantidad' => 1,
                    'precio_unitario' => 200,
                    'descuento' => 0,
                    'iva_porcentaje' => 21,
                ],
            ],
        ])->assertRedirect();

        $factura = Factura::firstOrFail();
        $this->assertSame('F-00010', $factura->codigo);
        $this->assertEquals(242.00, (float) $factura->importe_total);
        $this->assertSame('pendiente', $factura->estado);

        // Registrar señal de 100€
        $this->post(route('facturas.pagos.store', $factura->id), [
            'importe' => 100.00,
            'metodo' => 'bizum',
            'es_anticipo' => 1,
            'fecha_pago' => now()->toDateString(),
        ])->assertRedirect();

        $factura->refresh();
        $this->assertSame('parcial', $factura->estado);
        $this->assertFalse($factura->pagado);
        $this->assertEquals(100.00, (float) $factura->total_pagado);
        $this->assertEquals(142.00, $factura->pendiente_cobro);

        // Liquidar resto
        $this->patch(route('facturas.marcarPagado', $factura->id))->assertRedirect();
        $factura->refresh();
        $this->assertSame('pagada', $factura->estado);
        $this->assertTrue($factura->pagado);
        $this->assertEquals(242.00, (float) $factura->total_pagado);

        // Eliminar el primer pago devuelve la factura a parcial
        $primerPago = PagoFactura::orderBy('id')->firstOrFail();
        $this->delete(route('facturas.pagos.destroy', $primerPago->id))->assertRedirect();

        $factura->refresh();
        $this->assertSame('parcial', $factura->estado);
        $this->assertFalse($factura->pagado);
    }

    public function test_aislamiento_economico_y_permisos_de_operario(): void
    {
        [$empresaA] = $this->crearTallerConRol('Taller A', 'owner');
        [$empresaB, $ownerB] = $this->crearTallerConRol('Taller B', 'owner');

        $materialA = TenantContext::runAs($empresaA, function () {
            return Material::create([
                'nombre' => 'Piel A',
                'tipo' => 'Tejidos',
                'unidad' => 'm2',
                'precio_unitario' => 60,
                'stock' => 5,
                'stock_minimo' => 1,
            ]);
        });

        $this->actingAs($ownerB);
        setPermissionsTeamId($empresaB->id);

        $clienteB = Cliente::create(['nombre' => 'CliB', 'telefono' => '611111111']);
        $vehiculoB = Vehiculo::create(['cliente_id' => $clienteB->id, 'marca' => 'Ford', 'modelo' => 'Focus', 'matricula' => '7788GHI']);
        $encargoB = Encargo::create(['vehiculo_id' => $vehiculoB->id, 'descripcion' => 'Volante', 'estado' => 'En Revision']);

        // Intento de usar material_id del Taller A en presupuesto del Taller B
        $this->post(route('presupuestos.store'), [
            'encargo_id' => $encargoB->id,
            'lineas' => [
                [
                    'tipo' => 'material',
                    'material_id' => $materialA->id,
                    'concepto' => 'Inyección material A',
                    'cantidad' => 1,
                    'precio_unitario' => 60,
                ],
            ],
        ])->assertSessionHasErrors('lineas.0.material_id');

        // Un operario no puede emitir facturas ni crear presupuestos
        $operarioB = User::factory()->create([
            'empresa_id' => $empresaB->id,
            'role' => 'user',
            'is_approved' => true,
        ]);
        setPermissionsTeamId($empresaB->id);
        $operarioB->assignRole('operario');

        $this->actingAs($operarioB);
        $this->get(route('facturas.index'))->assertForbidden();
        $this->post(route('presupuestos.store'), [
            'encargo_id' => $encargoB->id,
            'precio_materiales' => 10,
            'precio_horas' => 10,
        ])->assertForbidden();
    }
}
