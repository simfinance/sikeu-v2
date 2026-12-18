<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Mengisi created_by dan updated_by dengan user yang sedang login.
 * Syarat: tabel punya kolom created_by dan updated_by.
 */
trait HasUserStamps
{
    public static function bootHasUserStamps(): void
    {
        static::creating(function (Model $model): void {
            $id = Auth::id();

            if ($id !== null) {
                $model->created_by ??= $id;
                $model->updated_by = $id;
            }
        });

        static::updating(function (Model $model): void {
            $id = Auth::id();

            if ($id === null) {
                return;
            }

            // Penyimpanan remember_token (login "Ingat saya" dan logout) bukan perubahan oleh user
            $meaningful = array_diff(array_keys($model->getDirty()), ['remember_token']);

            if ($meaningful !== []) {
                $model->updated_by = $id;
            }
        });
    }
}