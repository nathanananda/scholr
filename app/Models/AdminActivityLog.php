<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Log tindakan admin (docs/admin.md §2.6). Hanya ditambah, tidak pernah diubah atau dihapus.
 */
class AdminActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'admin_activity_logs';

    protected $guarded = [];

    protected $casts = [
        'meta' => 'array',
        'created_at' => 'datetime',
    ];

    /** Label dan ikon per aksi, dipakai di halaman log dan dashboard. */
    public const ACTIONS = [
        'verifikasi.setujui' => ['Memverifikasi penyalur', 'verified_user'],
        'verifikasi.tolak' => ['Menolak verifikasi', 'cancel'],
        'akun.suspend' => ['Men-suspend akun', 'block'],
        'akun.aktifkan' => ['Mengaktifkan akun lagi', 'how_to_reg'],
        'beasiswa.tangguhkan' => ['Menangguhkan beasiswa', 'pause_circle'],
        'beasiswa.pulihkan' => ['Memulihkan beasiswa', 'play_circle'],
        'verifikasi.buka_ulang' => ['Membuka ulang verifikasi', 'restart_alt'],
        'review.setujui' => ['Menyetujui beasiswa tayang', 'task_alt'],
        'review.tolak' => ['Menolak beasiswa tayang', 'unpublished'],
        'akun.wajib_review' => ['Mengubah wajib review penyalur', 'rule'],
        'pengaturan.moderasi' => ['Mengubah mode moderasi', 'tune'],
        'laporan.status' => ['Memperbarui status laporan', 'flag'],
        'laporan.konfirmasi_dana' => ['Meminta konfirmasi dana ke penyalur', 'payments'],
    ];

    public static function record(string $action, string $subjectType, int $subjectId, string $subjectLabel, ?string $reason = null, array $meta = []): self
    {
        return self::create([
            'admin_id' => Auth::id(),
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'subject_label' => $subjectLabel,
            'reason' => $reason,
            'meta' => $meta ?: null,
        ]);
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function label(): string
    {
        return self::ACTIONS[$this->action][0] ?? $this->action;
    }

    public function icon(): string
    {
        return self::ACTIONS[$this->action][1] ?? 'history';
    }

    /** Link ke objeknya di panel admin, kalau halamannya ada. */
    public function subjectUrl(): ?string
    {
        return match ($this->subject_type) {
            'penyalur' => route('admin.verifikasi-penyalur.show', $this->subject_id),
            'akun' => route('admin.akun.show', $this->subject_id),
            'beasiswa' => route('admin.beasiswa.show', $this->subject_id),
            'laporan' => route('admin.laporan.show', $this->subject_id),
            'pengaturan' => route('admin.pengaturan.index'),
            default => null,
        };
    }
}
