<?php

namespace App\Http\Controllers\Penyalur;

use App\Http\Controllers\Controller;
use App\Models\PenerimaProfile;
use App\Models\Scholarships;
use App\Support\UserNotice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BeasiswaPenyalurController extends Controller
{
    public function index(Request $request)
    {
        // Beasiswa yang diarsipkan dipisah ke tampilan arsip supaya daftar utama tetap ringkas.
        $showArchived = $request->boolean('arsip');

        $scholarships = Scholarships::where('penyalur_id', Auth::id())
            ->when($showArchived,
                fn ($q) => $q->where('status', 'Diarsipkan'),
                fn ($q) => $q->where('status', '!=', 'Diarsipkan'))
            ->withCount('applications')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $archivedCount = Scholarships::where('penyalur_id', Auth::id())
            ->where('status', 'Diarsipkan')
            ->count();

        return view('penyalur.beasiswa.index', compact('scholarships', 'showArchived', 'archivedCount'));
    }

    public function create()
    {
        return view('penyalur.beasiswa.create', ['provinces' => PenerimaProfile::PROVINCES]);
    }

    public function store(Request $request)
    {
        $validated = $this->normalizeEligibility($request->validate($this->rules(), $this->messages()));

        $validated['penyalur_id'] = Auth::id();
        $validated['status'] = 'Draft';
        $scholarship = Scholarships::create($validated);

        return redirect()->route('penyalur.beasiswa.criteria', $scholarship->id)
            ->with('success', 'Beasiswa berhasil ditambahkan & Silahkan Setup Kriteria.');
    }
    /**
     * Display the specified scholarship.
     */
    public function show(Scholarships $scholarship)
    {

        $this->authorizeOwner($scholarship);
        $scholarship->load('criteria.ranges', 'documents', 'faqs', 'stages');

        $applicantCount = $scholarship->applications()->count();
        $checklist = $scholarship->status === 'Draft' ? $scholarship->publishChecklist() : [];
        $needsReview = $scholarship->review_status !== 'disetujui'
            && Scholarships::needsReviewFor(Auth::user());

        return view('penyalur.beasiswa.show', compact('scholarship', 'applicantCount', 'checklist', 'needsReview'));
    }
    /**
     * Show the form for editing the specified scholarship.
     */
    public function edit(Scholarships $scholarship)
    {
        $this->authorizeOwner($scholarship);

        if (in_array($scholarship->status, ['Selesai', 'Diarsipkan', 'Ditangguhkan'], true)) {
            return redirect()->route('penyalur.beasiswa.show', $scholarship->id)
                ->with('error', 'Beasiswa ini sudah tidak bisa diubah.');
        }

        $applicantCount = $scholarship->applications()->count();
        $locked = $applicantCount > 0;
        // Tanggal tutup masih boleh dimundurkan selama pendaftaran buka
        $canExtend = ! $locked || $scholarship->status === 'Aktif';

        $provinces = PenerimaProfile::PROVINCES;

        return view('penyalur.beasiswa.edit', compact('scholarship', 'locked', 'canExtend', 'applicantCount', 'provinces'));
    }

    /**
     * Update the specified scholarship in storage.
     */
    public function update(Request $request, Scholarships $scholarship)
    {
        $this->authorizeOwner($scholarship);

        if ($scholarship->isSuspended()) {
            return back()->with('error', Scholarships::SUSPENDED_MESSAGE);
        }

        if (in_array($scholarship->status, ['Selesai', 'Diarsipkan'], true)) {
            return redirect()->route('penyalur.beasiswa.show', $scholarship->id)
                ->with('error', 'Beasiswa yang sudah selesai atau diarsipkan tidak bisa diubah lagi.');
        }

        $rules = $this->rules();

        // Setelah ada pelamar, aturan main dikunci (docs/penyalur.md §4.1). Field lain dikirim sebagai
        // input disabled, jadi tidak ikut tervalidasi. Tanggal tutup hanya boleh dimundurkan selama masih buka.
        $locked = $scholarship->hasApplicants();
        $oldEndDate = $scholarship->end_date;

        if ($locked) {
            $rules = array_intersect_key($rules, array_flip(Scholarships::EDITABLE_WITH_APPLICANTS));

            if ($scholarship->status === 'Aktif') {
                $rules['end_date'] = ['required', 'date', 'after_or_equal:'.$oldEndDate->toDateString()];
            } else {
                unset($rules['end_date']);
                $rules['announcement_date'] = ['nullable', 'date', 'after_or_equal:'.$oldEndDate->toDateString()];
            }
        }

        $messages = $this->messages();
        if ($locked) {
            $messages['end_date.after_or_equal'] = 'Sudah ada pelamar, jadi tanggal tutup cuma bisa dimundurkan, tidak bisa dimajukan.';
        }

        $validated = $request->validate($rules, $messages);
        if (! $locked) {
            $validated = $this->normalizeEligibility($validated);
        }

        DB::transaction(function () use ($scholarship, $validated, $locked, $oldEndDate) {
            $scholarship->update($validated);

            // Pelamar yang sudah masuk diberi tahu kalau pendaftaran diperpanjang (docs/penyalur.md §4.1).
            if ($locked && isset($validated['end_date']) && $scholarship->end_date->gt($oldEndDate)) {
                UserNotice::send(
                    $scholarship->applicantUsers(),
                    'scholarship_extended',
                    'Pendaftaran beasiswa diperpanjang',
                    "Pendaftaran \"{$scholarship->name}\" diperpanjang sampai {$scholarship->end_date->translatedFormat('d M Y')}. Seleksi dimulai setelah pendaftaran ditutup.",
                    data: ['scholarship_id' => $scholarship->id],
                );
            }
        });

        return redirect()->route('penyalur.beasiswa.show', $scholarship->id)
            ->with('success', 'Perubahan beasiswa tersimpan.');
    }

    /**
     * Terbitkan beasiswa lewat checklist (docs/penyalur.md §4.1). Kalau mode moderasi "sebelum tayang"
     * berlaku (docs/admin.md §2.2), beasiswa tetap Draft dan masuk antrian review admin.
     */
    public function publish(Scholarships $scholarship)
    {
        $this->authorizeOwner($scholarship);

        if ($scholarship->isSuspended()) {
            return back()->with('error', Scholarships::SUSPENDED_MESSAGE);
        }

        if (! $scholarship->canPublish()) {
            return back()->with('error', 'Beasiswa ini belum bisa diterbitkan. Lengkapi dulu poin checklist yang belum tercentang.');
        }

        $needsReview = $scholarship->review_status !== 'disetujui'
            && Scholarships::needsReviewFor(Auth::user());

        if ($needsReview) {
            $scholarship->update([
                'review_status'           => 'menunggu',
                'review_note'             => null,
                'submitted_for_review_at' => now(),
            ]);

            return back()->with('success', 'Beasiswa dikirim ke admin Scholr untuk direview. Beasiswa langsung tayang setelah disetujui.');
        }

        $scholarship->markPublished();

        return back()->with('success', 'Beasiswa sudah tayang dan bisa dilamar.');
    }

    /** Tutup pendaftaran lebih awal: Aktif → Seleksi (docs/penyalur.md §4.1). */
    public function close(Scholarships $scholarship)
    {
        $this->authorizeOwner($scholarship);

        if ($scholarship->isSuspended()) {
            return back()->with('error', Scholarships::SUSPENDED_MESSAGE);
        }

        if ($scholarship->status !== 'Aktif') {
            return back()->with('error', 'Pendaftaran beasiswa ini tidak sedang dibuka.');
        }

        DB::transaction(fn () => $scholarship->closeRegistration());

        return redirect()->route('penyalur.pelamar.show', $scholarship->id)
            ->with('success', 'Pendaftaran ditutup. Sekarang kamu bisa mulai menyeleksi pelamar.');
    }

    /** Arsipkan beasiswa sebagai ganti hapus (docs/penyalur.md §3.4, §4.1). */
    public function archive(Scholarships $scholarship)
    {
        $this->authorizeOwner($scholarship);

        if ($scholarship->isSuspended()) {
            return back()->with('error', Scholarships::SUSPENDED_MESSAGE);
        }

        if (! $scholarship->canArchive()) {
            return back()->with('error', 'Beasiswa ini masih menyeleksi pelamar, jadi belum bisa diarsipkan. Selesaikan dulu penetapan penerimanya.');
        }

        $scholarship->archive();

        return redirect()->route('penyalur.beasiswa')
            ->with('success', "\"{$scholarship->name}\" diarsipkan. Kamu bisa membukanya lagi dari daftar arsip.");
    }

    public function unarchive(Scholarships $scholarship)
    {
        $this->authorizeOwner($scholarship);

        if (! $scholarship->isArchived()) {
            return back()->with('error', 'Beasiswa ini tidak sedang diarsipkan.');
        }

        $scholarship->unarchive();

        return redirect()->route('penyalur.beasiswa.show', $scholarship->id)
            ->with('success', 'Beasiswa dikembalikan dari arsip.');
    }

    /**
     * Remove the specified scholarship from storage.
     */
    public function destroy(Scholarships $scholarship)
    {
        $this->authorizeOwner($scholarship);

        if ($scholarship->isSuspended()) {
            return back()->with('error', Scholarships::SUSPENDED_MESSAGE);
        }

        if ($scholarship->hasApplicants()) {
            return back()->with('error', 'Beasiswa ini sudah punya pelamar, jadi tidak bisa dihapus. Data lamaran dan dokumen mereka harus tetap tersimpan.');
        }

        // Hapus hanya untuk Draft. Beasiswa yang pernah tayang diarsipkan (docs/penyalur.md §4.1).
        if ($scholarship->status !== 'Draft') {
            return back()->with('error', 'Beasiswa yang sudah pernah tayang tidak bisa dihapus. Arsipkan saja supaya tidak muncul di daftar utama.');
        }

        $scholarship->delete();

        return redirect()->route('penyalur.beasiswa')
            ->with('success', 'Beasiswa berhasil dihapus.');
    }

    /**
     * Pratinjau halaman beasiswa persis seperti yang dilihat penerima (docs/penyalur.md §4.1).
     * Memakai view penerima yang sama, dengan tombol lamar dimatikan.
     */
    public function preview(Scholarships $scholarship)
    {
        $this->authorizeOwner($scholarship);

        $scholarship->load([
            'penyalur.penyalurProfile',
            'criteria.ranges',
            'criteria.proofDocument',
            'documents',
            'faqs' => fn ($q) => $q->orderBy('order'),
        ]);

        return view('penerima.beasiswa.show', [
            'scholarship' => $scholarship,
            'userApplication' => null,
            'eligibilityFailures' => [],
            'missingProfile' => [],
            'isPreview' => true,
        ]);
    }

    /** Duplikat beasiswa sebagai Draft untuk periode berikutnya (docs/penyalur.md §4.1). */
    public function duplicate(Scholarships $scholarship)
    {
        $this->authorizeOwner($scholarship);

        $copy = DB::transaction(fn () => $scholarship->duplicate());

        return redirect()->route('penyalur.beasiswa.edit', $copy->id)
            ->with('success', 'Salinan beasiswa dibuat sebagai draft. Cek jadwal pendaftaran dan tanggal pengumumannya dulu sebelum diterbitkan.');
    }

    /**
     * Simpan FAQ beasiswa dengan pola sync (docs/penyalur.md §4.1). FAQ tetap boleh diubah
     * setelah ada pelamar karena tidak mengubah aturan main.
     */
    public function storeFaqs(Request $request, Scholarships $scholarship)
    {
        $this->authorizeOwner($scholarship);

        if ($scholarship->isSuspended()) {
            return back()->with('error', Scholarships::SUSPENDED_MESSAGE);
        }

        $validated = $request->validate([
            'faqs' => ['array', 'max:30'],
            'faqs.*.id' => ['nullable', 'integer'],
            'faqs.*.question' => ['required', 'string', 'max:255'],
            'faqs.*.answer' => ['required', 'string', 'max:2000'],
        ], [
            'faqs.max' => 'Maksimal 30 pertanyaan.',
            'faqs.*.question.required' => 'Pertanyaan wajib diisi.',
            'faqs.*.question.max' => 'Pertanyaan maksimal 255 karakter.',
            'faqs.*.answer.required' => 'Jawaban wajib diisi.',
            'faqs.*.answer.max' => 'Jawaban maksimal 2.000 karakter.',
        ]);

        DB::transaction(function () use ($scholarship, $validated) {
            $keptIds = [];

            foreach (array_values($validated['faqs'] ?? []) as $index => $faq) {
                $keptIds[] = $scholarship->faqs()->updateOrCreate(
                    ['id' => $faq['id'] ?? null, 'scholarship_id' => $scholarship->id],
                    ['question' => $faq['question'], 'answer' => $faq['answer'], 'order' => $index],
                )->id;
            }

            $scholarship->faqs()->whereNotIn('id', $keptIds)->delete();
        });

        return redirect()->route('penyalur.beasiswa.show', $scholarship->id)
            ->with('success', 'FAQ beasiswa tersimpan.');
    }

    /** Aturan validasi form buat/edit beasiswa. */
    private function rules(): array
    {
        return [
            'name'                  => ['required', 'string', 'max:150'],
            'category'              => ['required', Rule::in(['Internal', 'Eksternal', 'Prestasi', 'Sosial'])],
            'education_level'       => ['required', Rule::in(['all', 'sd', 'smp', 'sma', 'd3', 's1', 's2', 's3'])],
            'description'           => ['nullable', 'string'],
            'benefit_amount'        => ['nullable', 'numeric', 'min:0'],
            'benefit_period'        => ['nullable', Rule::in(['monthly', 'per_semester', 'yearly', 'once'])],
            'benefit_total_periods' => ['required', 'integer', 'min:1', 'max:120'],
            'benefit_detail'        => ['nullable', 'string'],
            'quota'                 => ['required', 'integer', 'min:1'],
            'start_date'            => ['required', 'date'],
            'end_date'              => ['required', 'date', 'after_or_equal:start_date'],
            'announcement_date'     => ['nullable', 'date', 'after_or_equal:end_date'],
            'has_extra_stage'       => ['boolean'],
            'offer_response_days'   => ['required', 'integer', Rule::in(Scholarships::OFFER_RESPONSE_DAY_OPTIONS)],
            // Syarat kelayakan (docs/penyalur.md §4.1), semuanya opsional
            'min_gpa'               => ['nullable', 'numeric', 'min:0', 'max:4'],
            'min_semester'          => ['nullable', 'integer', 'min:1', 'max:14'],
            'max_semester'          => ['nullable', 'integer', 'min:1', 'max:14', 'gte:min_semester'],
            'min_age'               => ['nullable', 'integer', 'min:5', 'max:60'],
            'max_age'               => ['nullable', 'integer', 'min:5', 'max:60', 'gte:min_age'],
            'allowed_provinces'     => ['nullable', 'array'],
            'allowed_provinces.*'   => ['string', Rule::in(PenerimaProfile::PROVINCES)],
        ];
    }

    private function messages(): array
    {
        return [
            'name.required'                    => 'Nama beasiswa wajib diisi.',
            'name.max'                         => 'Nama beasiswa maksimal 150 karakter.',
            'category.required'                => 'Kategori wajib dipilih.',
            'category.in'                      => 'Kategori tidak valid.',
            'education_level.required'         => 'Jenjang pendidikan wajib dipilih.',
            'education_level.in'               => 'Jenjang pendidikan tidak valid.',
            'benefit_amount.numeric'           => 'Nominal dana harus berupa angka.',
            'benefit_amount.min'               => 'Nominal dana tidak boleh negatif.',
            'benefit_period.in'                => 'Periode pencairan tidak valid.',
            'benefit_total_periods.required'   => 'Jumlah pencairan wajib diisi.',
            'benefit_total_periods.min'        => 'Jumlah pencairan minimal 1 kali.',
            'benefit_total_periods.max'        => 'Jumlah pencairan maksimal 120 kali.',
            'quota.required'                   => 'Kuota penerima wajib diisi.',
            'quota.integer'                    => 'Kuota harus berupa angka.',
            'quota.min'                        => 'Kuota minimal 1 orang.',
            'start_date.required'              => 'Tanggal mulai wajib diisi.',
            'start_date.date'                  => 'Format tanggal mulai tidak valid.',
            'end_date.required'                => 'Tanggal selesai wajib diisi.',
            'end_date.date'                    => 'Format tanggal selesai tidak valid.',
            'end_date.after_or_equal'          => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'announcement_date.date'           => 'Format tanggal pengumuman tidak valid.',
            'announcement_date.after_or_equal' => 'Tanggal pengumuman tidak boleh sebelum tanggal selesai.',
            'offer_response_days.required'     => 'Batas waktu konfirmasi wajib dipilih.',
            'offer_response_days.in'           => 'Batas waktu konfirmasi tidak valid.',
            'min_gpa.max'                      => 'IPK minimal maksimal 4,00.',
            'min_gpa.numeric'                  => 'IPK minimal harus berupa angka.',
            'max_semester.gte'                 => 'Semester maksimal tidak boleh lebih kecil dari semester minimal.',
            'max_age.gte'                      => 'Usia maksimal tidak boleh lebih kecil dari usia minimal.',
            'allowed_provinces.*.in'           => 'Ada provinsi yang tidak dikenal.',
        ];
    }

    /** Checkbox yang tidak dicentang tidak terkirim, jadi isi nilai kosongnya di sini. */
    private function normalizeEligibility(array $validated): array
    {
        $validated['has_extra_stage'] = (bool) ($validated['has_extra_stage'] ?? false);
        $validated['allowed_provinces'] = ($validated['allowed_provinces'] ?? []) ?: null;

        foreach (['min_gpa', 'min_semester', 'max_semester', 'min_age', 'max_age'] as $field) {
            $validated[$field] ??= null;
        }

        return $validated;
    }

    /**
     * Pastikan hanya penyalur pemilik yang bisa akses.
     */
    private function authorizeOwner(Scholarships $scholarship): void
    {
        if ($scholarship->penyalur_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki akses ke beasiswa ini.');
        }
    }
}
