<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Catatan siapa membuka dokumen pelamar dan kapan (docs/penyalur.md §4.7). */
class DocumentAccessLog extends Model
{
    protected $table = 'document_access_logs';

    public $timestamps = false;

    protected $fillable = ['application_document_id', 'user_id', 'ip_address', 'accessed_at'];

    protected $casts = ['accessed_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
