<?php

namespace App\Http\Controllers\Pengaturan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pengaturan\RoleRequest;
use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use App\Services\MenuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Management Role.
 * GET halaman (index, create, edit) terdaftar otomatis dari tabel menus.
 * store, update, dan destroy ditulis manual di routes/web.php.
 */
class RoleController extends Controller
{
    public function __construct(private readonly MenuService $menus)
    {
    }

    public function index(): View
    {
        $roles = Role::query()
            ->withCount(['users', 'menus'])
            ->orderByDesc('is_super_admin')
            ->orderBy('name')
            ->get();

        return view('pengaturan.roles.index', [
            'roles' => $roles,
            'total' => Menu::query()->whereNotNull('route_name')->count(),
        ]);
    }

    public function create(): View
    {
        return view('pengaturan.roles.form', $this->formData(null));
    }

    public function edit(Role $role): View
    {
        return view('pengaturan.roles.form', $this->formData($role));
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        // Role dan aksesnya disimpan dalam satu transaksi: gagal di tengah tidak meninggalkan role kosong
        $role = DB::transaction(function () use ($request): Role {
            $role = Role::create(['name' => $request->name()]);

            $this->menus->syncRoleMenus($role, $request->menuIds());

            return $role;
        });

        // Hapus cache setelah commit, agar request lain tidak sempat menyimpan data lama
        $this->menus->flush();

        return redirect()
            ->route('roles.index')
            ->with('success', "Role \"{$role->name}\" berhasil ditambahkan.");
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        DB::transaction(function () use ($request, $role): void {
            $role->update(['name' => $request->name()]);

            if (! $role->is_super_admin) {
                $this->menus->syncRoleMenus($role, $this->withPreserved($role, $request->menuIds()));
            }
        });

        $this->menus->flush();

        return redirect()
            ->route('roles.index')
            ->with('success', "Role \"{$role->name}\" berhasil diperbarui.");
    }

    /** Hapus lunak (AJAX). */
    public function destroy(Role $role): JsonResponse
    {
        if ($role->is_super_admin) {
            return response()->json(['message' => 'Role Super Admin tidak dapat dihapus.'], 422);
        }

        // withTrashed: user yang sudah dihapus lunak tetap merujuk role ini
        $users = User::withTrashed()->where('role_id', $role->getKey())->count();

        if ($users > 0) {
            return response()->json([
                'message' => "Role \"{$role->name}\" masih dipakai {$users} user. Pindahkan user tersebut ke role lain terlebih dahulu.",
            ], 422);
        }

        $role->delete();

        return response()->json(['message' => "Role \"{$role->name}\" dihapus."]);
    }

    /**
     * Gabungkan pilihan form dengan akses yang tidak tampil di form (menu yang sudah dihapus lunak),
     * supaya akses itu tidak hilang diam-diam setiap role disimpan.
     *
     * @param  array<int, int>  $selected
     * @return array<int, int>
     */
    private function withPreserved(Role $role, array $selected): array
    {
        $visible = Menu::query()->whereNotNull('route_name')->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $preserved = DB::table('role_menu')
            ->where('role_id', $role->getKey())
            ->whereNotIn('menu_id', $visible)
            ->pluck('menu_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        return array_values(array_unique(array_merge($selected, $preserved)));
    }

    /**
     * Halaman menu yang bisa dicentang, dikelompokkan per grup.
     * Halaman tanpa grup (atau dengan grup yang sudah tidak ada) masuk ke "Halaman umum".
     *
     * @return array<int, array{title: string, icon: string|null, inactive: bool, pages: \Illuminate\Support\Collection<int, Menu>}>
     */
    private function sections(): array
    {
        $menus = Menu::query()->orderBy('sort_order')->orderBy('id')->get();

        $groups = $menus->whereNull('route_name')->whereNull('parent_id');
        $pages = $menus->whereNotNull('route_name');
        $groupIds = $groups->pluck('id');

        $sections = [];

        foreach ($groups as $group) {
            $children = $pages->where('parent_id', $group->id)->values();

            if ($children->isEmpty()) {
                continue;
            }

            $sections[] = [
                'title'    => $group->name,
                'icon'     => $group->icon,
                'inactive' => ! $group->is_active,
                'pages'    => $children,
            ];
        }

        $loose = $pages
            ->filter(fn (Menu $page): bool => $page->parent_id === null || ! $groupIds->contains($page->parent_id))
            ->values();

        if ($loose->isNotEmpty()) {
            $sections[] = [
                'title'    => 'Halaman umum',
                'icon'     => 'squares-2x2',
                'inactive' => false,
                'pages'    => $loose,
            ];
        }

        return $sections;
    }

    /** @return array<string, mixed> */
    private function formData(?Role $role): array
    {
        $sections = $this->sections();

        return [
            'role'       => $role,
            'sections'   => $sections,
            'assigned'   => $role
                ? $role->menus()->pluck('menus.id')->map(fn ($id): int => (int) $id)->all()
                : [],
            'totalPages' => collect($sections)->sum(fn (array $section): int => $section['pages']->count()),
            'isSuper'    => (bool) $role?->is_super_admin,
            'isOwnRole'  => $role !== null && (int) auth()->user()->role_id === (int) $role->getKey(),
        ];
    }
}