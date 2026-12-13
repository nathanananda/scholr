{{-- Versi cetak daftar pelamar + ranking (docs/penyalur.md §4.3). Simpan sebagai PDF lewat dialog cetak browser. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Pelamar {{ $scholarship->name }} · Scholr</title>
    @vite('resources/css/app.css')
</head>
<body class="bg-surface p-8 text-sm text-ink print:p-0">
    <div class="mb-6 flex items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">{{ $scholarship->name }}</h1>
            <p class="text-muted">Daftar pelamar & hasil SPK · dicetak {{ now()->translatedFormat('d M Y, H:i') }} · kuota {{ $scholarship->quota }}</p>
        </div>
        <button type="button" onclick="window.print()" class="rounded-control bg-primary px-4 py-2 font-semibold text-white print:hidden">Cetak / simpan PDF</button>
    </div>

    <table class="w-full border-collapse">
        <thead>
            <tr class="border-b-2 border-ink text-left">
                <th class="py-2 pr-3">#SAW</th>
                <th class="py-2 pr-3">Nama</th>
                <th class="py-2 pr-3">Sekolah/Kampus</th>
                <th class="py-2 pr-3">Status</th>
                <th class="py-2 pr-3 text-right">Skor SAW</th>
                <th class="py-2 pr-3 text-right">#SMART</th>
                <th class="py-2 text-right">Skor SMART</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($applications as $app)
                <tr class="border-b border-line">
                    <td class="py-2 pr-3 tabular-nums">{{ $app->saw_rank ?? '-' }}</td>
                    <td class="py-2 pr-3 font-semibold">{{ $app->user?->name }}</td>
                    <td class="py-2 pr-3">{{ $app->user?->penerimaProfile?->school_name ?? '-' }}</td>
                    <td class="py-2 pr-3">{{ $statusLabel($app) }}</td>
                    <td class="py-2 pr-3 text-right tabular-nums">{{ $app->saw_score !== null ? number_format((float) $app->saw_score, 4, ',', '') : '-' }}</td>
                    <td class="py-2 pr-3 text-right tabular-nums">{{ $app->smart_rank ?? '-' }}</td>
                    <td class="py-2 text-right tabular-nums">{{ $app->smart_score !== null ? number_format((float) $app->smart_score, 4, ',', '') : '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
