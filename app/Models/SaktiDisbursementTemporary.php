<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaktiDisbursementTemporary extends Model
{
    protected $connection = 'db_200';

    protected $table = 'sakti_disbursement_temporaries';

    protected $fillable = [
        'client_id',
        'transaction_id',
        'request_id',
        'request_number',
        'request_timestamp',
        'approved_at',
        'amount_total',
        'approved_amount',
        'disbursement_method',
        'disbursement_type',
        'notes',
        'no_pegawai',
        'customer',
        'kode_unit',
        'payload',
        'status',
        'processed_type',
        'processed_id',
        'processed_by',
        'processed_at',
        'done_notified_at',
        'done_notification_error',
    ];

    protected function casts(): array
    {
        return [
            'request_timestamp' => 'datetime',
            'approved_at' => 'datetime',
            'processed_at' => 'datetime',
            'done_notified_at' => 'datetime',
            'payload' => 'array',
        ];
    }
}
