<?php

namespace App\Policies;

use App\Models\Cita;
use App\Models\User;
use App\Policies\Concerns\ChecksEmpresaAndPermission;

class CitaPolicy
{
    use ChecksEmpresaAndPermission;

    public function viewAny(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'encargos.ver');
    }

    public function view(User $user, Cita $cita): bool
    {
        return $this->canAccessRecord($user, $cita, 'encargos.ver');
    }

    public function create(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'encargos.gestionar');
    }

    public function update(User $user, Cita $cita): bool
    {
        return $this->canAccessRecord($user, $cita, 'encargos.gestionar');
    }

    public function delete(User $user, Cita $cita): bool
    {
        return $this->canAccessRecord($user, $cita, 'encargos.gestionar');
    }
}
