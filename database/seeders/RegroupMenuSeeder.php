<?php

namespace Database\Seeders;

use App\Http\Controllers\Pengaturan\LogActivityController;
use App\Models\Menu;
use Illuminate\Database\Seeder;

/**
 * Pengelompokan ulang menu pada database yang sudah berjalan:
 *   Pengaturan : Menu, Role, User, Token Access
 *   Log        : Log Auth, Log Error, Log Aktivitas
 * Menu dicari lewat route_name, jadi id di database tidak berpengaruh. Hanya parent_id dan sort_order
 * yang diubah. Akses role (tabel role_menu) menyimpan halaman, bukan group, sehingga tidak terpengaruh.
 * Aman dijalankan berulang: php artisan db:seed --class=RegroupMenuSeeder
 */
class RegroupMenuSeeder extends Seeder
{
    public function run(): void
    {
        $pengaturan = $this->group('Pengaturan');

        if ($pengaturan === null) {
            $this->command?->error('Group "Pengaturan" tidak ditemukan. Tidak ada yang diubah.');

            return;
        }

        $log = $this->group('Log') ?? Menu::create([
            'name'       => 'Log',
            'icon'       => 'queue-list',
            'sort_order' => $pengaturan->sort_order + 1,
        ]);

        $placement = [
            'menus.index'        => [$pengaturan, 1],
            'roles.index'        => [$pengaturan, 2],
            'users.index'        => [$pengaturan, 3],
            'token.index'        => [$pengaturan, 4],
            'log-auth.index'     => [$log, 1],
            'log-error.index'    => [$log, 2],
            'log-activity.index' => [$log, 3],
        ];

        foreach ($placement as $routeName => [$parent, $order]) {
            $menu = Menu::query()->where('route_name', $routeName)->first();

            if ($menu === null) {
                $this->command?->warn("Menu \"{$routeName}\" tidak ditemukan, dilewati.");

                continue;
            }

            // update() hanya menulis jika ada yang berubah, jadi menjalankan ulang tidak membuat log baru
            $menu->update(['parent_id' => $parent->id, 'sort_order' => $order]);
        }

        // Log Aktivitas: dari PlaceholderController ke controller aslinya
        $activity = Menu::query()->where('route_name', 'log-activity.index')->first();

        if ($activity !== null && class_exists(LogActivityController::class)) {
            $activity->update(['controller' => LogActivityController::class]);
        }

        $this->command?->info('Menu berhasil dikelompokkan ulang.');
    }

    private function group(string $name): ?Menu
    {
        return Menu::query()
            ->whereNull('route_name')
            ->whereNull('parent_id')
            ->where('name', $name)
            ->first();
    }
}