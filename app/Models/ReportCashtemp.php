<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportCashtemp extends Model
{
    protected $connection = 'db_200';

    protected $table = 'report_cashtemp';

    protected $fillable = [
        'id_cashtemp',
        'pelapor',
        'keterangan',
        'nominal',
        'created_by',
        'updated_by',
        'tanggal_report',
        'saldo_awal_id',
        'is_deleted',
        'deleted_by',
        'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_report' => 'date',
            'deleted_at' => 'datetime',
        ];
    }
}
