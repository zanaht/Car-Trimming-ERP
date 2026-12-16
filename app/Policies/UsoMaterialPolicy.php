<?php

namespace App\Policies;

use App\Models\UsoMaterial;
use App\Models\User;
use App\Policies\Concerns\ChecksEmpresaAndPermission;

class UsoMaterialPolicy
{
    use ChecksEmpresaAndPermission;

    public function viewAny(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'materiales.ver');
    }

    public function view(User $user, UsoMaterial $uso): bool
    {
        return $this->canAccessRecord($user, $uso, 'materiales.ver');
    }

    public function create(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'encargos.mover');
    }

    public function update(User $user, UsoMaterial $uso): bool
    {
        return $this->canAccessRecord($user, $uso, 'materiales.gestionar');
    }

    public function delete(User $user, UsoMaterial $uso): bool
    {
        return $this->canAccessRecord($user, $uso, 'materiales.gestionar');
    }
}
