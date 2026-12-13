@extends('legal.page', [
    'heading' => 'Syarat & Ketentuan',
    'intro' => 'Dengan membuat akun di Scholr, kamu setuju mengikuti ketentuan di bawah ini.',
    'sections' => [
        ['Tentang Scholr', 'Scholr adalah platform yang mempertemukan pelamar dengan penyalur beasiswa. Keputusan penerima beasiswa dan penyaluran dana sepenuhnya tanggung jawab penyalur. Scholr dikelola oleh [ISI: nama badan hukum pengelola].'],
        ['Akun', 'Satu orang satu akun. Kamu bertanggung jawab menjaga password dan semua aktivitas di akunmu. Akun boleh dibuat oleh pelamar berusia [ISI: batas usia] tahun ke atas, atau dengan izin orang tua/wali.'],
        ['Kewajiban pelamar', 'Data dan dokumen yang kamu kirim harus benar dan milikmu sendiri. Lamaran dengan data palsu bisa digugurkan oleh penyalur, dan akunmu bisa ditangguhkan.'],
        ['Kewajiban penyalur', 'Penyalur wajib mengikuti Aturan beasiswa, termasuk tidak memungut biaya apa pun dari pelamar dan memakai data pelamar hanya untuk seleksi.'],
        ['Penangguhan akun', 'Admin bisa menangguhkan akun atau beasiswa yang melanggar ketentuan ini. Kamu bisa mengajukan banding kalau merasa keputusan itu keliru.'],
        ['Batas tanggung jawab', '[ISI: batas tanggung jawab pengelola, disusun bersama ahli hukum]'],
        ['Hukum yang berlaku', 'Ketentuan ini tunduk pada hukum Republik Indonesia.'],
        ['Kontak', 'Pertanyaan soal ketentuan ini bisa dikirim ke [ISI: email kontak].'],
    ],
])
@section('title', 'Syarat & Ketentuan · Scholr')
