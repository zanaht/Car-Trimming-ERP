<?php

namespace App\Policies;

use App\Models\Encargo;
use App\Models\User;
use App\Policies\Concerns\ChecksEmpresaAndPermission;

class EncargoPolicy
{
    use ChecksEmpresaAndPermission;

    public function viewAny(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'encargos.ver');
    }

    public function view(User $user, Encargo $encargo): bool
    {
        return $this->canAccessRecord($user, $encargo, 'encargos.ver');
    }

    public function create(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'encargos.crear');
    }

    public function update(User $user, Encargo $encargo): bool
    {
        return $this->canAccessRecord($user, $encargo, 'encargos.gestionar');
    }

    public function moveStatus(User $user, Encargo $encargo): bool
    {
        return $this->canAccessRecord($user, $encargo, 'encargos.mover');
    }

    public function delete(User $user, Encargo $encargo): bool
    {
        return $this->canAccessRecord($user, $encargo, 'encargos.gestionar');
    }
}
