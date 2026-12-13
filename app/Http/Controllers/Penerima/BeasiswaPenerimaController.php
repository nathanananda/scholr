<?php

namespace App\Http\Controllers\Penerima;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationCriteriaValue;
use App\Models\ApplicationDocument;
use App\Models\ApplicationStatusLog;
use App\Models\PenerimaProfile;
use App\Models\Scholarships;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BeasiswaPenerimaController extends Controller
{
    public function index(Request $request)
    {
        $scholarships = Scholarships::browse($request->only('q', 'jenjang', 'kategori', 'open', 'sort'))
            ->paginate(12)->withQueryString();

        $userApplications = Application::where('user_id', Auth::id())->pluck('scholarship_id');
        $profile = Auth::user()->penerimaProfile;

        // Label "kamu memenuhi syarat" per beasiswa (docs/penerima.md §4.3)
        $eligibility = $scholarships->getCollection()
            ->mapWithKeys(fn ($s) => [$s->id => $s->eligibilityFailures($profile) === []]);

        return view('penerima.beasiswa.index', compact('scholarships', 'userApplications', 'eligibility'));
    }

    public function show(string $slug)
    {
        $scholarship = Scholarships::with([
            'penyalur.penyalurProfile',
            'criteria.ranges',
            'criteria.proofDocument',
            'documents',
            'faqs' => fn($q) => $q->orderBy('order'),
        ])
            ->where('id', $slug)
            ->where('status', 'Aktif')
            ->firstOrFail();

        $userApplication = Application::where('user_id', Auth::id())
            ->where('scholarship_id', $scholarship->id)
            ->first();

        // Syarat kelayakan (docs/penyalur.md §4.1): pelamar yang tidak memenuhi tidak bisa melamar.
        $eligibilityFailures = $scholarship->eligibilityFailures(Auth::user()->penerimaProfile);
        $missingProfile = PenerimaProfile::missingItems(Auth::user(), Auth::user()->penerimaProfile);

        return view('penerima.beasiswa.show', compact('scholarship', 'userApplication', 'eligibilityFailures', 'missingProfile'));
    }


    /**
     * GET /penerima/beasiswa/{slug}/apply
     * Tampilkan form lamaran.
     */
    public function apply(string $slug)
    {
        $scholarship = Scholarships::with([
            'criteria.ranges',
            'criteria.proofDocument',
            'documents',
        ])
            ->where('id', $slug)
            ->where('status', 'Aktif')
            ->firstOrFail();

        if ($blocked = $this->applyGuard($scholarship)) {
            return $blocked;
        }

        return view('penerima.beasiswa.apply', compact('scholarship'));
    }

    /**
     * POST /penerima/beasiswa/{slug}/apply
     * Simpan lamaran (status: submitted).
     */
    public function store(Request $request, string $slug)
    {
        $scholarship = Scholarships::with(['criteria.ranges', 'criteria.proofDocument', 'documents'])
            ->where('id', $slug)
            ->where('status', 'Aktif')
            ->firstOrFail();

        if ($blocked = $this->applyGuard($scholarship)) {
            return $blocked;
        }

        // Draft: dokumen boleh menyusul lewat halaman Persyaratan, lalu dikirim dari sana (docs/penerima.md §4.4)
        $isDraft = $request->input('action') === 'draft';

        // ---------- Build validation rules ----------
        $rules    = ['confirm' => 'accepted', 'consent' => 'accepted'];
        $messages = [
            'confirm.accepted' => 'Centang dulu pernyataan bahwa data yang kamu isi benar.',
            'consent.accepted' => 'Centang dulu persetujuan berbagi data dengan penyalur beasiswa ini.',
        ];

        foreach ($scholarship->criteria as $criterion) {
            $key = "criteria.{$criterion->id}";
            if ($criterion->input_type === 'number') {
                $rules[$key]    = 'required|numeric|min:0';
                $messages[$key . '.required'] = "Nilai kriteria \"{$criterion->name}\" wajib diisi.";
                $messages[$key . '.numeric']  = "Nilai kriteria \"{$criterion->name}\" harus berupa angka.";
            } else {
                // range: value is a criteria_range id
                $validRangeIds = $criterion->ranges->pluck('id')->toArray();
                $rules[$key]   = 'required|in:' . implode(',', $validRangeIds);
                $messages[$key . '.required'] = "Pilihan untuk kriteria \"{$criterion->name}\" wajib dipilih.";
                $messages[$key . '.in']       = "Pilihan kriteria \"{$criterion->name}\" tidak valid.";
            }
        }

        foreach ($scholarship->documents as $doc) {
            $key     = "documents.{$doc->id}";
            $formats = $doc->formats();
            $maxKb   = $doc->max_size_kb ?? 2048;

            $rules[$key] = ($doc->is_required && ! $isDraft ? 'required|' : 'nullable|').$doc->fileRule();

            $messages[$key . '.required']  = "Dokumen \"{$doc->name}\" wajib diupload.";
            $messages[$key . '.max']       = "Ukuran file \"{$doc->name}\" melebihi batas " . number_format($maxKb / 1024, 1) . " MB.";
            $messages[$key . '.mimetypes'] = "Format file \"{$doc->name}\" tidak didukung. Gunakan: " . strtoupper(implode(', ', $formats)) . ".";
        }

        $request->validate($rules, $messages);

        // ---------- Save inside transaction ----------
        $application = DB::transaction(function () use ($request, $scholarship, $isDraft) {
            // 1. Create application
            $application = Application::create([
                'scholarship_id' => $scholarship->id,
                'user_id'        => Auth::id(),
                'status'         => $isDraft ? 'draft' : 'submitted',
                'submitted_at'   => $isDraft ? null : now(),
                'consented_at'   => now(),
            ]);

            // 2. Save criteria values
            foreach ($scholarship->criteria as $criterion) {

                $rawValue = $request->input("criteria.{$criterion->id}");

                if ($criterion->input_type === 'range') {

                    $range = $criterion->ranges
                        ->firstWhere('id', $rawValue);

                    ApplicationCriteriaValue::create([
                        'application_id'    => $application->id,
                        'criteria_id'       => $criterion->id,
                        'value'             => $range->score,
                        'criteria_range_id' => $range->id,
                    ]);
                } else {

                    ApplicationCriteriaValue::create([
                        'application_id'    => $application->id,
                        'criteria_id'       => $criterion->id,
                        'value'             => $rawValue,
                        'criteria_range_id' => null,
                    ]);
                }
            }

            // 3. Upload & save documents
            foreach ($scholarship->documents as $doc) {
                $file = $request->file("documents.{$doc->id}");
                if (!$file) continue;

                $path = $file->store(
                    "applications/{$application->id}/documents",
                    'local'
                );

                ApplicationDocument::create([
                    'application_id'           => $application->id,
                    'scholarship_document_id'  => $doc->id,
                    'file_path'                => $path,
                    'original_filename'        => $file->getClientOriginalName(),
                    'mime_type'                => $file->getMimeType(),
                    'size_kb'                  => (int) ceil($file->getSize() / 1024),
                    'status'                   => 'uploaded',
                ]);
            }

            // 4. Audit log
            ApplicationStatusLog::create([
                'application_id' => $application->id,
                'status'         => $application->status,
                'changed_by'     => Auth::id(),
                'note'           => $isDraft ? 'Lamaran disimpan sebagai draft.' : 'Lamaran berhasil disubmit oleh penerima.',
            ]);

            return $application;
        });

        if ($isDraft) {
            return redirect()->route('penerima.persyaratan.index')
                ->with('success', 'Draft lamaran tersimpan. Lengkapi dokumennya, lalu kirim sebelum '.$scholarship->end_date->translatedFormat('d F Y').'.');
        }

        $application->sendReceipt();

        return redirect()->route('penerima.lamaran.show', $application->id)
            ->with('success', "Lamaran terkirim. Nomor lamaranmu {$application->number()}.");
    }

    /**
     * Syarat sebelum form lamaran boleh dibuka dan dikirim. Dicek di apply() dan store()
     * supaya form yang sudah terbuka tidak bisa dikirim setelah syaratnya berubah.
     */
    private function applyGuard(Scholarships $scholarship): ?RedirectResponse
    {
        $user = Auth::user();
        $back = redirect()->route('penerima.beasiswa.show', $scholarship->id);

        if (Application::where('user_id', $user->id)->where('scholarship_id', $scholarship->id)->exists()) {
            return $back->with('info', 'Kamu sudah mendaftar beasiswa ini.');
        }

        if ($scholarship->start_date > now() || $scholarship->end_date->endOfDay() < now()) {
            return $back->with('error', 'Pendaftaran beasiswa ini sudah ditutup.');
        }

        // Profil wajib lengkap supaya penyalur tahu siapa pelamarnya (docs/penerima.md §4.2)
        if ($missing = PenerimaProfile::missingItems($user, $user->penerimaProfile)) {
            return redirect()->route('penerima.profile')
                ->with('error', 'Lengkapi profilmu dulu sebelum melamar. Yang belum diisi: '.implode(', ', $missing).'.');
        }

        if ($failures = $scholarship->eligibilityFailures($user->penerimaProfile)) {
            return $back->with('error', 'Kamu belum memenuhi syarat beasiswa ini: '.implode(' ', $failures));
        }

        return null;
    }
}
