<?php

namespace App\Policies;

use App\Models\Empresa;
use App\Models\User;
use App\Policies\Concerns\ChecksEmpresaAndPermission;

class EmpresaPolicy
{
    use ChecksEmpresaAndPermission;

    public function view(User $user, Empresa $empresa): bool
    {
        return (int) $user->empresa_id === (int) $empresa->id
            && $this->hasEmpresaPermission($user, 'empresa.configurar');
    }

    public function update(User $user, Empresa $empresa): bool
    {
        return (int) $user->empresa_id === (int) $empresa->id
            && $this->hasEmpresaPermission($user, 'empresa.configurar');
    }
}
