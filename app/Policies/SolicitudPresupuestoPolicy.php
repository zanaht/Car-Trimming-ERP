<?php

namespace App\Policies;

use App\Models\SolicitudPresupuesto;
use App\Models\User;
use App\Policies\Concerns\ChecksEmpresaAndPermission;

class SolicitudPresupuestoPolicy
{
    use ChecksEmpresaAndPermission;

    public function viewAny(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'clientes.ver');
    }

    public function view(User $user, SolicitudPresupuesto $solicitud): bool
    {
        return $this->canAccessRecord($user, $solicitud, 'clientes.ver');
    }

    public function create(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'clientes.gestionar');
    }

    public function update(User $user, SolicitudPresupuesto $solicitud): bool
    {
        return $this->canAccessRecord($user, $solicitud, 'clientes.gestionar');
    }

    public function delete(User $user, SolicitudPresupuesto $solicitud): bool
    {
        return $this->canAccessRecord($user, $solicitud, 'clientes.gestionar');
    }
}
