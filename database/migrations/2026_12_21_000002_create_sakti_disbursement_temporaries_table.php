<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('db_200')->create('sakti_disbursement_temporaries', function (Blueprint $table) {
            $table->id();
            $table->string('client_id', 64);
            $table->string('transaction_id', 100);
            $table->string('request_id', 100);
            $table->string('request_number', 100);
            $table->dateTime('request_timestamp')->nullable();
            $table->dateTime('approved_at');
            $table->unsignedBigInteger('amount_total');
            $table->unsignedBigInteger('approved_amount');
            $table->string('disbursement_method', 20);
            $table->string('disbursement_type', 100)->nullable();
            $table->text('notes')->nullable();
            $table->string('no_pegawai', 50);
            $table->string('customer', 255);
            $table->string('kode_unit', 150);
            $table->longText('payload');
            $table->string('status', 20)->default('PENDING');
            $table->string('processed_type', 30)->nullable();
            $table->unsignedBigInteger('processed_id')->nullable();
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['client_id', 'transaction_id'],
                'sakti_disbursement_temporaries_client_transaction_unique'
            );

            $table->index(
                ['kode_unit', 'disbursement_method', 'status'],
                'sakti_disbursement_temporaries_queue_index'
            );
        });

        Schema::connection('db_200')->table('sakti_disbursement_receipts', function (Blueprint $table) {
            $table->unsignedBigInteger('cashout_id')->nullable()->change();
            $table->unsignedBigInteger('temporary_id')->nullable()->after('cashout_id');
            $table->index('temporary_id', 'sakti_disbursement_receipts_temporary_id_index');
        });
    }

    public function down(): void
    {
        Schema::connection('db_200')->table('sakti_disbursement_receipts', function (Blueprint $table) {
            $table->dropIndex('sakti_disbursement_receipts_temporary_id_index');
            $table->dropColumn('temporary_id');
            $table->unsignedBigInteger('cashout_id')->nullable(false)->change();
        });

        Schema::connection('db_200')->dropIfExists('sakti_disbursement_temporaries');
    }
};
