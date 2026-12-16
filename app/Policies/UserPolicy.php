<?php

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\ChecksEmpresaAndPermission;

class UserPolicy
{
    use ChecksEmpresaAndPermission;

    public function viewAny(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'usuarios.gestionar');
    }

    public function view(User $user, User $model): bool
    {
        return $this->canAccessRecord($user, $model, 'usuarios.gestionar');
    }

    public function create(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'usuarios.gestionar');
    }

    public function update(User $user, User $model): bool
    {
        return $this->canAccessRecord($user, $model, 'usuarios.gestionar');
    }

    public function delete(User $user, User $model): bool
    {
        return $user->id !== $model->id
            && $this->canAccessRecord($user, $model, 'usuarios.gestionar');
    }
}
