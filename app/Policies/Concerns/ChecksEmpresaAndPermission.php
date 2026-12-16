<?php

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait ChecksEmpresaAndPermission
{
    protected function belongsToSameEmpresa(User $user, Model $model): bool
    {
        return $user->empresa_id !== null
            && $model->getAttribute('empresa_id') !== null
            && (int) $user->empresa_id === (int) $model->getAttribute('empresa_id');
    }

    protected function hasEmpresaPermission(User $user, string $permission): bool
    {
        if (!$user->empresa_id || !$user->is_approved) {
            return false;
        }

        if ($user->esAdmin()) {
            return true;
        }

        setPermissionsTeamId($user->empresa_id);

        return $user->hasPermissionTo($permission);
    }

    protected function canAccessRecord(User $user, Model $model, string $permission): bool
    {
        return $this->belongsToSameEmpresa($user, $model)
            && $this->hasEmpresaPermission($user, $permission);
    }
}
