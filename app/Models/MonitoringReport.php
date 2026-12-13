<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonitoringReport extends Model
{
    protected $table = 'monitoring_reports';

    protected $fillable = [
        'monitoring_requirement_id', 'application_id', 'file_path', 'file_name', 'gpa', 'note',
        'submitted_at', 'decision', 'review_note', 'reviewed_at',
    ];

    protected $casts = [
        'gpa' => 'decimal:2',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
    ];

    public const DECISIONS = [
        'lanjut' => 'Lanjut',
        'peringatan' => 'Peringatan',
        'hentikan' => 'Hentikan beasiswa',
    ];

    public function requirement()
    {
        return $this->belongsTo(MonitoringRequirement::class, 'monitoring_requirement_id');
    }

    public function application()
    {
        return $this->belongsTo(Application::class);
    }

    /** Laporan belum memenuhi IPK minimum yang diminta penyalur. */
    public function belowMinGpa(): bool
    {
        $min = $this->requirement?->min_gpa;

        return $min !== null && $this->gpa !== null && (float) $this->gpa < (float) $min;
    }
}
