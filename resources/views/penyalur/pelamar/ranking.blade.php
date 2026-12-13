@extends('layouts.app')

@section('title', 'Ranking SPK · ' . $scholarship->name)

@php
    $fmt = fn($value, $decimals = 4) => rtrim(rtrim(number_format($value, $decimals), '0'), '.');
@endphp

@section('content')

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-sm text-muted mb-5">
        <a href="{{ route('penyalur.pelamar.index') }}" class="hover:text-primary transition-colors">Manajemen Pelamar</a>
        <span class="material-symbols-rounded shrink-0 text-xs" aria-hidden="true">chevron_right</span>
        <a href="{{ route('penyalur.pelamar.show', $scholarship->id) }}" class="hover:text-primary transition-colors">
            {{ Str::limit($scholarship->name, 30) }}
        </a>
        <span class="material-symbols-rounded shrink-0 text-xs" aria-hidden="true">chevron_right</span>
        <span class="text-muted font-medium">Hasil SPK</span>
    </div>

    {{-- Alert --}}
    @if (session('success'))
        <div
            class="mb-4 flex items-center gap-3 bg-primary-soft border border-primary/30 text-primary rounded-xl px-4 py-3 text-sm">
            <span class="material-symbols-rounded shrink-0" aria-hidden="true">check_circle</span> {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="mb-4 flex items-center gap-3 bg-danger-soft border border-danger/30 text-danger rounded-xl px-4 py-3 text-sm">
            <span class="material-symbols-rounded shrink-0" aria-hidden="true">error</span> {{ session('error') }}
        </div>
    @endif

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="font-display text-xl font-bold text-ink">Hasil Perhitungan SPK</h1>
            <p class="text-muted text-sm mt-0.5">
                {{ $scholarship->name }} · Kuota:
                <span class="font-semibold text-ink">{{ $scholarship->quota }} penerima</span>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-button variant="ghost" :href="route('penyalur.pelamar.export', $scholarship->id)" data-no-skeleton>
                <x-icon name="download" /> Ekspor Excel
            </x-button>
            <x-button variant="ghost" :href="route('penyalur.pelamar.export', [$scholarship->id, 'format' => 'cetak'])" target="_blank" data-no-skeleton>
                <x-icon name="print" /> Cetak / PDF
            </x-button>
            @if ($scholarship->has_extra_stage && $phase !== 'shortlist')
                <x-button variant="secondary" :href="route('penyalur.pelamar.tahap', $scholarship->id)">
                    <x-icon name="groups" /> Tahap seleksi
                </x-button>
            @endif
            @if ($phase === 'tetapkan' || $phase === 'shortlist')
                <form action="{{ route('penyalur.pelamar.runSpk', $scholarship->id) }}" method="POST"
                    onsubmit="return confirm('Hitung ulang SAW & SMART? Hasil sebelumnya akan ditimpa.')">
                    @csrf
                    <x-button variant="secondary" data-loading-text="Menghitung…"><x-icon name="refresh" /> Hitung ulang SPK</x-button>
                </form>
            @endif
        </div>
    </div>

    {{-- Summary Cards --}}
    @php
        $totalPelamar = $applications->count();
        $topSaw = $applications->sortBy('saw_rank')->first();
        $topSmart = $applications->sortBy('smart_rank')->first();
        $avgSaw = $applications->avg('saw_score');
        $avgSmart = $applications->avg('smart_score');
    @endphp
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
        <div class="bg-surface rounded-2xl border border-line px-4 py-4">
            <p class="text-muted text-xs mb-1">Total Pelamar</p>
            <p class="font-display font-bold text-2xl text-ink">{{ $totalPelamar }}</p>
            <p class="text-muted text-xs mt-0.5">yang dihitung</p>
        </div>
        <div class="bg-surface rounded-2xl border border-line px-4 py-4">
            <p class="text-muted text-xs mb-1">Kuota Tersisa</p>
            @php $accepted = $applications->whereIn('status', \App\Models\Application::RECIPIENT_STATUSES)->count(); @endphp
            <p class="font-display font-bold text-2xl text-primary">{{ $scholarship->quota - $accepted }}</p>
            <p class="text-muted text-xs mt-0.5">dari {{ $scholarship->quota }} kuota</p>
        </div>
        <div class="bg-surface rounded-2xl border border-line px-4 py-4">
            <p class="text-muted text-xs mb-1">Beda Ranking</p>
            <p class="font-display font-bold text-2xl {{ $totalChanged > 0 ? 'text-warning' : 'text-primary' }}">
                {{ $totalChanged }}
            </p>
            <p class="text-muted text-xs mt-0.5">pelamar beda posisi SAW↔SMART</p>
        </div>
        <div class="bg-surface rounded-2xl border border-line px-4 py-4">
            <p class="text-muted text-xs mb-1">Selisih Terbesar</p>
            <p class="font-display font-bold text-2xl {{ $maxDiff > 0 ? 'text-warning' : 'text-primary' }}">
                {{ $maxDiff > 0 ? '+' . $maxDiff : '0' }}
            </p>
            <p class="text-muted text-xs mt-0.5">posisi ranking antar metode</p>
        </div>
    </div>

    {{-- ── TAB NAVIGATION ─────────────────────────────────────── --}}
    <div class="border-b border-line mb-6">
        <nav class="flex gap-1 -mb-px">
            @foreach ([['id' => 'tab-saw', 'label' => 'Hasil SAW', 'icon' => 'table_rows'], ['id' => 'tab-smart', 'label' => 'Hasil SMART', 'icon' => 'table_rows'], ['id' => 'tab-compare', 'label' => 'Perbandingan', 'icon' => 'swap_horiz'], ['id' => 'tab-tetapkan', 'label' => match ($phase) { 'shortlist' => 'Pilih shortlist', 'tahap' => 'Tetapkan penerima', 'hasil' => 'Hasil penetapan', default => 'Tetapkan penerima' }, 'icon' => 'how_to_reg']] as $tab)
                <button onclick="switchTab('{{ $tab['id'] }}')" id="btn-{{ $tab['id'] }}"
                    class="tab-btn flex items-center gap-2 px-4 py-3 text-sm font-medium border-b-2 transition-colors whitespace-nowrap
                    {{ $tab['id'] === 'tab-saw' ? 'border-primary text-primary' : 'border-transparent text-muted hover:text-ink' }}">
                    <span class="material-symbols-rounded shrink-0 text-xs" aria-hidden="true">{{ $tab['icon'] }}</span>
                    {{ $tab['label'] }}
                    @if ($tab['id'] === 'tab-compare' && $totalChanged > 0)
                        <span
                            class="ml-1 text-xs bg-warning-soft text-warning font-bold px-1.5 py-0.5 rounded-full">{{ $totalChanged }}</span>
                    @endif
                    @if ($tab['id'] === 'tab-tetapkan' && $phase === 'hasil')
                        <span
                            class="ml-1 text-xs bg-primary-soft text-primary font-bold px-1.5 py-0.5 rounded-full">✓</span>
                    @endif
                </button>
            @endforeach
        </nav>
    </div>

    {{-- ══════════════════════════════════════════════════════════ --}}
    {{-- TAB 1: HASIL SAW                                          --}}
    {{-- ══════════════════════════════════════════════════════════ --}}
    <div id="tab-saw" class="tab-panel">

        {{-- Formula SAW --}}
        <div
            class="mb-4 bg-info-soft border border-info/30 rounded-xl px-4 py-3 text-xs text-info flex flex-wrap gap-x-6 gap-y-1.5 items-center">
            <span class="font-semibold">Formula SAW:</span>
            <span>Benefit: <code class="font-mono">r = x / max(x)</code></span>
            <span>Cost: <code class="font-mono">r = min(x) / x</code></span>
            <span>Skor: <code class="font-mono">V = Σ(w × r)</code></span>
        </div>

        <div class="bg-surface rounded-2xl border border-line overflow-hidden">
            <div
                class="px-5 py-4 border-b border-line flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="font-display font-bold text-ink">Matriks Perhitungan SAW</h2>
                    <p class="text-muted text-xs mt-0.5">
                        Nilai mentah <span class="font-mono text-muted">(xij)</span>,
                        normalisasi <span class="font-mono text-primary">(rij)</span>,
                        tertimbang <span class="font-mono text-primary">(wj·rij)</span>
                    </p>
                </div>
                <div class="flex items-center gap-4 text-xs text-muted flex-wrap">
                    <span class="flex items-center gap-1"><span
                            class="w-2 h-2 rounded-full bg-line-strong inline-block"></span>xij</span>
                    <span class="flex items-center gap-1"><span
                            class="w-2 h-2 rounded-full bg-primary inline-block"></span>rij</span>
                    <span class="flex items-center gap-1"><span
                            class="w-2 h-2 rounded-full bg-primary inline-block"></span>wj·rij</span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-subtle border-b border-line">
                            <th
                                class="sticky left-0 bg-subtle text-left px-4 py-3 text-xs font-semibold text-muted uppercase tracking-wide whitespace-nowrap w-12">
                                Rank</th>
                            <th
                                class="text-left px-4 py-3 text-xs font-semibold text-muted uppercase tracking-wide whitespace-nowrap min-w-[150px]">
                                Pelamar</th>
                            @foreach ($scholarship->criteria as $c)
                                <th colspan="3"
                                    class="text-center px-2 py-3 text-xs font-semibold text-muted border-l border-line whitespace-nowrap">
                                    <div>{{ Str::limit($c->name, 16) }}</div>
                                    <div class="flex items-center justify-center gap-1.5 mt-1 font-normal normal-case">
                                        <span
                                            class="{{ $c->type === 'Benefit' ? 'bg-primary-soft text-primary' : 'bg-danger-soft text-danger' }} text-xs font-bold px-1.5 py-0.5 rounded">
                                            {{ $c->type === 'Benefit' ? 'B' : 'C' }}
                                        </span>
                                        <span
                                            class="text-muted text-xs">{{ rtrim(rtrim(number_format($c->weight, 2), '0'), '.') }}%</span>
                                    </div>
                                </th>
                            @endforeach
                            <th
                                class="text-right px-4 py-3 text-xs font-semibold text-primary uppercase tracking-wide whitespace-nowrap border-l border-line">
                                Skor (Vi)</th>
                            <th class="text-center px-4 py-3 text-xs font-semibold text-muted uppercase tracking-wide">
                                Status</th>
                        </tr>
                        <tr class="bg-subtle/50 border-b border-line text-xs font-medium">
                            <th class="sticky left-0 bg-subtle/50 px-1 py-1"></th>
                            <th class="px-1 py-1"></th>
                            @foreach ($scholarship->criteria as $c)
                                <th class="px-3 py-1 text-muted border-l border-line text-center font-mono">xij
                                </th>
                                <th class="px-3 py-1 text-primary text-center font-mono">rij</th>
                                <th class="px-3 py-1 text-primary text-center font-mono">wj·rij</th>
                            @endforeach
                            <th class="border-l border-line"></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($applications->sortBy('saw_rank') as $app)
                            @php
                                $inQuota = $app->saw_rank <= $scholarship->quota;
                                $rowBg =
                                    in_array($app->status, ['offered', 'accepted'], true)
                                        ? 'bg-primary-soft/50'
                                        : ($inQuota
                                            ? 'bg-primary-soft/30'
                                            : '');
                            @endphp
                            <tr class="{{ $rowBg }} hover:bg-subtle transition-colors">
                                <td class="sticky left-0 {{ $rowBg ?: 'bg-surface' }} px-4 py-3 text-center font-bold">
                                    @if ($app->saw_rank === 1)
                                        🥇
                                    @elseif($app->saw_rank === 2)
                                        🥈
                                    @elseif($app->saw_rank === 3)
                                        🥉
                                    @else
                                        <span class="text-muted text-sm">#{{ $app->saw_rank }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <div
                                            class="w-7 h-7 rounded-full bg-primary-soft flex items-center justify-center flex-shrink-0">
                                            <span
                                                class="text-xs font-bold text-primary uppercase">{{ substr($app->user->name, 0, 2) }}</span>
                                        </div>
                                        <div>
                                            <p class="font-medium text-ink text-xs whitespace-nowrap">
                                                {{ $app->user->name }}</p>
                                            @if ($inQuota && $phase !== 'hasil')
                                                <span
                                                    class="text-xs bg-primary-soft text-primary px-1.5 py-0.5 rounded font-semibold">Dalam
                                                    Kuota</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                @foreach ($scholarship->criteria as $c)
                                    @php $r = $app->sawResults->firstWhere('criteria_id', $c->id); @endphp
                                    <td
                                        class="px-3 py-3 text-center text-xs text-muted border-l border-line font-mono whitespace-nowrap">
                                        {{ $r ? number_format($r->raw_value, 2) : '-' }}</td>
                                    <td class="px-3 py-3 text-center text-xs text-primary font-mono whitespace-nowrap">
                                        {{ $r ? number_format($r->normalized_value, 4) : '-' }}</td>
                                    <td
                                        class="px-3 py-3 text-center text-xs text-primary font-medium font-mono whitespace-nowrap">
                                        {{ $r ? number_format($r->weighted_value, 4) : '-' }}</td>
                                @endforeach
                                <td class="px-4 py-3 text-right border-l border-line">
                                    <span
                                        class="font-display font-bold text-primary text-base">{{ number_format($app->saw_score, 4) }}</span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <x-status-chip type="application" :status="$app->status" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div
                class="px-5 py-3 border-t border-line bg-subtle/50 flex flex-wrap gap-x-5 gap-y-1.5 text-xs text-muted">
                <span class="flex items-center gap-1.5"><span
                        class="w-3 h-2 rounded-sm bg-primary-soft border border-primary/30 inline-block"></span> Dalam
                    kuota</span>
                <span class="flex items-center gap-1.5"><span
                        class="w-3 h-2 rounded-sm bg-primary-soft border border-primary/30 inline-block"></span> Ditetapkan
                    diterima</span>
                <span class="ml-auto">Diurutkan skor SAW tertinggi</span>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════ --}}
    {{-- TAB 2: HASIL SMART                                        --}}
    {{-- ══════════════════════════════════════════════════════════ --}}
    <div id="tab-smart" class="tab-panel hidden">

        {{-- Formula SMART --}}
        <div
            class="mb-4 bg-primary-soft border border-primary/30 rounded-xl px-4 py-3 text-xs text-ink flex flex-wrap gap-x-6 gap-y-1.5 items-center">
            <span class="font-semibold">Formula SMART:</span>
            <span>Benefit: <code class="font-mono">u = (x − min) / (max − min)</code></span>
            <span>Cost: <code class="font-mono">u = (max − x) / (max − min)</code></span>
            <span>Skor: <code class="font-mono">U = Σ(w × u)</code></span>
        </div>

        <div class="bg-surface rounded-2xl border border-line overflow-hidden">
            <div
                class="px-5 py-4 border-b border-line flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="font-display font-bold text-ink">Matriks Perhitungan SMART</h2>
                    <p class="text-muted text-xs mt-0.5">
                        Nilai mentah <span class="font-mono text-muted">(xij)</span>,
                        normalisasi min-max <span class="font-mono text-primary">(uij)</span>,
                        tertimbang <span class="font-mono text-primary">(wj·uij)</span>
                    </p>
                </div>
                <div class="flex items-center gap-4 text-xs text-muted flex-wrap">
                    <span class="flex items-center gap-1"><span
                            class="w-2 h-2 rounded-full bg-line-strong inline-block"></span>xij</span>
                    <span class="flex items-center gap-1"><span
                            class="w-2 h-2 rounded-full bg-primary inline-block"></span>uij</span>
                    <span class="flex items-center gap-1"><span
                            class="w-2 h-2 rounded-full bg-primary inline-block"></span>wj·uij</span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-subtle border-b border-line">
                            <th
                                class="sticky left-0 bg-subtle text-left px-4 py-3 text-xs font-semibold text-muted uppercase tracking-wide whitespace-nowrap w-12">
                                Rank</th>
                            <th
                                class="text-left px-4 py-3 text-xs font-semibold text-muted uppercase tracking-wide whitespace-nowrap min-w-[150px]">
                                Pelamar</th>
                            @foreach ($scholarship->criteria as $c)
                                <th colspan="3"
                                    class="text-center px-2 py-3 text-xs font-semibold text-muted border-l border-line whitespace-nowrap">
                                    <div>{{ Str::limit($c->name, 16) }}</div>
                                    <div class="flex items-center justify-center gap-1.5 mt-1 font-normal normal-case">
                                        <span
                                            class="{{ $c->type === 'Benefit' ? 'bg-primary-soft text-primary' : 'bg-danger-soft text-danger' }} text-xs font-bold px-1.5 py-0.5 rounded">
                                            {{ $c->type === 'Benefit' ? 'B' : 'C' }}
                                            <span
                                                class="text-muted text-xs">{{ rtrim(rtrim(number_format($c->weight, 2), '0'), '.') }}%</span>
                                    </div>
                                </th>
                            @endforeach
                            <th
                                class="text-right px-4 py-3 text-xs font-semibold text-primary uppercase tracking-wide whitespace-nowrap border-l border-line">
                                Skor (Ui)</th>
                            <th class="text-center px-4 py-3 text-xs font-semibold text-muted uppercase tracking-wide">
                                Status</th>
                        </tr>
                        <tr class="bg-subtle/50 border-b border-line text-xs font-medium">
                            <th class="sticky left-0 bg-subtle/50 px-1 py-1"></th>
                            <th class="px-1 py-1"></th>
                            @foreach ($scholarship->criteria as $c)
                                <th class="px-3 py-1 text-muted border-l border-line text-center font-mono">xij
                                </th>
                                <th class="px-3 py-1 text-primary text-center font-mono">uij</th>
                                <th class="px-3 py-1 text-primary text-center font-mono">wj·uij</th>
                            @endforeach
                            <th class="border-l border-line"></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($applications->sortBy('smart_rank') as $app)
                            @php
                                $inQuota = $app->smart_rank <= $scholarship->quota;
                                $rowBg =
                                    in_array($app->status, ['offered', 'accepted'], true)
                                        ? 'bg-primary-soft/50'
                                        : ($inQuota
                                            ? 'bg-primary-soft/30'
                                            : '');
                            @endphp
                            <tr class="{{ $rowBg }} hover:bg-subtle transition-colors">
                                <td class="sticky left-0 {{ $rowBg ?: 'bg-surface' }} px-4 py-3 text-center font-bold">
                                    @if ($app->smart_rank === 1)
                                        🥇
                                    @elseif($app->smart_rank === 2)
                                        🥈
                                    @elseif($app->smart_rank === 3)
                                        🥉
                                    @else
                                        <span class="text-muted text-sm">#{{ $app->smart_rank }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <div
                                            class="w-7 h-7 rounded-full bg-primary-soft flex items-center justify-center flex-shrink-0">
                                            <span
                                                class="text-xs font-bold text-primary uppercase">{{ substr($app->user->name, 0, 2) }}</span>
                                        </div>
                                        <div>
                                            <p class="font-medium text-ink text-xs whitespace-nowrap">
                                                {{ $app->user->name }}</p>
                                            @if ($inQuota && $phase !== 'hasil')
                                                <span
                                                    class="text-xs bg-primary-soft text-primary px-1.5 py-0.5 rounded font-semibold">Dalam
                                                    Kuota</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                @foreach ($scholarship->criteria as $c)
                                    @php $r = $app->smartResults->firstWhere('criteria_id', $c->id); @endphp
                                    <td
                                        class="px-3 py-3 text-center text-xs text-muted border-l border-line font-mono whitespace-nowrap">
                                        {{ $r ? number_format($r->raw_value, 2) : '-' }}</td>
                                    <td class="px-3 py-3 text-center text-xs text-primary font-mono whitespace-nowrap">
                                        {{ $r ? number_format($r->normalized_value, 4) : '-' }}</td>
                                    <td
                                        class="px-3 py-3 text-center text-xs text-primary font-medium font-mono whitespace-nowrap">
                                        {{ $r ? number_format($r->weighted_value, 4) : '-' }}</td>
                                @endforeach
                                <td class="px-4 py-3 text-right border-l border-line">
                                    <span
                                        class="font-display font-bold text-primary text-base">{{ number_format($app->smart_score, 4) }}</span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <x-status-chip type="application" :status="$app->status" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div
                class="px-5 py-3 border-t border-line bg-subtle/50 flex flex-wrap gap-x-5 gap-y-1.5 text-xs text-muted">
                <span class="flex items-center gap-1.5"><span
                        class="w-3 h-2 rounded-sm bg-primary-soft border border-primary/30 inline-block"></span> Dalam
                    kuota</span>
                <span class="flex items-center gap-1.5"><span
                        class="w-3 h-2 rounded-sm bg-primary-soft border border-primary/30 inline-block"></span> Ditetapkan
                    diterima</span>
                <span class="ml-auto">Diurutkan skor SMART tertinggi</span>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════ --}}
    {{-- TAB 3: PERBANDINGAN                                       --}}
    {{-- ══════════════════════════════════════════════════════════ --}}
    <div id="tab-compare" class="tab-panel hidden">

        {{-- Ringkasan analisis --}}
        <div class="mb-5 bg-surface border border-line rounded-2xl p-5">
            <p class="text-xs font-semibold text-muted uppercase tracking-widest mb-3">Ringkasan Analisis</p>
            <p class="text-sm text-muted leading-relaxed">
                Dari <strong class="text-ink">{{ $totalPelamar }} pelamar</strong>,
                @if ($totalChanged === 0)
                    <span class="text-primary font-semibold">semua memiliki ranking yang sama</span>
                    di kedua metode. SAW dan SMART menghasilkan kesimpulan yang konsisten.
                @else
                    <span class="text-warning font-semibold">{{ $totalChanged }} pelamar</span>
                    memiliki perbedaan posisi ranking antara SAW dan SMART,
                    dengan selisih terbesar <strong class="text-ink">{{ $maxDiff }} posisi</strong>.
                    Perbedaan ini disebabkan oleh perbedaan rumus normalisasi: SAW menggunakan nilai maksimum sebagai
                    acuan,
                    sedangkan SMART memperhitungkan seluruh rentang nilai (min–max).
                @endif
            </p>
        </div>

        <div class="bg-surface rounded-2xl border border-line overflow-hidden">
            <div class="px-5 py-4 border-b border-line">
                <h2 class="font-display font-bold text-ink">Tabel Perbandingan Ranking</h2>
                <p class="text-muted text-xs mt-0.5">Baris kuning = ranking berbeda antar metode</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr
                            class="bg-subtle border-b border-line text-xs font-semibold text-muted uppercase tracking-wide">
                            <th class="text-left px-5 py-3 min-w-[160px]">Pelamar</th>
                            <th class="text-center px-4 py-3 text-primary whitespace-nowrap">Rank SAW</th>
                            <th class="text-center px-4 py-3 text-primary whitespace-nowrap">Skor SAW</th>
                            <th class="text-center px-4 py-3 text-primary whitespace-nowrap">Rank SMART</th>
                            <th class="text-center px-4 py-3 text-primary whitespace-nowrap">Skor SMART</th>
                            <th class="text-center px-4 py-3 whitespace-nowrap">Selisih Rank</th>
                            <th class="text-center px-4 py-3">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($comparisons as $item)
                            @php
                                $app = $item['app'];
                                $diff = $item['rank_diff'];
                                $changed = $item['is_changed'];
                                $sawRank = $app->saw_rank;
                                $smtRank = $app->smart_rank;
                                $rowBg = $changed ? 'bg-warning-soft/50' : '';
                            @endphp
                            <tr class="{{ $rowBg }} hover:bg-subtle transition-colors">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <div
                                            class="w-7 h-7 rounded-full {{ $changed ? 'bg-warning-soft' : 'bg-subtle' }} flex items-center justify-center flex-shrink-0">
                                            <span
                                                class="text-xs font-bold {{ $changed ? 'text-warning' : 'text-muted' }} uppercase">{{ substr($app->user->name, 0, 2) }}</span>
                                        </div>
                                        <span class="font-medium text-ink text-sm">{{ $app->user->name }}</span>
                                    </div>
                                </td>
                                {{-- SAW --}}
                                <td class="px-4 py-3.5 text-center">
                                    <span
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-primary-soft text-primary font-bold text-sm">
                                        {{ $sawRank }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center font-mono text-xs text-primary">
                                    {{ number_format($app->saw_score, 4) }}
                                </td>
                                {{-- SMART --}}
                                <td class="px-4 py-3.5 text-center">
                                    <span
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-primary-soft text-primary font-bold text-sm">
                                        {{ $smtRank }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center font-mono text-xs text-primary">
                                    {{ number_format($app->smart_score, 4) }}
                                </td>
                                {{-- Selisih --}}
                                <td class="px-4 py-3.5 text-center">
                                    @if ($diff === 0)
                                        <span
                                            class="text-xs bg-primary-soft text-primary font-bold px-2.5 py-1 rounded-full">Sama</span>
                                    @else
                                        @php
                                            $arrow = $smtRank < $sawRank ? '↑' : '↓';
                                            $color = $smtRank < $sawRank ? 'text-primary' : 'text-danger';
                                        @endphp
                                        <span
                                            class="text-xs bg-warning-soft text-warning font-bold px-2.5 py-1 rounded-full">
                                            {{ $arrow }} {{ $diff }}
                                        </span>
                                    @endif
                                </td>
                                {{-- Keterangan --}}
                                <td class="px-4 py-3.5 text-center text-xs text-muted">
                                    @if ($diff === 0)
                                        <span class="text-primary">Konsisten</span>
                                    @elseif($smtRank < $sawRank)
                                        <span class="text-primary">Naik di SMART</span>
                                    @else
                                        <span class="text-danger">Turun di SMART</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div
                class="px-5 py-3 border-t border-line bg-subtle/50 flex flex-wrap gap-x-5 gap-y-1.5 text-xs text-muted">
                <span class="flex items-center gap-1.5"><span
                        class="w-3 h-2 rounded-sm bg-warning-soft border border-sun inline-block"></span> Ranking
                    berbeda antar metode</span>
                <span class="flex items-center gap-1.5"><span
                        class="w-3 h-2 rounded-sm bg-surface border border-line inline-block"></span> Ranking
                    konsisten</span>
                <span class="ml-auto">↑ = naik di SMART · ↓ = turun di SMART</span>
            </div>
        </div>
    </div>

    {{-- ══════════════════════════════════════════════════════════ --}}
    {{-- TAB 4: TETAPKAN PENERIMA                                  --}}
    {{-- ══════════════════════════════════════════════════════════ --}}
    <div id="tab-tetapkan" class="tab-panel hidden">
        @include('penyalur.pelamar.partials.tetapkan')
    </div>

@endsection

@section('script')
    <script>
        // Batas pilihan: shortlist minimal sebanyak kuota, penetapan maksimal sebanyak kuota.
        const quota = {{ $scholarship->quota }};
        const isShortlist = @js($phase === 'shortlist');

        // ── Tab switching ───────────────────────────────────────────
        function switchTab(tabId) {
            document.querySelectorAll('.tab-panel').forEach(p => p.classList.add('hidden'));
            document.querySelectorAll('.tab-btn').forEach(b => {
                b.classList.remove('border-primary', 'text-primary');
                b.classList.add('border-transparent', 'text-muted');
            });
            document.getElementById(tabId).classList.remove('hidden');
            const btn = document.getElementById('btn-' + tabId);
            btn.classList.remove('border-transparent', 'text-muted');
            btn.classList.add('border-primary', 'text-primary');
        }

        // ── Urutkan daftar pilihan berdasarkan SAW atau SMART ─────
        function sortByMethod(method) {
            const list = document.getElementById('penerima-list');
            const items = Array.from(list.querySelectorAll('label'));
            items.sort((a, b) => parseInt(a.dataset[method + 'Rank']) - parseInt(b.dataset[method + 'Rank']));
            items.forEach(item => list.appendChild(item));
        }

        // ── Quota validation ────────────────────────────────────────
        function validateQuota() {
            const checked = document.querySelectorAll('input[name="application_ids[]"]:checked').length;
            const warning = document.getElementById('quota-warning');
            const btn = document.getElementById('btn-submit-tetapkan');
            const counter = document.getElementById('selected-count');

            if (counter) counter.textContent = checked;

            if (!isShortlist && checked > quota) {
                warning?.classList.remove('hidden');
                if (btn) btn.disabled = true;
            } else {
                warning?.classList.add('hidden');
                if (btn) btn.disabled = false;
            }
        }

        // ── Konfirmasi submit ───────────────────────────────────────
        document.getElementById('form-tetapkan')?.addEventListener('submit', function(e) {
            const checked = document.querySelectorAll('input[name="application_ids[]"]:checked').length;
            if (!confirm(this.dataset.confirm.replace(':n', checked))) {
                e.preventDefault();
            }
        });

        validateQuota();
    </script>
@endsection
