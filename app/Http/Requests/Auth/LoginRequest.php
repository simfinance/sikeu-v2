<?php

namespace App\\Http\\Requests\\Auth;

use App\\Models\\User;
use Illuminate\\Auth\\Events\\Failed;
use Illuminate\\Auth\\Events\\Lockout;
use Illuminate\\Database\\QueryException;
use Illuminate\\Foundation\\Http\\FormRequest;
use Illuminate\\Support\\Facades\\Auth;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Hash;
use Illuminate\\Support\\Facades\\RateLimiter;
use Illuminate\\Support\\Str;
use Illuminate\\Validation\\ValidationException;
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

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $username = $this->string('username')->toString();
        $password = $this->string('password')->toString();

        try {
            $sourceUser = DB::connection('db_200')
                ->table('users')
                ->where('user', $username)
                ->first(['user', 'password']);
        } catch (Throwable $exception) {
            report($exception);

            $this->rejectLogin(
                'Layanan autentikasi DB_200 sedang tidak dapat dihubungi. Silakan coba kembali atau hubungi administrator.'
            );
        }

        if (! $sourceUser || ! is_string($sourceUser->password) || $sourceUser->password === '') {
            $this->rejectLogin('Username atau password yang dimasukkan tidak sesuai dengan data DB_200.');
        }

        try {
            $passwordIsValid = Hash::check($password, $sourceUser->password);
        } catch (Throwable $exception) {
            report($exception);

            $this->rejectLogin(
                'Password pada DB_200 tidak dapat diverifikasi. Hubungi administrator untuk pemeriksaan konfigurasi autentikasi.'
            );
        }

        if (! $passwordIsValid) {
            $this->rejectLogin('Username atau password yang dimasukkan tidak sesuai dengan data DB_200.');
        }

        try {
            $localUser = User::query()
                ->where('username', $username)
                ->first();
        } catch (Throwable $exception) {
            report($exception);

            $this->rejectLogin(
                'Data akun pada DB_154 sedang tidak dapat diperiksa. Silakan coba kembali atau hubungi administrator.'
            );
        }

        if (! $localUser) {
            $this->rejectLogin(
                'Username dan password DB_200 valid, tetapi akun tersebut belum terdaftar di DB_154. Hubungi administrator.'
            );
        }

        if (! $localUser->is_active) {
            $this->rejectLogin(
                'Akun ditemukan di DB_154, tetapi sedang dinonaktifkan. Hubungi administrator untuk mengaktifkannya.',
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
            'username' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
        ]);
    }

    private function throttleKey(): string
    {
        return Str::transliterate(
            Str::lower($this->string('username')->toString()).'|'.$this->ip()
        );
    }
}
