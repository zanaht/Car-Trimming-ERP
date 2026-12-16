<?php

namespace App\Policies;

use App\Models\Cliente;
use App\Models\User;
use App\Policies\Concerns\ChecksEmpresaAndPermission;

class ClientePolicy
{
    use ChecksEmpresaAndPermission;

    public function viewAny(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'clientes.ver');
    }

    public function view(User $user, Cliente $cliente): bool
    {
        return $this->canAccessRecord($user, $cliente, 'clientes.ver');
    }

    public function create(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'clientes.gestionar');
    }

    public function update(User $user, Cliente $cliente): bool
    {
        return $this->canAccessRecord($user, $cliente, 'clientes.gestionar');
    }

    public function delete(User $user, Cliente $cliente): bool
    {
        return $this->canAccessRecord($user, $cliente, 'clientes.gestionar');
    }
}
