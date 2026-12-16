<?php

namespace App\Policies;

use App\Models\PagoFactura;
use App\Models\User;
use App\Policies\Concerns\ChecksEmpresaAndPermission;

class PagoFacturaPolicy
{
    use ChecksEmpresaAndPermission;

    public function delete(User $user, PagoFactura $pago): bool
    {
        return $this->canAccessRecord($user, $pago, 'facturas.gestionar');
    }
}
