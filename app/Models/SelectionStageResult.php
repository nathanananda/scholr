<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SelectionStageResult extends Model
{
    protected $table = 'selection_stage_results';

    protected $fillable = ['selection_stage_id', 'application_id', 'result', 'note'];

    public function stage()
    {
        return $this->belongsTo(SelectionStage::class, 'selection_stage_id');
    }

    public function application()
    {
        return $this->belongsTo(Application::class);
    }
}
