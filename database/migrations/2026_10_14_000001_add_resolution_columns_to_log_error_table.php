<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('log_error', function (Blueprint $table) {
            $table->timestamp('resolved_at')->nullable()->after('last_seen_at');
            $table->unsignedBigInteger('resolved_by')->nullable()->after('resolved_at');
            $table->text('note')->nullable()->after('resolved_by');
        });
    }

    public function down(): void
    {
        Schema::table('log_error', function (Blueprint $table) {
            $table->dropColumn(['resolved_at', 'resolved_by', 'note']);
        });
    }
};