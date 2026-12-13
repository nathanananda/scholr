<?php

namespace App\Http\Controllers\Penyalur;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Disbursement;
use App\Models\MonitoringReport;
use App\Models\MonitoringRequirement;
use App\Models\Scholarships;
use App\Support\UserNotice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Setelah penetapan (docs/penyalur.md §4.4): pencatatan penyaluran dana, monitoring penerima,
 * dan penghentian beasiswa. Scholr hanya mencatat, tidak memproses uang.
 */
class PenerimaBeasiswaPenyalurController extends Controller
{
    /** Daftar beasiswa yang sudah punya penerima. */
    public function overview()
    {
        $scholarships = Scholarships::where('penyalur_id', Auth::id())
            ->whereNotNull('results_finalized_at')
            ->withCount([
                'applications as recipients_count' => fn ($q) => $q->whereIn('status', Application::RECIPIENT_STATUSES),
                'applications as pending_offers_count' => fn ($q) => $q->where('status', 'offered'),
            ])
            ->orderByDesc('results_finalized_at')
            ->get();

        return view('penyalur.penerima.overview', compact('scholarships'));
    }

    public function index($scholarshipId)
    {
        $scholarship = $this->scholarship($scholarshipId);

        $recipients = Application::where('scholarship_id', $scholarship->id)
            ->whereIn('status', Application::RECIPIENT_STATUSES)
            ->with(['user.penerimaProfile', 'disbursements', 'monitoringReports'])
            ->orderBy('saw_rank')
            ->get();

        $requirements = MonitoringRequirement::where('scholarship_id', $scholarship->id)
            ->orderBy('due_date')
            ->get();

        $pendingOffers = Application::where('scholarship_id', $scholarship->id)
            ->whereIn('status', ['offered', 'waitlisted'])
            ->with('user')
            ->orderByRaw("status = 'waitlisted', waitlist_position")
            ->get();

        return view('penyalur.penerima.index', compact('scholarship', 'recipients', 'requirements', 'pendingOffers'));
    }

    /** Tandai satu jadwal pencairan sudah dicairkan, dengan bukti transfer. */
    public function markDisbursed(Request $request, Disbursement $disbursement)
    {
        $application = $this->ownedApplication($disbursement->application_id);

        $request->validate([
            'proof' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'proof.required' => 'Lampirkan bukti transfernya.',
            'proof.mimes' => 'Bukti transfer harus PDF, JPG, atau PNG.',
            'proof.max' => 'Ukuran bukti transfer maksimal 5 MB.',
        ]);

        if ($disbursement->status !== 'scheduled' || $application->status !== 'accepted') {
            return back()->with('error', 'Pencairan ini sudah tidak bisa ditandai.');
        }

        $path = $request->file('proof')->store("applications/{$application->id}/disbursements", 'local');

        DB::transaction(function () use ($disbursement, $application, $path, $request) {
            $disbursement->update([
                'status' => 'disbursed',
                'disbursed_at' => now(),
                'proof_path' => $path,
                'disbursed_note' => $request->note,
            ]);

            UserNotice::send(
                $application->user,
                'disbursement_sent',
                'Dana beasiswa sudah dicairkan',
                "Penyalur mencairkan pencairan ke-{$disbursement->period_number} \"{$application->scholarship->name}\" sebesar Rp ".number_format((float) $disbursement->amount, 0, ',', '.').'. Konfirmasi kalau dananya sudah masuk, atau laporkan kalau belum.',
                reason: $request->note,
                actionUrl: route('penerima.lamaran.show', $application->id),
                actionLabel: 'Konfirmasi penerimaan dana',
                data: ['application_id' => $application->id],
                reasonLabel: 'Catatan dari penyalur',
            );
        });

        return back()->with('success', "Pencairan ke-{$disbursement->period_number} untuk {$application->user->name} ditandai sudah dicairkan.");
    }

    public function proof(Disbursement $disbursement)
    {
        $this->ownedApplication($disbursement->application_id);
        abort_unless($disbursement->proof_path && Storage::disk('local')->exists($disbursement->proof_path), 404);

        return Storage::disk('local')->response($disbursement->proof_path);
    }

