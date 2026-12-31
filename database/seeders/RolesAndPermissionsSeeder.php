<?php
// database/seeders/RolesAndPermissionsSeeder.php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Permisos (ejemplos por módulo)
        $permisos = [
            'marketing.operar',
             //Empresas
            'empresas.ver',
            'empresas.crear',
            'empresas.editar',
            'empresas.eliminar',

            // Almacenes
            'almacenes.ver',
            'almacenes.crear',
            'almacenes.editar',
            'almacenes.eliminar',

            // Artículos
            'articulos.ver',
            'articulos.crear',
            'articulos.editar',
            'articulos.eliminar',

            // Tiendas / Ajustes
            'tiendas.ver',
            'tiendas.crear',
            'tiendas.editar',
            'tiendas.eliminar',
            'ajustes.ver',
            'compras.operar',
            'ventas.operar',
            'inventario.operar',
            'cajas.operar',
            'reportes.ver',
        ];

        foreach ($permisos as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        // Roles
        $admin   = Role::firstOrCreate(['name' => 'administrador', 'guard_name' => 'web']);
        $gerente = Role::firstOrCreate(['name' => 'gerente', 'guard_name' => 'web']);
        $vendedor= Role::firstOrCreate(['name' => 'vendedor', 'guard_name' => 'web']);
        $cajero= Role::firstOrCreate(['name' => 'cajero', 'guard_name' => 'web']);

        // Asignar permisos a roles
        $admin->givePermissionTo(Permission::all());

        $gerente->givePermissionTo([
         
            'tiendas.ver',
            'tiendas.crear',
            'tiendas.editar',
            'tiendas.eliminar',
            'ajustes.ver',

            'almacenes.ver',
            'almacenes.crear',
            'almacenes.editar',
            'almacenes.eliminar',
            // Artículos
            'articulos.ver',
            'articulos.crear',
            'articulos.editar',
            'articulos.eliminar',
            'compras.operar',
            'ventas.operar',
            'inventario.operar',
            'cajas.operar',
            'reportes.ver',
        ]);

        $vendedor->givePermissionTo([
            'articulos.ver',
            'ventas.operar',
            'inventario.operar',
        ]);

        $cajero->syncPermissions([
            'articulos.ver',
            'ventas.operar',
            'cajas.operar',
        ]);
    }
}
