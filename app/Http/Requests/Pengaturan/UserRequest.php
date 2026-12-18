<?php

namespace App\Http\Requests\Pengaturan;

use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
        if (is_string($this->input('esa_user_id')))
        {
            $this->merge([
                'esa_user_id' => trim($this->input('esa_user_id')),
            ]);
        }
    }

    public function rules(): array
    {
        $target = $this->target();

        $rules = [];

        if ($target !== null && $target->esa_user_id)
        {
            $rules['name'] = ['required', 'string', 'max:100'];
        }

        if ($target === null || ! $target->esa_user_id)
        {
            $rules['esa_user_id'] = [
                'required',
                'integer',
                'exists:db200.users,id',
                Rule::unique('users', 'esa_user_id')->ignore($target?->getKey()),
            ];
        }
        else
        {
            $rules['esa_user_id'] = ['prohibited'];
        }

        if ($this->isSelf())
        {
            return $rules;
        }

        $roleExists = Rule::exists('roles', 'id')->whereNull('deleted_at');

        if (! $this->user()?->isSuperAdmin())
        {
            $roleExists->where('is_super_admin', false);
        }

        $rules['role_id'] = [
            'required',
            'integer',
            $roleExists,
            function (string $attribute, mixed $value, Closure $fail) use ($target): void
            {
                if (! $this->isActiveSuperAdmin($target))
                {
                    return;
                }

                if (Role::query()->whereKey($value)->where('is_super_admin', true)->exists())
                {
                    return;
                }

                if (! $this->hasOtherActiveSuperAdmin($target))
                {
                    $fail('Role tidak dapat diubah karena ini satu-satunya Super Admin aktif.');
                }
            },
        ];

        $rules['is_active'] = [
            'nullable',
            'boolean',
            function (string $attribute, mixed $value, Closure $fail) use ($target): void
            {
                if (! $this->isActiveSuperAdmin($target) || filter_var($value, FILTER_VALIDATE_BOOLEAN))
                {
                    return;
                }

                if (! $this->hasOtherActiveSuperAdmin($target))
                {
                    $fail('Akun tidak dapat dinonaktifkan karena ini satu-satunya Super Admin aktif.');
                }
            },
        ];

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'esa_user_id' => 'identitas ESA',
            'name' => 'nama lengkap',
            'role_id' => 'role',
            'is_active' => 'status',
        ];
    }

    public function messages(): array
    {
        return [
            'esa_user_id.required' => 'Pilih identitas dari ESA terlebih dahulu.',
            'esa_user_id.exists' => 'Identitas ESA yang dipilih tidak tersedia.',
            'esa_user_id.unique' => 'Identitas ESA tersebut sudah terhubung ke akun SIKEU.',
            'role_id.exists' => 'Role yang dipilih tidak tersedia.',
        ];
    }

    public function userData(): array
    {
        $data = [];

        if ($this->target()?->esa_user_id)
        {
            $data['name'] = (string) $this->validated('name');
        }

        if ($this->isSelf())
        {
            return $data;
        }

        return array_merge($data, [
            'role_id' => $this->integer('role_id'),
            'is_active' => $this->boolean('is_active'),
        ]);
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
