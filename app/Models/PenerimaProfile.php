<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenerimaProfile extends Model
{
    protected $table = 'penerima_profile';

    protected $fillable = [
        'user_id',
        'phone',
        'birth_place',
        'birth_date',
        'gender',
        'address',
        'province',
        'education_level',
        'school_name',
        'major',
        'semester',
        'gpa',
        'student_id_path',
        'parent_income',
        'dependents',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'gpa' => 'decimal:2',
        // Terenkripsi dengan APP_KEY. Kalau APP_KEY diganti, nilai lama tidak bisa dibaca lagi.
        'bank_account_number' => 'encrypted',
    ];

    protected $hidden = ['bank_account_number'];

    /** Jenjang kuliah: jurusan dan semester hanya diminta untuk jenjang ini. */
    public const COLLEGE_LEVELS = ['d3', 's1', 's2', 's3'];

    /**
     * Isian profil yang wajib lengkap sebelum melamar (docs/penerima.md §4.2).
     * Dipakai juga untuk indikator kelengkapan di dashboard.
     *
     * @return list<array{label: string, done: bool}>
     */
    public static function checklist(?User $user, ?self $profile): array
    {
        $college = in_array($profile?->education_level, self::COLLEGE_LEVELS, true);

        $items = [
            ['Nama lengkap', filled($user?->name)],
            ['Nomor HP', filled($profile?->phone)],
            ['Tempat & tanggal lahir', filled($profile?->birth_place) && filled($profile?->birth_date)],
            ['Jenis kelamin', filled($profile?->gender)],
            ['Alamat & provinsi', filled($profile?->address) && filled($profile?->province)],
            ['Jenjang pendidikan', filled($profile?->education_level)],
            ['Nama sekolah / kampus', filled($profile?->school_name)],
            ...($college ? [['Jurusan', filled($profile?->major)], ['Semester', filled($profile?->semester)]] : []),
            ['IPK / nilai rata-rata', filled($profile?->gpa)],
            ['Penghasilan orang tua', filled($profile?->parent_income)],
            ['Jumlah tanggungan', filled($profile?->dependents)],
            ['KTM / kartu pelajar', filled($profile?->student_id_path)],
        ];

        return array_map(fn ($item) => ['label' => $item[0], 'done' => $item[1]], $items);
    }

    /** Label isian profil yang belum diisi. Kosong = profil lengkap. */
    public static function missingItems(?User $user, ?self $profile): array
    {
        return array_column(array_filter(self::checklist($user, $profile), fn ($i) => ! $i['done']), 'label');
    }

    public function hasBankAccount(): bool
    {
        return filled($this->bank_name) && filled($this->bank_account_number) && filled($this->bank_account_holder);
    }

    /** Provinsi di Indonesia, dipakai syarat domisili beasiswa dan profil penerima. */
    public const PROVINCES = [
        'Aceh', 'Sumatera Utara', 'Sumatera Barat', 'Riau', 'Kepulauan Riau', 'Jambi', 'Sumatera Selatan',
        'Kepulauan Bangka Belitung', 'Bengkulu', 'Lampung', 'DKI Jakarta', 'Jawa Barat', 'Banten', 'Jawa Tengah',
        'DI Yogyakarta', 'Jawa Timur', 'Bali', 'Nusa Tenggara Barat', 'Nusa Tenggara Timur', 'Kalimantan Barat',
        'Kalimantan Tengah', 'Kalimantan Selatan', 'Kalimantan Timur', 'Kalimantan Utara', 'Sulawesi Utara',
        'Gorontalo', 'Sulawesi Tengah', 'Sulawesi Barat', 'Sulawesi Selatan', 'Sulawesi Tenggara', 'Maluku',
        'Maluku Utara', 'Papua', 'Papua Barat', 'Papua Barat Daya', 'Papua Tengah', 'Papua Pegunungan', 'Papua Selatan',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
