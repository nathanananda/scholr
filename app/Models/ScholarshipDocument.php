<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScholarshipDocument extends Model
{
    protected $table = 'scholarship_document';

    protected $fillable = [
        'scholarship_id',
        'name',
        'description',
        'is_required',
        'allowed_types',
        'max_size_kb',
        'order',
    ];

    protected $casts = [
        'allowed_types' => 'array',
        'is_required' => 'boolean',
    ];

    private const MIME_TYPES = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    /** Format yang diizinkan penyalur, default PDF. */
    public function formats(): array
    {
        return $this->allowed_types ?: ['pdf'];
    }

    /** Aturan validasi upload file untuk dokumen ini (format + ukuran). */
    public function fileRule(): string
    {
        $mimes = collect($this->formats())
            ->map(fn ($f) => self::MIME_TYPES[strtolower($f)] ?? null)
            ->filter()->unique()->implode(',');

        return "file|mimetypes:{$mimes}|max:".($this->max_size_kb ?? 2048);
    }

    public function scholarship()
    {
        return $this->belongsTo(Scholarships::class);
    }

    public function applicationDocuments()
    {
        return $this->hasMany(ApplicationDocument::class, 'scholarship_document_id');
    }
}
