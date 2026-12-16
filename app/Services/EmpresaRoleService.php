<?php

namespace App\Services;

use App\Models\Empresa;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class EmpresaRoleService
{
    public const PERMISSIONS = [
        'clientes.ver',
        'clientes.gestionar',
        'vehiculos.ver',
        'vehiculos.gestionar',
        'encargos.ver',
        'encargos.crear',
        'encargos.mover',
        'encargos.gestionar',
        'materiales.ver',
        'materiales.gestionar',
        'presupuestos.ver',
        'presupuestos.gestionar',
        'facturas.ver',
        'facturas.gestionar',
        'usuarios.gestionar',
        'empresa.configurar',
        'galeria.gestionar',
    ];

    public const ROLE_MATRIX = [
        'owner' => self::PERMISSIONS,
        'admin' => [
            'clientes.ver', 'clientes.gestionar',
            'vehiculos.ver', 'vehiculos.gestionar',
            'encargos.ver', 'encargos.crear', 'encargos.mover', 'encargos.gestionar',
            'materiales.ver', 'materiales.gestionar',
            'presupuestos.ver', 'presupuestos.gestionar',
            'facturas.ver', 'facturas.gestionar',
            'usuarios.gestionar',
            'galeria.gestionar',
        ],
        'comercial' => [
            'clientes.ver', 'clientes.gestionar',
            'vehiculos.ver', 'vehiculos.gestionar',
            'encargos.ver', 'encargos.crear', 'encargos.mover',
            'materiales.ver',
            'presupuestos.ver', 'presupuestos.gestionar',
            'galeria.gestionar',
        ],
        'operario' => [
            'clientes.ver',
            'vehiculos.ver',
            'encargos.ver', 'encargos.mover',
            'materiales.ver',
        ],
        'contable' => [
            'clientes.ver',
            'materiales.ver',
            'presupuestos.ver',
            'facturas.ver', 'facturas.gestionar',
        ],
    ];

    public function syncBasePermissions(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }
    }

    public function provisionForEmpresa(Empresa $empresa): void
    {
        $this->syncBasePermissions();

        $previousTeamId = getPermissionsTeamId();
        setPermissionsTeamId($empresa->id);

        try {
            foreach (self::ROLE_MATRIX as $roleName => $permissions) {
                $role = Role::firstOrCreate([
                    'name' => $roleName,
                    'guard_name' => 'web',
                    'empresa_id' => $empresa->id,
                ]);

                $role->syncPermissions($permissions);
            }
        } finally {
            setPermissionsTeamId($previousTeamId);
        }
    }
}
