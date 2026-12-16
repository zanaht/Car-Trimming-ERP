<?php

namespace Database\Seeders;

use App\Models\Empresa;
use App\Models\User;
use App\Services\EmpresaRoleService;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_SEED_EMAIL', 'admin@taller.com');
        $password = env('ADMIN_SEED_PASSWORD');

        $usuario = User::where('email', $email)->first();
        if (!$usuario && (!is_string($password) || $password === '')) {
            $this->command?->warn('ADMIN_SEED_PASSWORD no está definido. No se crea el administrador.');
            return;
        }

        $empresa = Empresa::firstOrCreate(
            ['slug' => 'taller-principal'],
            [
                'nombre' => 'Taller Principal',
                'email' => $email,
                'moneda' => 'EUR',
                'iva_defecto' => 21.00,
                'serie_factura' => 'F',
                'siguiente_numero_factura' => 1,
                'plan' => 'pro',
                'estado_suscripcion' => 'active',
                'activo' => true,
            ]
        );

        app(EmpresaRoleService::class)->provisionForEmpresa($empresa);

        $datos = [
            'name' => 'Administrador',
            'role' => 'admin',
            'is_approved' => true,
        ];

        if (is_string($password) && $password !== '') {
            $datos['password'] = $password;
        }

        $usuario = User::updateOrCreate(['email' => $email], $datos);
        if (!$usuario->empresa_id) {
            $usuario->empresa_id = $empresa->id;
        }
        $usuario->is_superadmin = true;
        $usuario->save();

        setPermissionsTeamId($usuario->empresa_id);
        if (!$usuario->hasRole('owner')) {
            $usuario->assignRole('owner');
        }
    }
}
