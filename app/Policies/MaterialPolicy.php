<?php

namespace App\Policies;

use App\Models\Material;
use App\Models\User;
use App\Policies\Concerns\ChecksEmpresaAndPermission;

class MaterialPolicy
{
    use ChecksEmpresaAndPermission;

    public function viewAny(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'materiales.ver');
    }

    public function view(User $user, Material $material): bool
    {
        return $this->canAccessRecord($user, $material, 'materiales.ver');
    }

    public function create(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'materiales.gestionar');
    }

    public function update(User $user, Material $material): bool
    {
        return $this->canAccessRecord($user, $material, 'materiales.gestionar');
    }

    public function delete(User $user, Material $material): bool
    {
        return $this->canAccessRecord($user, $material, 'materiales.gestionar');
    }
}
