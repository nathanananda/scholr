<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Checklist verifikasi penyalur (docs/admin.md §2.1): poin yang dicentang admin saat memutuskan.
 * Isi: {"identitas": true, "ktp_pj": true, "kontak": false, "legalitas": true}
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penyalur_profile', function (Blueprint $table) {
            $table->json('verification_checklist')->nullable()->after('verification_note');
        });
    }

    public function down(): void
    {
        Schema::table('penyalur_profile', function (Blueprint $table) {
            $table->dropColumn('verification_checklist');
        });
    }
};
