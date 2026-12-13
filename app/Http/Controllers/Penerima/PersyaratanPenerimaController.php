<?php

namespace App\Http\Controllers\Penerima;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationStatusLog;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PersyaratanPenerimaController extends Controller
{
    /**
     * GET /penerima/persyaratan
     * Semua lamaran milik user beserta dokumennya.
     */
    public function index()
    {
        $applications = Application::with([
            'scholarship.penyalur.penyalurProfile',
            'scholarship.documents',
            'documents',
        ])
            ->where('user_id', Auth::id())
            ->orderByDesc('created_at')
            ->get();

        return view('penerima.beasiswa-persyaratan', compact('applications'));
    }

    /**
     * PATCH /penerima/lamaran/{application}/dokumen/{doc}/reupload
     * Upload ulang satu dokumen (hanya jika status rejected atau belum diupload).
     */
    public function reupload(Request $request, int $applicationId, int $docId)
    {
        $application = Application::with('scholarship')
            ->where('user_id', Auth::id())
            ->findOrFail($applicationId);

        $scholarshipDoc = $application->scholarship->documents()->findOrFail($docId);

        $existing = ApplicationDocument::where('application_id', $application->id)
            ->where('scholarship_document_id', $scholarshipDoc->id)
            ->first();

        // Draft boleh upload bebas. Setelah dikirim, hanya dokumen yang ditolak dan masih dalam
        // tenggat perbaikan yang boleh diganti (docs/penyalur.md §4.2).
        if ($application->status !== 'draft') {
            if (! in_array($application->status, Application::DISQUALIFIABLE_STATUSES, true)
                || ! $existing?->canBeRevised()) {
                return back()->with('error', $existing?->status === 'rejected'
                    ? 'Tenggat perbaikan dokumen ini sudah lewat, jadi dokumennya tidak bisa diganti lagi.'
                    : 'Dokumen ini tidak sedang diminta untuk diperbaiki.');
            }
        }

        // Validasi file. Format dibaca dari allowed_types (dulu salah dibaca dari allowed_formats).
        $formats        = $scholarshipDoc->formats();
        $maxKb          = $scholarshipDoc->max_size_kb ?? 2048;

        // Error disimpan di bag per dokumen, supaya pesannya muncul di dokumen yang diupload saja
        $request->validateWithBag("reupload_{$scholarshipDoc->id}", [
            'document' => 'required|'.$scholarshipDoc->fileRule(),
        ], [
            'document.required'  => 'File wajib dipilih.',
            'document.max'       => 'Ukuran file melebihi batas ' . number_format($maxKb / 1024, 1) . ' MB.',
            'document.mimetypes' => 'Format file tidak didukung. Gunakan: ' . strtoupper(implode(', ', $formats)) . '.',
        ]);

        // Dicatat sebelum update, karena status dokumen langsung diganti jadi uploaded
        $wasRejected = $existing?->status === 'rejected';

        DB::transaction(function () use ($request, $application, $scholarshipDoc, $existing, $wasRejected) {
            // Hapus file lama jika ada
            if ($existing && $existing->file_path) {
                Storage::disk('local')->delete($existing->file_path);
            }

            $file = $request->file('document');
            $path = $file->store("applications/{$application->id}/documents", 'local');

            $fileData = [
                'file_path'         => $path,
                'original_filename' => $file->getClientOriginalName(),
                'mime_type'         => $file->getMimeType(),
                'size_kb'           => (int) ceil($file->getSize() / 1024),
                'status'            => 'uploaded',
                'rejection_note'    => null,
                'revision_deadline' => null,
            ];

            if ($existing) {
                $existing->update($fileData);
            } else {
                ApplicationDocument::create($fileData + [
                    'application_id'          => $application->id,
                    'scholarship_document_id' => $scholarshipDoc->id,
                ]);
            }

            // Tabel log hanya punya kolom `status` (bukan from_status/to_status)
            ApplicationStatusLog::create([
                'application_id' => $application->id,
                'status'         => $application->status,
                'changed_by'     => Auth::id(),
                'note'           => "Dokumen \"{$scholarshipDoc->name}\" diupload ulang.",
            ]);

            // Kabari penyalur bahwa ada dokumen yang perlu dicek lagi
            if ($wasRejected) {
                Notification::create([
                    'user_id' => $application->scholarship->penyalur_id,
                    'type'    => 'document_revised',
                    'title'   => 'Dokumen sudah diperbaiki',
                    'body'    => Auth::user()->name." mengupload ulang \"{$scholarshipDoc->name}\" untuk {$application->scholarship->name}. Cek lagi dokumennya.",
                    'data'    => [
                        'application_id' => $application->id,
                        'url'            => route('penyalur.pelamar.detail', [$application->scholarship_id, $application->id]),
                    ],
                ]);
            }
        });

        return back()->with('success', "{$scholarshipDoc->name} sudah terkirim. Penyalur bakal mengecek ulang dokumenmu.");
    }

    /**
     * POST /penerima/lamaran/{application}/submit
     * Submit lamaran dari status draft → submitted.
     */
    public function submit(int $applicationId)
    {
        $application = Application::with(['scholarship.documents', 'documents'])
            ->where('user_id', Auth::id())
            ->findOrFail($applicationId);

        abort_unless($application->status === 'draft', 403, 'Lamaran sudah disubmit.');

        // Pastikan semua dokumen wajib sudah terupload
        $requiredDocIds  = $application->scholarship->documents
            ->where('is_required', true)->pluck('id');
        $uploadedDocIds  = $application->documents->pluck('scholarship_document_id');
        $missing         = $requiredDocIds->diff($uploadedDocIds);

        if ($missing->isNotEmpty()) {
            return redirect()->route('penerima.persyaratan.index')
                ->with('error', 'Masih ada dokumen wajib yang belum diupload.');
        }

        if ($application->scholarship->status !== 'Aktif' || $application->scholarship->end_date->endOfDay() < now()) {
            return redirect()->route('penerima.persyaratan.index')
                ->with('error', 'Pendaftaran beasiswa ini sudah ditutup, jadi draft-nya tidak bisa dikirim lagi.');
        }

        DB::transaction(function () use ($application) {
            $application->update([
                'status'       => 'submitted',
                'submitted_at' => now(),
            ]);

            ApplicationStatusLog::create([
                'application_id' => $application->id,
                'status'         => 'submitted',
                'changed_by'     => Auth::id(),
                'note'           => 'Lamaran disubmit oleh penerima.',
            ]);

            // Notifikasi ke penyalur
            Notification::create([
                'user_id' => $application->scholarship->penyalur_id,
                'type'    => 'new_application',
                'title'   => 'Pelamar baru',
                'body'    => Auth::user()->name.' mengirim lamaran untuk '.$application->scholarship->name.'. Cek dokumennya.',
                'data'    => [
                    'application_id' => $application->id,
                    'url'            => route('penyalur.pelamar.detail', [$application->scholarship_id, $application->id]),
                ],
            ]);
        });

        $application->refresh()->load('user', 'scholarship')->sendReceipt();

        return redirect()->route('penerima.persyaratan.index')
            ->with('success', 'Lamaran terkirim. Penyalur bakal mengecek dokumenmu.');
    }
}
