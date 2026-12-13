<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Laporan berkala yang wajib diunggah penerima, mis. KHS per semester (docs/penyalur.md §4.4). */
class MonitoringRequirement extends Model
{
    protected $table = 'monitoring_requirements';

    protected $fillable = ['scholarship_id', 'title', 'description', 'due_date', 'min_gpa'];

    protected $casts = [
        'due_date' => 'date',
        'min_gpa' => 'decimal:2',
    ];

    public function scholarship()
    {
        return $this->belongsTo(Scholarships::class, 'scholarship_id');
    }

    public function reports()
    {
        return $this->hasMany(MonitoringReport::class);
    }
}
