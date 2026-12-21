<?php

namespace App\\Http\\Requests\\Auth;

use App\\Models\\User;
use Illuminate\\Auth\\Events\\Failed;
use Illuminate\\Auth\\Events\\Lockout;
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

        $username = $this->string('username')->toString();
        $password = $this->string('password')->toString();

        try {
            $localUser = User::query()
                ->where('username', $username)
                ->first();
        } catch (Throwable $exception) {
            report($exception);

            $this->rejectLogin(
                'Maaf, kami belum bisa memastikan akun Anda dapat digunakan saat ini. Silakan coba lagi beberapa saat.'
            );
        }

        if (! $localUser) {
            $this->rejectLogin(
                'Username dan kata sandi Anda benar, tetapi akun Anda belum terdaftar untuk menggunakan aplikasi ini. Silakan hubungi administrator.'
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
                'Maaf, kami belum bisa memproses permintaan masuk Anda saat ini. Silakan coba lagi beberapa saat.',
                $localUser
            );
        }

        if (! $sourceUser || ! is_string($sourceUser->password) || $sourceUser->password === '') {
            $this->rejectLogin(
                'Username atau kata sandi yang Anda masukkan salah. Silakan periksa kembali.',
                $localUser
            );
        }

        try {
            $passwordIsValid = Hash::check($password, $sourceUser->password);
        } catch (Throwable $exception) {
            report($exception);

            $this->rejectLogin(
                'Maaf, kami belum bisa memeriksa data masuk Anda saat ini. Silakan coba lagi atau hubungi administrator.',
                $localUser
            );
        }

        if (! $passwordIsValid) {
            $this->rejectLogin(
                'Username atau kata sandi yang Anda masukkan salah. Silakan periksa kembali.',
                $localUser
            );
        }

        if (! $localUser->is_active) {
            $this->rejectLogin(
                'Akun Anda sedang tidak dapat digunakan. Silakan hubungi administrator untuk mendapatkan bantuan.',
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
