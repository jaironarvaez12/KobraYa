<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\UsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsersSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_does_not_change_an_existing_users_password(): void
    {
        config()->set('auth.bootstrap_admin', [
            'name' => 'Administrador',
            'email' => 'admin@example.test',
            'password' => 'clave-de-instalacion',
        ]);

        $this->seed(RolesAndPermissionsSeeder::class);

        $user = User::factory()->create([
            'email' => 'ADMIN@EXAMPLE.TEST',
            'password' => 'clave-personal',
            'activo' => 'SI',
        ]);

        $this->seed(UsersSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check('clave-personal', $user->fresh()->password));
        $this->assertFalse(Hash::check('clave-de-instalacion', $user->fresh()->password));
        $this->assertTrue($user->fresh()->hasRole('administrador'));
    }
}
