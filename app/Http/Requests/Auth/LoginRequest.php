<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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

        $username = trim($this->string('username')->toString());
        $source = DB::connection('db200')
            ->table('users')
            ->where('user', $username)
            ->first(['id', 'user', 'email', 'password']);

        $user = $source === null
            ? null
            : User::query()
                ->where('esa_user_id', $source->id)
                ->where('is_active', true)
                ->first();

        $validIdentity = $source !== null
            && trim((string) $source->user) !== ''
            && trim((string) $source->email) !== '';

        $validPassword = $validIdentity
            && is_string($source->password)
            && $source->password !== ''
            && Hash::check($this->string('password')->toString(), $source->password);

        $identityConflict = $source !== null && $user !== null
            ? DB::table('users')
                ->where('id', '!=', $user->getKey())
                ->where(function ($query) use ($source): void
                {
                    $query->where('username', $source->user ?? '')
                        ->orWhere('email', $source->email ?? '');
                })
                ->exists()
            : false;

        if (! $user || ! $validPassword || $identityConflict)
        {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'username' => 'Username atau password ESA salah, atau akun SIKEU tidak aktif/belum terhubung.',
            ]);
        }

        // Simpan hash terbaru dari ESA. Hash tidak pernah dikirim ke browser.
        DB::table('users')->where('id', $user->getKey())->update([
            'username' => $source->user,
            'email' => $source->email,
            'password' => $source->password,
        ]);

        Auth::login($user, $this->boolean('remember'));

        RateLimiter::clear($this->throttleKey());
    }

    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5))
        {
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
            Str::lower($this->string('username')->toString()) . '|' . $this->ip()
        );
    }
}
