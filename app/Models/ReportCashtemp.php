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
    ];
}
