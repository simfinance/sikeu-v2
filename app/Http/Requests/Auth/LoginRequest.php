<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.required' => 'Username belum diisi. Silakan masukkan username Anda.',
            'password.required' => 'Kata sandi belum diisi. Silakan masukkan kata sandi Anda.',
        ];
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $username = trim($this->string('username')->toString());
        $password = $this->string('password')->toString();

        try {
            $localUser = User::query()
                ->where('username', $username)
                ->first();
        } catch (Throwable $exception) {
            report($exception);

            $this->rejectLogin(
                'Gagal memeriksa akun SIKEU karena database pengguna (db_154) tidak dapat diakses. Silakan coba lagi atau hubungi administrator.'
            );
        }

        if (! $localUser) {
            $this->rejectLogin(
                'Username tidak ditemukan pada database pengguna SIKEU (db_154). Pastikan username benar atau hubungi administrator.'
            );
        }

        try {
            $sourceUser = DB::connection('db_200')
                ->table('users_simpia')
                ->where('username', $username)
                ->first(['username', 'password']);
        } catch (Throwable $exception) {
            report($exception);

            $this->rejectLogin(
                'Akun SIKEU ditemukan, tetapi data password SIMPIA tidak dapat diperiksa karena database db_200 sedang tidak dapat diakses. Silakan coba lagi atau hubungi administrator.',
                $localUser
            );
        }

        if (! $sourceUser) {
            $this->rejectLogin(
                'Username ditemukan di SIKEU, tetapi tidak ditemukan pada tabel users_simpia di db_200. Pastikan akun SIMPIA tersedia dan username-nya sesuai.',
                $localUser
            );
        }

        if (! is_string($sourceUser->password) || $sourceUser->password === '') {
            $this->rejectLogin(
                'Username ditemukan di SIKEU dan SIMPIA, tetapi data password SIMPIA kosong atau tidak valid. Silakan hubungi administrator SIMPIA.',
                $localUser
            );
        }

        try {
            $passwordIsValid = Hash::check($password, $sourceUser->password);
        } catch (Throwable $exception) {
            report($exception);

            $this->rejectLogin(
                'Data password SIMPIA ditemukan, tetapi gagal diperiksa. Silakan hubungi administrator.',
                $localUser
            );
        }

        if (! $passwordIsValid) {
            $this->rejectLogin(
                'Password yang Anda masukkan tidak sesuai dengan password akun SIMPIA. Periksa kembali password Anda.',
                $localUser
            );
        }

        if (! $localUser->is_active) {
            $this->rejectLogin(
                'Password benar, tetapi akun SIKEU Anda sedang tidak aktif. Silakan hubungi administrator SIKEU.',
                $localUser
            );
        }

        Auth::login($localUser, $this->boolean('remember'));

        RateLimiter::clear($this->throttleKey());
    }

    private function rejectLogin(string $message, ?User $user = null): void
    {
        RateLimiter::hit($this->throttleKey());

        event(new Failed('web', $user, [
            'username' => $this->string('username')->toString(),
        ]));

        throw ValidationException::withMessages([
            'username' => $message,
        ]);
    }

    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'username' => "Anda sudah mencoba masuk beberapa kali. Tunggu {$seconds} detik, lalu coba lagi.",
        ]);
    }

    private function throttleKey(): string
    {
        return Str::transliterate(
            Str::lower($this->string('username')->toString()).'|'.$this->ip()
        );
    }
}
