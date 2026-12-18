<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class MenuService
{
    private const CACHE_ALL = 'menus.all';

    /**
     * Cek apakah user boleh mengakses route tertentu.
     * Route yang tidak dimiliki menu mana pun dianggap terbuka (dashboard, logout, dsb).
     * Route tanpa nama ditangani EnsureMenuAccess, bukan di sini.
     */
    public function canAccess(User $user, string $routeName): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $owner = $this->ownerOf($routeName);

        if ($owner === null) {
            return true;
        }

        return $owner['is_active']
            && in_array($owner['id'], $this->roleMenuIds($user->role_id), true);
    }

    /**
     * Pohon menu untuk sidebar, sudah difilter sesuai akses user.
     *
     * @return array<int, array<string, mixed>>
     */
    public function sidebarFor(User $user, ?string $currentRoute = null): array
    {
        $isSuper = $user->isSuperAdmin();
        $allowed = $isSuper ? [] : $this->roleMenuIds($user->role_id);

        $visible = fn (array $menu): bool => Route::has($menu['route_name'])
            && ($isSuper || in_array($menu['id'], $allowed, true));

        return $this->buildTree($this->allMenus(), null, $visible, $currentRoute);
    }

    /**
     * Ganti akses menu sebuah role, catat ke log_activity, lalu hapus cache.
     * Selalu pakai method ini (bukan $role->menus()->sync() langsung) agar log dan cache ikut diperbarui.
     *
     * @param  array<int, int>  $menuIds
     */
    public function syncRoleMenus(Role $role, array $menuIds): void
    {
        DB::transaction(function () use ($role, $menuIds): void {
            $old = $this->assignedMenuIds($role);

            $role->menus()->sync($menuIds);

            app(ActivityLogger::class)->pivotChanged($role, 'menu_ids', $old, $this->assignedMenuIds($role));
        });

        $this->flush();
    }

    /** Hapus semua cache menu dan akses. */
    public function flush(): void
    {
        Cache::forget(self::CACHE_ALL);

        foreach (Role::withTrashed()->pluck('id') as $roleId) {
            Cache::forget("menus.role.{$roleId}");
        }
    }

    /**
     * Menu yang saat ini terhubung ke role, dibaca langsung dari tabel pivot (tanpa cache).
     *
     * @return array<int, int>
     */
    private function assignedMenuIds(Role $role): array
    {
        return DB::table('role_menu')
            ->where('role_id', $role->getKey())
            ->pluck('menu_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * Semua menu (termasuk nonaktif dan terhapus) dalam bentuk array ringan.
     * Menu dianggap aktif hanya jika dirinya, tidak terhapus, dan SEMUA induknya aktif.
     * Menu terhapus tetap ikut agar route-nya tetap terkunci.
     *
     * @return array<int, array<string, mixed>>
     */
    private function allMenus(): array
    {
        return Cache::rememberForever(self::CACHE_ALL, function (): array {
            $menus = Menu::withTrashed()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'parent_id', 'name', 'route_name', 'icon', 'sort_order', 'is_active', 'deleted_at'])
                ->map(fn (Menu $menu): array => [
                    'id'         => (int) $menu->id,
                    'parent_id'  => $menu->parent_id === null ? null : (int) $menu->parent_id,
                    'name'       => $menu->name,
                    'route_name' => $menu->route_name,
                    'icon'       => $menu->icon,
                    'sort_order' => (int) $menu->sort_order,
                    'is_active'  => $menu->is_active && $menu->deleted_at === null,
                ])
                ->all();

            $byId = array_column($menus, null, 'id');

            return array_map(function (array $menu) use ($byId): array {
                $menu['is_active'] = $this->effectivelyActive($menu, $byId);

                return $menu;
            }, $menus);
        });
    }

    /**
     * Aktif hanya jika menu ini dan seluruh induknya aktif.
     *
     * @param  array<string, mixed>  $menu
     * @param  array<int, array<string, mixed>>  $byId
     */
    private function effectivelyActive(array $menu, array $byId): bool
    {
        $seen = [];

        while ($menu !== null) {
            if (! $menu['is_active'] || isset($seen[$menu['id']])) {
                return false; // nonaktif, atau induk saling menunjuk (siklus)
            }

            $seen[$menu['id']] = true;
            $menu = $menu['parent_id'] === null ? null : ($byId[$menu['parent_id']] ?? null);
        }

        return true;
    }

    /** @return array<int, int> */
    private function roleMenuIds(int $roleId): array
    {
        return Cache::rememberForever("menus.role.{$roleId}", function () use ($roleId): array {
            return DB::table('role_menu')
                ->where('role_id', $roleId)
                ->pluck('menu_id')
                ->map(fn ($id): int => (int) $id)
                ->all();
        });
    }

    /**
     * Cari menu pemilik sebuah route. Jika ada beberapa kandidat, prefix terpanjang menang.
     *
     * @return array<string, mixed>|null
     */
    private function ownerOf(string $routeName): ?array
    {
        $owner = null;
        $bestLength = -1;

        foreach ($this->allMenus() as $menu) {
            if (blank($menu['route_name']) || ! $this->owns($menu['route_name'], $routeName)) {
                continue;
            }

            $length = strlen($this->prefixOf($menu['route_name']));

            if ($length > $bestLength) {
                $owner = $menu;
                $bestLength = $length;
            }
        }

        return $owner;
    }

    /** Menu 'users.index' memiliki 'users.index' dan semua route berawalan 'users.'. */
    private function owns(string $menuRoute, string $routeName): bool
    {
        return $menuRoute === $routeName
            || Str::startsWith($routeName, $this->prefixOf($menuRoute).'.');
    }

    private function prefixOf(string $menuRoute): string
    {
        return Str::contains($menuRoute, '.') ? Str::beforeLast($menuRoute, '.') : $menuRoute;
    }

    /**
     * @param  array<int, array<string, mixed>>  $menus
     * @return array<int, array<string, mixed>>
     */
    private function buildTree(array $menus, ?int $parentId, Closure $visible, ?string $currentRoute): array
    {
        $tree = [];

        foreach ($menus as $menu) {
            if ($menu['parent_id'] !== $parentId || ! $menu['is_active']) {
                continue;
            }

            $children = $this->buildTree($menus, $menu['id'], $visible, $currentRoute);

            if (filled($menu['route_name'])) {
                // Menu halaman: tampil jika route ada dan user berhak
                if (! $visible($menu)) {
                    continue;
                }

                $isCurrent = $currentRoute !== null && $this->owns($menu['route_name'], $currentRoute);
                $url = route($menu['route_name']);
            } else {
                // Menu induk (grup): tampil hanya jika punya minimal satu anak yang tampil
                if ($children === []) {
                    continue;
                }

                $isCurrent = in_array(true, array_column($children, 'is_current'), true);
                $url = null;
            }

            $tree[] = [
                'id'         => $menu['id'],
                'name'       => $menu['name'],
                'icon'       => $menu['icon'],
                'url'        => $url,
                'is_current' => $isCurrent,
                'children'   => $children,
            ];
        }

        return $tree;
    }
}