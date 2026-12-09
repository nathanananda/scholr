<?php

namespace App\Support;

/**
 * DUMMY: ganti sebelum production.
 *
 * Semua isi landing page yang masih contoh (keputusan pemilik project,
 * design.md §11). Nama lembaga, beasiswa, angka, dan testimoni di sini fiktif.
 * Sebelum rilis, ganti dengan data asli (mis. hitung dari database) atau hapus bagiannya.
 *
 * Sengaja bukan file config: config project ini sedang di-cache, jadi file
 * config baru tidak terbaca sampai cache dibersihkan.
 */
class LandingContent
{
    /** Kartu "Beasiswa yang lagi buka". */
    public static function scholarships(): array
    {
        return [
            [
                'penyalur' => 'Yayasan Cahaya Nusantara',
                'name' => 'Beasiswa Cahaya Prestasi',
                'benefit' => 'Rp 6.000.000 / semester',
                'level' => 'S1',
                'quota' => 20,
                'deadline' => now()->addDays(5)->toDateString(),
            ],
            [
                'penyalur' => 'PT Contoh Sejahtera',
                'name' => 'Program Beasiswa Anak Bangsa',
                'benefit' => 'Biaya kuliah penuh',
                'level' => 'D3 dan S1',
                'quota' => 10,
                'deadline' => now()->addDays(41)->toDateString(),
            ],
            [
                'penyalur' => 'Universitas Contoh Mandiri',
                'name' => 'Beasiswa Afirmasi Daerah',
                'benefit' => 'Rp 1.500.000 / bulan',
                'level' => 'SMA',
                'quota' => 35,
                'deadline' => now()->addDays(80)->toDateString(),
            ],
        ];
    }

    /**
     * Angka "Scholr sejauh ini". `value` dipakai untuk animasi hitung naik,
     * `decimals`/`prefix`/`suffix` untuk format tampilannya.
     */
    public static function stats(): array
    {
        return [
            'featured' => [
                'value' => 1236, 'decimals' => 0, 'prefix' => '', 'suffix' => '',
                'label' => 'pelajar dan mahasiswa udah dapat beasiswa lewat Scholr',
            ],
            'items' => [
                ['value' => 12480, 'decimals' => 0, 'prefix' => '', 'suffix' => '', 'label' => 'pengguna terdaftar', 'icon' => 'group'],
                ['value' => 84, 'decimals' => 0, 'prefix' => '', 'suffix' => '', 'label' => 'lembaga menyalurkan beasiswa', 'icon' => 'apartment'],
                ['value' => 9.8, 'decimals' => 1, 'prefix' => 'Rp ', 'suffix' => ' miliar', 'label' => 'dana beasiswa tersalurkan', 'icon' => 'payments'],
            ],
        ];
    }

    /** Testimoni fiktif. Avatar pakai inisial, bukan foto orang. Yang pertama tampil paling besar. */
    public static function testimonials(): array
    {
        return [
            [
                'name' => 'Rani Putri',
                'role' => 'Penerima Beasiswa Cahaya Prestasi',
                'type' => 'penerima',
                'quote' => 'Dulu aku harus nanya terus ke panitia soal lamaranku. Sekarang tinggal buka Scholr, keliatan dokumenku udah dicek atau belum. Pas KTM-ku ditolak karena buram, aku langsung tahu dan upload ulang hari itu juga.',
            ],
            [
                'name' => 'Bagus Wicaksono',
                'role' => 'Pengelola program, Yayasan Cahaya Nusantara',
                'type' => 'penyalur',
                'quote' => 'Bobot kriterianya kami atur sendiri, ranking keluar otomatis. Rapat penetapan penerima jadi jauh lebih singkat.',
            ],
            [
                'name' => 'Dimas Saputra',
                'role' => 'Penerima Beasiswa Afirmasi Daerah',
                'type' => 'penerima',
                'quote' => 'Aku dari daerah, biasanya telat dapat info. Di sini semua beasiswa yang buka ada di satu daftar, lengkap sama tanggal tutupnya.',
            ],
            [
                'name' => 'Sari Lestari',
                'role' => 'Staf CSR, PT Contoh Sejahtera',
                'type' => 'penyalur',
                'quote' => 'Berkas pelamar nggak lagi numpuk di email. Kalau ada yang kurang, cukup tandai dan kasih catatan, pelamarnya yang memperbaiki.',
            ],
            [
                'name' => 'Nadia Rahma',
                'role' => 'Pelamar, siswa SMA',
                'type' => 'penerima',
                'quote' => 'Aku belum lolos, tapi setidaknya tahu lamaranku sampai tahap mana. Nggak digantung kayak waktu daftar di tempat lain.',
            ],
        ];
    }

    /** Section "Bedanya kalau lewat Scholr": cara lama vs di Scholr, per jenis pengguna. */
    public static function reasons(): array
    {
        return [
            [
                'audience' => 'Buat pelamar',
                'icon' => 'school',
                'rows' => [
                    ['before' => 'Info beasiswa tersebar di grup WA, poster, dan web kampus.', 'after' => 'Semua beasiswa yang lagi buka ada di satu daftar, lengkap sama tanggal tutupnya.'],
                    ['before' => 'Kirim berkas lewat email, lalu nggak tahu udah dibaca atau belum.', 'after' => 'Status lamaranmu keliatan di tiap tahap, dari dokumen dicek sampai pengumuman.'],
                    ['before' => 'Dokumen ternyata kurang, baru ketahuan pas pengumuman.', 'after' => 'Dokumen yang kurang pas dikabari lengkap dengan alasannya, dan kamu bisa upload ulang.'],
                    ['before' => 'Ragu lembaganya beneran atau cuma minta biaya daftar.', 'after' => 'Setiap penyalur dicek admin dulu sebelum bisa membuka beasiswa.'],
                ],
            ],
            [
                'audience' => 'Buat penyalur',
                'icon' => 'apartment',
                'rows' => [
                    ['before' => 'Rekap pelamar di spreadsheet, cek berkas satu per satu dari email.', 'after' => 'Data pelamar, dokumen, dan nilai kriteria masuk ke satu dashboard.'],
                    ['before' => 'Penentuan penerima lewat rapat panjang dan susah dijelaskan.', 'after' => 'Ranking dihitung dengan SAW dan SMART dari bobot yang kamu tentukan sendiri.'],
                    ['before' => 'Pelamar terus nanya status lewat chat.', 'after' => 'Pelamar dapat notifikasi setiap kali statusnya berubah.'],
                ],
            ],
        ];
    }
}
