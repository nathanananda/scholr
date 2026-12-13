<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Tahap seleksi lanjutan (wawancara/tes) setelah SPK, opsional per beasiswa (docs/penyalur.md §4.3). */
class SelectionStage extends Model
{
    protected $table = 'selection_stages';

    protected $fillable = ['scholarship_id', 'name', 'scheduled_at', 'location', 'notes'];

    protected $casts = ['scheduled_at' => 'datetime'];

    public function scholarship()
    {
        return $this->belongsTo(Scholarships::class, 'scholarship_id');
    }

    public function results()
    {
        return $this->hasMany(SelectionStageResult::class);
    }
}
