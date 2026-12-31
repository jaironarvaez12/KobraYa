<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UsersSeeder extends Seeder
{
    public function run(): void
    {
        $name = config('auth.bootstrap_admin.name');
        $email = config('auth.bootstrap_admin.email');
        $password = config('auth.bootstrap_admin.password');

        if (blank($name) || blank($email) || blank($password)) {
            $this->command?->warn(
                'Administrador no creado: configura ADMIN_NAME, ADMIN_EMAIL y ADMIN_PASSWORD.'
            );

            return;
        }

        // El seeder crea la cuenta inicial, pero nunca cambia la clave de una
        // cuenta existente: la contraseña pertenece al usuario.
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [strtolower($email)])
            ->first();

        if ($user === null) {
            $user = User::create([
                'name' => $name,
                'email' => strtoupper($email),
                'password' => $password,
                'activo' => 'SI',
            ]);
        }

        if (! $user->hasRole('administrador')) {
            $user->assignRole('administrador');
        }

        if (! $user->es_superadministrador) {
            $user->forceFill(['es_superadministrador' => true])->save();
        }
    }
}
