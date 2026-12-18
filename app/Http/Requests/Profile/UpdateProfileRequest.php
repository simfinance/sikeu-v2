<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validasi ubah data akun sendiri: nama dan email. Username dan role dikelola administrator.
 */
class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // hanya mengubah akun sendiri, diambil dari sesi login
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name'  => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'email' => is_string($this->input('email')) ? Str::lower(trim($this->input('email'))) : $this->input('email'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name'  => ['required', 'string', 'max:100'],
            // Unik termasuk user terhapus: kolom di database unik tanpa memandang soft delete
            'email' => [
                'required', 'string', 'email', 'max:150',
                Rule::unique('users', 'email')->ignore($this->user()->getKey()),
            ],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name'  => 'nama',
            'email' => 'email',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.unique' => 'Email sudah dipakai, termasuk oleh user yang sudah dihapus. Gunakan email lain.',
        ];
    }
}