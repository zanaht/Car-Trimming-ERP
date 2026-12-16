<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
class AdminUserSeeder extends Seeder
{
  public function run(): void
  {
    $email = env('ADMIN_SEED_EMAIL', 'admin@taller.com');
    $datos = [
      'name' => 'Administrador',
      'role' => 'admin',
      'is_approved' => true,
    ];

    $password = env('ADMIN_SEED_PASSWORD');
    if (is_string($password) && $password !== '') {
      $datos['password'] = $password;
    }

    $usuario = User::where('email', $email)->first();
    if (!$usuario && empty($datos['password'])) {
      $this->command?->warn('ADMIN_SEED_PASSWORD no está definido. No se crea el administrador.');
      return;
    }

    User::updateOrCreate(['email' => $email], $datos);
  }
}
