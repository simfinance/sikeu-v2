<?php

namespace App\Http\Requests\Pengaturan;

use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validasi tambah dan ubah user. Satu class untuk store dan update.
 *
 * Aturan keamanan:
 * - Hanya Super Admin yang boleh mengelola akun Super Admin dan menetapkan role Super Admin.
 * - Akun sendiri: role dan status tidak dapat diubah.
 * - Satu-satunya Super Admin aktif tidak dapat diturunkan atau dinonaktifkan.
 */
class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->target();

        return $target === null
            || ! $target->isSuperAdmin()
            || (bool) $this->user()?->isSuperAdmin();
    }

    protected function prepareForValidation(): void
    {
        $clean = static fn (mixed $value): mixed => is_string($value) ? trim($value) : $value;
        $lower = static fn (mixed $value): mixed => is_string($value) ? Str::lower(trim($value)) : $value;

        $identity = [
            'name'     => $clean($this->input('name')),
            'username' => $lower($this->input('username')),
            'email'    => $lower($this->input('email')),
        ];

        if ($this->target() === null && $this->filled('source_user_id')) {
            $employee = DB::connection('db_200')
                ->table('users_simpia')
                ->where('id', $this->input('source_user_id'))
                ->first(['nama', 'username', 'email', 'hp', 'password']);

            if ($employee !== null) {
                $identity = [
                    'name'     => $clean($employee->nama),
                    'username' => $lower($employee->username),
                    'email'    => $lower($employee->email),
                    'phone'    => $clean($employee->hp),
                    'password' => $employee->password,
                ];
            }
        }

        $this->merge($identity);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $target = $this->target();

        $rules = [
            'source_user_id' => [
                $target ? 'nullable' : 'required',
                'integer',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($this->target() !== null || ! is_numeric($value)) {
                        return;
                    }

                    $exists = DB::connection('db_200')
                        ->table('users_simpia')
                        ->where('id', $value)
                        ->exists();

                    if (! $exists) {
                        $fail('Pegawai yang dipilih tidak ditemukan di DB_200.');
                    }
                },
            ],
            'name'     => ['required', 'string', 'max:100'],
            // Unik termasuk user terhapus: kolom di database unik tanpa memandang soft delete
            'username' => [
                'required', 'string', 'min:3', 'max:50',
                'regex:/^[a-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($target?->getKey()),
            ],
            'email'    => [
                'required', 'string', 'email', 'max:150',
                Rule::unique('users', 'email')->ignore($target?->getKey()),
            ],
            'phone'    => ['nullable', 'string', 'max:30'],
            'password' => $target
                ? [
                    'nullable',
                    'string',
                    'confirmed',
                    Password::min(8)->letters()->numbers(),
                ]
                : ['required', 'string'],
        ];

        // Akun sendiri: role dan status tidak diatur dari form
        if ($this->isSelf()) {
            return $rules;
        }

        $roleExists = Rule::exists('roles', 'id')->whereNull('deleted_at');

        if (! $this->user()?->isSuperAdmin()) {
            $roleExists->where('is_super_admin', false);
        }

        $rules['role_id'] = [
            'required',
            'integer',
            $roleExists,
            function (string $attribute, mixed $value, Closure $fail) use ($target): void {
                if (! $this->isActiveSuperAdmin($target)) {
                    return;
                }

                if (Role::query()->whereKey($value)->where('is_super_admin', true)->exists()) {
                    return;
                }

                if (! $this->hasOtherActiveSuperAdmin($target)) {
                    $fail('Role tidak dapat diubah karena ini satu-satunya Super Admin aktif.');
                }
            },
        ];

        $rules['is_active'] = [
            'nullable',
            'boolean',
            function (string $attribute, mixed $value, Closure $fail) use ($target): void {
                if (! $this->isActiveSuperAdmin($target) || filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
                    return;
                }

                if (! $this->hasOtherActiveSuperAdmin($target)) {
                    $fail('Akun tidak dapat dinonaktifkan karena ini satu-satunya Super Admin aktif.');
                }
            },
        ];

        return $rules;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name'                  => 'nama',
            'username'              => 'username',
            'email'                 => 'email',
            'phone'                 => 'nomor HP',
            'source_user_id'        => 'pegawai',
            'password'              => 'password',
            'password_confirmation' => 'konfirmasi password',
            'role_id'               => 'role',
            'is_active'             => 'status',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'username.regex'  => 'Username hanya boleh huruf kecil, angka, titik, garis bawah, dan tanda hubung, tanpa spasi.',
            'username.unique' => 'Username sudah dipakai, termasuk oleh user yang sudah dihapus. Gunakan username lain.',
            'email.unique'    => 'Email sudah dipakai, termasuk oleh user yang sudah dihapus. Gunakan email lain.',
            'role_id.exists'  => 'Role yang dipilih tidak tersedia.',
            'source_user_id.required' => 'Pilih pegawai dari daftar DB_200.',
        ];
    }

    /**
     * Data siap simpan. Password hanya disertakan jika diisi (ubah: kosong berarti tidak diganti).
     * Role dan status tidak disertakan untuk akun sendiri.
     *
     * @return array<string, mixed>
     */
    public function userData(?User $user = null): array
    {
        $data = [
            'name'     => (string) $this->validated('name'),
            'username' => (string) $this->validated('username'),
            'email'    => (string) $this->validated('email'),
        ];

        if ($this->filled('source_user_id')) {
            $data['phone'] = $this->validated('phone');
        }

        if ($this->filled('password')) {
            $data['password'] = (string) $this->validated('password'); // di-hash oleh cast 'hashed'
        }

        if (! $this->isSelf()) {
            $data['role_id'] = $this->integer('role_id');
            $data['is_active'] = $this->boolean('is_active');
        }

        return $data;
    }

    private function target(): ?User
    {
        $user = $this->route('user');

        return $user instanceof User ? $user : null;
    }

    private function isSelf(): bool
    {
        $target = $this->target();
        $actor = $this->user();

        return $target !== null && $actor !== null && $target->is($actor);
    }

    private function isActiveSuperAdmin(?User $target): bool
    {
        return $target !== null && $target->is_active && $target->isSuperAdmin();
    }

    private function hasOtherActiveSuperAdmin(User $target): bool
    {
        return User::query()->activeSuperAdmin()->whereKeyNot($target->getKey())->exists();
    }
}