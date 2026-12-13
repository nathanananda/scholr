<?php

namespace App\Http\Controllers\Penyalur;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Scholarships;
use App\Models\SelectionStage;
use App\Models\SelectionStageResult;
use App\Support\UserNotice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Tahap seleksi lanjutan (wawancara/tes) setelah SPK, opsional per beasiswa (docs/penyalur.md §4.3).
 * Alur: shortlist dari halaman ranking → atur jadwal tahap di sini → isi hasil lolos/tidak →
 * kembali ke ranking untuk menetapkan penerima dari yang lolos semua tahap.
 */
class TahapSeleksiPenyalurController extends Controller
{
    public function index($scholarshipId)
    {
        $scholarship = $this->scholarship($scholarshipId);
        $scholarship->load('stages.results');

        $shortlist = Application::where('scholarship_id', $scholarship->id)
            ->whereIn('status', ['shortlisted', ...Application::RESULT_STATUSES])
            ->whereHas('statusLogs', fn ($q) => $q->where('status', 'shortlisted'))
            ->with(['user.penerimaProfile', 'stageResults'])
            ->orderBy('saw_rank')
            ->get();

        if ($shortlist->isEmpty()) {
            return redirect()->route('penyalur.pelamar.ranking', $scholarship->id)
                ->with('error', 'Tetapkan shortlist dulu dari halaman ranking.');
        }

        $locked = $scholarship->isFinalized();

        return view('penyalur.pelamar.tahap', compact('scholarship', 'shortlist', 'locked'));
    }

    public function store(Request $request, $scholarshipId)
    {
        $scholarship = $this->editableScholarship($scholarshipId);
        $validated = $request->validate($this->rules(), $this->messages());

        $stage = DB::transaction(function () use ($scholarship, $validated) {
            $stage = $scholarship->stages()->create($validated);
            $this->notifyShortlist($scholarship, $stage, 'Jadwal tahap seleksi', "Penyalur menjadwalkan \"{$stage->name}\" untuk \"{$scholarship->name}\".");

            return $stage;
        });

        return back()->with('success', "Tahap \"{$stage->name}\" ditambahkan dan jadwalnya dikirim ke pelamar di shortlist.");
    }

    public function update(Request $request, $scholarshipId, SelectionStage $stage)
    {
        $scholarship = $this->editableScholarship($scholarshipId);
        abort_unless($stage->scholarship_id === $scholarship->id, 404);

        $validated = $request->validate($this->rules(), $this->messages());

        DB::transaction(function () use ($scholarship, $stage, $validated) {
            $stage->update($validated);
            $this->notifyShortlist($scholarship, $stage, 'Jadwal tahap seleksi berubah', "Jadwal \"{$stage->name}\" untuk \"{$scholarship->name}\" diperbarui.");
        });

        return back()->with('success', 'Jadwal tahap diperbarui dan pelamar di shortlist sudah dikabari.');
    }

    public function destroy($scholarshipId, SelectionStage $stage)
    {
        $scholarship = $this->editableScholarship($scholarshipId);
        abort_unless($stage->scholarship_id === $scholarship->id, 404);

        if ($stage->results()->exists()) {
            return back()->with('error', 'Tahap yang sudah punya hasil tidak bisa dihapus.');
        }

        DB::transaction(function () use ($scholarship, $stage) {
            $this->notifyShortlist($scholarship, $stage, 'Tahap seleksi dibatalkan', "Penyalur membatalkan \"{$stage->name}\" untuk \"{$scholarship->name}\".");
            $stage->delete();
        });

        return back()->with('success', 'Tahap dihapus dan pelamar di shortlist sudah dikabari.');
    }

    /** Isi hasil satu tahap untuk semua pelamar di shortlist sekaligus. */
    public function storeResults(Request $request, $scholarshipId, SelectionStage $stage)
    {
        $scholarship = $this->editableScholarship($scholarshipId);
        abort_unless($stage->scholarship_id === $scholarship->id, 404);

        $validated = $request->validate([
            'results' => ['required', 'array'],
            'results.*.result' => ['nullable', Rule::in(['lolos', 'tidak_lolos'])],
            'results.*.note' => ['nullable', 'string', 'max:500'],
        ], [
            'results.*.note.max' => 'Catatan maksimal 500 karakter.',
        ]);

        $shortlistIds = $scholarship->applications()->where('status', 'shortlisted')->pluck('id');

        DB::transaction(function () use ($validated, $shortlistIds, $stage) {
            foreach ($validated['results'] as $applicationId => $row) {
                if (! $shortlistIds->contains((int) $applicationId) || empty($row['result'])) {
                    continue;
                }

                SelectionStageResult::updateOrCreate(
                    ['selection_stage_id' => $stage->id, 'application_id' => (int) $applicationId],
                    ['result' => $row['result'], 'note' => $row['note'] ?? null],
                );
            }
        });

        // Hasil tahap belum dikirim ke pelamar: ikut diumumkan bersama hasil akhir pada tanggal pengumuman.
        return back()->with('success', "Hasil \"{$stage->name}\" tersimpan. Pelamar baru melihatnya saat hasil akhir diumumkan.");
    }

    private function notifyShortlist(Scholarships $scholarship, SelectionStage $stage, string $title, string $intro): void
    {
        $applications = $scholarship->applications()->where('status', 'shortlisted')->with('user')->get();

        foreach ($applications as $application) {
            UserNotice::send(
                $application->user,
                'selection_stage_scheduled',
                $title,
                $intro.' Jadwal: '.$stage->scheduled_at->translatedFormat('d M Y, H:i').' · '.$stage->location.'.',
                reason: $stage->notes,
                actionUrl: route('penerima.lamaran.show', $application->id),
                actionLabel: 'Lihat jadwal',
                data: ['application_id' => $application->id],
                reasonLabel: 'Catatan dari penyalur',
            );
        }
    }

    private function scholarship($scholarshipId): Scholarships
    {
        $scholarship = Scholarships::where('penyalur_id', Auth::id())->findOrFail($scholarshipId);
        abort_unless($scholarship->has_extra_stage, 404);

        return $scholarship;
    }

    /** Tahap hanya bisa diubah sebelum penerima ditetapkan. */
    private function editableScholarship($scholarshipId): Scholarships
    {
        $scholarship = $this->scholarship($scholarshipId);

        abort_if($scholarship->isSuspended(), 403, Scholarships::SUSPENDED_MESSAGE);
        abort_if($scholarship->isFinalized(), 403, 'Penerima sudah ditetapkan, jadi tahap seleksi tidak bisa diubah lagi.');

        return $scholarship;
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'scheduled_at' => ['required', 'date', 'after:now'],
            'location' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    private function messages(): array
    {
        return [
            'name.required' => 'Nama tahap wajib diisi, mis. "Wawancara".',
            'name.max' => 'Nama tahap maksimal 100 karakter.',
            'scheduled_at.required' => 'Tanggal dan jam wajib diisi.',
            'scheduled_at.after' => 'Jadwal harus di masa depan.',
            'location.required' => 'Isi lokasi atau link meeting.',
            'location.max' => 'Lokasi maksimal 255 karakter.',
            'notes.max' => 'Catatan maksimal 1.000 karakter.',
        ];
    }
}
