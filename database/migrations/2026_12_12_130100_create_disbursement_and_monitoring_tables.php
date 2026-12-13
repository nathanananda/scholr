<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Setelah penetapan (docs/penyalur.md §4.4): pencatatan penyaluran dana dan monitoring penerima.
 * Scholr hanya mencatat, tidak memproses uang.
 */
return new class extends Migration
{
    public function up(): void
    {
        // DDL MySQL tidak ikut transaksi. Percobaan pertama migration ini sempat gagal di tengah (nama index
        // terlalu panjang), jadi bagian yang sudah terbuat dilewati supaya migration bisa dijalankan ulang.
        // monitoring_reports dibuat ulang karena tertinggal tanpa index unik, dan isinya pasti masih kosong.
        Schema::dropIfExists('monitoring_reports');

        // Berapa kali dana dicairkan (mis. 12 untuk bulanan selama setahun). Jadwal pencairan dibuat dari sini.
        if (! Schema::hasColumn('scholarships', 'benefit_total_periods')) {
            Schema::table('scholarships', function (Blueprint $table) {
                $table->unsignedSmallInteger('benefit_total_periods')->default(1)->after('benefit_period');
            });
        }

        if (! Schema::hasTable('disbursements')) {
            Schema::create('disbursements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
                $table->unsignedSmallInteger('period_number');
                $table->decimal('amount', 15, 2);
                $table->date('scheduled_date');
                $table->enum('status', ['scheduled', 'disbursed', 'received', 'cancelled'])->default('scheduled');
                $table->timestamp('disbursed_at')->nullable();
                $table->string('proof_path')->nullable();
                $table->text('disbursed_note')->nullable();
                $table->timestamp('received_at')->nullable();
                $table->text('cancelled_reason')->nullable();
                $table->timestamps();

                $table->unique(['application_id', 'period_number']);
            });
        }

        if (! Schema::hasTable('monitoring_requirements')) {
            Schema::create('monitoring_requirements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('scholarship_id')->constrained('scholarships')->cascadeOnDelete();
                $table->string('title', 150);
                $table->text('description')->nullable();
                $table->date('due_date');
                $table->decimal('min_gpa', 4, 2)->nullable();
                $table->timestamps();
            });
        }

        Schema::create('monitoring_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitoring_requirement_id')->constrained('monitoring_requirements')->cascadeOnDelete();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('file_name');
            $table->decimal('gpa', 4, 2)->nullable();
            $table->text('note')->nullable();
            $table->timestamp('submitted_at');
            $table->enum('decision', ['lanjut', 'peringatan', 'hentikan'])->nullable();
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            // Nama eksplisit: nama otomatis melebihi batas 64 karakter MySQL
            $table->unique(['monitoring_requirement_id', 'application_id'], 'monitoring_reports_requirement_application_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitoring_reports');
        Schema::dropIfExists('monitoring_requirements');
        Schema::dropIfExists('disbursements');

        Schema::table('scholarships', function (Blueprint $table) {
            $table->dropColumn('benefit_total_periods');
        });
    }
};
