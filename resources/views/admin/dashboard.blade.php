@extends('layouts.app')

@section('title', 'Dashboard')

@php
    $firstName = strtok(auth()->user()->name, ' ');
    $pendingTotal = $verificationCounts['pending'] ?? 0;

    $organizationTypes = [
        'perusahaan' => 'Perusahaan',
        'yayasan' => 'Yayasan',
        'pemerintah' => 'Pemerintah',
        'perguruan_tinggi' => 'Perguruan tinggi',
        'lainnya' => 'Lainnya',
    ];

    $ago = fn ($date) => $date->locale('id')->diffForHumans();

    $triage = [
        [
            'href' => '#verifikasi', 'icon' => 'verified_user', 'label' => 'Verifikasi penyalur',
            'value' => $pendingTotal,
            'hint' => $pendingTotal ? 'menunggu dicek' : 'antrian kosong',
        ],
        [
            'href' => route('admin.laporan.index'), 'icon' => 'flag', 'label' => 'Laporan & banding',
            'value' => $stats['open_reports'],
            'hint' => $stats['urgent_reports'] ? "{$stats['urgent_reports']} mendesak" : ($stats['open_reports'] ? 'belum selesai' : 'semua tertangani'),
        ],
        [
            'href' => route('admin.review.index'), 'icon' => 'rule', 'label' => 'Antrian review',
            'value' => $stats['waiting_review'],
            'hint' => $stats['waiting_review'] ? 'menunggu tayang' : 'antrian kosong',
        ],
        [
            'href' => route('admin.beasiswa.index', ['status' => 'Aktif']), 'icon' => 'school', 'label' => 'Beasiswa lagi buka',
            'value' => $stats['active_scholarships'],
            'hint' => 'bisa dilamar sekarang',
        ],
    ];
@endphp

