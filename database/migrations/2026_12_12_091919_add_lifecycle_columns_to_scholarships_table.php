<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Siklus hidup beasiswa (docs/penyalur.md §4.1): terbitkan lewat checklist, tutup pendaftaran
 * (otomatis atau manual), dan arsip sebagai ganti hapus. Pola arsip sama dengan penangguhan admin:
 * nilai status sendiri + status sebelumnya untuk dipulihkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            $table->enum('status', ['Draft', 'Aktif', 'Seleksi', 'Selesai', 'Ditangguhkan', 'Diarsipkan'])->default('Draft')->change();
            $table->timestamp('published_at')->nullable()->after('status');
            $table->timestamp('closed_at')->nullable()->after('published_at');
            $table->timestamp('archived_at')->nullable()->after('closed_at');
            // Status sebelum diarsipkan, dipakai saat dikembalikan dari arsip.
            $table->string('status_before_archive', 20)->nullable()->after('archived_at');
        });

        // Beasiswa yang sudah pernah tayang dianggap terbit sejak dibuat.
        DB::table('scholarships')
            ->whereIn('status', ['Aktif', 'Seleksi', 'Selesai'])
            ->update(['published_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        // Kembalikan beasiswa yang diarsipkan ke status sebelumnya agar enum lama tetap valid.
        DB::table('scholarships')
            ->where('status', 'Diarsipkan')
            ->update(['status' => DB::raw("COALESCE(status_before_archive, 'Selesai')")]);

        Schema::table('scholarships', function (Blueprint $table) {
            $table->dropColumn(['published_at', 'closed_at', 'archived_at', 'status_before_archive']);
            $table->enum('status', ['Draft', 'Aktif', 'Seleksi', 'Selesai', 'Ditangguhkan'])->default('Draft')->change();
        });
    }
};
