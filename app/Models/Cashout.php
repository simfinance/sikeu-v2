<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cashout extends Model
{
    protected $connection = 'db_200';

    protected $table = 'cashout';

    protected $fillable = [
        'kode_transaksi',
        'token',
        'tanggal',
        'customer',
        'nominal',
        'keterangan',
        'deskripsi',
        'status',
        'batch_id',
        'kode_unit',
        'is_deleted',
        'created_by',
        'updated_by',
        'deleted_by',
        'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'deskripsi' => 'array',
            'tanggal' => 'date',
            'deleted_at' => 'datetime',
        ];
    }
}
