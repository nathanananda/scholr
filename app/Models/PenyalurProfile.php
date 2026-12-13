<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PenyalurProfile extends Model
{
    protected $table = 'penyalur_profile';

    protected $guarded = [];

    protected $casts = [
        'verification_checklist' => 'array',
        'verified_at' => 'datetime',
        'requires_review' => 'boolean',
    ];

    /** Poin yang wajib dicentang admin sebelum menyetujui penyalur (docs/admin.md §2.1). */
    public const CHECKLIST = [
        'identitas' => 'Nama dan jenis lembaga masuk akal dan konsisten di semua data',
        'ktp_pj' => 'KTP penanggung jawab terbaca dan namanya sama dengan nama PJ',
        'kontak' => 'Nomor telepon lembaga atau PJ aktif dan bisa dihubungi',
        'legalitas' => 'Legalitas lembaga dicek lewat NPWP, website, atau sumber resmi lain',
    ];

    /** Data yang kalau diubah penyalur terverifikasi, statusnya kembali ke pending (docs/admin.md §2.1). */
    public const SENSITIVE_FIELDS = ['organization_name', 'organization_type', 'npwp', 'pic_name', 'pic_id_card_path'];

    /**
     * KTP penanggung jawab disimpan di disk privat `local` (docs/penyalur.md §3.2). File lama yang
     * terlanjur di disk `public` tetap bisa dibuka sampai penyalur mengunggah ulang.
     */
    public function idCardResponse()
    {
        $path = $this->pic_id_card_path;

        foreach (['local', 'public'] as $disk) {
            if ($path && Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->response($path);
            }
        }

        abort(404);
    }

    /** Hapus file KTP dari disk mana pun tempatnya tersimpan. */
    public function deleteIdCardFile(): void
    {
        if ($this->pic_id_card_path) {
            Storage::disk('local')->delete($this->pic_id_card_path);
            Storage::disk('public')->delete($this->pic_id_card_path);
        }
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Profil yang layak masuk antrian verifikasi admin: milik akun penyalur dan sudah diisi.
     * Profil kosong dibuat otomatis saat register, jadi belum ada yang bisa diperiksa.
     */
    public function scopeSiapDiverifikasi($query)
    {
        return $query->whereHas('user', fn ($q) => $q->where('role', 'penyalur'))
            ->whereNotNull('organization_name');
    }
}
