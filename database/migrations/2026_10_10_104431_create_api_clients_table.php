
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_clients', function (Blueprint $table) {
            $table->id();

            // Identitas client
            $table->string('name', 100);
            $table->string('client_id', 64)->unique();
            $table->text('client_key_encrypted');

            // Administrator penerima kredensial
            $table->string('admin_email', 254);

            // Status client: aktif secara default
            $table->boolean('is_active')->default(true);

            // Status pengiriman email
            $table->string('email_status', 20)->default('pending');
            $table->timestamp('email_sent_at')->nullable();
            $table->text('email_error')->nullable();

            // Informasi penggunaan API
            $table->timestamp('last_used_at')->nullable();

            // Audit pembuat client
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            // Index untuk kebutuhan filter dan monitoring
            $table->index(['is_active', 'created_at']);
            $table->index('email_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_clients');
    }
};
