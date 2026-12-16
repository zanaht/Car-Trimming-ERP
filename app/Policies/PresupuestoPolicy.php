<?php

namespace App\Policies;

use App\Models\Presupuesto;
use App\Models\User;
use App\Policies\Concerns\ChecksEmpresaAndPermission;

class PresupuestoPolicy
{
    use ChecksEmpresaAndPermission;

    public function viewAny(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'presupuestos.ver');
    }

    public function view(User $user, Presupuesto $presupuesto): bool
    {
        return $this->canAccessRecord($user, $presupuesto, 'presupuestos.ver');
    }

    public function create(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'presupuestos.gestionar');
    }

    public function update(User $user, Presupuesto $presupuesto): bool
    {
        return $this->canAccessRecord($user, $presupuesto, 'presupuestos.gestionar');
    }

    public function delete(User $user, Presupuesto $presupuesto): bool
    {
        return $this->canAccessRecord($user, $presupuesto, 'presupuestos.gestionar');
    }
}
