<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\User;
use App\Services\EmpresaRoleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaasAdminAndPlansTest extends TestCase
{
    use RefreshDatabase;

    private function crearTallerConOwner(string $nombre, array $overrides = [], bool $superadmin = false): array
    {
        $empresa = Empresa::factory()->create(array_merge(['nombre' => $nombre], $overrides));
        app(EmpresaRoleService::class)->provisionForEmpresa($empresa);

        $owner = User::factory()->create([
            'empresa_id' => $empresa->id,
            'role' => 'admin',
            'is_approved' => true,
        ]);

        if ($superadmin) {
            $owner->is_superadmin = true;
            $owner->save();
        }

        setPermissionsTeamId($empresa->id);
        $owner->assignRole('owner');

        return [$empresa, $owner];
    }

    public function test_solo_el_superadmin_puede_acceder_al_panel_global_de_talleres(): void
    {
        [$empresaCliente, $ownerCliente] = $this->crearTallerConOwner('Tapicería Cliente');
        [$empresaPlataforma, $superadmin] = $this->crearTallerConOwner('Plataforma Zana', [], true);

        // Un dueño normal de taller no puede acceder ni con spoofing de masa
        $this->actingAs($ownerCliente);
        setPermissionsTeamId($empresaCliente->id);
        $this->get(route('superadmin.talleres.index'))->assertForbidden();

        // El SuperAdmin sí accede, ve ambos talleres y puede cambiar plan o suspender
        $this->actingAs($superadmin);
        setPermissionsTeamId($empresaPlataforma->id);

        $this->get(route('superadmin.talleres.index'))
            ->assertOk()
            ->assertSee('Tapicería Cliente');

        $this->put(route('superadmin.talleres.update', $empresaCliente->id), [
            'plan' => 'pro',
            'estado_suscripcion' => 'active',
            'activo' => true,
        ])->assertRedirect();

        $empresaCliente->refresh();
        $this->assertSame('pro', $empresaCliente->plan);
        $this->assertSame('active', $empresaCliente->estado_suscripcion);

        $this->patch(route('superadmin.talleres.toggle', $empresaCliente->id))->assertRedirect();
        $this->assertFalse($empresaCliente->fresh()->activo);

        $this->post(route('superadmin.talleres.extender', $empresaCliente->id))->assertRedirect();
        $this->assertTrue($empresaCliente->fresh()->activo);
        $this->assertSame('trial', $empresaCliente->fresh()->estado_suscripcion);
    }

    public function test_limite_de_usuarios_por_plan_impide_superar_trabajadores_contratados(): void
    {
        // Plan free permite máximo 2 usuarios (1 dueño + 1 trabajador)
        [$empresa, $owner] = $this->crearTallerConOwner('Taller Free', [
            'plan' => 'free',
            'estado_suscripcion' => 'trial',
            'trial_ends_at' => now()->addDays(10),
        ]);

        $this->actingAs($owner);
        setPermissionsTeamId($empresa->id);

        // Usuario 2: permitido
        $this->post(route('usuarios.store'), [
            'name' => 'Operario 1',
            'email' => 'op1@free.test',
            'role' => 'operario',
            'password' => 'Secreta#2026',
            'password_confirmation' => 'Secreta#2026',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, $empresa->users()->count());

        // Usuario 3: bloqueado por límite de plan free
        $this->post(route('usuarios.store'), [
            'name' => 'Operario 2',
            'email' => 'op2@free.test',
            'role' => 'operario',
            'password' => 'Secreta#2026',
            'password_confirmation' => 'Secreta#2026',
        ])->assertSessionHas('error');

        $this->assertSame(2, $empresa->users()->count());
        $this->assertDatabaseMissing('users', ['email' => 'op2@free.test']);
    }

    public function test_taller_con_prueba_caducada_queda_bloqueado_y_redirigido_a_mi_suscripcion(): void
    {
        [$empresa, $owner] = $this->crearTallerConOwner('Taller Caducado', [
            'plan' => 'free',
            'estado_suscripcion' => 'trial',
            'trial_ends_at' => now()->subDay(),
            'activo' => true,
        ]);

        $this->actingAs($owner);
        setPermissionsTeamId($empresa->id);

        $this->get(route('dashboard-analytics'))
            ->assertRedirect(route('suscripcion.show'));

        $this->get(route('clientes.index'))
            ->assertRedirect(route('suscripcion.show'));

        $this->get(route('suscripcion.show'))
            ->assertOk()
            ->assertSee('PRUEBA CADUCADA');
    }

    public function test_registro_puede_exigir_aprobacion_de_superadmin_si_esta_configurado(): void
    {
        config(['saas.require_approval_on_register' => true]);

        $this->post(route('register'), [
            'nombre_taller' => 'Taller Pendiente',
            'name' => 'Pepe',
            'email' => 'pepe@pendiente.test',
            'password' => 'Secreta#2026',
            'password_confirmation' => 'Secreta#2026',
        ])->assertRedirect(route('login'));

        $this->assertGuest();

        $empresa = Empresa::where('nombre', 'Taller Pendiente')->firstOrFail();
        $this->assertFalse($empresa->activo);
        $this->assertSame('pending', $empresa->estado_suscripcion);
    }
}
