<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vehiculo;
use App\Policies\Concerns\ChecksEmpresaAndPermission;

class VehiculoPolicy
{
    use ChecksEmpresaAndPermission;

    public function viewAny(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'vehiculos.ver');
    }

    public function view(User $user, Vehiculo $vehiculo): bool
    {
        return $this->canAccessRecord($user, $vehiculo, 'vehiculos.ver');
    }

    public function create(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'vehiculos.gestionar');
    }

    public function update(User $user, Vehiculo $vehiculo): bool
    {
        return $this->canAccessRecord($user, $vehiculo, 'vehiculos.gestionar');
    }

    public function delete(User $user, Vehiculo $vehiculo): bool
    {
        return $this->canAccessRecord($user, $vehiculo, 'vehiculos.gestionar');
    }
}
