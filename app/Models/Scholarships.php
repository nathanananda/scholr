<?php

namespace App\Models;

use App\Support\AdminNotice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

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
    ];

    /** Pesan untuk penyalur saat mencoba mengubah beasiswa yang ditangguhkan admin. */
    public const SUSPENDED_MESSAGE = 'Beasiswa ini lagi ditangguhkan admin Scholr, jadi belum bisa diubah. Cek notifikasimu untuk alasannya.';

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
            AdminNotice::send(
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

        AdminNotice::send(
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
            AdminNotice::send(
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

        AdminNotice::send(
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
