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
                'Kami belum dapat memeriksa akun Anda saat ini. Silakan coba lagi beberapa saat. Jika masalah berlanjut, hubungi administrator.'
            );
        }

        if (! $localUser) {
            $this->rejectLogin(
                'Username tersebut belum terdaftar untuk menggunakan SIKEU. Periksa kembali username Anda atau hubungi administrator.'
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
                'Akun Anda ditemukan, tetapi kami sedang mengalami kendala saat memeriksa kata sandi. Silakan coba lagi beberapa saat. Jika masalah berlanjut, hubungi administrator.',
                $localUser
            );
        }

        if (! $sourceUser) {
            $this->rejectLogin(
                'Akun SIKEU ditemukan, tetapi data akun Anda pada sistem kepegawaian tidak ditemukan. Silakan hubungi administrator untuk pemeriksaan lebih lanjut.',
                $localUser
            );
        }

        if (! is_string($sourceUser->password) || $sourceUser->password === '') {
            $this->rejectLogin(
                'Data kata sandi untuk akun Anda belum tersedia atau tidak dapat digunakan. Silakan hubungi administrator.',
                $localUser
            );
        }

        try {
            $passwordIsValid = Hash::check($password, $sourceUser->password);
        } catch (Throwable $exception) {
            report($exception);

            $this->rejectLogin(
                'Kami menemukan data akun Anda, tetapi belum dapat memeriksa kata sandi saat ini. Silakan coba lagi atau hubungi administrator.',
                $localUser
            );
        }

        if (! $passwordIsValid) {
            $this->rejectLogin(
                'Kata sandi yang Anda masukkan salah. Silakan periksa kembali dan coba lagi.',
                $localUser
            );
        }

        if (! $localUser->is_active) {
            $this->rejectLogin(
                'Kata sandi benar, tetapi akun SIKEU Anda sedang dinonaktifkan. Silakan hubungi administrator untuk mengaktifkannya kembali.',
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
