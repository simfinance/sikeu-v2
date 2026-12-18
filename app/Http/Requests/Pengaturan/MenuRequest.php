<?php

namespace App\Http\Requests\Pengaturan;

use App\Models\Menu;
use App\Support\ControllerCatalog;
use App\Support\DynamicRoutes;
use App\Support\MenuIcons;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validasi tambah dan ubah menu. Satu class untuk store dan update.
 * Menu sistem hanya boleh mengubah nama, ikon, dan urutan.
 */
class MenuRequest extends FormRequest
{
    /** Nama route yang dipakai route sistem. */
    private const RESERVED_ROUTE_KEYS = ['login', 'logout', 'dashboard'];

    public function authorize(): bool
    {
        return true; // akses sudah dijaga EnsureMenuAccess
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'route_key' => Str::lower(trim((string) $this->input('route_key'))),
            'uri'       => trim(Str::lower(trim((string) $this->input('uri'))), '/'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $menu = $this->route('menu');
        $menu = $menu instanceof Menu ? $menu : null;

        $rules = [
            'name'       => ['required', 'string', 'max:100'],
            'icon'       => ['nullable', 'string', Rule::in(MenuIcons::NAMES)],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ];

        if ($menu?->is_system) {
            return $rules;
        }

        $rules['is_active'] = ['nullable', 'boolean'];
        $rules['type'] = [
            'required',
            Rule::in(['group', 'page']),
            function (string $attribute, mixed $value, Closure $fail) use ($menu): void {
                if ($value === 'page' && $menu?->children()->exists()) {
                    $fail('Menu ini masih memiliki submenu, sehingga tidak dapat diubah menjadi halaman.');
                }
            },
        ];

        if ($this->input('type') !== 'page') {
            return $rules;
        }

        $parent = [
            'nullable',
            'integer',
            Rule::exists('menus', 'id')->whereNull('route_name')->whereNull('parent_id')->whereNull('deleted_at'),
        ];

        if ($menu) {
            $parent[] = Rule::notIn([$menu->getKey()]);
        }

        $rules['parent_id'] = $parent;

        $rules['route_key'] = [
            'required',
            'string',
            'max:80',
            'regex:/^[a-z0-9]+(?:[.-][a-z0-9]+)*$/',
            function (string $attribute, mixed $value, Closure $fail) use ($menu): void {
                $routeName = $value.'.index';

                if (in_array($value, self::RESERVED_ROUTE_KEYS, true)) {
                    $fail("Nama route \"{$value}\" dicadangkan oleh sistem.");

                    return;
                }

                // withTrashed: menu terhapus tetap mengunci nama route-nya (lihat catatan di MenuController::destroy)
                $taken = Menu::withTrashed()
                    ->where('route_name', $routeName)
                    ->when($menu, fn ($query) => $query->whereKeyNot($menu->getKey()))
                    ->exists();

                if ($taken) {
                    $fail('Nama route sudah dipakai menu lain, termasuk menu yang sudah dihapus. Gunakan nama lain.');

                    return;
                }

                if ($routeName !== $menu?->route_name && Route::has($routeName)) {
                    $fail('Nama route sudah dipakai route lain di aplikasi.');
                }
            },
        ];

        $rules['uri'] = [
            'required',
            'string',
            'max:120',
            'regex:/^[a-z0-9_-]+(\/[a-z0-9_-]+)*$/',
            Rule::unique('menus', 'uri')->whereNull('deleted_at')->ignore($menu?->getKey()),
            function (string $attribute, mixed $value, Closure $fail): void {
                if (in_array(Str::before($value, '/'), DynamicRoutes::RESERVED, true)) {
                    $fail('URI diawali kata yang dicadangkan sistem ('.implode(', ', DynamicRoutes::RESERVED).').');
                }
            },
        ];

        $rules['controller'] = ['required', 'string', Rule::in(ControllerCatalog::all())];

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'route_key.regex' => 'Nama route hanya boleh huruf kecil, angka, titik, dan tanda hubung (contoh: users atau master.items).',
            'uri.regex'       => 'URI hanya boleh huruf kecil, angka, tanda hubung, garis bawah, dan garis miring (contoh: pengaturan/user).',
            'uri.unique'      => 'URI sudah dipakai menu lain.',
            'controller.in'   => 'Controller yang dipilih tidak tersedia.',
            'parent_id.exists' => 'Induk harus berupa grup tingkat atas.',
            'parent_id.not_in' => 'Menu tidak boleh menjadi induk bagi dirinya sendiri.',
        ];
    }

    /**
     * Data siap simpan. Menu sistem hanya mendapat nama, ikon, dan urutan.
     * Isian halaman diabaikan untuk grup, sehingga grup selalu bersih dari route.
     *
     * @return array<string, mixed>
     */
    public function menuData(?Menu $menu = null): array
    {
        $data = [
            'name'       => trim((string) $this->input('name')),
            'icon'       => $this->filled('icon') ? (string) $this->input('icon') : null,
            'sort_order' => $this->integer('sort_order'),
        ];

        if ($menu?->is_system) {
            return $data;
        }

        $isPage = $this->input('type') === 'page';

        return $data + [
            'is_active'  => $this->boolean('is_active'),
            'parent_id'  => $isPage && $this->filled('parent_id') ? $this->integer('parent_id') : null,
            'route_name' => $isPage ? $this->input('route_key').'.index' : null,
            'uri'        => $isPage ? (string) $this->input('uri') : null,
            'controller' => $isPage ? ltrim((string) $this->input('controller'), '\\') : null,
        ];
    }
}