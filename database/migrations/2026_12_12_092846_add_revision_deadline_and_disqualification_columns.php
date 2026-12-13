<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Verifikasi dokumen yang tuntas (docs/penyalur.md §4.2, §3.7):
 * - tenggat perbaikan untuk dokumen yang ditolak
 * - status lamaran `disqualified` (gugur administrasi) beserta alasannya
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('application_document', function (Blueprint $table) {
            $table->timestamp('revision_deadline')->nullable()->after('rejection_note');
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->enum('status', ['draft', 'submitted', 'under_review', 'accepted', 'rejected', 'disqualified'])
                ->default('draft')->change();
            $table->text('disqualified_reason')->nullable()->after('rejection_note');
            $table->timestamp('disqualified_at')->nullable()->after('disqualified_reason');
        });

        // Data lama (bug 3.7): menolak dokumen dulu mengubah lamaran jadi under_review, sehingga lamaran
        // dengan dokumen ditolak ikut dihitung SPK. Kembalikan ke submitted supaya menunggu perbaikan.
        DB::table('applications')
            ->where('status', 'under_review')
            ->whereExists(fn ($q) => $q->from('application_document')
                ->whereColumn('application_document.application_id', 'applications.id')
                ->where('application_document.status', 'rejected'))
            ->update(['status' => 'submitted']);

        // Dokumen yang sudah ditolak sebelum fitur ini ada diberi tenggat 7 hari sejak migration dijalankan.
        DB::table('application_document')
            ->where('status', 'rejected')
            ->whereNull('revision_deadline')
            ->update(['revision_deadline' => now()->addDays(7)->endOfDay()]);
    }

    public function down(): void
    {
        DB::table('applications')->where('status', 'disqualified')->update(['status' => 'rejected']);

        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn(['disqualified_reason', 'disqualified_at']);
            $table->enum('status', ['draft', 'submitted', 'under_review', 'accepted', 'rejected'])
                ->default('draft')->change();
        });

        Schema::table('application_document', function (Blueprint $table) {
            $table->dropColumn('revision_deadline');
        });
    }
};
