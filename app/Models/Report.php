<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Laporan, kritik & saran, dan banding (docs/admin.md §2.4).
 * Pihak yang dilaporkan tidak pernah bisa melihat laporan, jadi identitas pelapor aman.
 */
class Report extends Model
{
    protected $table = 'reports';

    protected $guarded = [];

    protected $casts = [
        'is_appeal' => 'boolean',
        'is_urgent' => 'boolean',
        'resolved_at' => 'datetime',
    ];

    /**
     * Kategori laporan. subject: jenis objek yang dipilih pelapor (null = tanpa objek).
     * urgent: masuk paling atas di antrian admin (dugaan penipuan / pemalsuan).
     * Banding suspend akun tidak dibuat dari sini karena pemilik akun tidak bisa masuk (lihat BandingAkunController).
     */
    public const CATEGORIES = [
        'biaya_pendaftaran' => [
            'label' => 'Diminta biaya pendaftaran',
            'hint' => 'Penyalur meminta uang untuk mendaftar, ujian, atau "administrasi". Ini dilarang di Scholr.',
            'roles' => ['penerima'], 'subject' => 'beasiswa', 'urgent' => true, 'appeal' => false,
        ],
        'data_mencurigakan' => [
            'label' => 'Info beasiswa mencurigakan',
            'hint' => 'Lembaganya terasa palsu, manfaatnya tidak masuk akal, atau infonya beda dengan yang disampaikan langsung.',
            'roles' => ['penerima'], 'subject' => 'beasiswa', 'urgent' => false, 'appeal' => false,
        ],
        'penyalur_tidak_responsif' => [
            'label' => 'Penyalur tidak ada kabar',
            'hint' => 'Lamaranmu lama tidak diproses atau penyalur tidak bisa dihubungi.',
            'roles' => ['penerima'], 'subject' => 'beasiswa', 'urgent' => false, 'appeal' => false,
        ],
        'keberatan_seleksi' => [
            'label' => 'Keberatan hasil seleksi',
            'hint' => 'Kamu merasa hasil seleksi tidak sesuai kriteria. Admin bisa mengecek perhitungan SPK-nya.',
            'roles' => ['penerima'], 'subject' => 'lamaran', 'urgent' => false, 'appeal' => false,
        ],
        'dana_belum_masuk' => [
            'label' => 'Dana beasiswa belum masuk',
            'hint' => 'Kamu sudah diterima tapi dananya belum kamu terima. Admin akan menanyakannya ke penyalur, jadi namamu akan disebut ke penyalur.',
            'roles' => ['penerima'], 'subject' => 'lamaran_diterima', 'urgent' => false, 'appeal' => false,
        ],
        'dokumen_palsu' => [
            'label' => 'Dugaan dokumen palsu',
            'hint' => 'Dokumen pelamar terlihat diedit atau tidak sesuai data aslinya.',
            'roles' => ['penyalur'], 'subject' => 'pelamar', 'urgent' => true, 'appeal' => false,
        ],
        'banding_verifikasi' => [
            'label' => 'Banding penolakan verifikasi',
            'hint' => 'Kamu merasa data lembagamu sudah benar tapi verifikasinya ditolak.',
            'roles' => ['penyalur'], 'subject' => 'penyalur', 'urgent' => false, 'appeal' => true,
        ],
        'banding_penangguhan' => [
            'label' => 'Banding penangguhan beasiswa',
            'hint' => 'Kamu merasa beasiswamu tidak melanggar aturan dan ingin admin meninjaunya lagi.',
            'roles' => ['penyalur'], 'subject' => 'beasiswa_ditangguhkan', 'urgent' => false, 'appeal' => true,
        ],
        'banding_penghentian' => [
            'label' => 'Banding penghentian beasiswa',
            'hint' => 'Penyalur menghentikan beasiswamu dan kamu merasa keputusannya keliru. Admin akan meninjau laporan monitoringmu bersama penyalur.',
            'roles' => ['penerima'], 'subject' => 'lamaran_dihentikan', 'urgent' => false, 'appeal' => true,
        ],
        'kritik_saran' => [
            'label' => 'Kritik & saran',
            'hint' => 'Masukan apa pun soal Scholr: fitur yang membingungkan, error, atau ide.',
            'roles' => ['penerima', 'penyalur'], 'subject' => null, 'urgent' => false, 'appeal' => false,
        ],
        'banding_suspend' => [
            'label' => 'Banding suspend akun',
            'hint' => 'Kamu merasa akunmu tidak melanggar aturan.',
            'roles' => [], 'subject' => 'akun', 'urgent' => false, 'appeal' => true,
        ],
        // Dibuka admin ke penyalur dari laporan "dana belum masuk" (docs/admin.md §8 #16).
        'konfirmasi_dana' => [
            'label' => 'Konfirmasi pencairan dana',
            'hint' => 'Admin meminta kamu mengecek pencairan dana untuk penerima ini.',
            'roles' => [], 'subject' => 'lamaran', 'urgent' => false, 'appeal' => false,
        ],
    ];

