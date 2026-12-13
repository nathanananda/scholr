<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fitur penerima (docs/penerima.md §4):
 * - persetujuan data pribadi saat daftar & melamar (§4.9)
 * - hapus akun dengan anonimisasi (§4.1)
 * - tarik lamaran: status `withdrawn` (§4.4)
 * - nilai kriteria ditautkan ke dokumen buktinya (§4.4)
 * - data rekening penerima, nomor rekening terenkripsi (§4.8)
 * - enum application_status_log.status disamakan dengan applications.status. Sebelumnya masih
 *   enum lama, jadi log untuk status baru (offered, waitlisted, ...) gagal disimpan.
 */
return new class extends Migration
{
    private const PREVIOUS_STATUSES = [
        'draft', 'submitted', 'under_review', 'shortlisted', 'offered', 'waitlisted',
        'accepted', 'declined', 'rejected', 'disqualified', 'terminated',
    ];

    private const LOG_OLD_STATUSES = ['draft', 'submitted', 'under_review', 'accepted', 'rejected'];

    private const NEW_STATUSES = [...self::PREVIOUS_STATUSES, 'withdrawn'];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('consented_at')->nullable()->after('email_verified_at');
            $table->timestamp('deleted_at')->nullable()->after('suspended_by');
        });

        // Akun yang sudah ada sebelum verifikasi email diwajibkan dianggap terverifikasi,
        // supaya pelamar lama tidak tiba-tiba terkunci dari tombol lamar. Tidak di-rollback.
        DB::table('users')->whereNull('email_verified_at')->update(['email_verified_at' => now()]);

        Schema::table('applications', function (Blueprint $table) {
            $table->enum('status', self::NEW_STATUSES)->default('draft')->change();
            $table->timestamp('consented_at')->nullable()->after('submitted_at');
        });

        Schema::table('application_status_log', function (Blueprint $table) {
            $table->enum('status', self::NEW_STATUSES)->change();
        });

        Schema::table('scholarship_criteria', function (Blueprint $table) {
            $table->foreignId('proof_document_id')->nullable()->after('input_type')
                ->constrained('scholarship_document')->nullOnDelete();
        });

        Schema::table('penerima_profile', function (Blueprint $table) {
            $table->string('bank_name', 100)->nullable()->after('dependents');
            $table->text('bank_account_number')->nullable()->after('bank_name'); // terenkripsi (cast `encrypted`)
            $table->string('bank_account_holder', 150)->nullable()->after('bank_account_number');
        });
    }

    public function down(): void
    {
        Schema::table('penerima_profile', function (Blueprint $table) {
            $table->dropColumn(['bank_name', 'bank_account_number', 'bank_account_holder']);
        });

        Schema::table('scholarship_criteria', function (Blueprint $table) {
            $table->dropConstrainedForeignId('proof_document_id');
        });

        // Status yang tidak ada di enum lama dipetakan ke status lama terdekat sebelum enum dikecilkan.
        DB::table('applications')->where('status', 'withdrawn')->update(['status' => 'rejected']);
        DB::table('application_status_log')->where('status', 'withdrawn')->update(['status' => 'rejected']);
        DB::table('application_status_log')->whereIn('status', ['offered', 'terminated'])->update(['status' => 'accepted']);
        DB::table('application_status_log')->whereIn('status', ['waitlisted', 'declined', 'disqualified'])->update(['status' => 'rejected']);
        DB::table('application_status_log')->where('status', 'shortlisted')->update(['status' => 'under_review']);

        Schema::table('application_status_log', function (Blueprint $table) {
            $table->enum('status', self::LOG_OLD_STATUSES)->change();
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn('consented_at');
            $table->enum('status', self::PREVIOUS_STATUSES)->default('draft')->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['consented_at', 'deleted_at']);
        });
    }
};
