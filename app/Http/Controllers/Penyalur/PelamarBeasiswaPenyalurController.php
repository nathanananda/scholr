<?php

namespace App\Http\Controllers\Penyalur;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationStatusLog;
use App\Models\DocumentAccessLog;
use App\Models\Notification;
use App\Models\SawResult;
use App\Models\Scholarships;
use App\Models\SmartResult;
use App\Support\UserNotice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

class PelamarBeasiswaPenyalurController extends Controller
{
    private const DECIDED_MESSAGE = 'Lamaran ini sudah punya keputusan akhir, jadi dokumennya tidak bisa diubah lagi.';

    public function index()
    {
        $scholarships = Scholarships::where('penyalur_id', Auth::id())
            ->withCount('applications')
            ->whereIn('status', ['Aktif', 'Seleksi', 'Selesai'])
            ->orderByDesc('created_at')
            ->get();

        return view('penyalur.pelamar.index', compact('scholarships'));
    }

    /**
     * Daftar pelamar untuk beasiswa tertentu.
     */
    public function show($scholarshipId)
    {
        $scholarship = Scholarships::where('penyalur_id', Auth::id())
            ->with([
                'criteria.ranges',
                'documents'
            ])
            ->findOrFail($scholarshipId);

        // Gugurkan dulu lamaran yang tenggat perbaikannya lewat, supaya daftar & tombol SPK
        // langsung akurat walaupun scheduler belum berjalan.
        Application::disqualifyExpiredRevisions($scholarship->id);

        $applications = Application::where('scholarship_id', $scholarshipId)
            ->with([
                'user.penerimaProfile',
                'documents.template',
                'criteriaValues.criteria',
            ])
            ->latest()
            ->get();

        // Total dokumen wajib untuk beasiswa ini
        $totalRequiredDocuments = $scholarship->documents
            ->where('is_required', true)
            ->count();

        // Hitung statistik dokumen tiap pelamar
        $applications->each(function ($application) use ($totalRequiredDocuments) {

            $approvedCount = $application->documents
                ->where('status', 'approved')
                ->count();

            $rejectedCount = $application->documents
                ->where('status', 'rejected')
                ->count();

            $uploadedCount = $application->documents
                ->where('status', 'uploaded')
                ->count();

            $application->doc_total_required = $totalRequiredDocuments;
            $application->doc_approved = $approvedCount;
            $application->doc_rejected = $rejectedCount;
            $application->doc_uploaded = $uploadedCount;

            // Persentase progress verifikasi dokumen
            $application->doc_progress = $totalRequiredDocuments > 0
                ? round(($approvedCount / $totalRequiredDocuments) * 100)
                : 0;

            // Semua dokumen wajib sudah approved?
            $application->all_documents_approved =
                $approvedCount >= $totalRequiredDocuments &&
                $totalRequiredDocuments > 0;

            // Tenggat perbaikan terdekat dari dokumen yang ditolak (null kalau tidak ada)
            $application->next_revision_deadline = $application->documents
                ->where('status', 'rejected')
                ->pluck('revision_deadline')
                ->filter()
                ->min();
        });

        // Lamaran submitted dibagi dua: yang perlu dicek penyalur, dan yang menunggu perbaikan pelamar
        $submitted = $applications->where('status', 'submitted');
        $waitingRevision = $submitted->filter(fn ($a) => $a->doc_rejected > 0);
        $waitingCheck = $submitted->count() - $waitingRevision->count();
        $latestRevisionDeadline = $waitingRevision->pluck('next_revision_deadline')->filter()->max();

        return view(
            'penyalur.pelamar.show',
            compact(
                'scholarship',
                'applications',
                'waitingRevision',
                'waitingCheck',
                'latestRevisionDeadline'
            )
        );
    }
    /**
     * Detail pelamar: dokumen + nilai kriteria.
     */
    public function detail($scholarshipId, $applicationId)
    {
        $scholarship = Scholarships::where('penyalur_id', Auth::id())
            ->with([
                'criteria.ranges',
                'criteria.proofDocument',
                'documents'
            ])
            ->findOrFail($scholarshipId);

        $application = Application::where('scholarship_id', $scholarshipId)
            ->with([
                'user.penerimaProfile',
                'documents.template',
                'criteriaValues.criteria',
                'documents.accessLogs.user',
                'statusLogs',
                'stageResults.stage',
            ])
            ->findOrFail($applicationId);

        // Data pratinjau per dokumen (docs/penyalur.md §4.2): URL bertanda tangan + jenis tampilan
        foreach ($application->documents as $doc) {
            $ext = strtolower(pathinfo($doc->original_filename ?: $doc->file_path, PATHINFO_EXTENSION));
            $doc->preview_type = match (true) {
                $ext === 'pdf' => 'pdf',
                in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) => 'image',
                default => 'other',
            };
            $doc->file_url = $doc->file_path
                ? URL::temporarySignedRoute('penyalur.pelamar.document.file', now()->addMinutes(30), $doc->id)
                : null;
        }

