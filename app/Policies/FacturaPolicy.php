<?php

namespace App\Policies;

use App\Models\Factura;
use App\Models\User;
use App\Policies\Concerns\ChecksEmpresaAndPermission;

class FacturaPolicy
{
    use ChecksEmpresaAndPermission;

    public function viewAny(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'facturas.ver');
    }

    public function view(User $user, Factura $factura): bool
    {
        return $this->canAccessRecord($user, $factura, 'facturas.ver');
    }

    public function create(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'facturas.gestionar');
    }

    public function update(User $user, Factura $factura): bool
    {
        return $this->canAccessRecord($user, $factura, 'facturas.gestionar');
    }

    public function delete(User $user, Factura $factura): bool
    {
        return $this->canAccessRecord($user, $factura, 'facturas.gestionar');
    }
}
