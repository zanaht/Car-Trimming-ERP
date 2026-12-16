<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Empresa;
use App\Models\Encargo;
use App\Models\Material;
use App\Models\MovimientoStock;
use App\Models\Proveedor;
use App\Models\User;
use App\Models\UsoMaterial;
use App\Models\Vehiculo;
use App\Services\EmpresaRoleService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlmacenModuleTest extends TestCase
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

    public function test_compra_a_proveedor_incrementa_stock_y_registra_movimientos_al_recibir(): void
    {
        [$empresa, $owner] = $this->crearTallerConRol('Tapicería Alfa');

        $this->actingAs($owner);
        setPermissionsTeamId($empresa->id);

        $this->post(route('proveedores.store'), [
            'nombre' => 'Curtidos Ibéricos S.L.',
            'nif_cif' => 'B11223344',
            'categoria_principal' => 'Tejidos y pieles',
            'telefono' => '931234567',
        ])->assertRedirect();

        $proveedor = Proveedor::firstOrFail();

        $alcantara = Material::create([
            'proveedor_id' => $proveedor->id,
            'nombre' => 'Alcántara Antracita',
            'tipo' => 'Tejidos y pieles',
            'unidad' => 'm2',
            'precio_unitario' => 65.00,
            'precio_coste' => 30.00,
            'stock' => 4.00,
            'stock_minimo' => 5.00,
        ]);

        $espuma = Material::create([
            'proveedor_id' => $proveedor->id,
            'nombre' => 'Espuma Alta Densidad',
            'tipo' => 'Espumas y rellenos',
            'unidad' => 'planchas',
            'precio_unitario' => 40.00,
            'precio_coste' => 18.00,
            'stock' => 2.00,
            'stock_minimo' => 2.00,
        ]);

        // Creamos pedido pendiente (sin recibir todavía)
        $this->post(route('compras.store'), [
            'proveedor_id' => $proveedor->id,
            'fecha_pedido' => now()->toDateString(),
            'lineas' => [
                [
                    'material_id' => $alcantara->id,
                    'cantidad' => 10,
                    'coste_unitario' => 32.50,
                    'iva_porcentaje' => 21,
                ],
                [
                    'material_id' => $espuma->id,
                    'cantidad' => 5,
                    'coste_unitario' => 20.00,
                    'iva_porcentaje' => 21,
                ],
            ],
        ])->assertRedirect();

        $compra = Compra::firstOrFail();
        $this->assertSame('CMP-00001', $compra->codigo);
        $this->assertSame('pedido', $compra->estado);
        $this->assertEquals(425.00, (float) $compra->subtotal);
        $this->assertEquals(514.25, (float) $compra->total);

        // El stock todavía no ha cambiado
        $this->assertEquals(4.00, (float) $alcantara->fresh()->stock);

        // Recibimos mercancía
        $this->post(route('compras.recibir', $compra->id))->assertRedirect();

        $compra->refresh();
        $this->assertSame('recibido', $compra->estado);
        $this->assertEquals(14.00, (float) $alcantara->fresh()->stock);
        $this->assertEquals(32.50, (float) $alcantara->fresh()->precio_coste);
        $this->assertEquals(7.00, (float) $espuma->fresh()->stock);
        $this->assertSame(2, MovimientoStock::where('tipo', 'entrada')->count());

        // Doble recepción bloqueada (no duplica stock)
        $this->post(route('compras.recibir', $compra->id))->assertSessionHasErrors('estado');
        $this->assertEquals(14.00, (float) $alcantara->fresh()->stock);

        // Eliminar compra recibida bloqueado
        $this->delete(route('compras.destroy', $compra->id))->assertSessionHas('error');
        $this->assertDatabaseHas('compras', ['id' => $compra->id, 'deleted_at' => null]);
    }

    public function test_consumo_y_devolucion_en_encargo_registran_movimientos_stock(): void
    {
        [$empresa, $owner] = $this->crearTallerConRol('Tapicería Beta');
        $this->actingAs($owner);
        setPermissionsTeamId($empresa->id);

        $cliente = Cliente::create(['nombre' => 'Ana', 'telefono' => '611222333']);
        $vehiculo = Vehiculo::create(['cliente_id' => $cliente->id, 'marca' => 'Mini', 'modelo' => 'Cooper', 'matricula' => '2233XYZ']);
        $encargo = Encargo::create(['vehiculo_id' => $vehiculo->id, 'descripcion' => 'Volante', 'estado' => 'En Produccion']);
        $material = Material::create([
            'nombre' => 'Cuero Nappa',
            'tipo' => 'Tejidos y pieles',
            'unidad' => 'm2',
            'precio_unitario' => 70,
            'stock' => 10,
            'stock_minimo' => 2,
        ]);

        $uso = UsoMaterial::create([
            'encargo_id' => $encargo->id,
            'material_id' => $material->id,
            'cantidad' => 2.5,
            'costo_total' => 175,
        ]);

        $this->assertEquals(7.5, (float) $material->fresh()->stock);
        $this->assertDatabaseHas('movimientos_stock', [
            'material_id' => $material->id,
            'encargo_id' => $encargo->id,
            'tipo' => 'salida',
            'stock_anterior' => 10.00,
            'stock_nuevo' => 7.50,
        ]);

        $uso->delete();

        $this->assertEquals(10.0, (float) $material->fresh()->stock);
        $this->assertDatabaseHas('movimientos_stock', [
            'material_id' => $material->id,
            'encargo_id' => $encargo->id,
            'tipo' => 'ajuste',
            'stock_anterior' => 7.50,
            'stock_nuevo' => 10.00,
        ]);
    }

    public function test_aislamiento_y_permisos_de_proveedores_y_compras(): void
    {
        [$empresaA] = $this->crearTallerConRol('Taller A');
        [$empresaB, $ownerB] = $this->crearTallerConRol('Taller B');

        $datosA = TenantContext::runAs($empresaA, function () {
            $prov = Proveedor::create(['nombre' => 'Proveedor Secreto A']);
            $mat = Material::create([
                'proveedor_id' => $prov->id,
                'nombre' => 'Tela A',
                'tipo' => 'Tejidos y pieles',
                'unidad' => 'm2',
                'precio_unitario' => 20,
                'stock' => 5,
                'stock_minimo' => 1,
            ]);
            return compact('prov', 'mat');
        });

        $this->actingAs($ownerB);
        setPermissionsTeamId($empresaB->id);

        $this->get(route('proveedores.show', $datosA['prov']->id))->assertNotFound();

        $provB = Proveedor::create(['nombre' => 'Proveedor B']);
        $this->post(route('compras.store'), [
            'proveedor_id' => $datosA['prov']->id,
            'fecha_pedido' => now()->toDateString(),
            'lineas' => [
                ['material_id' => $datosA['mat']->id, 'cantidad' => 2, 'coste_unitario' => 10],
            ],
        ])->assertSessionHasErrors(['proveedor_id', 'lineas.0.material_id']);

        // Operario no puede crear proveedores ni compras
        $operarioB = User::factory()->create([
            'empresa_id' => $empresaB->id,
            'role' => 'user',
            'is_approved' => true,
        ]);
        setPermissionsTeamId($empresaB->id);
        $operarioB->assignRole('operario');

        $this->actingAs($operarioB);
        $this->post(route('proveedores.store'), ['nombre' => 'No permitido'])->assertForbidden();
        $this->post(route('compras.store'), [
            'proveedor_id' => $provB->id,
            'fecha_pedido' => now()->toDateString(),
            'lineas' => [['material_id' => $datosA['mat']->id, 'cantidad' => 1, 'coste_unitario' => 10]],
        ])->assertForbidden();
    }
}
