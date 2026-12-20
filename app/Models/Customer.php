<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $connection = 'db_200';

    protected $table = 'customer';

    protected $fillable = [
        'nama_customer',
        'created_by',
    ];
}