@section('content')
    <x-page-header :title="'Halo, ' . $firstName . '!'"
        description="Ini yang perlu kamu tangani hari ini. Penyalur yang menunggu verifikasi didahulukan." />

    {{-- ============ RINGKASAN ANTRIAN ============ --}}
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
                            <span class="block truncate text-sm font-medium text-muted">{{ $tile['label'] }}</span>
                            <span class="mt-0.5 block text-2xl font-bold tabular-nums text-ink">{{ number_format($tile['value'], 0, ',', '.') }}</span>
                            <span class="block text-xs font-semibold text-muted">{{ $tile['hint'] }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        {{-- ============ KOLOM UTAMA ============ --}}
        <div class="min-w-0 space-y-6">
            {{-- Verifikasi penyalur --}}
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
                        Penyalur yang selesai mengisi profil lembaganya bakal muncul di sini.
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

            {{-- Beasiswa yang baru tayang --}}
            <x-card title="Beasiswa yang baru tayang"
                description="Beasiswa buka terbaru. Cek isinya kalau ada yang terasa janggal, mis. meminta biaya pendaftaran."
                padding="none">
                @if ($latestScholarships->isNotEmpty())
                    <x-slot:actions>
                        <x-button variant="secondary" :href="route('admin.beasiswa.index')">Lihat semua beasiswa</x-button>
                    </x-slot:actions>
                @endif

                @if ($latestScholarships->isEmpty())
                    <x-empty-state icon="school" title="Belum ada beasiswa yang buka">
                        Beasiswa yang sedang menerima pelamar bakal muncul di sini.
                    </x-empty-state>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($latestScholarships as $scholarship)
                            @php
                                $orgProfile = $scholarship->penyalur?->penyalurProfile;
                                $orgName = $orgProfile?->organization_name ?: ($scholarship->penyalur?->name ?? 'Penyalur dihapus');
                            @endphp
                            <li>
                                <a href="{{ route('admin.beasiswa.show', $scholarship) }}"
                                    class="group flex items-center gap-4 px-4 py-4 transition-colors duration-150 hover:bg-subtle sm:px-5">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-base font-semibold text-ink">{{ $scholarship->name }}</p>
                                        <p class="mt-0.5 truncate text-sm text-muted">
                                            {{ $orgName }} · tayang {{ $ago($scholarship->created_at) }}
                                        </p>
                                    </div>
                                    <p class="hidden shrink-0 text-sm text-muted sm:block">
                                        <span class="font-semibold tabular-nums text-ink">{{ number_format($scholarship->applications_count, 0, ',', '.') }}</span> pelamar
                                    </p>
                                    <x-icon name="chevron_right" size="22" class="shrink-0 text-primary transition-transform duration-150 group-hover:translate-x-0.5" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>

        {{-- ============ KOLOM SAMPING ============ --}}
        <div class="min-w-0 space-y-6">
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

            <x-card title="Moderasi">
                <ul class="-my-1 space-y-1">
                    @foreach ([
                        ['label' => 'Akun di-suspend', 'value' => $stats['suspended_accounts'], 'href' => route('admin.akun.index', ['status' => 'suspended'])],
                        ['label' => 'Beasiswa ditangguhkan', 'value' => $stats['suspended_scholarships'], 'href' => route('admin.beasiswa.index', ['status' => 'Ditangguhkan'])],
                    ] as $item)
                        <li>
                            <a href="{{ $item['href'] }}"
                                class="-mx-2 flex min-h-11 items-center justify-between gap-3 rounded-control px-2 text-sm transition-colors duration-150 hover:bg-subtle">
                                <span class="text-muted">{{ $item['label'] }}</span>
                                <span class="text-base font-bold tabular-nums text-ink">{{ number_format($item['value'], 0, ',', '.') }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </x-card>

            <x-card title="Ringkasan platform">
                <dl class="space-y-3 text-sm">
                    @foreach ([
                        ['label' => 'Beasiswa tahap seleksi', 'value' => $stats['selection_scholarships']],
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

    {{-- ============ LAPORAN PERLU DITANGANI ============ --}}
    <x-card class="mt-6" title="Laporan perlu ditangani"
        description="Yang mendesak (dugaan pungutan biaya atau dokumen palsu) dan yang paling lama menunggu ada di atas.">
        @if ($openReports->isNotEmpty())
            <x-slot:actions>
                <x-button variant="secondary" :href="route('admin.laporan.index')">Lihat semua laporan</x-button>
            </x-slot:actions>
        @endif

        @if ($openReports->isEmpty())
            <p class="text-sm text-muted">Semua laporan dan banding sudah ditangani.</p>
        @else
            <ul class="-my-2 divide-y divide-line">
                @foreach ($openReports as $report)
                    <li>
                        <a href="{{ route('admin.laporan.show', $report) }}"
                            class="-mx-2 flex min-h-11 flex-wrap items-center justify-between gap-3 rounded-control px-2 py-3 transition-colors duration-150 hover:bg-subtle">
                            <span class="min-w-0">
                                <span class="flex flex-wrap items-center gap-2 text-sm font-semibold text-ink">
                                    {{ $report->categoryLabel() }}
                                    @if ($report->is_urgent)
                                        <x-chip tone="danger" icon="priority_high">Mendesak</x-chip>
                                    @endif
                                    @if ($report->status === 'diproses' && $report->isAwaitingAdmin())
                                        <x-chip tone="warning" icon="mark_chat_unread">Menunggu balasanmu</x-chip>
                                    @endif
                                </span>
                                <span class="mt-0.5 block text-sm text-muted">
                                    {{ $report->subject_label ?? 'Tanpa objek' }} · {{ $ago($report->created_at) }}
                                </span>
                            </span>
                            <x-status-chip type="report" :status="$report->status" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    {{-- ============ AKTIVITAS ADMIN TERBARU ============ --}}
    <x-card class="mt-6" title="Aktivitas admin terbaru"
        description="Setiap tindakan admin tercatat, lengkap dengan alasannya.">
        @if ($activity->isNotEmpty())
            <x-slot:actions>
                <x-button variant="secondary" :href="route('admin.aktivitas.index')">Lihat semua aktivitas</x-button>
            </x-slot:actions>
        @endif

        @if ($activity->isEmpty())
            <p class="text-sm text-muted">Belum ada tindakan admin. Verifikasi, suspend, dan penangguhan beasiswa bakal tercatat di sini.</p>
        @else
            <ol class="relative space-y-5">
                @foreach ($activity as $log)
                    <li class="relative flex gap-4">
                        @unless ($loop->last)
                            <span class="absolute bottom-[-20px] left-[19px] top-10 w-0.5 bg-line" aria-hidden="true"></span>
                        @endunless
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-subtle text-muted">
                            <x-icon :name="$log->icon()" size="20" />
                        </span>
                        <div class="min-w-0 pt-0.5">
                            <p class="text-sm text-ink">
                                <span class="font-semibold">{{ $log->label() }}</span> · {{ $log->subject_label }}
                            </p>
                            @if ($log->reason)
                                <p class="mt-0.5 line-clamp-2 text-sm text-muted">Alasan: {{ $log->reason }}</p>
                            @endif
                            <p class="mt-0.5 text-xs text-muted">{{ $log->admin?->name ?? 'Admin dihapus' }} · {{ $ago($log->created_at) }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </x-card>
@endsection
