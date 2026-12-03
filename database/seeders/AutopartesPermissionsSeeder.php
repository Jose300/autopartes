<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AutopartesPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $modules = [
            'categorias' => 'Categorías de Repuestos',
            'marcas'     => 'Marcas de Repuestos y Vehículos',
            'repuestos'  => 'Inventario de Repuestos',
            'proveedores'=> 'Proveedores',
            'clientes'   => 'Clientes',
            'compras'    => 'Compras / Entradas',
            'ventas'     => 'Ventas / Facturación',
            'kardex'     => 'Movimientos de Inventario',
        ];

        $actions = ['ver', 'crear', 'editar', 'eliminar'];

        foreach ($modules as $key => $label) {
            foreach ($actions as $action) {
                if ($key === 'kardex' && $action !== 'ver') {
                    continue;
                }
                Permission::firstOrCreate(
                    ['name' => "{$action}-{$key}", 'guard_name' => 'web'],
                    ['module' => $label, 'description' => ucfirst($action) . " {$label}"]
                );
            }
        }

        $adminRole = Role::where('name', 'Administrador')->first()
            ?? Role::where('name', 'Super Admin')->first()
            ?? Role::first();

        if ($adminRole) {
            $adminRole->givePermissionTo(Permission::all());
        }
    }
}
