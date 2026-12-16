<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeSuperAdminCommand extends Command
{
    protected $signature = 'saas:superadmin {email : Correo del usuario a marcar como SuperAdmin}';

    protected $description = 'Concede permisos de SuperAdmin SaaS a un usuario existente.';

    public function handle(): int
    {
        $email = $this->argument('email');
        $user = User::where('email', $email)->first();

        if (!$user) {
            $this->error("No existe ningún usuario con el correo {$email}.");
            return self::FAILURE;
        }

        $user->is_superadmin = true;
        $user->is_approved = true;
        $user->save();

        $this->info("Usuario {$user->email} marcado correctamente como SuperAdmin del SaaS.");
        return self::SUCCESS;
    }
}
