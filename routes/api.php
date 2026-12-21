<?php

use App\Http\Controllers\Api\V1\SaktiDisbursementController;
use Illuminate\Support\Facades\Route;

Route::middleware('api.hmac')->prefix('v1/sakti')->group(function () {
    Route::post('/disbursement-approved', [SaktiDisbursementController::class, 'approved'])
        ->name('api.v1.sakti.disbursement-approved');
});
