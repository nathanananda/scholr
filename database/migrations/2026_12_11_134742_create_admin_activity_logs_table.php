<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Log aktivitas admin (docs/admin.md §2.6): siapa, kapan, aksi, objek, alasan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);          // mis. verifikasi.setujui, akun.suspend, beasiswa.tangguhkan
            $table->string('subject_type', 30);    // penyalur | akun | beasiswa
            $table->unsignedBigInteger('subject_id');
            $table->string('subject_label');       // nama objek saat tindakan, tetap terbaca walau objeknya berubah/dihapus
            $table->text('reason')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['subject_type', 'subject_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activity_logs');
    }
};
