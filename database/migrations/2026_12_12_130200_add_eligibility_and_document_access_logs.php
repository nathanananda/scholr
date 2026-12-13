<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - Syarat kelayakan beasiswa (docs/penyalur.md §4.1). Jenis syaratnya tetap, jadi disimpan sebagai kolom
 *   di scholarships, bukan tabel generik. Dicek terhadap profil penerima saat melamar.
 * - Provinsi domisili di profil penerima, dipakai syarat domisili.
 * - Log akses dokumen pelamar (§4.7).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scholarships', function (Blueprint $table) {
            $table->decimal('min_gpa', 4, 2)->nullable()->after('education_level');
            $table->unsignedTinyInteger('min_semester')->nullable()->after('min_gpa');
            $table->unsignedTinyInteger('max_semester')->nullable()->after('min_semester');
            $table->unsignedTinyInteger('min_age')->nullable()->after('max_semester');
            $table->unsignedTinyInteger('max_age')->nullable()->after('min_age');
            $table->json('allowed_provinces')->nullable()->after('max_age');
        });

        Schema::table('penerima_profile', function (Blueprint $table) {
            $table->string('province', 50)->nullable()->after('address');
        });

        Schema::create('document_access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_document_id')->constrained('application_document')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('accessed_at');

            $table->index(['application_document_id', 'accessed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_access_logs');

        Schema::table('penerima_profile', function (Blueprint $table) {
            $table->dropColumn('province');
        });

        Schema::table('scholarships', function (Blueprint $table) {
            $table->dropColumn(['min_gpa', 'min_semester', 'max_semester', 'min_age', 'max_age', 'allowed_provinces']);
        });
    }
};
