<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu jadwal pencairan dana untuk satu penerima (docs/penyalur.md §4.4).
 * Scholr hanya mencatat: penyalur menandai sudah dicairkan + bukti, penerima mengonfirmasi sudah diterima.
 */
class Disbursement extends Model
{
    protected $table = 'disbursements';

    protected $fillable = [
        'application_id', 'period_number', 'amount', 'scheduled_date', 'status',
        'disbursed_at', 'proof_path', 'disbursed_note', 'received_at', 'cancelled_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'scheduled_date' => 'date',
        'disbursed_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    /** Jarak antar pencairan, dari scholarships.benefit_period. */
    private const PERIOD_MONTHS = [
        'monthly' => 1,
        'per_semester' => 6,
        'yearly' => 12,
        'once' => 0,
    ];

    /**
     * Buat jadwal pencairan untuk penerima yang baru mengonfirmasi tawaran.
     * Pencairan pertama dijadwalkan 30 hari dari konfirmasi, berikutnya mengikuti benefit_period.
     */
    public static function scheduleFor(Application $application): void
    {
        $scholarship = $application->scholarship;

        if (! $scholarship->benefit_amount || $application->disbursements()->exists()) {
            return;
        }

        $months = self::PERIOD_MONTHS[$scholarship->benefit_period] ?? 0;
        $periods = $months === 0 ? 1 : max(1, (int) $scholarship->benefit_total_periods);
        $first = now()->addDays(30)->startOfDay();

        for ($i = 0; $i < $periods; $i++) {
            static::create([
                'application_id' => $application->id,
                'period_number' => $i + 1,
                'amount' => $scholarship->benefit_amount,
                'scheduled_date' => $first->copy()->addMonthsNoOverflow($i * $months),
                'status' => 'scheduled',
            ]);
        }
    }

    public function application()
    {
        return $this->belongsTo(Application::class);
    }
}
