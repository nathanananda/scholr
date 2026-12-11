<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportMessage extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'report_messages';

    protected $guarded = [];

    protected $casts = [
        'is_admin' => 'boolean',
        'is_system' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function report()
    {
        return $this->belongsTo(Report::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
