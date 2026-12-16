<?php

namespace App\Policies;

use App\Models\Proveedor;
use App\Models\User;
use App\Policies\Concerns\ChecksEmpresaAndPermission;

class ProveedorPolicy
{
    use ChecksEmpresaAndPermission;

    public function viewAny(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'materiales.ver');
    }

    public function view(User $user, Proveedor $proveedor): bool
    {
        return $this->canAccessRecord($user, $proveedor, 'materiales.ver');
    }

    public function create(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'materiales.gestionar');
    }

    public function update(User $user, Proveedor $proveedor): bool
    {
        return $this->canAccessRecord($user, $proveedor, 'materiales.gestionar');
    }

    public function delete(User $user, Proveedor $proveedor): bool
    {
        return $this->canAccessRecord($user, $proveedor, 'materiales.gestionar');
    }
}
