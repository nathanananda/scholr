@extends('legal.page', [
    'heading' => 'Kebijakan Privasi',
    'intro' => 'Halaman ini menjelaskan data apa yang Scholr kumpulkan, untuk apa, siapa yang bisa melihatnya, dan apa hakmu atas data itu, mengacu pada UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.',
    'sections' => [
        ['Siapa kami', 'Scholr dikelola oleh [ISI: nama badan hukum pengelola], beralamat di [ISI: alamat]. Untuk urusan data pribadi, hubungi [ISI: email kontak pelindungan data].'],
        ['Data yang kami kumpulkan', [
            'Data akun: nama, email, password (disimpan dalam bentuk hash, tidak bisa dibaca siapa pun).',
            'Data profil pelamar: nomor HP, tempat dan tanggal lahir, jenis kelamin, alamat, sekolah atau kampus, jenjang, IPK, penghasilan orang tua, jumlah tanggungan, dan KTM atau kartu pelajar.',
            'Data lamaran: nilai kriteria yang kamu isi dan dokumen yang kamu unggah, misalnya KK atau slip gaji.',
            'Data penerima beasiswa: nama bank, nomor rekening (disimpan terenkripsi), dan nama pemilik rekening.',
        ]],
        ['Untuk apa data dipakai', 'Data dipakai untuk menjalankan seleksi beasiswa: mencocokkan syarat, menghitung peringkat, memverifikasi dokumen, mengumumkan hasil, dan menyalurkan dana. Kami tidak menjual data dan tidak memakainya untuk iklan.'],
        ['Siapa yang bisa melihat data', [
            'Saat kamu melamar, profil, nilai kriteria, dan dokumen lamaranmu dibagikan ke penyalur beasiswa yang kamu lamar. Penyalur lain tidak bisa melihatnya.',
            'Admin Scholr bisa melihat data seperlunya untuk memverifikasi penyalur dan menangani laporan.',
            'Setiap kali penyalur membuka dokumenmu, aksesnya dicatat.',
        ]],
        ['Penyimpanan dan keamanan', 'Dokumen disimpan di penyimpanan privat dan hanya bisa dibuka lewat akun yang berhak. Nomor rekening disimpan terenkripsi. Data disimpan selama akunmu aktif atau selama diperlukan untuk catatan penyaluran dana, [ISI: jangka waktu retensi].'],
        ['Hakmu', [
            'Kamu berhak melihat dan memperbaiki data lewat halaman Profil, mengunduh salinan datamu, dan menghapus akun dari halaman Profil.',
            'Saat akun dihapus, data pribadi dan dokumenmu dihapus. Catatan lamaran yang sudah diproses penyalur tetap disimpan tanpa identitasmu supaya hasil seleksi dan catatan dana tetap utuh.',
        ]],
        ['Perubahan kebijakan', 'Kalau kebijakan ini berubah, kami memberi tahu lewat email dan notifikasi sebelum perubahan berlaku.'],
    ],
])
@section('title', 'Kebijakan Privasi · Scholr')
