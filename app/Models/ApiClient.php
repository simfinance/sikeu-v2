<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class ApiClient extends Model
{
    protected $fillable = [
        'name',
        'client_id',
        'admin_email',
        'is_active',
        'email_status',
        'email_sent_at',
        'email_error',
        'last_used_at',
        'created_by',
    ];

    protected $hidden = [
        'client_key_encrypted',
        'email_error',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'email_sent_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    /**
     * Mengenkripsi client key sebelum disimpan.
     */
    public function setClientKey(string $key): void
    {
        $this->client_key_encrypted =
            Crypt::encryptString($key);
    }

    /**
     * Mendapatkan client key asli untuk proses HMAC.
     */
    public function getClientKey(): string
    {
        return Crypt::decryptString(
            $this->client_key_encrypted
        );
    }

    /**
     * Memeriksa apakah client diizinkan digunakan.
     */
    public function isUsable(): bool
    {
        return $this->is_active;
    }

    /**
     * User yang membuat client.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }
}
