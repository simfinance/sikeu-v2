<?php

namespace Database\Seeders;

use App\Http\Controllers\Pengaturan\LogActivityController;
use App\Http\Controllers\Pengaturan\LogAuthController;
use App\Http\Controllers\Pengaturan\LogErrorController;
use App\Http\Controllers\Pengaturan\MenuController;
use App\Http\Controllers\Pengaturan\RoleController;
use App\Http\Controllers\Pengaturan\UserController;
use App\Http\Controllers\TokenController;
use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = Role::create([
            'name'           => 'Super Admin',
            'is_super_admin' => true,
        ]);

        User::create([
            'role_id'  => $superAdmin->id,
            'name'     => 'Mufarrihin Arham',
            'username' => 'arham',
            'email'    => 'farri.arham@gmail.com',
            'password' => 'farriarham_1410', // di-hash otomatis oleh cast 'hashed'
        ]);

        // ---------- Group Pengaturan ----------
        // Menu sistem: tidak bisa dihapus atau dinonaktifkan agar admin tidak mengunci dirinya sendiri
        $pengaturan = $this->menu([
            'name'       => 'Pengaturan',
            'icon'       => 'cog-6-tooth',
            'sort_order' => 90,
        ], system: true);

        $this->menu([
            'parent_id'  => $pengaturan->id,
            'name'       => 'Menu',
            'icon'       => 'list-bullet',
            'route_name' => 'menus.index',
            'uri'        => 'pengaturan/menu',
            'controller' => MenuController::class,
            'sort_order' => 1,
        ], system: true);

        $this->menu([
            'parent_id'  => $pengaturan->id,
            'name'       => 'Role',
            'icon'       => 'shield-check',
            'route_name' => 'roles.index',
            'uri'        => 'pengaturan/role',
            'controller' => RoleController::class,
            'sort_order' => 2,
        ], system: true);

        $this->menu([
            'parent_id'  => $pengaturan->id,
            'name'       => 'User',
            'icon'       => 'users',
            'route_name' => 'users.index',
            'uri'        => 'pengaturan/user',
            'controller' => UserController::class,
            'sort_order' => 3,
        ]);

        // Modul Token Access dibuat terpisah (TokenController dan route-nya ada di project Anda)
        $this->menu([
            'parent_id'  => $pengaturan->id,
            'name'       => 'Token Access',
            'icon'       => 'key',
            'route_name' => 'token.index',
            'uri'        => 'token',
            'controller' => TokenController::class,
            'sort_order' => 4,
        ]);

        // ---------- Group Log ----------
        $log = $this->menu([
            'name'       => 'Log',
            'icon'       => 'queue-list',
            'sort_order' => 91,
        ]);

        $this->menu([
            'parent_id'  => $log->id,
            'name'       => 'Log Auth',
            'icon'       => 'finger-print',
            'route_name' => 'log-auth.index',
            'uri'        => 'pengaturan/log-auth',
            'controller' => LogAuthController::class,
            'sort_order' => 1,
        ]);

        $this->menu([
            'parent_id'  => $log->id,
            'name'       => 'Log Error',
            'icon'       => 'exclamation-triangle',
            'route_name' => 'log-error.index',
            'uri'        => 'pengaturan/log-error',
            'controller' => LogErrorController::class,
            'sort_order' => 2,
        ]);

        $this->menu([
            'parent_id'  => $log->id,
            'name'       => 'Log Aktivitas',
            'icon'       => 'clipboard-document-list',
            'route_name' => 'log-activity.index',
            'uri'        => 'pengaturan/log-aktivitas',
            'controller' => LogActivityController::class,
            'sort_order' => 3,
        ]);
    }

    /** @param  array<string, mixed>  $attributes */
    private function menu(array $attributes, bool $system = false): Menu
    {
        $menu = new Menu($attributes);
        $menu->is_system = $system;
        $menu->save();

        return $menu;
    }
}