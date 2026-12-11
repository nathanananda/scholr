<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Thread balasan laporan antara pelapor dan admin, plus catatan sistem saat admin bertindak.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained('reports')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_admin')->default(false);
            $table->boolean('is_system')->default(false); // mis. "Admin menangguhkan beasiswa ini"
            $table->text('body');
            $table->string('attachment_path')->nullable(); // disk local (privat)
            $table->string('attachment_name')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_messages');
    }
};
