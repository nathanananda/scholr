@extends('layouts.app')

@section('title', 'Dashboard')

@php
    // Data asli: verifikasi penyalur & ringkasan platform. Sisanya DUMMY dari App\Support\AdminDashboardDummy.
    $firstName = strtok(auth()->user()->name, ' ');
    $pendingTotal = $verificationCounts['pending'] ?? 0;
    $reports = $dummy['reports'];
    $appeals = $dummy['appeals'];
    $moderation = $dummy['scholarships'];
    $accounts = $dummy['accounts'];
    $activity = $dummy['activity'];

    $organizationTypes = [
        'perusahaan' => 'Perusahaan',
        'yayasan' => 'Yayasan',
        'pemerintah' => 'Pemerintah',
        'perguruan_tinggi' => 'Perguruan tinggi',
        'lainnya' => 'Lainnya',
    ];

    $reportIcons = [
        'beasiswa' => 'school',
        'penyalur' => 'apartment',
        'pelamar' => 'person',
        'seleksi' => 'leaderboard',
        'umum' => 'forum',
    ];

    $ago = fn ($date) => $date->locale('id')->diffForHumans();

    $triage = [
        [
            'href' => '#laporan', 'icon' => 'flag', 'label' => 'Laporan baru',
            'value' => $reports['counts']['baru'],
            'hint' => $reports['counts']['mendesak'] . ' mendesak', 'urgent' => $reports['counts']['mendesak'] > 0,
            'dummy' => true,
        ],
        [
            'href' => '#verifikasi', 'icon' => 'verified_user', 'label' => 'Verifikasi penyalur',
            'value' => $pendingTotal,
            'hint' => $pendingTotal ? 'menunggu dicek' : 'antrian kosong', 'urgent' => false,
            'dummy' => false,
        ],
        [
            'href' => '#banding', 'icon' => 'gavel', 'label' => 'Banding',
            'value' => count($appeals),
            'hint' => 'menunggu keputusan', 'urgent' => false,
            'dummy' => true,
        ],
        [
            'href' => '#moderasi-beasiswa', 'icon' => 'rule', 'label' => 'Review beasiswa',
            'value' => count($moderation['review_queue']),
            'hint' => $moderation['suspended'] . ' sedang ditangguhkan', 'urgent' => false,
            'dummy' => true,
        ],
    ];
@endphp

