<?php

namespace App\Http\Controllers\Penerima;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\ApplicationStatusLog;
use App\Models\Disbursement;
use App\Models\MonitoringReport;
use App\Models\MonitoringRequirement;
use App\Models\Notification;
use App\Models\SawResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LamaranPenerimaController extends Controller
{
    public function index()
    {
        Application::expireOffers();

        $applications = Application::with('scholarship.penyalur')
            ->where('user_id', auth()->id())
            ->latest()
            ->get();

        // Hasil seleksi baru terlihat pada tanggal pengumuman (docs/penyalur.md §4.3)
        Application::maskForApplicant($applications);

        return view('penerima.lamaran.index', compact('applications'));
    }

    public function show($id)
    {
        $application = Application::with(['scholarship.penyalur.penyalurProfile', 'scholarship.criteria'])
            ->where('user_id', auth()->id())
            ->findOrFail($id);
        // Dibaca sebelum status disamarkan
        $canWithdraw = $application->canBeWithdrawn();

        if ($application->status === 'offered') {
            Application::expireOffers($application->scholarship_id);
            $application->refresh();
        }

        $announced = $application->scholarship->isAnnounced();

        // Log berisi hasil seleksi disembunyikan sampai pengumuman
        $statusLogs = ApplicationStatusLog::where('application_id', $id)
            ->when(! $announced, fn ($q) => $q->whereNotIn('status', Application::RESULT_STATUSES))
            ->oldest()
            ->get();

        $sawResults = $announced
            ? SawResult::with('criteria')->where('application_id', $id)->get()
            : collect();

        $applicationDocuments = ApplicationDocument::with('scholarshipDocument')
            ->where('application_id', $id)
            ->get();

        $totalApplicants = Application::where('scholarship_id', $application->scholarship_id)
            ->whereNotNull('saw_score')
            ->count();

        // Tindak lanjut setelah seleksi: jadwal tahap lanjutan, pencairan dana, laporan monitoring
        $stages = $application->status === 'shortlisted' || $application->stageResults()->exists()
            ? $application->scholarship->stages()->get()
            : collect();
        $isRecipient = in_array($application->status, Application::RECIPIENT_STATUSES, true);
        $disbursements = $isRecipient ? $application->disbursements()->get() : collect();
        $monitoring = $isRecipient
            ? MonitoringRequirement::where('scholarship_id', $application->scholarship_id)
                ->orderBy('due_date')
                ->with(['reports' => fn ($q) => $q->where('application_id', $application->id)])
                ->get()
            : collect();

        Application::maskForApplicant([$application]);

        return view('penerima.lamaran.show', compact(
            'application',
            'statusLogs',
            'sawResults',
            'applicationDocuments',
            'totalApplicants',
            'stages',
            'disbursements',
            'monitoring',
            'canWithdraw'
        ));
    }

    /** Jawab tawaran beasiswa: terima atau tolak (docs/penyalur.md §4.3). */
    public function respondOffer(Request $request, Application $application)
    {
        $this->authorizeApplicant($application);

        $request->validate(['answer' => ['required', Rule::in(['terima', 'tolak'])]]);

        Application::expireOffers($application->scholarship_id);
        $application->refresh()->load('scholarship', 'user');

        if (! $application->offerIsOpen() || ! $application->scholarship->isAnnounced()) {
            return back()->with('error', 'Tawaran ini sudah tidak bisa dijawab.');
        }

        DB::transaction(fn () => $request->answer === 'terima'
            ? $application->acceptOffer()
            : $application->declineOffer());

        return back()->with('success', $request->answer === 'terima'
            ? 'Selamat! Kamu resmi jadi penerima beasiswa ini. Jadwal pencairan dana ada di bawah.'
            : 'Tawaran sudah kamu tolak. Terima kasih sudah mengabari.');
    }

    /**
     * Konfirmasi pencairan (docs/penyalur.md §4.4): "sudah diterima", atau "belum masuk" yang
     * diteruskan ke pusat laporan admin dengan kategori dana_belum_masuk.
     */
    public function confirmDisbursement(Request $request, Application $application, Disbursement $disbursement)
    {
        $this->authorizeApplicant($application);
        abort_unless($disbursement->application_id === $application->id, 404);

        $request->validate(['answer' => ['required', Rule::in(['diterima', 'belum'])]]);

        if ($disbursement->status !== 'disbursed') {
            return back()->with('error', 'Pencairan ini belum ditandai sudah dicairkan oleh penyalur.');
        }

        if ($request->answer === 'belum') {
            return redirect()->route('laporan.create', ['kategori' => 'dana_belum_masuk', 'objek' => $application->id]);
        }

        $disbursement->update(['status' => 'received', 'received_at' => now()]);

        Notification::create([
            'user_id' => $application->scholarship->penyalur_id,
            'type' => 'disbursement_received',
            'title' => 'Dana sudah diterima',
            'body' => Auth::user()->name." mengonfirmasi pencairan ke-{$disbursement->period_number} untuk \"{$application->scholarship->name}\" sudah diterima.",
            'data' => ['scholarship_id' => $application->scholarship_id, 'url' => route('penyalur.penerima.index', $application->scholarship_id)],
        ]);

        return back()->with('success', 'Terima kasih, penerimaan dana sudah dicatat.');
    }

    /** Upload laporan monitoring berkala, mis. KHS semester ini (docs/penyalur.md §4.4). */
    public function uploadReport(Request $request, Application $application, MonitoringRequirement $requirement)
    {
        $this->authorizeApplicant($application);
        abort_unless($requirement->scholarship_id === $application->scholarship_id, 404);

        if ($application->status !== 'accepted') {
            return back()->with('error', 'Laporan hanya bisa diunggah selama beasiswamu masih berjalan.');
        }

        $existing = $requirement->reports()->where('application_id', $application->id)->first();
        if ($existing?->reviewed_at) {
            return back()->with('error', 'Laporan ini sudah dinilai penyalur, jadi tidak bisa diganti.');
        }

        $validated = $request->validate([
            'report' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'gpa' => [$requirement->min_gpa !== null ? 'required' : 'nullable', 'numeric', 'min:0', 'max:4'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'report.required' => 'Pilih file laporannya.',
            'report.mimes' => 'Format laporan harus PDF, JPG, atau PNG.',
            'report.max' => 'Ukuran laporan maksimal 5 MB.',
            'gpa.required' => 'Isi IPK terbarumu.',
            'gpa.max' => 'IPK maksimal 4,00.',
        ]);

        $file = $request->file('report');
        $path = $file->store("applications/{$application->id}/monitoring", 'local');

        DB::transaction(function () use ($existing, $requirement, $application, $path, $file, $validated) {
            if ($existing) {
                Storage::disk('local')->delete($existing->file_path);
            }

            MonitoringReport::updateOrCreate(
                ['monitoring_requirement_id' => $requirement->id, 'application_id' => $application->id],
                [
                    'file_path' => $path,
                    'file_name' => $file->getClientOriginalName(),
                    'gpa' => $validated['gpa'] ?? null,
                    'note' => $validated['note'] ?? null,
                    'submitted_at' => now(),
                ],
            );

            Notification::create([
                'user_id' => $application->scholarship->penyalur_id,
                'type' => 'monitoring_submitted',
                'title' => 'Laporan monitoring masuk',
                'body' => Auth::user()->name." mengunggah \"{$requirement->title}\" untuk \"{$application->scholarship->name}\".",
                'data' => ['scholarship_id' => $application->scholarship_id, 'url' => route('penyalur.penerima.index', $application->scholarship_id)],
            ]);
        });

        return back()->with('success', 'Laporan terkirim. Penyalur akan menilainya.');
    }

    public function proof(Application $application, Disbursement $disbursement)
    {
        $this->authorizeApplicant($application);
        abort_unless($disbursement->application_id === $application->id, 404);
        abort_unless($disbursement->proof_path && Storage::disk('local')->exists($disbursement->proof_path), 404);

        return Storage::disk('local')->response($disbursement->proof_path);
    }

    /**
     * POST /penerima/status-lamaran/{application}/tarik
     * Tarik lamaran selama pendaftaran masih dibuka (docs/penerima.md §4.4). Tidak bisa dibatalkan.
     */
    public function withdraw(Request $request, Application $application)
    {
        $this->authorizeApplicant($application);
        $application->load('scholarship');

        if (! $application->canBeWithdrawn()) {
            return back()->with('error', 'Lamaran ini sudah tidak bisa ditarik karena pendaftarannya sudah ditutup atau sudah ada keputusan.');
        }

        $request->validate(['reason' => 'nullable|string|max:500']);

        DB::transaction(function () use ($request, $application) {
            $application->moveTo('withdrawn', 'Ditarik pelamar.'.($request->filled('reason') ? ' Alasan: '.$request->reason : ''));

            Notification::create([
                'user_id' => $application->scholarship->penyalur_id,
                'type' => 'application_withdrawn',
                'title' => 'Lamaran ditarik',
                'body' => Auth::user()->name." menarik lamarannya dari {$application->scholarship->name}.",
                'data' => [
                    'application_id' => $application->id,
                    'url' => route('penyalur.pelamar.detail', [$application->scholarship_id, $application->id]),
                ],
            ]);
        });

        return redirect()->route('penerima.lamaran.index')->with('success', "Lamaran untuk {$application->scholarship->name} sudah ditarik.");
    }

    /** Buka file dokumen lamaran milik sendiri dari disk privat. */
    public function document(Application $application, ApplicationDocument $document)
    {
        $this->authorizeApplicant($application);
        abort_unless($document->application_id === $application->id, 404);
        abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->response($document->file_path, $document->original_filename);
    }

    private function authorizeApplicant(Application $application): void
    {
        abort_unless($application->user_id === Auth::id(), 404);
    }
}
