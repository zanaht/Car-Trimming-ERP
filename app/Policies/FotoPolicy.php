<?php

namespace App\Policies;

use App\Models\Foto;
use App\Models\User;
use App\Policies\Concerns\ChecksEmpresaAndPermission;

class FotoPolicy
{
    use ChecksEmpresaAndPermission;

    public function viewAny(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'encargos.ver');
    }

    public function view(User $user, Foto $foto): bool
    {
        return $this->canAccessRecord($user, $foto, 'encargos.ver');
    }

    public function create(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'encargos.mover');
    }

    public function manageGallery(User $user): bool
    {
        return $this->hasEmpresaPermission($user, 'galeria.gestionar');
    }

    public function update(User $user, Foto $foto): bool
    {
        return $this->canAccessRecord($user, $foto, 'galeria.gestionar');
    }

    public function delete(User $user, Foto $foto): bool
    {
        return $this->canAccessRecord($user, $foto, 'galeria.gestionar');
    }
}
