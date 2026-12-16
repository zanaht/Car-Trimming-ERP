<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\User;
use App\Services\EmpresaRoleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_registro_saas_crea_un_nuevo_taller_aislado_y_asigna_rol_owner(): void
    {
        $response = $this->post(route('register'), [
            'nombre_taller' => 'Tapicería Zana',
            'name' => 'Hayat Zana',
            'email' => 'hayat@tapiceriazana.com',
            'password' => 'Secreta#2026',
            'password_confirmation' => 'Secreta#2026',
        ]);

        $response->assertRedirect(route('dashboard-analytics'));
        $this->assertAuthenticated();

        $user = User::where('email', 'hayat@tapiceriazana.com')->firstOrFail();
        $this->assertNotNull($user->empresa_id);
        $this->assertTrue($user->is_approved);

        $empresa = Empresa::findOrFail($user->empresa_id);
        $this->assertSame('Tapicería Zana', $empresa->nombre);
        $this->assertSame('trial', $empresa->estado_suscripcion);

        setPermissionsTeamId($empresa->id);
        $this->assertTrue($user->hasRole('owner'));
    }

    public function test_login_aplica_rate_limiting_tras_cinco_intentos_fallidos(): void
    {
        $empresa = Empresa::factory()->create();
        User::factory()->create([
            'empresa_id' => $empresa->id,
            'email' => 'usuario@taller.test',
            'password' => bcrypt('Valida#1234'),
            'is_approved' => true,
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), [
                'email' => 'usuario@taller.test',
                'password' => 'Incorrecta#999',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post(route('login'), [
            'email' => 'usuario@taller.test',
            'password' => 'Valida#1234',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Demasiados intentos', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_usuario_de_taller_desactivado_no_puede_iniciar_sesion(): void
    {
        $empresa = Empresa::factory()->create(['activo' => false]);
        app(EmpresaRoleService::class)->provisionForEmpresa($empresa);

        User::factory()->create([
            'empresa_id' => $empresa->id,
            'email' => 'suspendido@taller.test',
            'password' => bcrypt('Valida#1234'),
            'is_approved' => true,
        ]);

        $response = $this->post(route('login'), [
            'email' => 'suspendido@taller.test',
            'password' => 'Valida#1234',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
