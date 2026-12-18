<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void
        {
            $table->unsignedTinyInteger('login_failed_attempts')->default(0)->after('is_active');
            $table->timestamp('login_locked_at')->nullable()->after('login_failed_attempts');
            $table->timestamp('login_unlocked_at')->nullable()->after('login_locked_at');
            $table->unsignedBigInteger('login_unlocked_by')->nullable()->after('login_unlocked_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void
        {
            $table->dropColumn([
                'login_failed_attempts',
                'login_locked_at',
                'login_unlocked_at',
                'login_unlocked_by',
            ]);
        });
    }
};
