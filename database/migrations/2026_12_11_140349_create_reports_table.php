<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pusat laporan, kritik & saran, dan banding (docs/admin.md §2.4).
 * Kategori dan aturannya ada di App\Models\Report::CATEGORIES.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            // nullOnDelete: laporan tetap ada sebagai bukti walau akun pelapor dihapus.
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            // Thread turunan yang dibuka admin ke pihak lain, mis. konfirmasi ke penyalur untuk laporan "dana belum masuk".
            // Thread terpisah supaya pelapor dan penyalur tidak saling membaca balasan.
            $table->foreignId('parent_id')->nullable()->constrained('reports')->nullOnDelete();
            $table->string('category', 40);
            $table->boolean('is_appeal')->default(false);
            $table->boolean('is_urgent')->default(false);

            // Objek yang dilaporkan: beasiswa | lamaran | penyalur | akun, null untuk kritik & saran.
            $table->string('subject_type', 30)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_label')->nullable(); // nama objek saat dilaporkan

            $table->text('description');
            $table->enum('status', ['baru', 'diproses', 'selesai', 'ditolak'])->default('baru');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_note')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
