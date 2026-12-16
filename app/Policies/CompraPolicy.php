<?php

namespace App\Policies;

use App\Models\Compra;
use App\Models\User;
use App\Policies\Concerns\ChecksEmpresaAndPermission;

class CompraPolicy
{
    use ChecksEmpresaAndPermission;

    public function viewAny(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'materiales.ver');
    }

    public function view(User $user, Compra $compra): bool
    {
        return $this->canAccessRecord($user, $compra, 'materiales.ver');
    }

    public function create(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'materiales.gestionar');
    }

    public function update(User $user, Compra $compra): bool
    {
        return $this->canAccessRecord($user, $compra, 'materiales.gestionar');
    }

    public function delete(User $user, Compra $compra): bool
    {
        return $this->canAccessRecord($user, $compra, 'materiales.gestionar');
    }
}