        return view(
            'penyalur.pelamar.detail',
            compact('scholarship', 'application')
        );
    }

    /**
     * Buka file dokumen pelamar dari disk privat. Route-nya bertanda tangan dan kedaluwarsa,
     * dan tetap hanya bisa dibuka penyalur pemilik beasiswa (docs/penyalur.md §3.3).
     */
    public function viewDocument($documentId)
    {
        $document = ApplicationDocument::whereHas('application.scholarship', function ($q) {
            $q->where('penyalur_id', Auth::id());
        })->findOrFail($documentId);

        abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path), 404);

        // Log akses dokumen (docs/penyalur.md §4.7)
        DocumentAccessLog::create([
            'application_document_id' => $document->id,
            'user_id' => Auth::id(),
            'ip_address' => request()->ip(),
            'accessed_at' => now(),
        ]);

        return Storage::disk('local')->response($document->file_path, $document->original_filename);
    }

    /**
     * Approve dokumen pelamar.
     */
    public function approveDocument(Request $request, $documentId)
    {
        // Load semua relasi yang dibutuhkan sekaligus
        $document = ApplicationDocument::with([
            'template',
            'application.scholarship.documentTemplates',
            'application.documents.template',
        ])->whereHas('application.scholarship', function ($q) {
            $q->where('penyalur_id', Auth::id());
        })->findOrFail($documentId);

        if ($document->application->scholarship->isSuspended()) {
            return back()->with('error', Scholarships::SUSPENDED_MESSAGE);
        }

        if (! in_array($document->application->status, Application::DISQUALIFIABLE_STATUSES, true)) {
            return back()->with('error', self::DECIDED_MESSAGE);
        }

        $document->update([
            'status'            => 'approved',
            'rejection_note'    => null,
            'revision_deadline' => null,
            'reviewed_at'       => now(),
            'reviewed_by'       => Auth::id(),
        ]);

        // Cek apakah semua dokumen wajib sudah approved
        $application      = $document->application;
        $application = $document->application->fresh(['scholarship.documentTemplates', 'documents.template']);

        $totalRequired = $application->scholarship->documentTemplates
            ->where('is_required', 1)->count();

        $totalApproved = $application->documents
            ->filter(fn($d) => $d->template?->is_required == 1 && $d->status === 'approved')
            ->count();

        if ($totalRequired > 0 && $totalApproved >= $totalRequired) {
            $application->update(['status' => 'under_review']);
        }
        // Notifikasi ke penerima
        Notification::create([
            'user_id' => $application->user_id,
            'type'    => 'document_approved',
            'title'   => 'Dokumen Diverifikasi',
            'body' => 'Dokumen ' . $document->template->name . ' telah diverifikasi.',
            'data'    => ['application_id' => $document->application_id],
        ]);

        return back()->with('success', "{$document->template->name} ditandai valid.");
    }
    /**
     * Reject dokumen pelamar.
     */
    public function rejectDocument(Request $request, $documentId)
    {
        $request->validate([
            'note'          => 'required|string|max:500',
            'revision_days' => ['required', 'integer', Rule::in(ApplicationDocument::REVISION_DAY_OPTIONS)],
        ], [
            'note.required'    => 'Tulis apa yang perlu diperbaiki. Pelamar bakal membaca catatan ini.',
            'note.max'         => 'Catatan maksimal 500 karakter.',
            'revision_days.*'  => 'Pilih tenggat perbaikan dari daftar.',
        ]);

        $document = ApplicationDocument::with(['template', 'application.scholarship', 'application.user'])
            ->whereHas('application.scholarship', function ($q) {
                $q->where('penyalur_id', Auth::id());
            })->findOrFail($documentId);

        if ($document->application->scholarship->isSuspended()) {
            return back()->with('error', Scholarships::SUSPENDED_MESSAGE);
        }

        if (! in_array($document->application->status, Application::DISQUALIFIABLE_STATUSES, true)) {
            return back()->with('error', self::DECIDED_MESSAGE);
        }

        $deadline = now()->addDays((int) $request->revision_days)->endOfDay();

        DB::transaction(function () use ($document, $request, $deadline) {
            // Catatan disimpan ke rejection_note: kolom yang dibaca halaman penerima.
            // Dulu ditulis ke review_note yang tidak ada di $fillable, jadi catatannya hilang.
            $document->update([
                'status'            => 'rejected',
                'rejection_note'    => $request->note,
                'revision_deadline' => $deadline,
                'reviewed_at'       => now(),
                'reviewed_by'       => Auth::id(),
            ]);

            // Lamaran dengan dokumen ditolak belum siap dihitung SPK (docs/penyalur.md §3.7):
            // kembali ke submitted sampai pelamar memperbaiki atau tenggatnya lewat.
            if ($document->application->status === 'under_review') {
                $document->application->update(['status' => 'submitted']);
            }

            UserNotice::send(
                $document->application->user,
                'document_rejected',
                "{$document->template->name} perlu diperbaiki",
                "Upload ulang paling lambat {$deadline->translatedFormat('d M Y, H:i')}. Kalau lewat, lamaranmu untuk \"{$document->application->scholarship->name}\" gugur administrasi.",
                reason: $request->note,
                actionUrl: route('penerima.lamaran.show', $document->application_id),
                actionLabel: 'Upload ulang dokumen',
                data: ['application_id' => $document->application_id],
                reasonLabel: 'Catatan dari penyalur',
            );
        });

        return back()->with('success', "{$document->template->name} ditandai perlu diperbaiki. Pelamar punya waktu sampai {$deadline->translatedFormat('d M Y')}.");
    }

    /**
     * Gugurkan lamaran secara manual, mis. dokumen terbukti palsu (docs/penyalur.md §4.2).
     */
    public function disqualify(Request $request, $applicationId)
    {
        $request->validate(['reason' => 'required|string|max:1000'], [
            'reason.required' => 'Tulis alasannya. Pelamar bakal membaca alasan ini.',
            'reason.max'      => 'Alasan maksimal 1.000 karakter.',
        ]);

        $application = Application::with('scholarship')
            ->whereHas('scholarship', fn ($q) => $q->where('penyalur_id', Auth::id()))
            ->findOrFail($applicationId);

        if ($application->scholarship->isSuspended()) {
            return back()->with('error', Scholarships::SUSPENDED_MESSAGE);
        }

        if (! in_array($application->status, Application::DISQUALIFIABLE_STATUSES, true)) {
            return back()->with('error', self::DECIDED_MESSAGE);
        }

        $hadRanking = $application->saw_rank !== null;

        DB::transaction(fn () => $application->disqualify($request->reason));

        return back()->with('success', $hadRanking
            ? 'Lamaran digugurkan dan dikeluarkan dari ranking. Jalankan ulang SPK supaya peringkat pelamar lain ikut diperbarui.'
            : 'Lamaran digugurkan. Pelamar sudah diberi tahu alasannya.');
    }

    /**
     * Jalankan perhitungan SAW untuk semua pelamar beasiswa ini.
     * Business rule: semua lamaran harus berstatus under_review.
     */
    public function runSaw($scholarshipId)
    {
        $scholarship = Scholarships::where('penyalur_id', Auth::id())
            ->with('criteria')
            ->findOrFail($scholarshipId);

        if ($scholarship->isSuspended()) {
            return back()->with('error', Scholarships::SUSPENDED_MESSAGE);
        }

        $applications = Application::where('scholarship_id', $scholarshipId)
            ->where('status', 'under_review')
            ->with('criteriaValues')
            ->get();

        if ($applications->isEmpty()) {
            return back()->with('error', 'Tidak ada pelamar berstatus under_review untuk dihitung.');
        }

        // Pastikan semua lamaran sudah under_review (tidak ada yg masih submitted)
        $stillSubmitted = Application::where('scholarship_id', $scholarshipId)
            ->where('status', 'submitted')
            ->exists();

        if ($stillSubmitted) {
            return back()->with('error', 'Masih ada lamaran berstatus submitted. Selesaikan verifikasi dokumen terlebih dahulu.');
        }

        $criteria = $scholarship->criteria;

        // --- Kumpulkan semua nilai mentah per kriteria ---
        // $matrix[application_id][criteria_id] = raw_value
        $matrix = [];
        foreach ($applications as $app) {
            foreach ($app->criteriaValues as $cv) {
                $matrix[$app->id][$cv->criteria_id] = $cv->value;
            }
        }

        // --- Cari max/min per kriteria ---
        $maxVal = [];
        $minVal = [];
        foreach ($criteria as $c) {
            $vals = array_column(array_map(fn($row) => ['v' => $row[$c->id] ?? 0], $matrix), 'v');
            $maxVal[$c->id] = max($vals);
            $minVal[$c->id] = min($vals);
        }

        // --- Hitung normalisasi dan skor ---
        $scores = [];
        DB::transaction(function () use ($applications, $criteria, $matrix, $maxVal, $minVal, $scholarshipId, &$scores) {
            // Hapus hasil SAW lama
            SawResult::whereIn('application_id', $applications->pluck('id'))->delete();

            foreach ($applications as $app) {
                $totalScore = 0;

                foreach ($criteria as $c) {
                    $raw = $matrix[$app->id][$c->id] ?? 0;

                    // Normalisasi
                    if ($c->type === 'Benefit') {
                        $normalized = $maxVal[$c->id] > 0 ? $raw / $maxVal[$c->id] : 0;
                    } else {
                        // cost
                        $normalized = $raw > 0 ? $minVal[$c->id] / $raw : 0;
                    }

                    $weight        = $c->weight / 100; // bobot dalam persen → desimal
                    $weightedScore = $weight * $normalized;
                    $totalScore   += $weightedScore;

                    SawResult::create([
                        'application_id'   => $app->id,
                        'criteria_id'      => $c->id,
                        'raw_value'        => $raw,
                        'normalized_value' => round($normalized, 6),
                        'weight'           => $weight,
                        'weighted_value'   => round($weightedScore, 6), // ← fix: weighted_value
                    ]);
                }

                $scores[$app->id] = round($totalScore, 6);
            }

            // Ranking: urutkan berdasarkan skor tertinggi
            arsort($scores);
            $rank = 1;
            foreach ($scores as $appId => $score) {
                Application::where('id', $appId)->update([
                    'saw_score' => $score,
                    'saw_rank'  => $rank,
                ]);
                $rank++;
            }
        });

        // Notifikasi semua pelamar
        foreach ($applications as $app) {
            Notification::create([
                'user_id' => $app->user_id,
                'type'    => 'saw_calculated',
                'title'   => 'Hasil Seleksi Awal Tersedia',
                'body' => 'Hasil seleksi awal tersedia. Cek rankingmu.',
                'data'    => json_encode(['scholarship_id' => $scholarshipId]),
            ]);
        }

        return redirect()->route('penyalur.pelamar.ranking', $scholarshipId)
            ->with('success', 'Perhitungan SAW berhasil dijalankan.');
    }

    /**
     * Jalankan perhitungan SAW + SMART sekaligus.
     *
     * Fungsi ini adalah "otak" dari sistem seleksi beasiswa. Dia ambil semua
     * pelamar yang sudah lolos verifikasi dokumen (status: under_review),
     * lalu hitung skor masing-masing pakai dua metode sekaligus: SAW dan SMART.
     * Hasilnya disimpan ke database dan pelamar dapat notifikasi otomatis.
     *
     * Flow besarnya:
     *   1. Ambil data beasiswa + kriterianya
     *   2. Validasi: semua dokumen harus sudah diverifikasi
     *   3. Bangun matrix nilai mentah [pelamar][kriteria]
     *   4. Hitung MAX & MIN tiap kriteria (dipakai kedua metode)
     *   5. Hitung skor SAW  → normalisasi rasio → kalikan bobot → jumlahkan
     *   6. Hitung skor SMART → normalisasi min-max → kalikan bobot → jumlahkan
     *   7. Ranking kedua metode, simpan ke tabel applications
     *   8. Kirim notifikasi ke semua pelamar
     *
     * @param  int  $scholarshipId  ID beasiswa yang mau dihitung
     * @return \Illuminate\Http\RedirectResponse
     */
    public function runSpk($scholarshipId)
    {
        // Ambil beasiswa milik penyalur yang sedang login, sekalian load kriterianya.
        // Kalau bukan punya dia, otomatis 404 — biar aman.
        $scholarship = Scholarships::where('penyalur_id', Auth::id())
            ->with('criteria')
            ->findOrFail($scholarshipId);

        if ($scholarship->isSuspended()) {
            return back()->with('error', Scholarships::SUSPENDED_MESSAGE);
        }

        if ($scholarship->isFinalized() || $scholarship->applications()->where('status', 'shortlisted')->exists()) {
            return back()->with('error', 'Shortlist atau penerima sudah ditetapkan, jadi SPK tidak bisa dijalankan ulang.');
        }

        // Cek dulu: masih ada nggak pelamar yang statusnya 'submitted' (belum diverifikasi)?
        // Kalau masih ada, perhitungan ditolak, karena tidak adil kalau ada yang belum dicek dokumennya.
        // Lamaran yang tenggat perbaikannya lewat digugurkan dulu (docs/penyalur.md §4.2),
        // jadi SPK tidak tertahan selamanya oleh pelamar yang tidak memperbaiki dokumen.
        Application::disqualifyExpiredRevisions((int) $scholarshipId);

        $stillSubmitted = Application::where('scholarship_id', $scholarshipId)
            ->where('status', 'submitted')
            ->withCount(['documents as rejected_docs_count' => fn ($q) => $q->where('status', 'rejected')])
            ->get();

        if ($stillSubmitted->isNotEmpty()) {
            $waitingRevision = $stillSubmitted->where('rejected_docs_count', '>', 0)->count();
            $waitingCheck = $stillSubmitted->count() - $waitingRevision;

            $parts = array_filter([
                $waitingCheck > 0 ? "{$waitingCheck} lamaran masih perlu kamu cek dokumennya" : null,
                $waitingRevision > 0 ? "{$waitingRevision} lamaran menunggu perbaikan dokumen dari pelamar" : null,
            ]);

            return back()->with('error', 'SPK belum bisa dijalankan: '.implode(', dan ', $parts).'.');
        }

        // Ambil semua pelamar yang siap dihitung (status: under_review),
        // sekalian load nilai kriteria masing-masing.
        $applications = Application::where('scholarship_id', $scholarshipId)
            ->where('status', 'under_review')
            ->with('criteriaValues')
            ->get();

        // Kalau kosong, ya nggak ada yang bisa dihitung — balik dengan pesan error.
        if ($applications->isEmpty()) {
            return back()->with('error', 'Tidak ada pelamar berstatus under_review untuk dihitung.');
        }

        // SAW & SMART butuh minimal 2 alternatif untuk dibandingkan.
        // Kalau cuma 1 orang, normalisasi tidak bermakna (MAX = MIN = nilai itu sendiri).
        if ($applications->count() < 2) {
            return back()->with('error', 'Minimal 2 pelamar diperlukan untuk menjalankan perhitungan SPK. Saat ini baru ada ' . $applications->count() . ' pelamar yang berstatus under_review.');
        }

        $criteria = $scholarship->criteria;

        // --- Bangun matrix nilai mentah: [app_id][criteria_id] = raw_value ---
        // Ini struktur data utama yang jadi acuan semua perhitungan di bawah.
        // Bentuknya array 2 dimensi: baris = pelamar, kolom = kriteria.
        $matrix = [];
        foreach ($applications as $app) {
            foreach ($app->criteriaValues as $cv) {
                $matrix[$app->id][$cv->criteria_id] = (float) $cv->value;
            }
        }

        // --- Hitung MAX dan MIN per kriteria ---
        // Kedua nilai ini dipakai oleh SAW maupun SMART, jadi dihitung sekali di sini
        // supaya nggak perlu hitung ulang di dalam loop pelamar nanti.
        $maxVal = [];
        $minVal = [];
        foreach ($criteria as $c) {
            $vals = [];
            foreach ($applications as $app) {
                $vals[] = $matrix[$app->id][$c->id] ?? 0;
            }
            $maxVal[$c->id] = max($vals);
            $minVal[$c->id] = min($vals);
        }

        // Penampung skor akhir — diisi di dalam transaksi, dipakai di luar untuk ranking.
        $sawScores   = [];
        $smartScores = [];

        // Semua operasi tulis ke database dibungkus dalam satu transaksi.
        // Kalau ada yang gagal di tengah jalan, semua otomatis di-rollback — data tetap bersih.
        DB::transaction(function () use (
            $applications,
            $criteria,
            $matrix,
            $maxVal,
            $minVal,
            $scholarshipId,
            &$sawScores,   // pass by reference supaya nilai bisa dibawa keluar transaksi
            &$smartScores
        ) {
            $appIds = $applications->pluck('id');

            // Hapus hasil perhitungan lama kalau ada.
            // Ini penting supaya nggak dobel kalau penyalur jalankan ulang perhitungan.
            SawResult::whereIn('application_id', $appIds)->delete();
            SmartResult::whereIn('application_id', $appIds)->delete();

            // Lamaran lain di beasiswa ini (mis. digugurkan setelah SPK sebelumnya) tidak boleh
            // menyisakan skor & peringkat lama di halaman ranking.
            $staleIds = Application::where('scholarship_id', $scholarshipId)
                ->whereNotIn('id', $appIds)
                ->pluck('id');
            SawResult::whereIn('application_id', $staleIds)->delete();
            SmartResult::whereIn('application_id', $staleIds)->delete();
            Application::whereIn('id', $staleIds)->update([
                'saw_score' => null, 'saw_rank' => null, 'smart_score' => null, 'smart_rank' => null,
            ]);

            foreach ($applications as $app) {
                $totalSaw   = 0;
                $totalSmart = 0;

                foreach ($criteria as $c) {
                    $raw    = $matrix[$app->id][$c->id] ?? 0;
                    $max    = $maxVal[$c->id];
                    $min    = $minVal[$c->id];

                    // Bobot disimpan dalam persen (misal: 30), dikonversi ke desimal (0.3)
                    $weight = $c->weight / 100;

                    // ── SAW: Normalisasi Rasio ───────────────────────────────────────
                    // Benefit → nilai / MAX  (makin besar makin baik, skor mendekati 1)
                    // Cost    → MIN  / nilai (makin kecil makin baik, skor mendekati 1)
                    // Edge case: kalau MAX atau nilai = 0, skor diberi 0 biar nggak error.
                    if ($c->type === 'Benefit') {
                        $sawNorm = $max > 0 ? $raw / $max : 0;
                    } else {
                        $sawNorm = $raw > 0 ? $min / $raw : 0;
                    }
                    $sawWeighted = $weight * $sawNorm;
                    $totalSaw   += $sawWeighted;

                    // Simpan detail hasil SAW per kriteria per pelamar ke tabel saw_results.
                    // Berguna untuk ditampilkan di halaman detail/matriks perhitungan.
                    SawResult::create([
                        'application_id'   => $app->id,
                        'criteria_id'      => $c->id,
                        'raw_value'        => $raw,
                        'normalized_value' => round($sawNorm, 6),
                        'weight'           => $weight,
                        'weighted_value'   => round($sawWeighted, 6),
                    ]);

                    // ── SMART: Normalisasi Min-Max (Utility) ─────────────────────────
                    // Rumus ini mengukur seberapa jauh nilai seorang pelamar
                    // dari nilai terburuk, relatif terhadap selisih terbaik-terburuk.
                    //
                    // Benefit → (nilai - MIN) / (MAX - MIN)
                    //   → nilai MIN dapat skor 0, nilai MAX dapat skor 1
                    // Cost    → (MAX - nilai) / (MAX - MIN)
                    //   → nilai MAX (termahal/terbesar) dapat skor 0,
                    //      nilai MIN (termurah/terkecil) dapat skor 1
                    //
                    // Kalau semua pelamar nilainya sama (range = 0), skor diberi 0
                    // karena tidak ada yang bisa dibedakan.
                    $range = $max - $min;
                    if ($c->type === 'Benefit') {
                        $smartNorm = $range > 0 ? ($raw - $min) / $range : 0;
                    } else {
                        $smartNorm = $range > 0 ? ($max - $raw) / $range : 0;
                    }
                    $smartWeighted = $weight * $smartNorm;
                    $totalSmart   += $smartWeighted;

                    // Simpan detail hasil SMART per kriteria per pelamar ke tabel smart_results.
                    SmartResult::create([
                        'application_id'   => $app->id,
                        'criteria_id'      => $c->id,
                        'raw_value'        => $raw,
                        'normalized_value' => round($smartNorm, 6),
                        'weight'           => $weight,
                        'weighted_value'   => round($smartWeighted, 6),
                    ]);
                }

                // Simpan total skor akhir masing-masing metode ke array penampung.
                // Ranking dihitung setelah semua pelamar selesai diproses.
                $sawScores[$app->id]   = round($totalSaw, 6);
                $smartScores[$app->id] = round($totalSmart, 6);
            }

            // ── Ranking SAW ──────────────────────────────────────────────────────
            // Urutkan dari skor tertinggi ke terendah, lalu beri nomor urut.
            // Pelamar dengan skor SAW tertinggi = rank 1.
            arsort($sawScores);
            $rank = 1;
            foreach ($sawScores as $appId => $score) {
                Application::where('id', $appId)->update([
                    'saw_score' => $score,
                    'saw_rank'  => $rank++,
                ]);
            }

            // ── Ranking SMART ────────────────────────────────────────────────────
            // Sama seperti SAW — skor tertinggi = rank 1.
            // Ranking ini bisa berbeda dengan SAW karena rumus normalisasinya berbeda.
            arsort($smartScores);
            $rank = 1;
            foreach ($smartScores as $appId => $score) {
                Application::where('id', $appId)->update([
                    'smart_score' => $score,
                    'smart_rank'  => $rank++,
                ]);
            }
        });

        // Pelamar hanya diberi tahu bahwa lamarannya sedang dinilai. Hasilnya baru terlihat
        // pada tanggal pengumuman (docs/penyalur.md §4.3).
        foreach ($applications as $app) {
            Notification::create([
                'user_id' => $app->user_id,
                'type'    => 'spk_calculated',
                'title'   => 'Lamaranmu lagi dinilai',
                'body'    => "Dokumenmu untuk \"{$scholarship->name}\" sudah lengkap dan lamaranmu masuk tahap penilaian. Hasilnya diumumkan ".($scholarship->announcement_date ? 'pada '.$scholarship->announcement_date->translatedFormat('d M Y') : 'setelah penyalur menetapkan penerima').'.',
                'data'    => ['scholarship_id' => (int) $scholarshipId],
            ]);
        }

        // Redirect ke halaman ranking dengan pesan sukses.
        return redirect()->route('penyalur.pelamar.ranking', $scholarshipId)
            ->with('success', 'Perhitungan SAW & SMART berhasil dijalankan.');
    }

    /**
     * Halaman ranking SPK (SAW + SMART + Perbandingan + Tetapkan Penerima).
     */
    public function ranking($scholarshipId)
    {
        $scholarship = Scholarships::where('penyalur_id', Auth::id())
            ->with(['criteria', 'stages.results'])
            ->findOrFail($scholarshipId);

        // Tawaran yang lewat batas waktu ditolak dulu supaya daftar cadangan akurat
        Application::expireOffers($scholarship->id);
        $scholarship->announceIfDue();

        $applications = Application::where('scholarship_id', $scholarshipId)
            ->whereNotNull('saw_rank')
            ->with([
                'user.penerimaProfile',
                'sawResults.criteria',
                'smartResults.criteria',
                'stageResults',
            ])
            ->orderBy('saw_rank')
            ->get();

        if ($applications->isEmpty()) {
            return redirect()->route('penyalur.pelamar.show', $scholarshipId)
                ->with('error', 'Belum ada hasil SPK. Jalankan perhitungan terlebih dahulu.');
        }

        // Data perbandingan: siapa yang rankingnya berbeda antar metode
        $comparisons = $applications->map(function ($app) {
            $diff = abs(($app->saw_rank ?? 0) - ($app->smart_rank ?? 0));
            return [
                'app'        => $app,
                'rank_diff'  => $diff,
                'is_changed' => $diff > 0,
            ];
        })->sortBy('app.saw_rank')->values();

        $totalChanged = $comparisons->where('is_changed', true)->count();
        $maxDiff      = $comparisons->max('rank_diff');

        // Tahap aksi di halaman ranking: shortlist → tahap lanjutan → tetapkan → hasil
        $hasShortlist = $applications->contains('status', 'shortlisted');
        $phase = match (true) {
            $scholarship->isFinalized() => 'hasil',
            $scholarship->has_extra_stage && ! $hasShortlist => 'shortlist',
            $scholarship->has_extra_stage => 'tahap',
            default => 'tetapkan',
        };
        $candidates = $phase === 'tahap' ? $scholarship->stageCandidates($applications) : $applications;
        $stagesComplete = $phase !== 'tahap' || $scholarship->stagesComplete($applications);

        return view('penyalur.pelamar.ranking', compact(
            'scholarship',
            'applications',
            'comparisons',
            'totalChanged',
            'maxDiff',
            'phase',
            'candidates',
            'stagesComplete'
        ));
    }

    /**
     * Tetapkan shortlist untuk tahap seleksi lanjutan (docs/penyalur.md §4.3). Yang tidak masuk
     * shortlist tetap "lagi diseleksi" di mata pelamar sampai pengumuman.
     */
    public function shortlist(Request $request, $scholarshipId)
    {
        $scholarship = Scholarships::where('penyalur_id', Auth::id())->findOrFail($scholarshipId);

        $request->validate([
            'application_ids'   => ['required', 'array', 'min:'.$scholarship->quota],
            'application_ids.*' => ['integer'],
        ], [
            'application_ids.required' => 'Pilih pelamar yang lanjut ke tahap berikutnya.',
            'application_ids.min'      => "Pilih minimal {$scholarship->quota} pelamar (sebanyak kuota), supaya kuota tetap bisa terisi.",
        ]);

        if ($error = $this->selectionGuard($scholarship)) {
            return back()->with('error', $error);
        }

        if (! $scholarship->has_extra_stage || $scholarship->applications()->where('status', 'shortlisted')->exists()) {
            return back()->with('error', 'Shortlist tidak bisa ditetapkan untuk beasiswa ini.');
        }

        $selected = Application::with('user')
            ->where('scholarship_id', $scholarshipId)
            ->where('status', 'under_review')
            ->whereNotNull('saw_rank')
            ->whereIn('id', $request->application_ids)
            ->get();

        if ($selected->count() !== count(array_unique($request->application_ids))) {
            return back()->with('error', 'Ada pelamar terpilih yang tidak ada di ranking. Muat ulang halaman, lalu pilih lagi.');
        }

        DB::transaction(function () use ($selected, $scholarship) {
            foreach ($selected as $app) {
                $app->moveTo('shortlisted', 'Lolos penilaian SPK, lanjut ke tahap seleksi berikutnya.');

                UserNotice::send(
                    $app->user,
                    'application_shortlisted',
                    'Kamu lanjut ke tahap berikutnya',
                    "Lamaranmu untuk \"{$scholarship->name}\" lolos penilaian awal. Penyalur akan mengabari jadwal tahap seleksi berikutnya lewat Scholr dan email.",
                    actionUrl: route('penerima.lamaran.show', $app->id),
                    actionLabel: 'Lihat lamaran',
                    data: ['application_id' => $app->id],
                );
            }
        });

        return redirect()->route('penyalur.pelamar.tahap', $scholarshipId)
            ->with('success', "{$selected->count()} pelamar masuk shortlist. Sekarang atur jadwal tahap seleksinya.");
    }

    /**
     * Tetapkan penerima. Terpilih mendapat tawaran, kandidat lain jadi cadangan sesuai ranking SAW,
     * sisanya ditolak. Hasil baru dikirim ke pelamar pada tanggal pengumuman (docs/penyalur.md §4.3).
     */
    public function tetapkanPenerima(Request $request, $scholarshipId)
    {
        $request->validate([
            'application_ids'   => 'required|array',
            'application_ids.*' => 'integer',
            'rejection_message' => 'nullable|string|max:1000',
        ], [
            'application_ids.required' => 'Pilih minimal satu penerima.',
            'rejection_message.max'    => 'Pesan untuk pelamar yang tidak lolos maksimal 1.000 karakter.',
        ]);

        $scholarship = Scholarships::where('penyalur_id', Auth::id())
            ->with('stages.results')
            ->findOrFail($scholarshipId);

        if ($error = $this->selectionGuard($scholarship)) {
            return back()->with('error', $error);
        }

        $selectedIds = array_map('intval', array_unique($request->application_ids));

        if (count($selectedIds) > $scholarship->quota) {
            return back()->with('error', 'Jumlah penerima melebihi kuota (' . $scholarship->quota . ').');
        }

        $ranked = Application::where('scholarship_id', $scholarshipId)
            ->whereNotNull('saw_rank')
            ->whereIn('status', ['under_review', 'shortlisted'])
            ->with('stageResults')
            ->orderBy('saw_rank')
            ->get();

        if ($scholarship->has_extra_stage) {
            if (! $scholarship->stagesComplete($ranked)) {
                return back()->with('error', 'Isi dulu hasil semua tahap seleksi untuk setiap pelamar di shortlist.');
            }
            $candidates = $scholarship->stageCandidates($ranked);
        } else {
            $candidates = $ranked;
        }

        if (collect($selectedIds)->diff($candidates->pluck('id'))->isNotEmpty()) {
            return back()->with('error', 'Ada pelamar terpilih yang tidak bisa ditetapkan (tidak ada di ranking, gugur, atau tidak lolos tahap lanjutan). Muat ulang halaman, lalu pilih lagi.');
        }

        $others = $ranked->whereNotIn('id', $candidates->pluck('id'));
        $rejectionMessage = trim((string) $request->input('rejection_message'));

        DB::transaction(function () use ($scholarship, $selectedIds, $candidates, $others, $rejectionMessage) {
            $scholarship->finalizeResults($selectedIds, $candidates, $others, $rejectionMessage);

            if ($scholarship->announcementDue()) {
                $scholarship->announceResults();
            }
        });

        return redirect()->route('penyalur.pelamar.ranking', $scholarshipId)
            ->with('success', $scholarship->isAnnounced()
                ? 'Penerima ditetapkan dan hasilnya sudah dikirim ke pelamar.'
                : 'Penerima ditetapkan. Hasilnya dikirim ke pelamar otomatis pada '.$scholarship->announcement_date->translatedFormat('d M Y').'.');
    }

    /**
     * Ekspor daftar pelamar + hasil ranking (docs/penyalur.md §4.3). CSV dengan BOM supaya langsung
     * terbaca rapi di Excel; versi PDF lewat halaman cetak (?format=cetak) yang disimpan dari browser.
     */
    public function export(Request $request, $scholarshipId)
    {
        $scholarship = Scholarships::where('penyalur_id', Auth::id())
            ->with('criteria')
            ->findOrFail($scholarshipId);

        $applications = Application::where('scholarship_id', $scholarshipId)
            ->where('status', '!=', 'draft')
            ->with(['user.penerimaProfile', 'criteriaValues'])
            ->orderByRaw('saw_rank IS NULL, saw_rank')
            ->orderBy('created_at')
            ->get();

        $statusLabel = fn (Application $a) => self::STATUS_LABELS[$a->status] ?? $a->status;

        if ($request->query('format') === 'cetak') {
            return view('penyalur.pelamar.export-print', compact('scholarship', 'applications', 'statusLabel'));
        }

        $filename = 'pelamar-'.str($scholarship->name)->slug().'-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($scholarship, $applications, $statusLabel) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, array_merge(
                ['Nama', 'Email', 'Sekolah/Kampus', 'Status', 'Rank SAW', 'Skor SAW', 'Rank SMART', 'Skor SMART'],
                $scholarship->criteria->pluck('name')->all(),
            ), ';');

            foreach ($applications as $app) {
                $values = $app->criteriaValues->keyBy('criteria_id');
                fputcsv($out, array_merge([
                    $app->user?->name,
                    $app->user?->email,
                    $app->user?->penerimaProfile?->school_name,
                    $statusLabel($app),
                    $app->saw_rank,
                    $app->saw_score !== null ? number_format((float) $app->saw_score, 4, ',', '') : null,
                    $app->smart_rank,
                    $app->smart_score !== null ? number_format((float) $app->smart_score, 4, ',', '') : null,
                ], $scholarship->criteria->map(fn ($c) => $values[$c->id]->value ?? null)->all()), ';');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Kirim satu pengumuman ke semua pelamar beasiswa ini (docs/penyalur.md §4.5). */
    public function broadcast(Request $request, $scholarshipId)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'body'  => ['required', 'string', 'max:2000'],
        ], [
            'title.required' => 'Judul pengumuman wajib diisi.',
            'title.max'      => 'Judul maksimal 120 karakter.',
            'body.required'  => 'Isi pengumuman wajib diisi.',
            'body.max'       => 'Isi pengumuman maksimal 2.000 karakter.',
        ]);

        $scholarship = Scholarships::where('penyalur_id', Auth::id())->findOrFail($scholarshipId);

        if ($scholarship->isSuspended()) {
            return back()->with('error', Scholarships::SUSPENDED_MESSAGE);
        }

        $recipients = $scholarship->applicantUsers();

        if ($recipients->isEmpty()) {
            return back()->with('error', 'Belum ada pelamar yang bisa menerima pengumuman.');
        }

        UserNotice::send(
            $recipients,
            'scholarship_broadcast',
            $validated['title'],
            "Pengumuman dari penyalur \"{$scholarship->name}\":",
            reason: $validated['body'],
            actionUrl: route('penerima.beasiswa.show', $scholarship->id),
            actionLabel: 'Lihat beasiswa',
            data: ['scholarship_id' => $scholarship->id],
            reasonLabel: 'Isi pengumuman',
        );

        return back()->with('success', "Pengumuman terkirim ke {$recipients->count()} pelamar.");
    }

    /** Label status untuk ekspor, sama dengan x-status-chip. */
    private const STATUS_LABELS = [
        'submitted' => 'Terkirim',
        'under_review' => 'Lagi diseleksi',
        'shortlisted' => 'Tahap lanjutan',
        'offered' => 'Menunggu konfirmasi',
        'waitlisted' => 'Cadangan',
        'accepted' => 'Diterima',
        'declined' => 'Tawaran ditolak',
        'rejected' => 'Belum lolos',
        'disqualified' => 'Gugur administrasi',
        'terminated' => 'Dihentikan',
        'withdrawn' => 'Ditarik pelamar',
    ];

    /** Syarat bersama aksi shortlist & tetapkan. */
    private function selectionGuard(Scholarships $scholarship): ?string
    {
        return match (true) {
            $scholarship->isSuspended() => Scholarships::SUSPENDED_MESSAGE,
            $scholarship->isFinalized() => 'Penerima beasiswa ini sudah ditetapkan.',
            $scholarship->status !== 'Seleksi' => 'Penerima baru bisa ditetapkan setelah pendaftaran ditutup.',
            default => null,
        };
    }
}