@section('content')
    <x-page-header :title="'Halo, ' . $firstName . '!'"
        description="Ini yang perlu kamu tangani hari ini. Yang menyangkut keamanan pengguna didahulukan." />

    {{-- ============ ANTRIAN HARI INI (lompat ke bagiannya) ============ --}}
    <nav aria-label="Ringkasan antrian" class="mb-8">
        <ul class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($triage as $tile)
                <li>
                    <a href="{{ $tile['href'] }}"
                        class="flex h-full items-start gap-3 rounded-card border border-line bg-surface p-4 transition-colors duration-150 hover:border-line-strong hover:bg-subtle">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-control bg-primary-soft text-primary">
                            <x-icon :name="$tile['icon']" size="22" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center justify-between gap-2">
                                <span class="truncate text-sm font-medium text-muted">{{ $tile['label'] }}</span>
                                @if ($tile['dummy'])
                                    <span class="shrink-0 text-xs font-medium text-muted">Contoh</span>
                                @endif
                            </span>
                            <span class="mt-0.5 block text-2xl font-bold tabular-nums text-ink">{{ $tile['value'] }}</span>
                            <span @class([
                                'block text-xs font-semibold',
                                'text-danger' => $tile['urgent'],
                                'text-muted' => !$tile['urgent'],
                            ])>{{ $tile['hint'] }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        {{-- ============ KOLOM UTAMA ============ --}}
        <div class="min-w-0 space-y-6">
            {{-- Laporan & keluhan (DUMMY, docs/admin.md §2.4) --}}
            <x-card id="laporan" class="scroll-mt-24" title="Laporan & keluhan masuk"
                description="Dugaan penipuan ditandai mendesak dan ada di paling atas." padding="none">
                <x-slot:actions>
                    <x-chip icon="science">Data contoh</x-chip>
                </x-slot:actions>

                <ul class="divide-y divide-line">
                    @foreach (collect($reports['items'])->sortByDesc('urgent') as $report)
                        <li class="flex gap-4 px-4 py-4 sm:px-5">
                            <span @class([
                                'flex size-10 shrink-0 items-center justify-center rounded-full',
                                'bg-danger-soft text-danger' => $report['urgent'],
                                'bg-subtle text-muted' => !$report['urgent'],
                            ])>
                                <x-icon :name="$reportIcons[$report['object_type']] ?? 'flag'" size="20" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-base font-semibold text-ink">{{ $report['category'] }}</p>
                                    @if ($report['urgent'])
                                        <x-chip tone="danger" icon="priority_high">Mendesak</x-chip>
                                    @endif
                                    <x-chip :tone="$report['status'] === 'baru' ? 'info' : 'warning'">
                                        {{ $report['status'] === 'baru' ? 'Baru' : 'Diproses' }}
                                    </x-chip>
                                </div>
                                <p class="mt-1 truncate text-sm text-ink">{{ $report['object'] }}</p>
                                <p class="mt-0.5 text-xs text-muted">
                                    {{ $report['code'] }} · Dari {{ $report['reporter'] }} · {{ $ago($report['at']) }}
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <p class="border-t border-line px-4 py-3 text-xs text-muted sm:px-5">
                    {{ $reports['counts']['diproses'] }} laporan lain sedang diproses. Halaman laporan belum dibuat.
                </p>
            </x-card>

            {{-- Verifikasi penyalur (DATA ASLI) --}}
            <x-card id="verifikasi" class="scroll-mt-24" title="Antrian verifikasi penyalur"
                description="Yang paling lama menunggu ada di atas. Cek datanya sebelum penyalur bisa membuka beasiswa."
                padding="none">
                @if ($pendingTotal)
                    <x-slot:actions>
                        <x-button variant="secondary" :href="route('admin.verifikasi-penyalur.index', ['status' => 'pending'])">
                            Lihat semua ({{ $pendingTotal }})
                        </x-button>
                    </x-slot:actions>
                @endif

                @if ($pendingProfiles->isEmpty())
                    <x-empty-state icon="task_alt" title="Semua penyalur udah kamu cek">
                        Penyalur baru yang mendaftar bakal muncul di sini.
                    </x-empty-state>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($pendingProfiles as $profile)
                            @php
                                $name = $profile->organization_name ?: ($profile->user->name ?? 'Tanpa nama');
                                $waitingDays = (int) $profile->created_at->copy()->startOfDay()->diffInDays(now()->startOfDay());
                            @endphp
                            <li>
                                <a href="{{ route('admin.verifikasi-penyalur.show', $profile->id) }}"
                                    class="group flex items-center gap-4 px-4 py-4 transition-colors duration-150 hover:bg-subtle sm:px-5">
                                    <x-avatar :name="$name" />
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-base font-semibold text-ink">{{ $name }}</p>
                                        <p class="mt-0.5 truncate text-sm text-muted">
                                            {{ $organizationTypes[$profile->organization_type] ?? 'Jenis lembaga belum diisi' }}
                                            @if ($profile->pic_name)
                                                · PJ {{ $profile->pic_name }}
                                            @endif
                                        </p>
                                    </div>
                                    <div class="hidden shrink-0 text-right sm:block">
                                        @if ($waitingDays >= 3)
                                            <x-chip tone="warning" icon="schedule">Nunggu {{ $waitingDays }} hari</x-chip>
                                        @else
                                            <p class="text-sm text-muted">Daftar {{ $ago($profile->created_at) }}</p>
                                        @endif
                                    </div>
                                    <span class="flex shrink-0 items-center gap-1 text-sm font-semibold text-primary">
                                        <span class="hidden md:inline">Cek data</span>
                                        <x-icon name="chevron_right" size="22" class="transition-transform duration-150 group-hover:translate-x-0.5" />
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>

            {{-- Moderasi beasiswa (DUMMY, docs/admin.md §2.2) --}}
            <x-card id="moderasi-beasiswa" class="scroll-mt-24" title="Moderasi beasiswa" padding="none">
                <x-slot:actions>
                    <x-chip icon="science">Data contoh</x-chip>
                </x-slot:actions>

                <div class="flex flex-col gap-3 border-b border-line px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                    <div>
                        <p class="text-sm text-muted">Mode moderasi</p>
                        <p class="text-base font-semibold text-ink">
                            {{ $moderation['mode'] === 'setelah_tayang' ? 'Setelah tayang' : 'Sebelum tayang' }}
                        </p>
                        <p class="mt-0.5 text-sm text-muted">
                            {{ $moderation['mode'] === 'setelah_tayang'
                                ? 'Beasiswa dari penyalur terverifikasi langsung tayang. Penyalur yang ditandai "wajib review" tetap masuk antrian.'
                                : 'Setiap beasiswa baru dicek dulu sebelum bisa dilamar.' }}
                        </p>
                    </div>
                    <x-chip tone="danger" icon="pause_circle" class="self-start sm:self-center">
                        {{ $moderation['suspended'] }} ditangguhkan
                    </x-chip>
                </div>

                <p class="px-4 pt-4 text-sm font-semibold text-ink sm:px-5">Menunggu review</p>
                <ul class="divide-y divide-line">
                    @foreach ($moderation['review_queue'] as $item)
                        <li class="flex items-center gap-4 px-4 py-3.5 sm:px-5">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-subtle text-muted">
                                <x-icon name="school" size="20" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-ink">{{ $item['name'] }}</p>
                                <p class="truncate text-xs text-muted">{{ $item['penyalur'] }} · diajukan {{ $ago($item['at']) }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-card>
        </div>

        {{-- ============ KOLOM SAMPING ============ --}}
        <div class="min-w-0 space-y-6">
            {{-- Banding (DUMMY, docs/admin.md §1 prinsip 5) --}}
            <x-card id="banding" class="scroll-mt-24" title="Banding" description="Keberatan atas tindakan admin.">
                <x-slot:actions>
                    <x-chip icon="science">Data contoh</x-chip>
                </x-slot:actions>

                <ul class="-my-1 space-y-4">
                    @foreach ($appeals as $appeal)
                        <li>
                            <x-chip tone="warning">{{ $appeal['type'] }}</x-chip>
                            <p class="mt-2 text-sm font-semibold text-ink">{{ $appeal['who'] }}</p>
                            <p class="mt-0.5 text-sm text-muted">“{{ $appeal['note'] }}”</p>
                            <p class="mt-1 text-xs text-muted">{{ $ago($appeal['at']) }}</p>
                        </li>
                    @endforeach
                </ul>
            </x-card>

            {{-- Akun disuspend (DUMMY, docs/admin.md §2.3) --}}
            <x-card title="Akun disuspend">
                <x-slot:actions>
                    <x-chip icon="science">Data contoh</x-chip>
                </x-slot:actions>

                <p class="text-3xl font-bold tabular-nums text-ink">{{ $accounts['suspended'] }}</p>
                <ul class="mt-3 space-y-3">
                    @foreach ($accounts['items'] as $account)
                        <li class="rounded-control bg-subtle p-3">
                            <p class="text-sm font-semibold text-ink">{{ $account['name'] }}</p>
                            <p class="mt-0.5 text-sm text-muted">{{ $account['reason'] }}</p>
                            <p class="mt-1 text-xs text-muted">{{ ucfirst($account['role']) }} · {{ $ago($account['at']) }}</p>
                        </li>
                    @endforeach
                </ul>
            </x-card>

            {{-- Status penyalur (DATA ASLI) --}}
            <x-card title="Status penyalur">
                <ul class="-my-1 space-y-1">
                    @foreach (['pending', 'verified', 'rejected'] as $status)
                        <li>
                            <a href="{{ route('admin.verifikasi-penyalur.index', ['status' => $status]) }}"
                                class="-mx-2 flex min-h-11 items-center justify-between gap-3 rounded-control px-2 transition-colors duration-150 hover:bg-subtle">
                                <x-status-chip type="verification" :status="$status" />
                                <span class="text-base font-bold tabular-nums text-ink">
                                    {{ number_format($verificationCounts[$status] ?? 0, 0, ',', '.') }}
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </x-card>

            {{-- Ringkasan platform (DATA ASLI) --}}
            <x-card title="Ringkasan platform">
                <dl class="space-y-3 text-sm">
                    @foreach ([
                        ['label' => 'Beasiswa yang lagi buka', 'value' => $stats['active_scholarships']],
                        ['label' => 'Penerima terdaftar', 'value' => $stats['penerima']],
                        ['label' => 'Penyalur terdaftar', 'value' => $stats['penyalur']],
                    ] as $stat)
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-muted">{{ $stat['label'] }}</dt>
                            <dd class="text-base font-bold tabular-nums text-ink">{{ number_format($stat['value'], 0, ',', '.') }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-card>
        </div>
    </div>

    {{-- ============ AKTIVITAS ADMIN (DUMMY, docs/admin.md §2.6) ============ --}}
    <x-card class="mt-6" title="Aktivitas admin terbaru"
        description="Setiap tindakan admin tercatat, lengkap dengan alasannya.">
        <x-slot:actions>
            <x-chip icon="science">Data contoh</x-chip>
        </x-slot:actions>

        <ol class="relative space-y-5">
            @foreach ($activity as $log)
                <li class="relative flex gap-4">
                    @unless ($loop->last)
                        <span class="absolute bottom-[-20px] left-[19px] top-10 w-0.5 bg-line" aria-hidden="true"></span>
                    @endunless
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-subtle text-muted">
                        <x-icon :name="$log['icon']" size="20" />
                    </span>
                    <div class="min-w-0 pt-0.5">
                        <p class="text-sm text-ink">
                            <span class="font-semibold">{{ $log['action'] }}</span> · {{ $log['target'] }}
                        </p>
                        @if ($log['reason'])
                            <p class="mt-0.5 text-sm text-muted">Alasan: {{ $log['reason'] }}</p>
                        @endif
                        <p class="mt-0.5 text-xs text-muted">{{ $ago($log['at']) }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </x-card>
@endsection
