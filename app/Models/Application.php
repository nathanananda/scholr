<?php

namespace App\Models;

use App\Support\UserNotice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class Application extends Model
{
    protected $table = 'applications';

    protected $fillable = [
        'user_id',
        'scholarship_id',
        'status',
        'submitted_at',
        'consented_at',
        'data',
        'disqualified_reason',
        'disqualified_at',
        'waitlist_position',
        'offer_expires_at',
        'responded_at',
        'terminated_reason',
        'terminated_at',
    ];

    protected $casts = [
        'data' => 'array',
        'submitted_at' => 'datetime',
        'consented_at' => 'datetime',
        'disqualified_at' => 'datetime',
        'offer_expires_at' => 'datetime',
        'responded_at' => 'datetime',
        'terminated_at' => 'datetime',
    ];

    /** Status lamaran yang masih bisa digugurkan (belum ada keputusan akhir). */
    public const DISQUALIFIABLE_STATUSES = ['submitted', 'under_review', 'shortlisted'];

    /** Hasil seleksi yang disembunyikan dari pelamar sampai tanggal pengumuman (docs/penyalur.md §4.3). */
    public const RESULT_STATUSES = ['offered', 'waitlisted', 'accepted', 'declined', 'rejected'];

    /** Lamaran yang sudah jadi penerima beasiswa (dapat jadwal pencairan dan wajib lapor monitoring). */
    public const RECIPIENT_STATUSES = ['accepted', 'terminated'];

    /**
     * Status yang boleh dilihat pelamar. Sebelum diumumkan, hasil seleksi tampil sebagai "lagi diseleksi".
     */
    public function publicStatus(): string
    {
        if (in_array($this->status, self::RESULT_STATUSES, true)
            && $this->disqualified_at === null
            && ! $this->scholarship?->isAnnounced()) {
            return 'under_review';
        }

        return $this->status;
    }

    /**
     * Samarkan hasil seleksi yang belum diumumkan untuk tampilan pelamar (hanya di memori, jangan di-save).
     * Dipakai controller penerima supaya semua view otomatis memakai status yang boleh dilihat.
     */
    public static function maskForApplicant(iterable $applications): void
    {
        foreach ($applications as $application) {
            $application->setAttribute('status', $application->publicStatus());
            // Skor & ranking baru boleh terlihat setelah diumumkan, apa pun statusnya (termasuk shortlisted)
            if (! $application->scholarship?->isAnnounced()) {
                $application->setAttribute('saw_score', null);
                $application->setAttribute('saw_rank', null);
                $application->setAttribute('smart_score', null);
                $application->setAttribute('smart_rank', null);
            }
        }
    }

    /** Ubah status + catat di log status. */
    /** Status yang masih boleh ditarik pelamar (docs/penerima.md §4.4). */
    public const WITHDRAWABLE_STATUSES = ['draft', 'submitted', 'under_review'];

    /** Nomor lamaran untuk bukti lamaran, mis. SCH-2026-00042. Diturunkan dari id, jadi tidak perlu kolom. */
    public function number(): string
    {
        return 'SCH-'.($this->submitted_at ?? $this->created_at ?? now())->format('Y').'-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    /** Bukti lamaran: nomor + waktu kirim, in-app + email ke pelamar (docs/penerima.md §4.4). */
    public function sendReceipt(): void
    {
        UserNotice::send(
            $this->user,
            'application_submitted',
            "Lamaran terkirim: {$this->scholarship->name}",
            "Nomor lamaranmu {$this->number()}, dikirim ".$this->submitted_at->translatedFormat('d F Y, H:i').' WIB. Simpan nomor ini sebagai bukti. Penyalur akan mengecek dokumenmu dulu.',
            actionUrl: route('penerima.lamaran.show', $this->id),
            actionLabel: 'Lihat lamaran',
        );
    }

    /** Lamaran bisa ditarik selama pendaftaran masih dibuka dan belum ada keputusan. */
    public function canBeWithdrawn(): bool
    {
        return in_array($this->getOriginal('status'), self::WITHDRAWABLE_STATUSES, true)
            && $this->scholarship?->status === 'Aktif';
    }

    public function moveTo(string $status, string $note, ?int $changedBy = null): void
    {
        $this->status = $status;
        if ($status !== 'waitlisted') {
            $this->waitlist_position = null;
        }
        $this->save();

        ApplicationStatusLog::create([
            'application_id' => $this->id,
            'status' => $status,
            'changed_by' => $changedBy ?? Auth::id() ?? $this->scholarship->penyalur_id,
            'note' => $note,
        ]);
    }

    /* ------------------------------------------------------------------
     | Tawaran & cadangan (docs/penyalur.md §4.3)
     * ------------------------------------------------------------------ */

    /** Mulai hitung mundur tawaran dan kabari pelamar. */
    public function startOffer(bool $fromWaitlist = false): void
    {
        $scholarship = $this->scholarship;
        $this->update(['offer_expires_at' => now()->addDays((int) $scholarship->offer_response_days)->endOfDay()]);

        UserNotice::send(
            $this->user,
            'application_offered',
            $fromWaitlist ? 'Ada kursi untukmu dari daftar cadangan' : 'Selamat, kamu terpilih!',
            "Kamu terpilih sebagai penerima \"{$scholarship->name}\". Konfirmasi sebelum ".$this->offer_expires_at->translatedFormat('d M Y').'. Kalau tidak dijawab sampai tanggal itu, tawaran dianggap kamu tolak.',
            actionUrl: route('penerima.lamaran.show', $this->id),
            actionLabel: 'Jawab tawaran',
            data: ['application_id' => $this->id],
        );
    }

    public function notifyWaitlisted(): void
    {
        UserNotice::send(
            $this->user,
            'application_waitlisted',
            'Kamu masuk daftar cadangan',
            "Kamu ada di urutan cadangan nomor {$this->waitlist_position} untuk \"{$this->scholarship->name}\". Kalau ada penerima yang mundur, kursinya otomatis ditawarkan ke cadangan teratas dan kamu dikabari.",
            actionUrl: route('penerima.lamaran.show', $this->id),
            actionLabel: 'Lihat lamaran',
            data: ['application_id' => $this->id],
        );
    }

    public function notifyRejected(): void
    {
        $message = $this->scholarship->rejection_message;

        UserNotice::send(
            $this->user,
            'application_rejected',
            'Hasil seleksi beasiswa',
            "Lamaranmu untuk \"{$this->scholarship->name}\" belum lolos kali ini. Terima kasih sudah mendaftar.",
            reason: $message,
            actionUrl: route('penerima.lamaran.show', $this->id),
            actionLabel: 'Lihat lamaran',
            data: ['application_id' => $this->id],
            reasonLabel: 'Pesan dari penyalur',
        );
    }

    public function offerIsOpen(): bool
    {
        return $this->status === 'offered' && $this->offer_expires_at?->isFuture();
    }

    /** Penerima menerima tawaran: jadwal pencairan dibuat, penyalur dikabari. Panggil di dalam transaksi. */
    public function acceptOffer(): void
    {
        $this->responded_at = now();
        $this->moveTo('accepted', 'Penerima menerima tawaran beasiswa.', $this->user_id);

        Disbursement::scheduleFor($this);

        Notification::create([
            'user_id' => $this->scholarship->penyalur_id,
            'type' => 'offer_accepted',
            'title' => 'Penerima mengonfirmasi tawaran',
            'body' => "{$this->user->name} menerima tawaran \"{$this->scholarship->name}\".",
            'data' => ['scholarship_id' => $this->scholarship_id, 'url' => route('penyalur.penerima.index', $this->scholarship_id)],
        ]);

        $this->scholarship->fillOpenSlots();
    }

    /**
     * Penerima menolak tawaran, atau batas waktunya lewat. Kursinya pindah ke cadangan teratas.
     * Panggil di dalam transaksi.
     */
    public function declineOffer(bool $expired = false): void
    {
        $this->responded_at = now();
        $this->moveTo(
            'declined',
            $expired ? 'Tawaran tidak dijawab sampai batas waktu, dianggap menolak.' : 'Penerima menolak tawaran beasiswa.',
            $expired ? $this->scholarship->penyalur_id : $this->user_id,
        );

        if ($expired) {
            UserNotice::send(
                $this->user,
                'offer_expired',
                'Tawaran beasiswa sudah lewat',
                "Tawaran \"{$this->scholarship->name}\" tidak kamu jawab sampai batas waktunya, jadi dianggap kamu tolak.",
                actionUrl: route('penerima.lamaran.show', $this->id),
                actionLabel: 'Lihat lamaran',
                data: ['application_id' => $this->id],
            );
        }

        Notification::create([
            'user_id' => $this->scholarship->penyalur_id,
            'type' => 'offer_declined',
            'title' => $expired ? 'Tawaran tidak dijawab' : 'Penerima menolak tawaran',
            'body' => "{$this->user->name} ".($expired ? 'tidak menjawab' : 'menolak')." tawaran \"{$this->scholarship->name}\". Kursinya otomatis ditawarkan ke cadangan teratas kalau masih ada.",
            'data' => ['scholarship_id' => $this->scholarship_id, 'url' => route('penyalur.pelamar.ranking', $this->scholarship_id)],
        ]);

        $this->scholarship->fillOpenSlots();
    }

    /**
     * Tolak otomatis tawaran yang lewat batas waktu. Dipanggil scheduler tiap jam, dan juga saat
     * halaman ranking atau lamaran penerima dibuka, supaya tidak bergantung pada scheduler.
     */
    public static function expireOffers(?int $scholarshipId = null): int
    {
        $applications = static::with(['scholarship', 'user'])
            ->where('status', 'offered')
            ->whereNotNull('offer_expires_at')
            ->where('offer_expires_at', '<', now())
            ->when($scholarshipId, fn ($q) => $q->where('scholarship_id', $scholarshipId))
            ->get();

        foreach ($applications as $application) {
            DB::transaction(fn () => $application->declineOffer(expired: true));
        }

        return $applications->count();
    }

    /* ------------------------------------------------------------------
     | Setelah penetapan (docs/penyalur.md §4.4)
     * ------------------------------------------------------------------ */

    /**
     * Hentikan beasiswa penerima: pencairan yang belum jalan dibatalkan, alasan tercatat,
     * penerima dinotifikasi dan bisa banding lewat pusat laporan. Panggil di dalam transaksi.
     */
    public function terminate(string $reason): void
    {
        $this->forceFill(['terminated_reason' => $reason, 'terminated_at' => now()]);
        $this->moveTo('terminated', 'Beasiswa dihentikan: '.$reason);

        $this->disbursements()->where('status', 'scheduled')->update([
            'status' => 'cancelled',
            'cancelled_reason' => 'Beasiswa dihentikan penyalur.',
        ]);

        UserNotice::send(
            $this->user,
            'scholarship_terminated',
            'Beasiswamu dihentikan',
            "Penyalur menghentikan beasiswa \"{$this->scholarship->name}\" untukmu. Pencairan berikutnya dibatalkan. Kalau menurutmu keputusan ini keliru, kamu bisa mengajukan banding ke admin Scholr.",
            reason: $reason,
            actionUrl: route('laporan.create', ['kategori' => 'banding_penghentian']),
            actionLabel: 'Ajukan banding',
            data: ['application_id' => $this->id],
            reasonLabel: 'Alasan dari penyalur',
        );
    }

    /**
     * Gugur administrasi (docs/penyalur.md §4.2): lamaran dikeluarkan dari perhitungan SPK
     * dengan alasan yang terlihat oleh pelamar. Hasil SPK lama milik lamaran ini ikut dihapus
     * supaya tidak muncul di ranking. Panggil di dalam transaksi.
     *
     * @param  bool  $automatic  true kalau digugurkan sistem karena tenggat perbaikan lewat
     */
    public function disqualify(string $reason, bool $automatic = false): void
    {
        $this->forceFill([
            'status' => 'disqualified',
            'disqualified_reason' => $reason,
            'disqualified_at' => now(),
            'saw_score' => null,
            'saw_rank' => null,
            'smart_score' => null,
            'smart_rank' => null,
        ])->save();

        $this->sawResults()->delete();
        $this->smartResults()->delete();

        // changed_by wajib diisi; untuk pengguguran otomatis dicatat atas nama penyalur pemilik beasiswa
        ApplicationStatusLog::create([
            'application_id' => $this->id,
            'status' => 'disqualified',
            'changed_by' => $automatic ? $this->scholarship->penyalur_id : Auth::id(),
            'note' => ($automatic ? 'Gugur administrasi otomatis oleh sistem: ' : 'Gugur administrasi: ').$reason,
        ]);

        $scholarshipName = $this->scholarship?->name ?? 'beasiswa';

        UserNotice::send(
            $this->user,
            'application_disqualified',
            'Lamaranmu gugur administrasi',
            "Lamaranmu untuk \"{$scholarshipName}\" tidak bisa lanjut ke seleksi.",
            reason: $reason,
            actionUrl: route('penerima.lamaran.show', $this->id),
            actionLabel: 'Lihat lamaran',
            data: ['application_id' => $this->id],
            reasonLabel: 'Alasannya',
        );
    }

    /**
     * Gugurkan lamaran yang punya dokumen ditolak dan tenggat perbaikannya sudah lewat.
     * Dipanggil scheduler harian, dan juga sebelum penyalur membuka daftar pelamar atau
     * menjalankan SPK, supaya hasilnya tidak bergantung pada scheduler.
     *
     * @return int jumlah lamaran yang digugurkan
     */
    public static function disqualifyExpiredRevisions(?int $scholarshipId = null): int
    {
        $applications = static::query()
            ->whereIn('status', self::DISQUALIFIABLE_STATUSES)
            ->when($scholarshipId, fn ($q) => $q->where('scholarship_id', $scholarshipId))
            ->whereHas('documents', fn ($q) => $q->where('status', 'rejected')
                ->whereNotNull('revision_deadline')
                ->where('revision_deadline', '<', now()))
            ->with(['scholarship', 'documents' => fn ($q) => $q->where('status', 'rejected')
                ->whereNotNull('revision_deadline')
                ->where('revision_deadline', '<', now()), 'documents.template'])
            ->get();

        foreach ($applications as $application) {
            $doc = $application->documents->sortBy('revision_deadline')->first();
            $reason = sprintf(
                'Dokumen "%s" tidak diperbaiki sampai tenggat %s.',
                $doc->template?->name ?? 'persyaratan',
                $doc->revision_deadline->translatedFormat('d M Y, H:i')
            );

            DB::transaction(fn () => $application->disqualify($reason, automatic: true));
        }

        return $applications->count();
    }

    public function criteriaValues()
    {
        return $this->hasMany(ApplicationCriteriaValue::class);
    }

    public function sawResults()
    {
        return $this->hasMany(SawResult::class, 'application_id');
    }

    public function smartResults()
    {
        return $this->hasMany(SmartResult::class, 'application_id');
    }

    public function documents()
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scholarship()
    {
        return $this->belongsTo(Scholarships::class);
    }

    public function stageResults()
    {
        return $this->hasMany(SelectionStageResult::class);
    }

    public function disbursements()
    {
        return $this->hasMany(Disbursement::class)->orderBy('period_number');
    }

    public function monitoringReports()
    {
        return $this->hasMany(MonitoringReport::class);
    }

    public function statusLogs()
    {
        return $this->hasMany(ApplicationStatusLog::class);
    }
}
