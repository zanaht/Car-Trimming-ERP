<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Encargo;
use App\Models\Factura;
use App\Models\Material;
use App\Models\Presupuesto;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\EmpresaRoleService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function crearTallerConAdmin(string $nombre): array
    {
        $empresa = Empresa::factory()->create(['nombre' => $nombre]);
        app(EmpresaRoleService::class)->provisionForEmpresa($empresa);

        $admin = User::factory()->create([
            'empresa_id' => $empresa->id,
            'role' => 'admin',
            'is_approved' => true,
        ]);

        setPermissionsTeamId($empresa->id);
        $admin->assignRole('owner');

        return [$empresa, $admin];
    }

    public function test_un_taller_no_puede_ver_ni_consultar_registros_de_otro_taller(): void
    {
        [$empresaA, $adminA] = $this->crearTallerConAdmin('Tapicería Alfa');
        [$empresaB, $adminB] = $this->crearTallerConAdmin('Tapicería Beta');

        $datosA = TenantContext::runAs($empresaA, function () {
            $cliente = Cliente::create([
                'nombre' => 'Carlos',
                'apellido' => 'Pérez',
                'telefono' => '600111222',
                'correo' => 'carlos@alfa.test',
            ]);

            $vehiculo = Vehiculo::create([
                'cliente_id' => $cliente->id,
                'marca' => 'Volkswagen',
                'modelo' => 'Golf',
                'matricula' => '1234ABC',
            ]);

            $encargo = Encargo::create([
                'vehiculo_id' => $vehiculo->id,
                'descripcion' => 'Tapizado de techo',
                'estado' => 'Cita Agendada',
            ]);

            $material = Material::create([
                'nombre' => 'Alcántara Negra',
                'tipo' => 'Tejidos',
                'unidad' => 'm2',
                'precio_unitario' => 45.00,
                'stock' => 20,
                'stock_minimo' => 5,
            ]);

            $presupuesto = Presupuesto::create([
                'encargo_id' => $encargo->id,
                'total' => 350.00,
                'aceptado' => true,
            ]);

            $factura = Factura::create([
                'encargo_id' => $encargo->id,
                'importe_total' => 350.00,
                'pagado' => false,
            ]);

            return compact('cliente', 'vehiculo', 'encargo', 'material', 'presupuesto', 'factura');
        });

        // Autenticamos al administrador del Taller B
        $this->actingAs($adminB);
        setPermissionsTeamId($empresaB->id);

        $this->assertCount(0, Cliente::all());
        $this->assertCount(0, Vehiculo::all());
        $this->assertCount(0, Encargo::all());
        $this->assertCount(0, Material::all());
        $this->assertCount(0, Presupuesto::all());
        $this->assertCount(0, Factura::all());

        // Intento de acceso directo por ID (Anti-IDOR)
        $this->get(route('clientes.show', $datosA['cliente']->id))->assertNotFound();
        $this->get(route('encargos.show', $datosA['encargo']->id))->assertNotFound();
        $this->get(route('facturas.imprimir', $datosA['factura']->id))->assertNotFound();

        // Intento de modificar o borrar un usuario del Taller A desde el admin del Taller B
        $this->put(route('usuarios.update', $adminA->id), [
            'role' => 'user',
            'is_approved' => false,
        ])->assertForbidden();

        $this->delete(route('usuarios.destroy', $adminA->id))->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $adminA->id, 'role' => 'admin']);
    }

    public function test_busqueda_de_clientes_con_or_where_no_filtra_datos_de_otro_taller(): void
    {
        [$empresaA] = $this->crearTallerConAdmin('Tapicería Alfa');
        [$empresaB, $adminB] = $this->crearTallerConAdmin('Tapicería Beta');

        TenantContext::runAs($empresaA, function () {
            Cliente::create([
                'nombre' => 'SecretoAlfa',
                'apellido' => 'Confidencial',
                'telefono' => '699000111',
                'correo' => 'secreto@alfa.test',
            ]);
        });

        TenantContext::runAs($empresaB, function () {
            Cliente::create([
                'nombre' => 'ClienteBeta',
                'apellido' => 'Propio',
                'telefono' => '611222333',
                'correo' => 'propio@beta.test',
            ]);
        });

        $this->actingAs($adminB);
        setPermissionsTeamId($empresaB->id);

        $response = $this->get(route('clientes.index', ['search' => 'Confidencial']));
        $response->assertOk();
        $response->assertDontSee('SecretoAlfa');
        $response->assertDontSee('secreto@alfa.test');
    }

    public function test_no_se_puede_suplantar_empresa_id_por_asignacion_masiva(): void
    {
        [$empresaA] = $this->crearTallerConAdmin('Tapicería Alfa');
        [$empresaB, $adminB] = $this->crearTallerConAdmin('Tapicería Beta');

        $this->actingAs($adminB);
        setPermissionsTeamId($empresaB->id);

        $cliente = Cliente::create([
            'empresa_id' => $empresaA->id, // intento de spoofing
            'nombre' => 'Laura',
            'apellido' => 'Gómez',
            'telefono' => '622333444',
            'correo' => 'laura@beta.test',
        ]);

        $this->assertSame($empresaB->id, (int) $cliente->empresa_id);
        $this->assertNotSame($empresaA->id, (int) $cliente->empresa_id);
    }

    public function test_listado_de_usuarios_solo_muestra_personal_del_propio_taller(): void
    {
        [$empresaA, $adminA] = $this->crearTallerConAdmin('Tapicería Alfa');
        [$empresaB, $adminB] = $this->crearTallerConAdmin('Tapicería Beta');

        $this->actingAs($adminB);
        setPermissionsTeamId($empresaB->id);

        $response = $this->get(route('usuarios.index'));
        $response->assertOk();
        $response->assertSee($adminB->email);
        $response->assertDontSee($adminA->email);
    }
}
