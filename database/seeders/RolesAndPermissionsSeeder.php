<?php

namespace Database\Seeders;

use App\Models\Empresa;
use App\Services\EmpresaRoleService;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(EmpresaRoleService::class);
        $service->syncBasePermissions();

        Empresa::query()->each(function (Empresa $empresa) use ($service) {
            $service->provisionForEmpresa($empresa);
        });
    }
}
