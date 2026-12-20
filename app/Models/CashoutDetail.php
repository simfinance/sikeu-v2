<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashoutDetail extends Model
{
    protected $connection = 'db_200';

    protected $table = 'cashout_detail';

    protected $fillable = [
        'cashout_id',
        'unit_kerja',
        'no_bukti',
        'akun',
        'deskripsi',
        'nominal',
        'is_deleted',
    ];
}
