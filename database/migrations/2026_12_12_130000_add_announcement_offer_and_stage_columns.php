<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seleksi & penetapan (docs/penyalur.md §4.3):
 * - pengumuman mengikuti announcement_date (hasil disimpan dulu, diumumkan belakangan)
 * - tawaran ke penerima terpilih + daftar cadangan
 * - tahap seleksi lanjutan opsional (wawancara/tes)
 * - status `terminated` untuk penghentian beasiswa penerima (§4.4)
 */
return new class extends Migration
{
    private const OLD_STATUSES = ['draft', 'submitted', 'under_review', 'accepted', 'rejected', 'disqualified'];

    private const NEW_STATUSES = [
        'draft', 'submitted', 'under_review', 'shortlisted', 'offered', 'waitlisted',
        'accepted', 'declined', 'rejected', 'disqualified', 'terminated',
    ];

    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            $table->boolean('has_extra_stage')->default(false)->after('announcement_date');
            $table->unsignedTinyInteger('offer_response_days')->default(7)->after('has_extra_stage');
            $table->timestamp('results_finalized_at')->nullable()->after('closed_at');
            $table->timestamp('announced_at')->nullable()->after('results_finalized_at');
            $table->text('rejection_message')->nullable()->after('announced_at');
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->enum('status', self::NEW_STATUSES)->default('draft')->change();
            $table->unsignedInteger('waitlist_position')->nullable()->after('status');
            $table->timestamp('offer_expires_at')->nullable()->after('waitlist_position');
            $table->timestamp('responded_at')->nullable()->after('offer_expires_at');
            $table->text('terminated_reason')->nullable()->after('disqualified_at');
            $table->timestamp('terminated_at')->nullable()->after('terminated_reason');
        });

        Schema::create('selection_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scholarship_id')->constrained('scholarships')->cascadeOnDelete();
            $table->string('name', 100);
            $table->dateTime('scheduled_at');
            $table->string('location', 255);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('selection_stage_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('selection_stage_id')->constrained('selection_stages')->cascadeOnDelete();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->enum('result', ['lolos', 'tidak_lolos']);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['selection_stage_id', 'application_id']);
        });

        // Beasiswa yang penerimanya sudah ditetapkan sebelum fitur ini ada dianggap sudah diumumkan,
        // supaya hasilnya tidak tiba-tiba tersembunyi dari pelamar.
        DB::table('scholarships')
            ->whereExists(fn ($q) => $q->from('applications')
                ->whereColumn('applications.scholarship_id', 'scholarships.id')
                ->whereIn('applications.status', ['accepted', 'rejected']))
            ->update([
                'results_finalized_at' => DB::raw('updated_at'),
                'announced_at' => DB::raw('updated_at'),
            ]);
    }

    public function down(): void
    {
        // Status baru dipetakan ke status lama terdekat sebelum enum dikecilkan.
        DB::table('applications')->whereIn('status', ['offered', 'terminated'])->update(['status' => 'accepted']);
        DB::table('applications')->whereIn('status', ['waitlisted', 'declined'])->update(['status' => 'rejected']);
        DB::table('applications')->where('status', 'shortlisted')->update(['status' => 'under_review']);

        Schema::dropIfExists('selection_stage_results');
        Schema::dropIfExists('selection_stages');

        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn(['waitlist_position', 'offer_expires_at', 'responded_at', 'terminated_reason', 'terminated_at']);
            $table->enum('status', self::OLD_STATUSES)->default('draft')->change();
        });

        Schema::table('scholarships', function (Blueprint $table) {
            $table->dropColumn(['has_extra_stage', 'offer_response_days', 'results_finalized_at', 'announced_at', 'rejection_message']);
        });
    }
};
