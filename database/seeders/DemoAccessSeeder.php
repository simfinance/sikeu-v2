<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use App\Services\MenuService;
use Illuminate\Database\Seeder;

class DemoAccessSeeder extends Seeder
{
    public function run(MenuService $menus): void
    {
        $role = Role::firstOrCreate(
            ['name' => 'Staff'],
            ['is_super_admin' => false],
        );

        // Staff hanya boleh membuka menu Log Auth
        $logAuth = Menu::where('route_name', 'log-auth.index')->firstOrFail();
        $menus->syncRoleMenus($role, [$logAuth->id]);

        User::updateOrCreate(
            ['username' => 'staff'],
            [
                'role_id'   => $role->id,
                'name'      => 'Staff Demo',
                'email'     => 'staff@sakti.test',
                'password'  => 'staff-demo-123', // di-hash otomatis oleh cast 'hashed'
                'is_active' => true,
            ],
        );
    }
}