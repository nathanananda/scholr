<?php

namespace App\Support;

/**
 * DUMMY: ganti sebelum production.
 *
 * Data contoh untuk bagian dashboard admin yang fiturnya belum dibuat
 * (docs/admin.md §2.2 sampai §2.6). Setiap bagian yang memakai data ini
 * diberi label "Data contoh" di tampilan. Saat fiturnya dibangun, ganti
 * isi method terkait dengan query asli, lalu hapus labelnya.
 *
 * Sengaja bukan file config: config di project ini sedang di-cache,
 * jadi file config baru tidak akan terbaca.
 */
class AdminDashboardDummy
{
    public static function data(): array
    {
        return [
            'reports' => self::reports(),
            'appeals' => self::appeals(),
            'scholarships' => self::scholarships(),
            'accounts' => self::accounts(),
            'activity' => self::activity(),
        ];
    }

    /** §2.4 Pusat laporan, keluhan & kritik. */
    private static function reports(): array
    {
        return [
            'counts' => ['baru' => 5, 'diproses' => 3, 'mendesak' => 2],
            'items' => [
                [
                    'code' => 'LPR-0018',
                    'category' => 'Diminta biaya pendaftaran',
                    'object_type' => 'beasiswa',
                    'object' => 'Beasiswa Prestasi Gemilang',
                    'reporter' => 'penerima',
                    'status' => 'baru',
                    'urgent' => true,
                    'at' => now()->subMinutes(40),
                ],
                [
                    'code' => 'LPR-0017',
                    'category' => 'Penyalur tidak bisa dihubungi',
                    'object_type' => 'penyalur',
                    'object' => 'Yayasan Cahaya Nusantara',
                    'reporter' => 'penerima',
                    'status' => 'baru',
                    'urgent' => true,
                    'at' => now()->subHours(3),
                ],
                [
                    'code' => 'LPR-0016',
                    'category' => 'Dugaan dokumen palsu',
                    'object_type' => 'pelamar',
                    'object' => 'Lamaran #214 · Beasiswa Afirmasi Daerah',
                    'reporter' => 'penyalur',
                    'status' => 'diproses',
                    'urgent' => false,
                    'at' => now()->subDay(),
                ],
                [
                    'code' => 'LPR-0015',
                    'category' => 'Keberatan hasil seleksi',
                    'object_type' => 'seleksi',
                    'object' => 'Program Beasiswa Anak Bangsa',
                    'reporter' => 'penerima',
                    'status' => 'diproses',
                    'urgent' => false,
                    'at' => now()->subDays(2),
                ],
                [
                    'code' => 'LPR-0014',
                    'category' => 'Kritik & saran',
                    'object_type' => 'umum',
                    'object' => 'Form upload dokumen sering gagal di HP',
                    'reporter' => 'penerima',
                    'status' => 'baru',
                    'urgent' => false,
                    'at' => now()->subDays(2)->subHours(5),
                ],
            ],
        ];
    }

    /** §1 prinsip 5: banding atas tindakan admin. */
    private static function appeals(): array
    {
        return [
            [
                'type' => 'Penangguhan beasiswa',
                'who' => 'PT Contoh Sejahtera',
                'note' => 'Biaya yang dimaksud adalah uang jaminan asrama, bukan biaya pendaftaran.',
                'at' => now()->subHours(6),
            ],
            [
                'type' => 'Penolakan verifikasi',
                'who' => 'Lembaga Pendidikan Harapan',
                'note' => 'NPWP sudah diperbarui dan diunggah ulang.',
                'at' => now()->subDays(1)->subHours(2),
            ],
        ];
    }

    /** §2.2 Moderasi beasiswa. */
    private static function scholarships(): array
    {
        return [
            'mode' => 'setelah_tayang',
            'review_queue' => [
                ['name' => 'Beasiswa Riset Muda 2027', 'penyalur' => 'Universitas Contoh Mandiri', 'at' => now()->subHours(5)],
                ['name' => 'Beasiswa Santri Berprestasi', 'penyalur' => 'Yayasan Contoh Amanah', 'at' => now()->subDay()],
            ],
            'suspended' => 2,
        ];
    }

    /** §2.3 Moderasi akun. */
    private static function accounts(): array
    {
        return [
            'suspended' => 1,
            'items' => [
                ['name' => 'CV Contoh Abadi', 'role' => 'penyalur', 'reason' => 'Memungut biaya pendaftaran di 2 beasiswa', 'at' => now()->subDays(4)],
            ],
        ];
    }

    /** §2.6 Log aktivitas admin. */
    private static function activity(): array
    {
        return [
            ['action' => 'Menangguhkan beasiswa', 'target' => 'Beasiswa Prestasi Gemilang', 'reason' => 'Laporan LPR-0012: meminta biaya pendaftaran', 'icon' => 'pause_circle', 'at' => now()->subHours(1)],
            ['action' => 'Memverifikasi penyalur', 'target' => 'Universitas Contoh Mandiri', 'reason' => null, 'icon' => 'verified_user', 'at' => now()->subHours(4)],
            ['action' => 'Menolak verifikasi', 'target' => 'Lembaga Pendidikan Harapan', 'reason' => 'NPWP tidak terbaca', 'icon' => 'cancel', 'at' => now()->subDays(2)],
            ['action' => 'Men-suspend akun', 'target' => 'CV Contoh Abadi', 'reason' => 'Memungut biaya pendaftaran di 2 beasiswa', 'icon' => 'block', 'at' => now()->subDays(4)],
        ];
    }
}
