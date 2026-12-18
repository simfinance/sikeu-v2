<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class LogActivity extends Model
{
    public const UPDATED_AT = null; // tabel hanya punya created_at

    protected $table = 'log_activity';

    protected $fillable = [
        'user_id',
        'subject_type',
        'subject_id',
        'event',
        'old_values',
        'new_values',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** Data yang diubah. Null jika modelnya sudah dihapus permanen. */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** Pelaku. User yang sudah dihapus tetap ikut dimuat. */
    public function causer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }
}