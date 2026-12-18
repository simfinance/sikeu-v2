<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('menus')->nullOnDelete();
            $table->string('name');
            $table->string('route_name')->nullable(); // wajib berakhiran '.index' untuk menu halaman; kosong = menu induk (grup)
            $table->string('uri')->nullable();        // contoh: pengaturan/user
            $table->string('controller')->nullable(); // contoh: App\Http\Controllers\Pengaturan\UserController
            $table->string('icon')->nullable();       // nama Heroicons outline, contoh: cog-6-tooth
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_system')->default(false); // menu sistem: tidak boleh dihapus/dinonaktifkan
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};