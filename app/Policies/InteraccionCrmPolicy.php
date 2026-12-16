<?php

namespace App\Policies;

use App\Models\InteraccionCrm;
use App\Models\User;
use App\Policies\Concerns\ChecksEmpresaAndPermission;

class InteraccionCrmPolicy
{
    use ChecksEmpresaAndPermission;

    public function create(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'clientes.gestionar');
    }

    public function update(User $user, InteraccionCrm $interaccion): bool
    {
        return $this->canAccessRecord($user, $interaccion, 'clientes.gestionar');
    }

    public function delete(User $user, InteraccionCrm $interaccion): bool
    {
        return $this->canAccessRecord($user, $interaccion, 'clientes.gestionar');
    }
}
