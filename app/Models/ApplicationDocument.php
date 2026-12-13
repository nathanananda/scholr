<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicationDocument extends Model
{
    protected $table = 'application_document';

    protected $fillable = [
        'application_id',
        'scholarship_document_id',
        'file_path',
        'original_filename',
        'mime_type',
        'size_kb',
        'status',
        'rejection_note',
        'revision_deadline',
        'uploaded_at',
        'reviewed_at',
        'reviewed_by',
    ];

    protected $casts = [
        'uploaded_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'revision_deadline' => 'datetime',
    ];

    /** Pilihan tenggat perbaikan (hari) di modal tolak dokumen. Default 3 hari (docs/penyalur.md §4.2). */
    public const REVISION_DAY_OPTIONS = [1, 2, 3, 5, 7, 14];

    public const DEFAULT_REVISION_DAYS = 3;

    /** Dokumen ditolak yang masih boleh diperbaiki pelamar. */
    public function canBeRevised(): bool
    {
        return $this->status === 'rejected'
            && ($this->revision_deadline === null || $this->revision_deadline->isFuture());
    }

    /*
    |--------------------------------------------------------------------------
    | Relations
    |--------------------------------------------------------------------------
    */

    public function application()
    {
        return $this->belongsTo(Application::class, 'application_id');
    }

    public function template()
    {
        return $this->belongsTo(
            ScholarshipDocument::class,
            'scholarship_document_id'
        );
    }

    public function scholarshipDocument()
    {
        return $this->belongsTo(
            ScholarshipDocument::class,
            'scholarship_document_id'
        );
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors
    |--------------------------------------------------------------------------
    */

    public function getIsApprovedAttribute()
    {
        return $this->status === 'approved';
    }

    public function getIsRejectedAttribute()
    {
        return $this->status === 'rejected';
    }

    public function getIsUploadedAttribute()
    {
        return $this->status === 'uploaded';
    }

    public function accessLogs()
    {
        return $this->hasMany(DocumentAccessLog::class)->latest('accessed_at');
    }
}
