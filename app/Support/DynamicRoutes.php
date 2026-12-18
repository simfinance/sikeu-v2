<?php

namespace App\Support;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use ReflectionClass;
use Throwable;

/**
 * Mendaftarkan route HALAMAN (GET) dari tabel menus.
 *
 * Aturan Sakti:
 * - Dari database hanya route GET untuk halaman: index, create, show, edit.
 * - Route backend (POST/PUT/PATCH/DELETE, AJAX, export, upload) ditulis manual di routes/web.php
 *   dengan nama berawalan prefix menu agar tetap dijaga EnsureMenuAccess.
 */
class DynamicRoutes
{
    public const CACHE_KEY = 'menus.routes';

    /** Segmen pertama uri yang dilarang: route sistem dan folder yang disajikan langsung dari public/. */
    public const RESERVED = ['login', 'logout', 'up', 'build', 'storage', 'vendor'];

    /** Action GET yang dikenali. Hanya yang benar-benar ada di controller yang didaftarkan. */
    private const ACTIONS = ['index', 'create', 'show', 'edit'];

    private const CONTROLLER_NAMESPACE = 'App\\Http\\Controllers\\';

    /** Daftarkan route semua menu. Dipanggil dari routes/web.php di dalam group auth. */
    public static function register(): void
    {
        foreach (self::definitions() as $route) {
            Route::resource($route['uri'], $route['controller'])
                ->only($route['actions'])
                ->names($route['name']);
        }
    }

    /** Hapus cache definisi route. Dipanggil otomatis oleh model Menu saat data berubah. */
    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<int, array{uri: string, controller: string, actions: array<int, string>, name: string}>
     */
    private static function definitions(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, fn (): array => self::build());
        } catch (Throwable $e) {
            // Contoh: saat migrate pertama kali, tabel atau kolom belum ada.
            // Jangan sampai aplikasi mati; hasil kosong tidak disimpan ke cache.
            if (! app()->runningInConsole()) {
                Log::error('Gagal memuat route dinamis dari database: '.$e->getMessage());
            }

            return [];
        }
    }

    /**
     * Baca tabel menus, validasi, lalu hasilkan definisi route yang aman.
     * Validasi hanya berjalan saat cache dibangun, jadi log peringatan tidak berulang tiap request.
     */
    private static function build(): array
    {
        $routes = [];
        $usedUris = [];
        $usedNames = [];

        $menus = Menu::query()
            ->whereNotNull('uri')
            ->whereNotNull('controller')
            ->whereNotNull('route_name')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'route_name', 'uri', 'controller']);

        foreach ($menus as $menu) {
            $uri = trim((string) $menu->uri, '/');
            $controller = ltrim((string) $menu->controller, '\\');
            $routeName = (string) $menu->route_name;
            $name = Str::endsWith($routeName, '.index') ? Str::beforeLast($routeName, '.index') : '';

            $result = self::inspect($uri, $controller, $name, $usedUris, $usedNames);

            if ($result['error'] !== null) {
                Log::warning("Route dinamis dilewati (menu #{$menu->id} '{$menu->name}'): {$result['error']}");

                continue;
            }

            $usedUris[$uri] = true;
            $usedNames[$name] = true;

            $routes[] = [
                'uri'        => $uri,
                'controller' => $controller,
                'actions'    => $result['actions'],
                'name'       => $name,
            ];
        }

        return $routes;
    }

    /**
     * @param  array<string, bool>  $usedUris
     * @param  array<string, bool>  $usedNames
     * @return array{error: string|null, actions: array<int, string>}
     */
    private static function inspect(string $uri, string $controller, string $name, array $usedUris, array $usedNames): array
    {
        $fail = static fn (string $reason): array => ['error' => $reason, 'actions' => []];

        if ($name === '') {
            return $fail('route_name harus berakhiran ".index"');
        }

        if (! preg_match('#^[a-z0-9_-]+(/[a-z0-9_-]+)*$#', $uri)) {
            return $fail("uri '{$uri}' tidak valid (huruf kecil, angka, - dan _ per segmen)");
        }

        if (in_array(Str::before($uri, '/'), self::RESERVED, true)) {
            return $fail("uri '{$uri}' memakai kata yang dicadangkan sistem");
        }

        if (isset($usedUris[$uri])) {
            return $fail("uri '{$uri}' sudah dipakai menu lain");
        }

        if (isset($usedNames[$name])) {
            return $fail("nama route '{$name}.*' sudah dipakai menu lain");
        }

        if (! str_starts_with($controller, self::CONTROLLER_NAMESPACE)) {
            return $fail('controller harus berada di namespace '.self::CONTROLLER_NAMESPACE);
        }

        if (! class_exists($controller) || ! is_subclass_of($controller, Controller::class)) {
            return $fail("controller '{$controller}' tidak ditemukan atau bukan turunan Controller");
        }

        $reflection = new ReflectionClass($controller);

        if (! $reflection->isInstantiable()) {
            return $fail("controller '{$controller}' tidak bisa diinstansiasi");
        }

        $actions = array_values(array_filter(
            self::ACTIONS,
            static fn (string $action): bool => $reflection->hasMethod($action)
                && $reflection->getMethod($action)->isPublic(),
        ));

        if (! in_array('index', $actions, true)) {
            return $fail("controller '{$controller}' tidak punya method index()");
        }

        return ['error' => null, 'actions' => $actions];
    }
}