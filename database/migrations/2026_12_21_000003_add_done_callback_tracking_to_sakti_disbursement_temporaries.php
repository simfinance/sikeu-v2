<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('db_200')->table('sakti_disbursement_temporaries', function (Blueprint $table)
        {
            $table->timestamp('done_notified_at')->nullable()->after('processed_at');
            $table->text('done_notification_error')->nullable()->after('done_notified_at');
        });
    }

    public function down(): void
    {
        Schema::connection('db_200')->table('sakti_disbursement_temporaries', function (Blueprint $table)
        {
            $table->dropColumn([
                'done_notified_at',
                'done_notification_error',
            ]);
        });
    }
};
