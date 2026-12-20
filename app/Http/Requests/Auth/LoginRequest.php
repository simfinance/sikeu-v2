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
            'username.required' => 'Silakan masukkan username Anda.',
            'password.required' => 'Silakan masukkan kata sandi Anda.',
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
                'Maaf, saat ini kami belum dapat memproses permintaan masuk Anda. Silakan coba beberapa saat lagi.'
            );
        }

        if (! $sourceUser || ! is_string($sourceUser->password) || $sourceUser->password === '') {
            $this->rejectLogin('Username atau kata sandi yang Anda masukkan tidak sesuai. Periksa kembali lalu coba lagi.');
        }

        try {
            $passwordIsValid = Hash::check($password, $sourceUser->password);
        } catch (Throwable $exception) {
            report($exception);

            $this->rejectLogin(
                'Maaf, terjadi kendala saat memeriksa data masuk Anda. Silakan hubungi administrator.'
            );
        }

        if (! $passwordIsValid) {
            $this->rejectLogin('Username atau kata sandi yang Anda masukkan tidak sesuai. Periksa kembali lalu coba lagi.');
        }

        try {
            $localUser = User::query()
                ->where('username', $username)
                ->first();
        } catch (Throwable $exception) {
            report($exception);

            $this->rejectLogin(
                'Maaf, saat ini kami belum dapat memeriksa hak akses akun Anda. Silakan coba beberapa saat lagi.'
            );
        }

        if (! $localUser) {
            $this->rejectLogin(
                'Username dan kata sandi Anda benar, tetapi akun Anda belum mendapatkan akses ke aplikasi. Silakan hubungi administrator.'
            );
        }

        if (! $localUser->is_active) {
            $this->rejectLogin(
                'Akun Anda sedang tidak aktif. Silakan hubungi administrator untuk mendapatkan bantuan.',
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
            'username' => "Terlalu banyak percobaan masuk. Silakan tunggu {$seconds} detik sebelum mencoba kembali.",
        ]);
    }

    private function throttleKey(): string
    {
        return Str::transliterate(
            Str::lower($this->string('username')->toString()).'|'.$this->ip()
        );
    }
}