    /** Tambah laporan berkala yang wajib diunggah semua penerima. */
    public function storeRequirement(Request $request, $scholarshipId)
    {
        $scholarship = $this->scholarship($scholarshipId);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'due_date' => ['required', 'date', 'after_or_equal:today'],
            'min_gpa' => ['nullable', 'numeric', 'min:0', 'max:4'],
        ], [
            'title.required' => 'Nama laporan wajib diisi, mis. "KHS semester ganjil".',
            'title.max' => 'Nama laporan maksimal 150 karakter.',
            'due_date.required' => 'Tenggat wajib diisi.',
            'due_date.after_or_equal' => 'Tenggat tidak boleh sebelum hari ini.',
            'min_gpa.max' => 'IPK minimal maksimal 4,00.',
        ]);

        DB::transaction(function () use ($scholarship, $validated) {
            $requirement = $scholarship->monitoringRequirements()->create($validated);

            $recipients = $scholarship->applications()->where('status', 'accepted')->with('user')->get();
            foreach ($recipients as $application) {
                UserNotice::send(
                    $application->user,
                    'monitoring_requested',
                    'Ada laporan berkala yang perlu kamu unggah',
                    "Penyalur \"{$scholarship->name}\" meminta \"{$requirement->title}\" paling lambat {$requirement->due_date->translatedFormat('d M Y')}.",
                    reason: $requirement->description,
                    actionUrl: route('penerima.lamaran.show', $application->id),
                    actionLabel: 'Unggah laporan',
                    data: ['application_id' => $application->id],
                    reasonLabel: 'Keterangan',
                );
            }
        });

        return back()->with('success', 'Laporan berkala ditambahkan dan penerima sudah dikabari.');
    }

    public function destroyRequirement($scholarshipId, MonitoringRequirement $requirement)
    {
        $scholarship = $this->scholarship($scholarshipId);
        abort_unless($requirement->scholarship_id === $scholarship->id, 404);

        if ($requirement->reports()->exists()) {
            return back()->with('error', 'Laporan berkala yang sudah diisi penerima tidak bisa dihapus.');
        }

        $requirement->delete();

        return back()->with('success', 'Laporan berkala dihapus.');
    }

    public function reportFile(MonitoringReport $report)
    {
        $this->ownedApplication($report->application_id);
        abort_unless(Storage::disk('local')->exists($report->file_path), 404);

        return Storage::disk('local')->response($report->file_path, $report->file_name);
    }

    /** Nilai laporan monitoring: lanjut, peringatan, atau hentikan beasiswa. */
    public function reviewReport(Request $request, MonitoringReport $report)
    {
        $application = $this->ownedApplication($report->application_id);

        $validated = $request->validate([
            'decision' => ['required', Rule::in(array_keys(MonitoringReport::DECISIONS))],
            'review_note' => ['nullable', 'required_unless:decision,lanjut', 'string', 'max:1000'],
        ], [
            'decision.required' => 'Pilih hasil penilaiannya.',
            'review_note.required_unless' => 'Tulis alasannya supaya penerima tahu apa yang perlu diperbaiki.',
            'review_note.max' => 'Catatan maksimal 1.000 karakter.',
        ]);

        if ($report->reviewed_at || $application->status !== 'accepted') {
            return back()->with('error', 'Laporan ini sudah dinilai.');
        }

        $report->loadMissing('requirement');

        DB::transaction(function () use ($report, $application, $validated) {
            $report->update([
                'decision' => $validated['decision'],
                'review_note' => $validated['review_note'] ?? null,
                'reviewed_at' => now(),
            ]);

            if ($validated['decision'] === 'hentikan') {
                $application->terminate($validated['review_note']);

                return;
            }

            UserNotice::send(
                $application->user,
                'monitoring_reviewed',
                $validated['decision'] === 'lanjut' ? 'Laporanmu sudah dinilai: lanjut' : 'Laporanmu mendapat peringatan',
                $validated['decision'] === 'lanjut'
                    ? "\"{$report->requirement->title}\" untuk \"{$application->scholarship->name}\" sudah dinilai. Beasiswamu lanjut."
                    : "\"{$report->requirement->title}\" untuk \"{$application->scholarship->name}\" mendapat peringatan. Beasiswamu masih lanjut, tapi perhatikan catatan penyalur.",
                reason: $validated['review_note'] ?? null,
                actionUrl: route('penerima.lamaran.show', $application->id),
                actionLabel: 'Lihat lamaran',
                data: ['application_id' => $application->id],
                reasonLabel: 'Catatan dari penyalur',
                mail: $validated['decision'] !== 'lanjut',
            );
        });

        return back()->with('success', 'Penilaian laporan tersimpan.');
    }

    /** Hentikan beasiswa penerima di luar penilaian laporan (mis. mengundurkan diri dari kampus). */
    public function terminate(Request $request, Application $application)
    {
        $application = $this->ownedApplication($application->id);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'reason.required' => 'Tulis alasan penghentiannya. Alasan ini dikirim ke penerima.',
            'reason.max' => 'Alasan maksimal 1.000 karakter.',
        ]);

        if ($application->status !== 'accepted') {
            return back()->with('error', 'Beasiswa penerima ini sudah tidak berjalan.');
        }

        DB::transaction(fn () => $application->terminate($validated['reason']));

        return back()->with('success', "Beasiswa {$application->user->name} dihentikan. Pencairan berikutnya dibatalkan.");
    }

    private function scholarship($scholarshipId): Scholarships
    {
        $scholarship = Scholarships::where('penyalur_id', Auth::id())
            ->whereNotNull('results_finalized_at')
            ->findOrFail($scholarshipId);

        abort_if($scholarship->isSuspended(), 403, Scholarships::SUSPENDED_MESSAGE);

        return $scholarship;
    }

    /** Lamaran penerima milik beasiswa penyalur yang login. */
    private function ownedApplication(int $applicationId): Application
    {
        return Application::with(['scholarship', 'user'])
            ->whereHas('scholarship', fn ($q) => $q->where('penyalur_id', Auth::id()))
            ->findOrFail($applicationId);
    }
}
