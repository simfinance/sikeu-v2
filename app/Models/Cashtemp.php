<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cashtemp extends Model
{
    protected $connection = 'db_200';

    protected $table = 'cashtemp';

    protected $fillable = [
        'token',
        'kode_transaksi',
        'tanggal',
        'jenis_cust',
        'customer',
        'nominal',
        'keterangan',
        'status',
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
            'tanggal' => 'date',
            'deleted_at' => 'datetime',
        ];
    }
}
