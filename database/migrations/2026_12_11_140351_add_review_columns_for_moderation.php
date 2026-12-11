<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mode moderasi "sebelum tayang" (docs/admin.md §2.2, keputusan §3.1):
 * review beasiswa sebelum Aktif, dan tanda "wajib review" per penyalur.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            // null = tidak sedang/pernah direview
            $table->enum('review_status', ['menunggu', 'disetujui', 'ditolak'])->nullable()->after('taken_down_with_account');
            $table->text('review_note')->nullable()->after('review_status');
            $table->timestamp('submitted_for_review_at')->nullable()->after('review_note');
            $table->timestamp('reviewed_at')->nullable()->after('submitted_for_review_at');
            $table->foreignId('reviewed_by')->nullable()->after('reviewed_at')->constrained('users')->nullOnDelete();
        });

        Schema::table('penyalur_profile', function (Blueprint $table) {
            $table->boolean('requires_review')->default(false)->after('verification_checklist');
        });
    }

    public function down(): void
    {
        Schema::table('penyalur_profile', function (Blueprint $table) {
            $table->dropColumn('requires_review');
        });

        Schema::table('scholarships', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['review_status', 'review_note', 'submitted_for_review_at', 'reviewed_at']);
        });
    }
};
