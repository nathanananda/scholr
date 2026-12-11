@extends('layouts.guest')

@section('title', 'Aturan beasiswa · Scholr')
@section('description', 'Aturan yang wajib dipatuhi setiap beasiswa di Scholr, dan apa yang terjadi kalau dilanggar.')

@php
    // Dasar alasan penangguhan & review (docs/admin.md §2.2). Ubah di sini kalau aturannya berubah.
    $rules = [
        ['Gratis untuk pelamar', 'Tidak boleh ada biaya pendaftaran, biaya tes, biaya administrasi, atau "uang jaminan" dalam bentuk apa pun, termasuk yang diminta lewat chat pribadi.'],
        ['Penyelenggaranya jelas', 'Beasiswa dibuka atas nama lembaga terverifikasi yang memang memberikan dananya, bukan perantara atau calo.'],
        ['Manfaatnya ditulis jujur', 'Nominal, durasi, dan apa saja yang ditanggung harus sama dengan yang nanti diberikan. Ikatan dinas atau kewajiban lain wajib ditulis di deskripsi.'],
        ['Kriterianya terbuka', 'Beasiswa boleh menyasar kelompok tertentu, misalnya daerah atau kondisi ekonomi, asalkan ditulis terang di syarat dan kriteria seleksi.'],
        ['Data pelamar dijaga', 'Data dan dokumen pelamar hanya dipakai untuk seleksi. Dilarang meminta password, PIN, kode OTP, atau data yang tidak berhubungan dengan seleksi.'],
        ['Komunikasi lewat jalur resmi', 'Penyalur tidak boleh menawarkan "jalur cepat" atau mengarahkan pelamar ke kontak pribadi untuk meloloskan lamaran.'],
        ['Hasil dan dana sesuai janji', 'Hasil seleksi diumumkan lewat Scholr, dan dana disalurkan ke penerima sesuai jadwal yang dijanjikan.'],
    ];
@endphp

@section('body')
    <header class="border-b border-line bg-surface">
        <div class="mx-auto flex max-w-3xl items-center justify-between px-5 py-3 sm:px-8">
            <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center rounded-control" aria-label="Beranda Scholr">
                <x-wordmark />
            </a>
            @auth
                <x-text-link :href="route('laporan.create')">Laporkan pelanggaran</x-text-link>
            @else
                <x-text-link :href="route('login')">Masuk</x-text-link>
            @endauth
        </div>
    </header>

    <main id="konten" class="mx-auto max-w-3xl px-5 py-10 sm:px-8 sm:py-14">
        <h1 class="text-3xl font-bold tracking-tight text-ink sm:text-4xl">Aturan beasiswa di Scholr</h1>
        <p class="mt-3 text-base leading-relaxed text-muted sm:text-lg">
            Setiap beasiswa yang tayang di Scholr wajib mengikuti aturan ini. Admin memakainya untuk meninjau beasiswa dan menindak laporan.
        </p>

        <ol class="mt-10 space-y-6">
            @foreach ($rules as [$title, $body])
                <li class="flex gap-4">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary-soft text-sm font-bold tabular-nums text-primary">{{ $loop->iteration }}</span>
                    <div>
                        <h2 class="text-lg font-semibold text-ink">{{ $title }}</h2>
                        <p class="mt-1 text-base leading-relaxed text-muted">{{ $body }}</p>
                    </div>
                </li>
            @endforeach
        </ol>

        <section class="mt-12 rounded-card border border-line bg-surface p-5 sm:p-6">
            <h2 class="text-lg font-semibold text-ink">Kalau aturan ini dilanggar</h2>
            <p class="mt-2 text-base leading-relaxed text-muted">
                Beasiswanya ditangguhkan: tidak tampil ke pelamar dan tidak bisa diubah, dan semua pelamarnya diberi tahu.
                Untuk pelanggaran berat atau berulang, akun penyalurnya di-suspend. Penyalur bisa mengajukan banding kalau merasa keputusan itu keliru.
            </p>
            <p class="mt-3 text-base leading-relaxed text-muted">
                Menemukan beasiswa yang melanggar? Masuk ke akunmu, lalu laporkan lewat menu Laporan & bantuan. Identitasmu tidak ditampilkan ke pihak yang kamu laporkan.
            </p>
        </section>
    </main>
@endsection
