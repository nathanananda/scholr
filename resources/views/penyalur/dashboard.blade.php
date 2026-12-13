@extends('layouts.app')

@section('title', 'Dashboard — Scholr Penyalur')

@section('content')

    @php
        $namaOrg = auth()->user()->penyalurProfile->nama_lembaga ?? 'Penyalur';
        $today = \Carbon\Carbon::now()->locale('id')->isoFormat('dddd, D MMMM YYYY');

        $totalAktif = $stats['total_aktif'] ?? 0;
        $totalPelamar = $stats['total_pelamar'] ?? 0;
        $docPending = $stats['doc_pending'] ?? 0;
        $penerimaDitetapkan = $stats['penerima_ditetapkan'] ?? 0;
        $totalKuota = $stats['total_kuota'] ?? 0;

        $newPelamar = $stats['new_pelamar'] ?? 0;
        $newAktif = $stats['new_aktif'] ?? 0;
    @endphp

    {{-- ============================================================ --}}
    {{-- TOP BAR                                                       --}}
    {{-- ============================================================ --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-xl font-semibold text-ink">Selamat datang, {{ $namaOrg }}!</h1>
            <p class="text-sm text-muted mt-0.5 font-mono">{{ $today }} · Dashboard Penyalur</p>
        </div>
        <div class="flex items-center gap-3">
            {{-- Notifikasi --}}
            <div class="relative">
                <a href="{{ route('penyalur.notifikasi') }}"
                    class="w-9 h-9 bg-surface border border-line rounded-xl flex items-center justify-center text-muted hover:bg-subtle transition-colors">
                    <span class="material-symbols-rounded shrink-0 text-base" aria-hidden="true">notifications</span>
                </a>
                @if (isset($unreadNotif) && $unreadNotif > 0)
                    <span class="absolute top-1.5 right-1.5 w-2 h-2 bg-danger rounded-full border-2 border-white"></span>
                @endif
            </div>
            {{-- CTA --}}
            <a href="{{ route('penyalur.beasiswa.create') }}"
                class="inline-flex items-center gap-2 bg-primary hover:bg-primary-hover text-white text-sm font-semibold px-4 py-2.5 rounded-xl transition-colors shadow-sm ">
                <span class="material-symbols-rounded shrink-0 text-xs" aria-hidden="true">add</span> Buat Beasiswa
            </a>
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- STATS CARDS                                                   --}}
    {{-- ============================================================ --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-5">

        {{-- Beasiswa Aktif --}}
        <div class="bg-surface border border-line rounded-2xl p-4 flex flex-col gap-3">
            <div class="flex items-center justify-between">
                <p class="text-xs text-muted">Beasiswa aktif</p>
                <div class="w-8 h-8 rounded-lg bg-primary-soft flex items-center justify-center">
                    <span class="material-symbols-rounded shrink-0 text-primary text-sm" aria-hidden="true">workspace_premium</span>
                </div>
            </div>
            <div>
                <p class="text-3xl font-bold text-ink leading-none">{{ $totalAktif }}</p>
                @if ($newAktif > 0)
                    <p class="text-xs text-primary mt-1.5 flex items-center gap-1">
                        <span class="material-symbols-rounded shrink-0 text-xs" aria-hidden="true">arrow_upward</span> {{ $newAktif }} baru bulan ini
                    </p>
                @else
                    <p class="text-xs text-muted mt-1.5">beasiswa berjalan</p>
                @endif
            </div>
        </div>

        {{-- Total Pelamar --}}
        <div class="bg-surface border border-line rounded-2xl p-4 flex flex-col gap-3">
            <div class="flex items-center justify-between">
                <p class="text-xs text-muted">Total pelamar</p>
                <div class="w-8 h-8 rounded-lg bg-info-soft flex items-center justify-center">
                    <span class="material-symbols-rounded shrink-0 text-info text-sm" aria-hidden="true">group</span>
                </div>
            </div>
            <div>
                <p class="text-3xl font-bold text-ink leading-none">{{ number_format($totalPelamar) }}</p>
                @if ($newPelamar > 0)
                    <p class="text-xs text-info mt-1.5 flex items-center gap-1">
                        <span class="material-symbols-rounded shrink-0 text-xs" aria-hidden="true">arrow_upward</span> {{ $newPelamar }} pelamar baru
                    </p>
                @else
                    <p class="text-xs text-muted mt-1.5">dari semua beasiswa</p>
                @endif
            </div>
        </div>

        {{-- Dokumen Pending --}}
        <div class="bg-surface border border-line rounded-2xl p-4 flex flex-col gap-3">
            <div class="flex items-center justify-between">
                <p class="text-xs text-muted">Dokumen pending</p>
                <div
                    class="w-8 h-8 rounded-lg {{ $docPending > 0 ? 'bg-warning-soft' : 'bg-subtle' }} flex items-center justify-center">
                    <span class="material-symbols-rounded shrink-0 text-sm {{ $docPending > 0 ? 'text-warning' : 'text-muted' }}" aria-hidden="true">task</span>
                </div>
            </div>
            <div>
                <p class="text-3xl font-bold text-ink leading-none">{{ $docPending }}</p>
                @if ($docPending > 0)
                    <p class="text-xs text-warning mt-1.5 flex items-center gap-1">
                        <span class="material-symbols-rounded shrink-0 text-xs" aria-hidden="true">schedule</span> Perlu ditinjau
                    </p>
                @else
                    <p class="text-xs text-primary mt-1.5 flex items-center gap-1">
                        <span class="material-symbols-rounded shrink-0 text-xs" aria-hidden="true">check_circle</span> Semua beres
                    </p>
                @endif
            </div>
        </div>

        {{-- Penerima Ditetapkan --}}
        <div class="bg-surface border border-line rounded-2xl p-4 flex flex-col gap-3">
            <div class="flex items-center justify-between">
                <p class="text-xs text-muted">Penerima ditetapkan</p>
                <div class="w-8 h-8 rounded-lg bg-primary-soft flex items-center justify-center">
                    <span class="material-symbols-rounded shrink-0 text-primary text-sm" aria-hidden="true">how_to_reg</span>
                </div>
            </div>
            <div>
                <p class="text-3xl font-bold text-ink leading-none">{{ $penerimaDitetapkan }}</p>
                <p class="text-xs text-muted mt-1.5">dari {{ $totalKuota }} total kuota</p>
            </div>
        </div>

    </div>

    {{-- ============================================================ --}}
    {{-- QUICK ACTIONS                                                  --}}
    {{-- ============================================================ --}}
    <div class="grid grid-cols-4 gap-3 mb-5">
        <a href="{{ route('penyalur.beasiswa.create') }}"
            class="bg-surface border border-line rounded-xl p-3.5 flex flex-col items-center gap-2 hover:bg-subtle hover:border-primary/30 transition-all group">
            <div
                class="w-9 h-9 rounded-xl bg-primary-soft flex items-center justify-center group-hover:bg-primary-soft transition-colors">
                <span class="material-symbols-rounded shrink-0 text-primary text-base" aria-hidden="true">add</span>
            </div>
            <span class="text-xs text-muted text-center leading-tight">Buat beasiswa baru</span>
        </a>
        <a href="{{ route('penyalur.pelamar.index') }}"
            class="bg-surface border border-line rounded-xl p-3.5 flex flex-col items-center gap-2 hover:bg-subtle hover:border-info/30 transition-all group">
            <div
                class="w-9 h-9 rounded-xl bg-info-soft flex items-center justify-center group-hover:bg-info-soft transition-colors">
                <span class="material-symbols-rounded shrink-0 text-info text-base" aria-hidden="true">task</span>
            </div>
            <span class="text-xs text-muted text-center leading-tight">Review dokumen</span>
        </a>
        <a href="{{ route('penyalur.beasiswa') }}"
            class="bg-surface border border-line rounded-xl p-3.5 flex flex-col items-center gap-2 hover:bg-subtle hover:border-sun transition-all group">
            <div
                class="w-9 h-9 rounded-xl bg-warning-soft flex items-center justify-center group-hover:bg-warning-soft transition-colors">
                <span class="material-symbols-rounded shrink-0 text-warning text-base" aria-hidden="true">bar_chart</span>
            </div>
            <span class="text-xs text-muted text-center leading-tight">Kelola beasiswa</span>
        </a>
        <a href="{{ route('penyalur.profile') }}"
            class="bg-surface border border-line rounded-xl p-3.5 flex flex-col items-center gap-2 hover:bg-subtle hover:border-line-strong transition-all group">
            <div
                class="w-9 h-9 rounded-xl bg-subtle flex items-center justify-center group-hover:bg-line transition-colors">
                <span class="material-symbols-rounded shrink-0 text-muted text-base" aria-hidden="true">apartment</span>
            </div>
            <span class="text-xs text-muted text-center leading-tight">Profil organisasi</span>
        </a>
    </div>

    {{-- ============================================================ --}}
    {{-- MAIN CONTENT GRID                                             --}}
    {{-- ============================================================ --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-4">

        {{-- Beasiswa berjalan --}}
        <div class="bg-surface border border-line rounded-2xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-line flex items-center justify-between">
                <h2 class="font-semibold text-ink text-sm flex items-center gap-2">
                    <span class="material-symbols-rounded shrink-0 text-primary text-sm" aria-hidden="true">workspace_premium</span> Beasiswa berjalan
                </h2>
                <a href="{{ route('penyalur.beasiswa') }}"
                    class="text-xs text-primary hover:text-primary transition-colors">
                    Lihat semua →
                </a>
            </div>
            <div class="divide-y divide-line">
                @forelse($beasiswaBerjalan ?? [] as $bs)
                    @php
                        $statusColor = match ($bs->status) {
                            'active' => 'bg-primary-soft text-primary',
                            'draft' => 'bg-subtle text-muted',
                            'completed' => 'bg-subtle text-muted',
                            default => 'bg-subtle text-muted',
                        };
                        $statusLabel = match ($bs->status) {
                            'active' => 'Aktif',
                            'draft' => 'Draft',
                            'completed' => 'Selesai',
                            default => $bs->status,
                        };
                        $isDeadlineSoon =
                            \Carbon\Carbon::parse($bs->close_date)->diffInDays(now()) <= 7 && $bs->status === 'active';
                    @endphp
                    <div class="flex items-center justify-between px-5 py-3 hover:bg-subtle transition-colors">
                        <div class="flex items-center gap-3 min-w-0">
                            <div
                                class="w-2 h-2 rounded-full flex-shrink-0 {{ $bs->status === 'active' ? 'bg-primary' : 'bg-line' }}">
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-ink truncate">{{ $bs->name }}</p>
                                <p class="text-xs text-muted mt-0.5">
                                    Tutup
                                    {{ \Carbon\Carbon::parse($bs->close_date)->locale('id')->isoFormat('D MMM YYYY') }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2.5 flex-shrink-0 ml-3">
                            <div class="text-right">
                                <p class="text-xs font-semibold text-ink">{{ $bs->applications_count ?? 0 }} pelamar
                                </p>
                            </div>
                            @if ($isDeadlineSoon)
                                <span
                                    class="text-xs font-semibold bg-warning-soft text-warning px-2 py-0.5 rounded-full whitespace-nowrap">Segera
                                    tutup</span>
                            @else
                                <span
                                    class="text-xs font-semibold {{ $statusColor }} px-2 py-0.5 rounded-full">{{ $statusLabel }}</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center">
                        <span class="material-symbols-rounded shrink-0 text-muted text-2xl mb-2" aria-hidden="true">folder_open</span>
                        <p class="text-sm text-muted">Belum ada beasiswa aktif</p>
                        <a href="{{ route('penyalur.beasiswa.create') }}"
                            class="text-xs text-primary hover:underline mt-1 inline-block">Buat beasiswa pertama →</a>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Aktivitas terbaru --}}
        <div class="bg-surface border border-line rounded-2xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-line flex items-center justify-between">
                <h2 class="font-semibold text-ink text-sm flex items-center gap-2">
                    <span class="material-symbols-rounded shrink-0 text-primary text-sm" aria-hidden="true">bolt</span> Aktivitas terbaru
                </h2>
                <a href="{{ route('penyalur.notifikasi') }}"
                    class="text-xs text-primary hover:text-primary transition-colors">
                    Semua →
                </a>
            </div>
            <div class="divide-y divide-line">
                @forelse($recentActivities ?? [] as $activity)
                    @php
                        $initials = strtoupper(substr($activity->user->name ?? '?', 0, 2));
                        $avatarColors = [
                            'bg-primary-soft text-primary',
                            'bg-info-soft text-info',
                            'bg-warning-soft text-warning',
                            'bg-danger-soft text-danger',
                            'bg-primary-soft text-primary',
                        ];
                        $colorClass = $avatarColors[$loop->index % count($avatarColors)];
                    @endphp
                    <div class="flex items-start gap-3 px-5 py-3 hover:bg-subtle transition-colors">
                        <div
                            class="w-8 h-8 rounded-full {{ $colorClass }} flex items-center justify-center flex-shrink-0 text-xs font-semibold mt-0.5">
                            {{ $initials }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-ink">{{ $activity->user->name ?? '-' }}</p>
                            <p class="text-xs text-muted mt-0.5 leading-snug">{{ $activity->note }}</p>
                        </div>
                        <span class="text-xs text-muted whitespace-nowrap mt-0.5 flex-shrink-0">
                            {{ \Carbon\Carbon::parse($activity->created_at)->diffForHumans(null, true, true) }}
                        </span>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center">
                        <span class="material-symbols-rounded shrink-0 text-muted text-2xl mb-2" aria-hidden="true">schedule</span>
                        <p class="text-sm text-muted">Belum ada aktivitas terbaru</p>
                    </div>
                @endforelse
            </div>
        </div>

    </div>

    {{-- ============================================================ --}}
    {{-- SECOND ROW                                                    --}}
    {{-- ============================================================ --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

        {{-- Progres kuota --}}
        <div class="bg-surface border border-line rounded-2xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-line">
                <h2 class="font-semibold text-ink text-sm flex items-center gap-2">
                    <span class="material-symbols-rounded shrink-0 text-primary text-sm" aria-hidden="true">contrast</span> Progres kuota per beasiswa
                </h2>
            </div>
            <div class="px-5 py-4 space-y-4">
                @forelse($progressKuota ?? [] as $item)
                    @php
                        $pct = $item['kuota'] > 0 ? min(100, round(($item['ditetapkan'] / $item['kuota']) * 100)) : 0;
                        $barColors = ['#1D9E75', '#378ADD', '#BA7517', '#888780', '#5DCAA5'];
                        $barColor = $barColors[$loop->index % count($barColors)];
                    @endphp
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <p class="text-xs text-ink truncate max-w-[70%]">{{ $item['name'] }}</p>
                            <p class="text-xs text-muted flex-shrink-0 ml-2">{{ $item['ditetapkan'] }} /
                                {{ $item['kuota'] }}</p>
                        </div>
                        <div class="h-1.5 bg-subtle rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-500"
                                style="width: {{ $pct }}%; background: {{ $barColor }}"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-muted text-center py-4">Belum ada data kuota</p>
                @endforelse
            </div>
        </div>

        {{-- Dokumen perlu ditinjau --}}
        <div class="bg-surface border border-line rounded-2xl overflow-hidden">
            <div class="px-5 py-3.5 border-b border-line flex items-center justify-between">
                <h2 class="font-semibold text-ink text-sm flex items-center gap-2">
                    <span class="material-symbols-rounded shrink-0 text-warning text-sm" aria-hidden="true">assignment_late</span> Dokumen perlu ditinjau
                    @if ($docPending > 0)
                        <span
                            class="text-xs font-semibold bg-warning-soft text-warning px-1.5 py-0.5 rounded-full">{{ $docPending }}</span>
                    @endif
                </h2>
                <a href="{{ route('penyalur.pelamar.index') }}"
                    class="text-xs text-primary hover:text-primary transition-colors">
                    Review semua →
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm" style="table-layout: fixed">
                    <colgroup>
                        <col style="width: 35%">
                        <col style="width: 38%">
                        <col style="width: 27%">
                    </colgroup>
                    <thead>
                        <tr class="bg-subtle/60 border-b border-line">
                            <th
                                class="px-4 py-2.5 text-left text-xs font-semibold text-muted uppercase tracking-wide">
                                Pelamar</th>
                            <th
                                class="px-4 py-2.5 text-left text-xs font-semibold text-muted uppercase tracking-wide">
                                Beasiswa</th>
                            <th
                                class="px-4 py-2.5 text-left text-xs font-semibold text-muted uppercase tracking-wide">
                                Dokumen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse($dokumenPending ?? [] as $doc)
                            @php
                                $initials = strtoupper(substr($doc->application->user->name ?? '?', 0, 2));
                                $avatarColors = [
                                    'bg-primary-soft text-primary',
                                    'bg-info-soft text-info',
                                    'bg-warning-soft text-warning',
                                    'bg-danger-soft text-danger',
                                ];
                                $colorClass = $avatarColors[$loop->index % count($avatarColors)];
                            @endphp
                            <tr class="hover:bg-subtle transition-colors">
                                <td class="px-4 py-2.5">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <div
                                            class="w-6 h-6 rounded-full {{ $colorClass }} flex items-center justify-center flex-shrink-0 text-xs font-semibold">
                                            {{ $initials }}
                                        </div>
                                        <span
                                            class="text-xs text-ink truncate">{{ Str::limit($doc->application->user->name ?? '-', 14) }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 text-xs text-muted truncate">
                                    {{ Str::limit($doc->application->scholarship->name ?? '-', 18) }}
                                </td>
                                <td class="px-4 py-2.5">
                                    <span
                                        class="text-xs font-semibold bg-warning-soft text-warning px-2 py-0.5 rounded-full whitespace-nowrap">
                                        {{ Str::limit($doc->scholarshipDocument->name ?? '-', 10) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-6 text-center">
                                    <span class="material-symbols-rounded shrink-0 text-primary text-xl mb-1.5 block" aria-hidden="true">check_circle</span>
                                    <p class="text-xs text-muted">Semua dokumen sudah ditinjau</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>

@endsection
