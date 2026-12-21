<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('db_200')->create('sakti_disbursement_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('client_id', 64);
            $table->string('transaction_id', 100);
            $table->unsignedBigInteger('cashout_id');
            $table->longText('payload');
            $table->timestamps();

            $table->unique(
                ['client_id', 'transaction_id'],
                'sakti_disbursement_receipts_client_transaction_unique'
            );

            $table->index('cashout_id');
        });
    }

    public function down(): void
    {
        Schema::connection('db_200')->dropIfExists('sakti_disbursement_receipts');
    }
};
