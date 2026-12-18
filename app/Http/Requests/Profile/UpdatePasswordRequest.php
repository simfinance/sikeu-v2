<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Validasi ganti password sendiri. Galat dikirim ke error bag "password" agar tidak bercampur
 * dengan galat form data akun pada halaman yang sama.
 */
class UpdatePasswordRequest extends FormRequest
{
    protected $errorBag = 'password';

    public function authorize(): bool
    {
        return true; // hanya mengubah akun sendiri, diambil dari sesi login
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            // Aturan yang sama dengan UserRequest (Management User). Ubah keduanya bersamaan.
            'password'         => [
                'required', 'string', 'confirmed',
                Password::min(8)->letters()->numbers(),
                'different:current_password',
            ],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'current_password'      => 'password saat ini',
            'password'              => 'password baru',
            'password_confirmation' => 'konfirmasi password',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
        ];
    }
}