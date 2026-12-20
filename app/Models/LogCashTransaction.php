<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogCashTransaction extends Model
{
    protected $connection = 'db_200';

    protected $table = 'log_cash_transaksi';

    protected $fillable = [
        'type',
        'id_transaksi',
        'author',
        'activity',
    ];
}
