<?php

namespace App\Http\Controllers\Pengaturan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pengaturan\MenuRequest;
use App\Models\Menu;
use App\Support\ControllerCatalog;
use App\Support\MenuIcons;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * Management Menu.
 * GET halaman (index, create, edit) terdaftar otomatis dari tabel menus.
 * store, update, destroy, dan toggle ditulis manual di routes/web.php.
 */
class MenuController extends Controller
{
    public function index(): View
    {
        $menus = Menu::query()->orderBy('sort_order')->orderBy('id')->get();
        $ids = $menus->pluck('id');
        $childrenOf = $menus->whereNotNull('parent_id')->groupBy('parent_id');

        $rows = [];

        foreach ($menus as $top) {
            // Anak ditampilkan di bawah induknya. Menu yatim (induk tidak ada) diperlakukan sebagai tingkat atas.
            if ($top->parent_id !== null && $ids->contains($top->parent_id)) {
                continue;
            }

            $rows[] = $this->row($top, 0, false);

            foreach ($childrenOf->get($top->id, collect()) as $child) {
                $rows[] = $this->row($child, 1, ! $top->is_active);
            }
        }

        return view('pengaturan.menus.index', [
            'rows'  => $rows,
            'total' => $menus->count(),
        ]);
    }

    public function create(): View
    {
        return view('pengaturan.menus.form', $this->formData(null));
    }

    public function edit(Menu $menu): View
    {
        return view('pengaturan.menus.form', $this->formData($menu));
    }

    public function store(MenuRequest $request): RedirectResponse
    {
        $menu = Menu::create($request->menuData());

        return redirect()
            ->route('menus.index')
            ->with('success', "Menu \"{$menu->name}\" berhasil ditambahkan.");
    }

    public function update(MenuRequest $request, Menu $menu): RedirectResponse
    {
        $menu->update($request->menuData($menu));

        return redirect()
            ->route('menus.index')
            ->with('success', "Menu \"{$menu->name}\" berhasil diperbarui.");
    }

    /** Aktif atau nonaktif (AJAX). Menonaktifkan grup juga mematikan seluruh submenunya. */
    public function toggle(Menu $menu): JsonResponse
    {
        if ($menu->is_system) {
            return response()->json(['message' => 'Menu sistem tidak dapat dinonaktifkan.'], 422);
        }

        $menu->update(['is_active' => ! $menu->is_active]);

        $isGroup = blank($menu->route_name);

        $message = $menu->is_active
            ? "Menu \"{$menu->name}\" diaktifkan."
            : "Menu \"{$menu->name}\" dinonaktifkan."
                .($isGroup ? ' Seluruh submenunya ikut tersembunyi dan tidak dapat diakses.' : '');

        return response()->json([
            'is_active' => $menu->is_active,
            'message'   => $message,
        ]);
    }

    /**
     * Hapus lunak (AJAX).
     * Nama route menu yang dihapus sengaja tidak dilepas: route backend manual miliknya
     * (misal contoh.store) tetap terkunci, bukan terbuka untuk semua user.
     */
    public function destroy(Menu $menu): JsonResponse
    {
        if ($menu->is_system) {
            return response()->json(['message' => 'Menu sistem tidak dapat dihapus.'], 422);
        }

        if ($menu->children()->exists()) {
            return response()->json([
                'message' => "Menu \"{$menu->name}\" masih memiliki submenu. Hapus atau pindahkan submenunya terlebih dahulu.",
            ], 422);
        }

        $menu->delete();

        return response()->json(['message' => "Menu \"{$menu->name}\" dihapus."]);
    }

    /** @return array<string, mixed> */
    private function row(Menu $menu, int $depth, bool $parentOff): array
    {
        return [
            'menu'            => $menu,
            'depth'           => $depth,
            'parentOff'       => $parentOff,
            'isGroup'         => blank($menu->route_name),
            // Route tidak terdaftar = controller tidak valid atau route bentrok; detailnya ada di storage/logs/laravel.log
            'routeMissing'    => filled($menu->route_name) && ! Route::has($menu->route_name),
            'controllerLabel' => $menu->controller ? ControllerCatalog::label($menu->controller) : null,
        ];
    }

    /** @return array<string, mixed> */
    private function formData(?Menu $menu): array
    {
        $groups = Menu::query()
            ->whereNull('route_name')
            ->whereNull('parent_id')
            ->when($menu, fn ($query) => $query->whereKeyNot($menu->getKey()))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name']);

        return [
            'menu'        => $menu,
            'groups'      => $groups,
            'icons'       => MenuIcons::NAMES,
            'controllers' => ControllerCatalog::all(),
            'hasChildren' => $menu?->children()->exists() ?? false,
        ];
    }
}