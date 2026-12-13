<?php

use App\Models\Application;
use App\Models\Scholarships;
use App\Support\UserNotice;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Status otomatis (docs/penyalur.md §4.1): beasiswa Aktif yang tanggal tutupnya sudah lewat
// pindah ke Seleksi. Penyalur dan pelamar diberi tahu lewat Scholarships::closeRegistration().
Artisan::command('beasiswa:tutup-pendaftaran', function () {
    $closed = 0;

    Scholarships::where('status', 'Aktif')
        ->whereDate('end_date', '<', today())
        ->get() // diambil sekaligus: status berubah di dalam loop, jadi paginasi chunk bisa melewatkan baris
        ->each(function (Scholarships $scholarship) use (&$closed) {
            DB::transaction(fn () => $scholarship->closeRegistration(automatic: true));
            $closed++;
        });

    $this->info("{$closed} beasiswa ditutup pendaftarannya.");
})->purpose('Tutup pendaftaran beasiswa yang sudah lewat tanggal tutup');

Schedule::command('beasiswa:tutup-pendaftaran')->dailyAt('00:05');

// Gugur administrasi otomatis (docs/penyalur.md §4.2): lamaran yang dokumen ditolaknya tidak
// diperbaiki sampai tenggat. Tenggat selalu jatuh di akhir hari, jadi cukup dicek tiap jam.
Artisan::command('lamaran:gugurkan-kedaluwarsa', function () {
    $count = Application::disqualifyExpiredRevisions();

    $this->info("{$count} lamaran digugurkan karena tenggat perbaikan dokumen lewat.");
})->purpose('Gugurkan lamaran yang tenggat perbaikan dokumennya sudah lewat');

Schedule::command('lamaran:gugurkan-kedaluwarsa')->hourly();

// Pengumuman terjadwal + tawaran (docs/penyalur.md §4.3): hasil yang sudah ditetapkan dikirim ke pelamar
// pada announcement_date, dan tawaran yang tidak dijawab sampai batas waktu dianggap ditolak lalu kursinya
// pindah ke cadangan. Keduanya juga dicek saat halaman terkait dibuka, jadi tidak bergantung penuh pada scheduler.
Artisan::command('seleksi:proses-jadwal', function () {
    $announced = 0;

    Scholarships::whereNotNull('results_finalized_at')
        ->whereNull('announced_at')
        ->get()
        ->each(function (Scholarships $scholarship) use (&$announced) {
            if ($scholarship->announcementDue()) {
                $scholarship->announceIfDue();
                $announced++;
            }
        });

    $expired = Application::expireOffers();

    $this->info("{$announced} hasil seleksi diumumkan, {$expired} tawaran kedaluwarsa.");
})->purpose('Umumkan hasil seleksi yang sudah waktunya dan tolak tawaran yang lewat batas waktu');

Schedule::command('seleksi:proses-jadwal')->hourly();

// Pengingat untuk pelamar (docs/penerima.md §4.7), dikirim sekali sehari:
// - draft yang belum dikirim, 3 hari sebelum pendaftaran tutup
// - tawaran yang belum dijawab, sehari sebelum batas waktunya
Artisan::command('lamaran:kirim-pengingat', function () {
    $drafts = Application::with(['user', 'scholarship'])
        ->where('status', 'draft')
        ->whereHas('scholarship', fn ($q) => $q->where('status', 'Aktif')->whereDate('end_date', today()->addDays(3)))
        ->get();

    foreach ($drafts as $app) {
        UserNotice::send(
            $app->user,
            'draft_reminder',
            'Lamaranmu belum terkirim',
            "Pendaftaran \"{$app->scholarship->name}\" tutup ".$app->scholarship->end_date->translatedFormat('d F Y').'. Lengkapi dokumen dan kirim lamaranmu sebelum itu.',
            actionUrl: route('penerima.persyaratan.index'),
            actionLabel: 'Kirim lamaran',
            data: ['application_id' => $app->id],
        );
    }

    $offers = Application::with(['user', 'scholarship'])
        ->where('status', 'offered')
        ->whereBetween('offer_expires_at', [now()->addHours(12), now()->addHours(36)])
        ->get();

    foreach ($offers as $app) {
        UserNotice::send(
            $app->user,
            'offer_reminder',
            'Jawab tawaran beasiswamu',
            "Tawaran \"{$app->scholarship->name}\" berlaku sampai ".$app->offer_expires_at->translatedFormat('d F Y, H:i').' WIB. Kalau tidak dijawab, kursinya pindah ke cadangan.',
            actionUrl: route('penerima.lamaran.show', $app->id),
            actionLabel: 'Jawab tawaran',
            data: ['application_id' => $app->id],
        );
    }

    $this->info("Pengingat terkirim: {$drafts->count()} draft, {$offers->count()} tawaran.");
})->purpose('Kirim pengingat deadline draft (H-3) dan batas jawab tawaran (H-1)');
Schedule::command('lamaran:kirim-pengingat')->dailyAt('08:00');
