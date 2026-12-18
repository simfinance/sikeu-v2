<?php

namespace App\\Http\\Requests\\Auth;

use App\\Models\\LogAuth;
use App\\Models\\User;
use Illuminate\\Auth\\Events\\Lockout;
use Illuminate\\Foundation\\Http\\FormRequest;
use Illuminate\\Support\\Facades\\Auth;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Hash;
use Illuminate\\Support\\Facades\\RateLimiter;
use Illuminate\\Support\\Str;
use Illuminate\\Validation\\ValidationException;

class LoginRequest extends FormRequest
{
    private const MAX_FAILED_ATTEMPTS = 3;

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
                ->first();

        if ($user?->login_locked_at !== null)
        {
            throw ValidationException::withMessages([
                'username' => 'Akun diblokir karena 3 kali salah memasukkan password. Hubungi Super Admin untuk membuka blokir.',
            ]);
        }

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

        if (
            $user === null
            || ! $user->is_active
            || ! $validPassword
            || $identityConflict
        )
        {
            $locked = $user !== null && $user->is_active
                ? $this->registerFailedAttempt($user)
                : false;

            RateLimiter::hit($this->throttleKey());
            LogAuth::record('login_failed', $username, $user?->getKey());

            throw ValidationException::withMessages([
                'username' => $locked
                    ? 'Akun diblokir karena 3 kali salah memasukkan password. Hubungi Super Admin untuk membuka blokir.'
                    : 'Username atau password ESA salah, atau akun SIKEU tidak aktif/belum terhubung.',
            ]);
        }

        $authenticatedUser = DB::transaction(function () use ($user, $source): User
        {
            $lockedUser = User::query()
                ->lockForUpdate()
                ->find($user->getKey());

            if (
                $lockedUser === null
                || ! $lockedUser->is_active
                || $lockedUser->login_locked_at !== null
            )
            {
                throw ValidationException::withMessages([
                    'username' => 'Akun tidak aktif atau diblokir. Hubungi Super Admin.',
                ]);
            }

            $lockedUser->forceFill([
                'login_failed_attempts' => 0,
            ])->save();

            // Hash ESA disalin apa adanya, tanpa melewati cast hashed model.
            DB::table('users')->where('id', $lockedUser->getKey())->update([
                'username' => $source->user,
                'email' => $source->email,
                'password' => $source->password,
            ]);

            return $lockedUser;
        });

        Auth::login($authenticatedUser, $this->boolean('remember'));

        RateLimiter::clear($this->throttleKey());
    }

    private function registerFailedAttempt(User $user): bool
    {
        return DB::transaction(function () use ($user): bool
        {
            $lockedUser = User::query()
                ->lockForUpdate()
                ->find($user->getKey());

            if (
                $lockedUser === null
                || ! $lockedUser->is_active
                || $lockedUser->login_locked_at !== null
            )
            {
                return $lockedUser?->login_locked_at !== null;
            }

            $attempts = min(
                self::MAX_FAILED_ATTEMPTS,
                (int) $lockedUser->login_failed_attempts + 1
            );

            $data = [
                'login_failed_attempts' => $attempts,
            ];

            if ($attempts >= self::MAX_FAILED_ATTEMPTS)
            {
                $data['login_locked_at'] = now();
            }

            $lockedUser->forceFill($data)->save();

            return $attempts >= self::MAX_FAILED_ATTEMPTS;
        });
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
