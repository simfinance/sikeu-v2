<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Satu baris per jenis error (fingerprint). Baris dibuat dan diperbarui oleh App\Services\ErrorLogger
 * lewat DB::table, sehingga tidak memicu event model. Perubahan lewat model ini (status dan catatan,
 * dari halaman Log Error) tercatat di log_activity.
 *
 * Catatan pruning: hapus massal lewat query (LogError::where(...)->delete()), bukan per model,
 * agar ribuan baris yang dibersihkan tidak membanjiri log_activity.
 */
class LogError extends Model
{
    use Auditable;

    public const STATUS_OPEN = 'open';
    public const STATUS_RESOLVED = 'resolved';

    public $timestamps = false;

    protected $table = 'log_error';

    protected $fillable = ['status', 'resolved_at', 'resolved_by', 'note'];

    protected function casts(): array
    {
        return [
            'payload'       => 'array',
            'occurrences'   => 'integer',
            'first_seen_at' => 'datetime',
            'last_seen_at'  => 'datetime',
            'resolved_at'   => 'datetime',
        ];
    }

    /** Kode error yang dilihat user: 8 karakter pertama fingerprint. */
    protected function code(): Attribute
    {
        return Attribute::get(fn (): string => Str::upper(substr((string) $this->fingerprint, 0, 8)));
    }

    /** User yang terkena error pada kemunculan terakhir. Termasuk user yang sudah dihapus. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by')->withTrashed();
    }

    /** Terbuka, tetapi pernah ditandai selesai: error yang sudah dianggap beres muncul lagi. */
    public function isRecurring(): bool
    {
        return $this->status === self::STATUS_OPEN && $this->resolved_at !== null;
    }
}