<?php

namespace App\Models\Concerns;

use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * Tempelkan ke model yang perubahannya harus tercatat di log_activity.
 *
 * Catatan: Model::where()->update() dan delete() massal tidak memicu event model,
 * jadi tidak tercatat. Ubah data lewat model, atau catat manual untuk kasus massal.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn (Model $model) => app(ActivityLogger::class)->created($model));
        static::updated(fn (Model $model) => app(ActivityLogger::class)->updated($model));
        static::deleted(fn (Model $model) => app(ActivityLogger::class)->deleted($model));

        // 'restored' hanya terjadi pada model dengan SoftDeletes
        static::registerModelEvent('restored', fn (Model $model) => app(ActivityLogger::class)->restored($model));
    }

    /**
     * Atribut tambahan yang tidak boleh dicatat sama sekali. Override di model jika perlu.
     *
     * @return array<int, string>
     */
    public function auditExcluded(): array
    {
        return [];
    }
}