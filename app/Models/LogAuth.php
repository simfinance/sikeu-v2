<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class LogAuth extends Model
{
    public const UPDATED_AT = null; // tabel hanya punya created_at

    protected $table = 'log_auth';

    protected $fillable = ['user_id', 'username', 'event', 'ip_address', 'user_agent'];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /**
     * Mencatat event autentikasi. Tidak boleh menggagalkan proses login:
     * jika DB error, tulis ke log file Laravel.
     */
    public static function record(string $event, ?string $username = null, int|string|null $userId = null): void
    {
        try {
            static::create([
                'user_id'    => $userId,
                'username'   => $username ? Str::limit($username, 100, '') : null,
                'event'      => $event,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        } catch (Throwable $e) {
            Log::error('Gagal menulis log_auth: '.$e->getMessage());
        }
    }
}