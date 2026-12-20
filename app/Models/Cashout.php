<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cashout extends Model
{
    protected $connection = 'db_200';

    protected $table = 'cashout';

    protected $casts = [
        'tanggal' => 'date',
    ];
}
