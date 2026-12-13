<?php

namespace App\Models;

use App\Support\UserNotice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class Scholarships extends Model
{
    protected $table = 'scholarships';

    protected $guarded = [];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'announcement_date' => 'date',
        'taken_down_at' => 'datetime',
        'taken_down_with_account' => 'boolean',
        'submitted_for_review_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'published_at' => 'datetime',
        'closed_at' => 'datetime',
        'archived_at' => 'datetime',
        'has_extra_stage' => 'boolean',
        'results_finalized_at' => 'datetime',
        'announced_at' => 'datetime',
        'min_gpa' => 'decimal:2',
        'allowed_provinces' => 'array',
    ];

    /**
     * Field yang masih boleh diubah setelah ada pelamar (docs/penyalur.md §4.1). end_date hanya boleh diperpanjang.
     * Syarat kelayakan, tahap lanjutan, dan jumlah pencairan ikut aturan main, jadi dikunci.
     */
    public const EDITABLE_WITH_APPLICANTS = ['description', 'benefit_detail', 'announcement_date', 'end_date', 'offer_response_days'];

    /** Pilihan batas waktu penerima menjawab tawaran (hari). */
    public const OFFER_RESPONSE_DAY_OPTIONS = [3, 5, 7, 14];

    /** Pesan untuk penyalur saat mencoba mengubah beasiswa yang ditangguhkan admin. */
    public const SUSPENDED_MESSAGE = 'Beasiswa ini lagi ditangguhkan admin Scholr, jadi belum bisa diubah. Cek notifikasimu untuk alasannya.';

    public const CATEGORIES = ['Internal', 'Eksternal', 'Prestasi', 'Sosial'];

    public const EDUCATION_LABELS = [
        'sd' => 'SD', 'smp' => 'SMP', 'sma' => 'SMA', 'd3' => 'D3', 's1' => 'S1', 's2' => 'S2', 's3' => 'S3', 'all' => 'Semua jenjang',
    ];

    private const PERIOD_LABELS = ['monthly' => 'per bulan', 'per_semester' => 'per semester', 'yearly' => 'per tahun', 'once' => 'sekali'];

    /* ------------------------------------------------------------------
     | Tampilan untuk pelamar (docs/penerima.md §4.3)
     * ------------------------------------------------------------------ */

    /** Nama lembaga penyalur, jatuh ke nama akun kalau profil lembaga belum diisi. */
    public function organizationName(): string
    {
        return $this->penyalur?->penyalurProfile?->organization_name ?: ($this->penyalur?->name ?? '-');
    }

    /** Penyalur sudah diverifikasi admin (badge terverifikasi, docs/penyalur.md §4.6). */
    public function isVerifiedProvider(): bool
    {
        return $this->penyalur?->penyalurProfile?->verification_status === 'verified';
    }

    public function educationLabel(): string
    {
        return self::EDUCATION_LABELS[$this->education_level] ?? '-';
    }

    /** Nominal dana, mis. "Rp 1.500.000 per bulan". Null kalau penyalur tidak mengisi nominal. */
    public function benefitLabel(): ?string
    {
        if (! $this->benefit_amount) {
            return null;
        }

        $amount = $this->benefit_currency === 'USD'
            ? 'USD '.number_format((float) $this->benefit_amount, 0, '.', ',')
            : 'Rp '.number_format((float) $this->benefit_amount, 0, ',', '.');

        return trim($amount.' '.(self::PERIOD_LABELS[$this->benefit_period] ?? ''));
    }

    /**
     * Beasiswa yang tampil ke pelamar & publik, dengan filter dari query string:
     * q (nama/lembaga), jenjang, kategori, open=1 (sedang dibuka), sort=deadline|terbaru.
     */
    public function scopeBrowse($query, array $filters)
    {
        $query->where('status', 'Aktif')->with('penyalur.penyalurProfile');

        $jenjang = strtolower((string) ($filters['jenjang'] ?? ''));
        if ($jenjang !== '' && $jenjang !== 'all' && isset(self::EDUCATION_LABELS[$jenjang])) {
            $query->whereIn('education_level', [$jenjang, 'all']);
        }

        if (in_array($filters['kategori'] ?? null, self::CATEGORIES, true)) {
            $query->where('category', $filters['kategori']);
        }

        if (! empty($filters['open'])) {
            $query->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today());
        }

        if (filled($filters['q'] ?? null)) {
            $q = $filters['q'];
            $query->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")
                ->orWhereHas('penyalur.penyalurProfile', fn ($p) => $p->where('organization_name', 'like', "%{$q}%")));
        }

        return ($filters['sort'] ?? null) === 'deadline'
            ? $query->whereDate('end_date', '>=', today())->orderBy('end_date')
            : $query->orderByDesc('created_at');
    }

    /** Pendaftaran sedang dibuka hari ini. */
    public function isOpen(): bool
    {
        return $this->status === 'Aktif'
            && $this->start_date?->lte(now())
            && $this->end_date?->endOfDay()->isFuture();
    }

    /** Sisa hari sampai pendaftaran tutup (hari terakhir dihitung), null kalau sudah tutup. */
    public function daysLeft(): ?int
    {
        if (! $this->end_date || $this->end_date->endOfDay()->isPast()) {
            return null;
        }

        return (int) ceil(now()->diffInDays($this->end_date->endOfDay()));
    }

    public function isSuspended(): bool
    {
        return $this->status === 'Ditangguhkan';
    }

    /**
     * Mode moderasi "sebelum tayang" (docs/admin.md §2.2): beasiswa penyalur ini harus disetujui admin dulu
     * sebelum bisa Aktif, karena mode platform "sebelum tayang" atau penyalurnya ditandai wajib review.
     */
    public static function needsReviewFor(User $penyalur): bool
    {
        return Setting::moderationMode() === 'sebelum_tayang'
            || (bool) $penyalur->penyalurProfile?->requires_review;
    }

    public function isAwaitingReview(): bool
    {
        return $this->review_status === 'menunggu';
    }

    public function reviewedBy()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function takenDownBy()
    {
        return $this->belongsTo(User::class, 'taken_down_by');
    }

    /** Semua user yang pernah melamar beasiswa ini. */
    public function applicantUsers()
    {
        return User::whereIn('id', $this->applications()->pluck('user_id'))->get();
    }

    /**
     * Tangguhkan beasiswa (docs/admin.md §2.2): tidak tampil ke pelamar dan tidak bisa diubah penyalur.
     * Data tidak dihapus. Panggil di dalam transaksi.
     *
     * @param  bool  $withAccount  true kalau ikut ditangguhkan karena akun penyalurnya di-suspend;
     *                             penyalur tidak dikirimi notifikasi terpisah karena sudah dapat kabar suspend akun.
     */
    public function takeDown(string $reason, bool $withAccount = false): void
    {
        $this->update([
            'status_before_takedown' => $this->status,
            'status' => 'Ditangguhkan',
            'takedown_reason' => $reason,
            'taken_down_at' => now(),
            'taken_down_by' => Auth::id(),
            'taken_down_with_account' => $withAccount,
        ]);

        AdminActivityLog::record('beasiswa.tangguhkan', 'beasiswa', $this->id, $this->name, $reason, [
            'status_sebelumnya' => $this->status_before_takedown,
            'karena_suspend_akun' => $withAccount,
        ]);

        if (! $withAccount && $this->penyalur) {
            UserNotice::send(
                $this->penyalur,
                'scholarship_suspended',
                'Beasiswamu ditangguhkan',
                "\"{$this->name}\" ditangguhkan admin Scholr. Selama ditangguhkan, beasiswa ini tidak tampil untuk pelamar dan belum bisa kamu ubah.",
                reason: $reason,
                actionUrl: route('penyalur.beasiswa.show', $this->id),
                actionLabel: 'Lihat beasiswa',
                data: ['scholarship_id' => $this->id],
            );
        }

        UserNotice::send(
            $this->applicantUsers(),
            'scholarship_suspended',
            'Beasiswa yang kamu lamar ditangguhkan',
            "\"{$this->name}\" lagi ditangguhkan admin Scholr. Lamaranmu tetap tersimpan, dan kamu bakal dikabari lagi begitu ada keputusan.",
            reason: $reason,
            actionUrl: route('penerima.lamaran.index'),
            actionLabel: 'Lihat lamaranku',
            data: ['scholarship_id' => $this->id],
        );
    }

    /**
     * Pulihkan beasiswa ke status sebelum ditangguhkan. Panggil di dalam transaksi.
     */
    public function restoreFromTakedown(?string $note = null, bool $withAccount = false): void
    {
        $this->update([
            'status' => $this->status_before_takedown ?: 'Draft',
            'status_before_takedown' => null,
            'takedown_reason' => null,
            'taken_down_at' => null,
            'taken_down_by' => null,
            'taken_down_with_account' => false,
        ]);

        AdminActivityLog::record('beasiswa.pulihkan', 'beasiswa', $this->id, $this->name, $note, [
            'karena_akun_diaktifkan' => $withAccount,
        ]);

        if (! $withAccount && $this->penyalur) {
            UserNotice::send(
                $this->penyalur,
                'scholarship_restored',
                'Beasiswamu sudah dipulihkan',
                "\"{$this->name}\" sudah dipulihkan admin Scholr dan kembali seperti sebelum ditangguhkan.",
                reason: $note,
                actionUrl: route('penyalur.beasiswa.show', $this->id),
                actionLabel: 'Lihat beasiswa',
                data: ['scholarship_id' => $this->id],
            );
        }

        UserNotice::send(
            $this->applicantUsers(),
            'scholarship_restored',
            'Beasiswa yang kamu lamar sudah dipulihkan',
            "\"{$this->name}\" sudah dipulihkan admin Scholr. Proses lamaranmu lanjut seperti biasa.",
            actionUrl: route('penerima.lamaran.index'),
            actionLabel: 'Lihat lamaranku',
            data: ['scholarship_id' => $this->id],
        );
    }

    public function applications()
    {
        return $this->hasMany(Application::class, 'scholarship_id');
    }

    /**
     * Beasiswa yang sudah punya lamaran tidak boleh dihapus, dan kriteria serta dokumen syaratnya
     * dikunci (docs/penyalur.md §3.4, §3.5). Lamaran berstatus draft ikut dihitung karena nilai
     * kriterianya ikut terhapus lewat cascade.
     */
    public function hasApplicants(): bool
    {
        return $this->applications()->exists();
    }

    /* ------------------------------------------------------------------
     | Siklus hidup: Draft → (review admin) → Aktif → Seleksi → Selesai → Diarsipkan
     | docs/penyalur.md §4.1. Status tidak lagi dipilih bebas di form edit.
     * ------------------------------------------------------------------ */

    /**
     * Syarat sebelum beasiswa bisa diterbitkan. Tiap item: label, ok, hint (apa yang kurang), url (tempat memperbaikinya).
     *
     * @return array<string, array{label: string, ok: bool, hint: ?string, url: string}>
     */
    public function publishChecklist(): array
    {
        $this->loadMissing('criteria.ranges', 'documents');

        $criteriaUrl = route('penyalur.beasiswa.criteria', $this->id);
        $editUrl = route('penyalur.beasiswa.edit', $this->id);

        $totalWeight = round((float) $this->criteria->sum('weight'), 2);
        $rangeWithoutOptions = $this->criteria
            ->filter(fn ($c) => $c->input_type === 'range' && $c->ranges->isEmpty())
            ->pluck('name');
        $requiredDocs = $this->documents->where('is_required', true)->count();

        $scheduleHint = match (true) {
            $this->end_date === null => 'Isi tanggal tutup pendaftaran.',
            $this->end_date->lt(today()) => 'Tanggal tutup pendaftaran sudah lewat. Mundurkan dulu tanggalnya.',
            $this->announcement_date !== null && $this->announcement_date->lt($this->end_date) => 'Tanggal pengumuman harus setelah pendaftaran ditutup.',
            default => null,
        };

        return [
            'kriteria' => [
                'label' => 'Kriteria penilaian dengan total bobot 100%',
                'ok' => $this->criteria->isNotEmpty() && $totalWeight === 100.0,
                'hint' => $this->criteria->isEmpty()
                    ? 'Belum ada kriteria.'
                    : ($totalWeight !== 100.0 ? "Total bobot sekarang {$totalWeight}%." : null),
                'url' => $criteriaUrl,
            ],
            'rentang' => [
                'label' => 'Setiap kriteria rentang punya pilihan nilai',
                'ok' => $rangeWithoutOptions->isEmpty(),
                'hint' => $rangeWithoutOptions->isNotEmpty()
                    ? 'Belum ada rentang untuk: '.$rangeWithoutOptions->join(', ').'.'
                    : null,
                'url' => $criteriaUrl,
            ],
            'dokumen' => [
                'label' => 'Minimal 1 dokumen syarat wajib',
                'ok' => $requiredDocs > 0,
                'hint' => $requiredDocs === 0 ? 'Belum ada dokumen yang ditandai wajib.' : null,
                'url' => $criteriaUrl,
            ],
            'jadwal' => [
                'label' => 'Jadwal pendaftaran masih berlaku',
                'ok' => $scheduleHint === null,
                'hint' => $scheduleHint,
                'url' => $editUrl,
            ],
        ];
    }

    public function canPublish(): bool
    {
        return $this->status === 'Draft'
            && ! $this->isAwaitingReview()
            && collect($this->publishChecklist())->every(fn ($item) => $item['ok']);
    }

    /** Tandai sudah terbit. Dipanggil saat penyalur menerbitkan langsung atau admin menyetujui review. */
    public function markPublished(): void
    {
        $this->update(['status' => 'Aktif', 'published_at' => now()]);
    }

    /**
     * Tutup pendaftaran: Aktif → Seleksi. Dipanggil penyalur (tutup lebih awal) atau scheduler
     * saat end_date lewat. Penyalur dan pelamar diberi tahu.
     */
    public function closeRegistration(bool $automatic = false): void
    {
        $this->update(['status' => 'Seleksi', 'closed_at' => now()]);

        $applicantCount = $this->applications()->count();

        if ($automatic && $this->penyalur) {
            Notification::create([
                'user_id' => $this->penyalur_id,
                'type' => 'scholarship_closed',
                'title' => 'Pendaftaran sudah ditutup',
                'body' => "Pendaftaran \"{$this->name}\" ditutup otomatis karena sudah lewat tanggal tutup. Ada {$applicantCount} pelamar yang siap kamu seleksi.",
                'data' => ['scholarship_id' => $this->id, 'url' => route('penyalur.pelamar.show', $this->id)],
            ]);
        }

        foreach ($this->applications()->pluck('user_id')->unique() as $userId) {
            Notification::create([
                'user_id' => $userId,
                'type' => 'scholarship_closed',
                'title' => 'Pendaftaran beasiswa ditutup',
                'body' => "Pendaftaran \"{$this->name}\" sudah ditutup. Penyalur mulai menyeleksi lamaran, dan kamu bakal dikabari hasilnya.",
                'data' => ['scholarship_id' => $this->id],
            ]);
        }
    }

    public function isArchived(): bool
    {
        return $this->status === 'Diarsipkan';
    }

    /**
     * Arsip menggantikan hapus untuk beasiswa yang sudah tayang (docs/penyalur.md §3.4):
     * boleh untuk yang Selesai, atau yang tayang tapi belum punya pelamar. Beasiswa yang
     * masih menyeleksi pelamar tidak boleh diarsipkan supaya pelamarnya tidak terlantar.
     */
    public function canArchive(?bool $hasApplicants = null): bool
    {
        $hasApplicants ??= $this->hasApplicants();

        // Selesai baru boleh diarsipkan kalau tidak ada tawaran yang masih menunggu jawaban.
        return ($this->status === 'Selesai'
                && ! $this->applications()->whereIn('status', ['offered', 'waitlisted'])->exists())
            || (in_array($this->status, ['Aktif', 'Seleksi'], true) && ! $hasApplicants);
    }

    public function archive(): void
    {
        $this->update([
            'status_before_archive' => $this->status,
            'status' => 'Diarsipkan',
            'archived_at' => now(),
        ]);
    }

    public function unarchive(): void
    {
        $this->update([
            'status' => $this->status_before_archive ?: 'Selesai',
            'status_before_archive' => null,
            'archived_at' => null,
        ]);
    }

    /* ------------------------------------------------------------------
     | Penetapan, pengumuman, tawaran, cadangan (docs/penyalur.md §4.3)
     |
     | tetapkan → status lamaran disimpan (offered / waitlisted / rejected) tapi belum terlihat
     | pelamar → pada announcement_date diumumkan: tawaran mulai berjalan, semua dinotifikasi
     | → penerima menerima atau menolak → kursi kosong otomatis ditawarkan ke cadangan teratas
     | → cadangan yang tersisa ditolak final setelah kuota penuh terkonfirmasi.
     * ------------------------------------------------------------------ */

    public function isFinalized(): bool
    {
        return $this->results_finalized_at !== null;
    }

    public function isAnnounced(): bool
    {
        return $this->announced_at !== null;
    }

    /** Tanggal hasil akan diumumkan: announcement_date, atau langsung kalau tanggalnya kosong/sudah lewat. */
    public function announcementDue(): bool
    {
        return $this->announcement_date === null || $this->announcement_date->lte(today());
    }

    /**
     * Simpan hasil penetapan. Terpilih jadi tawaran, kandidat lain jadi cadangan sesuai urutan,
     * sisanya ditolak. Belum ada yang dinotifikasi sampai pengumuman. Panggil di dalam transaksi.
     *
     * @param  array<int>  $selectedIds  lamaran terpilih (≤ kuota)
     * @param  \Illuminate\Support\Collection<Application>  $candidates  kandidat urut ranking (termasuk yang terpilih)
     * @param  \Illuminate\Support\Collection<Application>  $others  lamaran lain yang ikut seleksi tapi bukan kandidat
     */
    public function finalizeResults(array $selectedIds, $candidates, $others, ?string $rejectionMessage): void
    {
        $position = 0;

        foreach ($candidates as $app) {
            if (in_array($app->id, $selectedIds, true)) {
                $app->moveTo('offered', 'Terpilih sebagai penerima. Tawaran dikirim saat pengumuman.');
            } else {
                $app->waitlist_position = ++$position;
                $app->moveTo('waitlisted', "Masuk daftar cadangan nomor {$position}.");
            }
        }

        foreach ($others as $app) {
            $app->moveTo('rejected', 'Tidak lolos seleksi.');
        }

        $this->update([
            'status' => 'Selesai',
            'results_finalized_at' => now(),
            'rejection_message' => $rejectionMessage ?: null,
        ]);
    }

    /**
     * Umumkan hasil ke pelamar: tawaran mulai berjalan dan semua pelamar yang ikut seleksi dinotifikasi.
     * Dipanggil saat penetapan (kalau tanggal pengumuman sudah tiba) dan oleh scheduler tiap jam.
     */
    public function announceResults(): void
    {
        if (! $this->isFinalized() || $this->isAnnounced()) {
            return;
        }

        $this->update(['announced_at' => now()]);

        $applications = $this->applications()->with('user')
            ->whereIn('status', ['offered', 'waitlisted', 'rejected'])
            ->whereNull('disqualified_at')
            ->get();

        foreach ($applications as $app) {
            match ($app->status) {
                'offered' => $app->startOffer(),
                'waitlisted' => $app->notifyWaitlisted(),
                'rejected' => $app->notifyRejected(),
            };
        }

        Notification::create([
            'user_id' => $this->penyalur_id,
            'type' => 'results_announced',
            'title' => 'Hasil seleksi sudah diumumkan',
            'body' => "Hasil \"{$this->name}\" sudah dikirim ke pelamar. Penerima punya {$this->offer_response_days} hari untuk menjawab tawaran.",
            'data' => ['scholarship_id' => $this->id, 'url' => route('penyalur.pelamar.ranking', $this->id)],
        ]);
    }

    /** Umumkan kalau penetapan sudah ada dan tanggal pengumumannya sudah tiba. */
    public function announceIfDue(): void
    {
        if ($this->isFinalized() && ! $this->isAnnounced() && $this->announcementDue()) {
            DB::transaction(fn () => $this->announceResults());
        }
    }

    /**
     * Kandidat penerima setelah tahap lanjutan: anggota shortlist yang tidak gagal di tahap mana pun,
     * urut ranking. $applications harus memuat relasi stageResults.
     */
    public function stageCandidates($applications)
    {
        return $applications->where('status', 'shortlisted')
            ->reject(fn ($app) => $app->stageResults->contains('result', 'tidak_lolos'))
            ->values();
    }

    /** Semua anggota shortlist sudah punya hasil di setiap tahap, dan minimal ada satu tahap. */
    public function stagesComplete($applications): bool
    {
        $this->loadMissing('stages');
        $stageIds = $this->stages->pluck('id');

        if ($stageIds->isEmpty()) {
            return false;
        }

        return $applications->where('status', 'shortlisted')->every(
            fn ($app) => $stageIds->diff($app->stageResults->pluck('selection_stage_id'))->isEmpty()
        );
    }

    /**
     * Isi kursi kosong dari daftar cadangan. Kalau kuota sudah penuh terkonfirmasi,
     * cadangan yang tersisa ditolak final. Dipanggil setiap ada tawaran yang ditolak, kedaluwarsa, atau diterima.
     */
    public function fillOpenSlots(): void
    {
        if (! $this->isAnnounced()) {
            return;
        }

        $taken = $this->applications()->whereIn('status', ['offered', 'accepted', 'terminated'])->count();
        $openSlots = max(0, (int) $this->quota - $taken);

        $waitlist = $this->applications()->with('user')
            ->where('status', 'waitlisted')
            ->orderBy('waitlist_position')
            ->get();

        foreach ($waitlist->take($openSlots) as $app) {
            $app->moveTo('offered', 'Naik dari daftar cadangan karena ada kursi kosong.');
            $app->startOffer(fromWaitlist: true);
        }

        // Cadangan yang tersisa baru ditolak final setelah kuota penuh terkonfirmasi.
        $accepted = $this->applications()->whereIn('status', ['accepted', 'terminated'])->count();

        if ($accepted >= (int) $this->quota) {
            foreach ($waitlist->slice($openSlots) as $app) {
                $app->moveTo('rejected', 'Kuota penerima sudah penuh terkonfirmasi.');
                $app->notifyRejected();
            }
        }
    }

    /* ------------------------------------------------------------------
     | Syarat kelayakan (docs/penyalur.md §4.1). Berbeda dengan kriteria SPK: ini filter wajib,
     | pelamar yang tidak memenuhi tidak bisa melamar.
     * ------------------------------------------------------------------ */

    public function hasEligibilityRules(): bool
    {
        return $this->min_gpa !== null || $this->min_semester !== null || $this->max_semester !== null
            || $this->min_age !== null || $this->max_age !== null || ! empty($this->allowed_provinces);
    }

    /** Daftar syarat dalam kalimat pendek, untuk ditampilkan ke pelamar dan penyalur. */
    public function eligibilityRules(): array
    {
        $rules = [];

        if ($this->min_gpa !== null) {
            $rules[] = 'IPK minimal '.number_format((float) $this->min_gpa, 2, ',', '');
        }
        if ($this->min_semester !== null || $this->max_semester !== null) {
            $rules[] = match (true) {
                $this->min_semester !== null && $this->max_semester !== null => "Semester {$this->min_semester} sampai {$this->max_semester}",
                $this->min_semester !== null => "Minimal semester {$this->min_semester}",
                default => "Maksimal semester {$this->max_semester}",
            };
        }
        if ($this->min_age !== null || $this->max_age !== null) {
            $rules[] = match (true) {
                $this->min_age !== null && $this->max_age !== null => "Usia {$this->min_age} sampai {$this->max_age} tahun",
                $this->min_age !== null => "Usia minimal {$this->min_age} tahun",
                default => "Usia maksimal {$this->max_age} tahun",
            };
        }
        if (! empty($this->allowed_provinces)) {
            $rules[] = 'Domisili di '.implode(', ', $this->allowed_provinces);
        }

        return $rules;
    }

    /**
     * Syarat yang belum dipenuhi profil pelamar. Kosong = boleh melamar.
     * Data profil yang belum diisi dianggap belum memenuhi, dengan pesan untuk melengkapinya.
     */
    public function eligibilityFailures(?PenerimaProfile $profile): array
    {
        $failures = [];
        $missing = 'belum ada di profilmu. Lengkapi profil dulu, ya.';

        // Jenjang pendidikan (docs/penerima.md §4.4)
        if ($this->education_level && $this->education_level !== 'all') {
            if (! $profile?->education_level) {
                $failures[] = "Jenjang pendidikan {$missing}";
            } elseif ($profile->education_level !== $this->education_level) {
                $failures[] = 'Beasiswa ini khusus jenjang '.$this->educationLabel().'.';
            }
        }

        if ($this->min_gpa !== null) {
            if ($profile?->gpa === null) {
                $failures[] = "IPK {$missing}";
            } elseif ((float) $profile->gpa < (float) $this->min_gpa) {
                $failures[] = 'IPK kamu di bawah minimal '.number_format((float) $this->min_gpa, 2, ',', '').'.';
            }
        }

        if ($this->min_semester !== null || $this->max_semester !== null) {
            $semester = $profile?->semester;
            if ($semester === null) {
                $failures[] = "Semester {$missing}";
            } elseif (($this->min_semester !== null && $semester < $this->min_semester)
                || ($this->max_semester !== null && $semester > $this->max_semester)) {
                $failures[] = "Semestermu ({$semester}) di luar yang diminta.";
            }
        }

        if ($this->min_age !== null || $this->max_age !== null) {
            $age = $profile?->birth_date?->age;
            if ($age === null) {
                $failures[] = "Tanggal lahir {$missing}";
            } elseif (($this->min_age !== null && $age < $this->min_age)
                || ($this->max_age !== null && $age > $this->max_age)) {
                $failures[] = "Usiamu ({$age} tahun) di luar yang diminta.";
            }
        }

        if (! empty($this->allowed_provinces)) {
            if (! $profile?->province) {
                $failures[] = "Provinsi domisili {$missing}";
            } elseif (! in_array($profile->province, $this->allowed_provinces, true)) {
                $failures[] = 'Beasiswa ini khusus untuk domisili '.implode(', ', $this->allowed_provinces).'.';
            }
        }

        return $failures;
    }

    /**
     * Salinan beasiswa sebagai Draft untuk periode berikutnya: data, syarat kelayakan, kriteria + rentang,
     * dokumen syarat, dan FAQ. Laporan monitoring tidak ikut. Jadwal diisi sementara (pendaftaran 30 hari
     * mulai hari ini) karena kolomnya wajib; checklist terbitkan tetap meminta penyalur mengeceknya lewat form edit.
     */
    public function duplicate(): self
    {
        $this->loadMissing('criteria.ranges', 'documents', 'faqs');

        $copy = $this->replicate([
            'status', 'status_before_takedown', 'status_before_archive', 'taken_down_at', 'taken_down_reason',
            'taken_down_with_account', 'review_status', 'review_note', 'submitted_for_review_at', 'reviewed_at',
            'published_at', 'closed_at', 'archived_at', 'results_finalized_at', 'announced_at', 'rejection_message',
            'announcement_date', 'saw_calculated_at',
        ]);
        $copy->name = $this->name.' (salinan)';
        $copy->status = 'Draft';
        $copy->start_date = today();
        $copy->end_date = today()->addDays(30);
        $copy->save();

        $columns = fn (Model $row, string $foreignKey) => collect($row->getAttributes())
            ->except(['id', $foreignKey, 'created_at', 'updated_at'])->all();

        foreach ($this->criteria as $criteria) {
            $newCriteria = $copy->criteria()->create($columns($criteria, 'scholarship_id'));
            foreach ($criteria->ranges as $range) {
                $newCriteria->ranges()->create($columns($range, 'criteria_id'));
            }
        }

        foreach ($this->documents as $document) {
            $copy->documents()->create($columns($document, 'scholarship_id'));
        }

        foreach ($this->faqs as $faq) {
            $copy->faqs()->create($columns($faq, 'scholarship_id'));
        }

        return $copy;
    }

    public function stages()
    {
        return $this->hasMany(SelectionStage::class, 'scholarship_id')->orderBy('scheduled_at');
    }

    public function monitoringRequirements()
    {
        return $this->hasMany(MonitoringRequirement::class, 'scholarship_id')->orderBy('due_date');
    }

    public function faqs()
    {
        return $this->hasMany(ScholarshipFaq::class, 'scholarship_id');
    }

    public function penyalur()
    {
        return $this->belongsTo(User::class, 'penyalur_id');
    }

    public function documentTemplates()
    {
        return $this->hasMany(ScholarshipDocument::class, 'scholarship_id');
    }
    public function documents()
    {
        return $this->hasMany(ScholarshipDocument::class, 'scholarship_id');
    }

    public function criteria()
    {
        return $this->hasMany(ScholarshipCriteria::class, 'scholarship_id');
    }
}