    public const STATUSES = [
        'baru' => ['Baru', 'info'],
        'diproses' => ['Diproses', 'warning'],
        'selesai' => ['Selesai', 'success'],
        'ditolak' => ['Ditolak', 'neutral'],
    ];

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function parent()
    {
        return $this->belongsTo(Report::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Report::class, 'parent_id');
    }

    /** Pesan terakhir yang bukan catatan sistem, untuk tahu siapa yang sedang ditunggu. */
    public function latestMessage()
    {
        return $this->hasOne(ReportMessage::class)->ofMany(['id' => 'max'], fn ($q) => $q->where('is_system', false));
    }

    /** Laporan terbuka yang pesan terakhirnya dari pelapor: giliran admin membalas. */
    public function scopeAwaitingAdmin($query)
    {
        return $query->whereIn('status', ['baru', 'diproses'])
            ->whereHas('latestMessage', fn ($q) => $q->where('is_admin', false));
    }

    public function isAwaitingAdmin(): bool
    {
        return $this->isOpen() && $this->latestMessage && ! $this->latestMessage->is_admin;
    }

    public function messages()
    {
        return $this->hasMany(ReportMessage::class)->orderBy('created_at')->orderBy('id');
    }

    public function code(): string
    {
        return ($this->is_appeal ? 'BND-' : 'LPR-').str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category]['label'] ?? $this->category;
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['baru', 'diproses'], true);
    }

    /** Kategori yang boleh dibuat oleh role ini. */
    public static function categoriesFor(string $role): array
    {
        return array_filter(self::CATEGORIES, fn ($c) => in_array($role, $c['roles'], true));
    }

    /**
     * Pilihan objek untuk kategori ini, hanya yang memang boleh dilaporkan user tersebut.
     * Kunci = subject_id, nilai = label. subject_type disimpan dari self::subjectType().
     */
    public static function subjectOptions(User $user, string $category): Collection
    {
        $label = fn (Scholarships $s) => $s->name.' · '.($s->penyalur?->penyalurProfile?->organization_name ?? $s->penyalur?->name);

        return match (self::CATEGORIES[$category]['subject'] ?? null) {
            // Beasiswa yang sedang tayang atau yang pernah dilamar user ini.
            'beasiswa' => Scholarships::with('penyalur.penyalurProfile')
                ->where(fn ($q) => $q->whereIn('status', ['Aktif', 'Seleksi'])
                    ->orWhereIn('id', $user->applications()->pluck('scholarship_id')))
                ->orderBy('name')->get()->mapWithKeys(fn ($s) => [$s->id => $label($s)]),

            // Hanya hasil yang sudah diumumkan (docs/penyalur.md §4.3).
            'lamaran' => $user->applications()->with('scholarship.penyalur.penyalurProfile')
                ->whereIn('status', ['accepted', 'rejected', 'declined', 'terminated'])
                ->whereHas('scholarship', fn ($q) => $q->whereNotNull('announced_at'))->get()
                ->mapWithKeys(fn ($a) => [$a->id => $a->scholarship ? $label($a->scholarship) : 'Beasiswa dihapus']),

            'lamaran_diterima' => $user->applications()->with('scholarship.penyalur.penyalurProfile')
                ->where('status', 'accepted')->get()
                ->mapWithKeys(fn ($a) => [$a->id => $a->scholarship ? $label($a->scholarship) : 'Beasiswa dihapus']),

            'lamaran_dihentikan' => $user->applications()->with('scholarship.penyalur.penyalurProfile')
                ->where('status', 'terminated')->get()
                ->mapWithKeys(fn ($a) => [$a->id => $a->scholarship ? $label($a->scholarship) : 'Beasiswa dihapus']),

            // Pelamar di beasiswa milik penyalur ini.
            'pelamar' => Application::with(['user', 'scholarship'])
                ->whereHas('scholarship', fn ($q) => $q->where('penyalur_id', $user->id))
                ->where('status', '!=', 'draft')
                ->latest()->get()
                ->mapWithKeys(fn ($a) => [$a->id => ($a->user?->name ?? 'Akun dihapus').' · '.$a->scholarship?->name]),

            'penyalur' => $user->penyalurProfile?->verification_status === 'rejected'
                ? collect([$user->penyalurProfile->id => $user->penyalurProfile->organization_name ?? $user->name])
                : collect(),

            // Banding penangguhan: hanya yang ditangguhkan sendiri, bukan yang ikut karena suspend akun.
            'beasiswa_ditangguhkan' => $user->scholarships()
                ->where('status', 'Ditangguhkan')->where('taken_down_with_account', false)
                ->orderBy('name')->pluck('name', 'id'),

            default => collect(),
        };
    }

    /** Jenis objek yang disimpan di kolom subject_type. */
    public static function subjectType(string $category): ?string
    {
        return match (self::CATEGORIES[$category]['subject'] ?? null) {
            'beasiswa', 'beasiswa_ditangguhkan' => 'beasiswa',
            'lamaran', 'lamaran_diterima', 'lamaran_dihentikan', 'pelamar' => 'lamaran',
            'penyalur' => 'penyalur',
            'akun' => 'akun',
            default => null,
        };
    }

    /**
     * Tindakan moderasi yang diambil dari halaman laporan (form mengirim report_id):
     * dicatat sebagai pesan sistem di thread-nya, dan laporan yang masih Baru jadi Diproses.
     */
    public static function noteAction(Request $request, string $body): ?self
    {
        $report = $request->integer('report_id') ? self::find($request->integer('report_id')) : null;

        if (! $report) {
            return null;
        }

        $report->messages()->create([
            'user_id' => Auth::id(),
            'is_admin' => true,
            'is_system' => true,
            'body' => $body,
        ]);

        if ($report->status === 'baru') {
            $report->update(['status' => 'diproses', 'handled_by' => Auth::id()]);
        }

        return $report;
    }

    /** Kembali ke laporan kalau tindakannya diambil dari sana, kalau tidak ke halaman objeknya. */
    public static function returnUrl(Request $request, string $fallback): string
    {
        $id = $request->integer('report_id');

        return $id && self::whereKey($id)->exists() ? route('admin.laporan.show', $id) : $fallback;
    }

    /** Beasiswa yang terkait laporan ini (langsung, atau lewat lamaran). */
    public function relatedScholarship(): ?Scholarships
    {
        return match ($this->subject_type) {
            'beasiswa' => Scholarships::with('penyalur')->find($this->subject_id),
            'lamaran' => Application::with('scholarship.penyalur')->find($this->subject_id)?->scholarship,
            default => null,
        };
    }

    /** Akun yang bisa di-suspend dari laporan ini (pelamar yang dilaporkan, atau penyalur beasiswanya). */
    public function suspendableUser(): ?User
    {
        return match ($this->category) {
            'dokumen_palsu' => Application::with('user')->find($this->subject_id)?->user,
            'biaya_pendaftaran', 'data_mencurigakan', 'penyalur_tidak_responsif' => $this->relatedScholarship()?->penyalur,
            default => null,
        };
    }
}
