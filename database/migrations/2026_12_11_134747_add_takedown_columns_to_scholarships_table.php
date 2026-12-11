<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Penangguhan beasiswa oleh admin (docs/admin.md §2.2). Data tidak dihapus, hanya statusnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            $table->enum('status', ['Draft', 'Aktif', 'Seleksi', 'Selesai', 'Ditangguhkan'])->default('Draft')->change();

            // Status sebelum ditangguhkan, dipakai saat dipulihkan.
            $table->string('status_before_takedown', 20)->nullable()->after('status');
            $table->text('takedown_reason')->nullable()->after('status_before_takedown');
            $table->timestamp('taken_down_at')->nullable()->after('takedown_reason');
            $table->foreignId('taken_down_by')->nullable()->after('taken_down_at')->constrained('users')->nullOnDelete();
            // true = ikut ditangguhkan karena akun penyalurnya di-suspend, dipulihkan otomatis saat akun diaktifkan lagi.
            $table->boolean('taken_down_with_account')->default(false)->after('taken_down_by');
        });
    }

    public function down(): void
    {
        // Kembalikan beasiswa yang ditangguhkan ke status sebelumnya agar enum lama tetap valid.
        DB::table('scholarships')
            ->where('status', 'Ditangguhkan')
            ->update(['status' => DB::raw("COALESCE(status_before_takedown, 'Draft')")]);

        Schema::table('scholarships', function (Blueprint $table) {
            $table->dropConstrainedForeignId('taken_down_by');
            $table->dropColumn(['status_before_takedown', 'takedown_reason', 'taken_down_at', 'taken_down_with_account']);
            $table->enum('status', ['Draft', 'Aktif', 'Seleksi', 'Selesai'])->default('Draft')->change();
        });
    }
};
