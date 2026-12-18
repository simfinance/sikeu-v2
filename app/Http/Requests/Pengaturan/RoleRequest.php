<?php

namespace App\Http\Requests\Pengaturan;

use App\Models\Menu;
use App\Models\Role;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi tambah dan ubah role. Satu class untuk store dan update.
 * Role Super Admin hanya boleh mengubah nama: akses menu tidak diatur karena selalu lolos middleware.
 */
class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses sudah dijaga EnsureMenuAccess
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name'     => trim((string) $this->input('name')),
            'menu_ids' => array_values(array_unique((array) $this->input('menu_ids', []))),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $role = $this->route('role');
        $role = $role instanceof Role ? $role : null;

        $rules = [
            // Unik termasuk role terhapus: kolom roles.name di database unik tanpa memandang soft delete
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role?->getKey())],
        ];

        if ($role?->is_super_admin) {
            return $rules;
        }

        $rules['menu_ids'] = [
            'array',
            function (string $attribute, mixed $value, Closure $fail) use ($role): void {
                $user = $this->user();

                // Mengubah role sendiri: akses menu Role tidak boleh dicabut agar tidak terkunci
                if ($role === null || $user === null || (int) $user->role_id !== (int) $role->getKey()) {
                    return;
                }

                $guardId = Menu::query()->where('route_name', 'roles.index')->value('id');

                if ($guardId !== null && ! in_array((int) $guardId, array_map('intval', (array) $value), true)) {
                    $fail('Anda tidak dapat mencabut akses menu Role dari role Anda sendiri, karena halaman ini akan tertutup untuk Anda.');
                }
            },
        ];

        $rules['menu_ids.*'] = [
            'integer',
            Rule::exists('menus', 'id')->whereNotNull('route_name')->whereNull('deleted_at'),
        ];

        return $rules;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name'       => 'nama role',
            'menu_ids'   => 'hak akses menu',
            'menu_ids.*' => 'menu',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.unique'         => 'Nama role sudah dipakai, termasuk oleh role yang sudah dihapus. Gunakan nama lain.',
            'menu_ids.*.exists'   => 'Ada menu yang dipilih sudah tidak tersedia. Muat ulang halaman lalu coba lagi.',
            'menu_ids.*.integer'  => 'Ada menu yang dipilih tidak valid. Muat ulang halaman lalu coba lagi.',
        ];
    }

    public function name(): string
    {
        return (string) $this->validated('name');
    }

    /**
     * Id menu halaman yang dipilih. Kosong untuk role Super Admin.
     *
     * @return array<int, int>
     */
    public function menuIds(): array
    {
        return array_values(array_unique(array_map('intval', (array) $this->validated('menu_ids', []))));
    }
}