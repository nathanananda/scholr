@extends('layouts.app')

@section('title', 'Laporan')

@php
    $statusOptions = ['terbuka' => "Belum selesai ({$openCount})", 'semua' => 'Semua status']
        + collect(\App\Models\Report::STATUSES)->map(fn ($s) => $s[0])->all();
    $typeOptions = ['' => 'Semua jenis'] + \App\Http\Controllers\Admin\LaporanAdminController::TYPES;
    $isFiltered = $status !== 'terbuka' || $type || $search !== '';
@endphp

@section('content')
    <x-page-header title="Laporan"
        description="Laporan, banding, serta kritik & saran dari penerima dan penyalur. Yang mendesak dan paling lama menunggu ada di atas." />

    <form method="GET" action="{{ route('admin.laporan.index') }}"
        class="mb-6 grid gap-4 rounded-card border border-line bg-surface p-4 sm:grid-cols-2 sm:p-5 lg:grid-cols-[minmax(0,1fr)_220px_200px_auto] lg:items-end">
        <x-field name="q" label="Cari" type="search" :value="$search" placeholder="Kode, nama objek, atau pelapor" />
        <x-select name="status" label="Status" :options="$statusOptions" :selected="$status" />
        <x-select name="jenis" label="Jenis" :options="$typeOptions" :selected="$type" />
        <div class="flex flex-wrap gap-2">
            <x-button variant="secondary">Terapkan filter</x-button>
            @if ($isFiltered)
                <x-button variant="ghost" :href="route('admin.laporan.index')">Hapus filter</x-button>
            @endif
        </div>
    </form>

    <x-card padding="none">
        @if ($reports->isEmpty())
            @if ($isFiltered)
                <x-empty-state icon="manage_search" title="Nggak ada laporan yang cocok">
                    Coba kata kunci lain atau ganti filternya.
                </x-empty-state>
            @else
                <x-empty-state icon="task_alt" title="Semua laporan sudah ditangani">
                    Laporan dan banding baru dari pengguna bakal muncul di sini.
                </x-empty-state>
            @endif
        @else
            <ul class="divide-y divide-line">
                @foreach ($reports as $report)
                    <li>
                        <a href="{{ route('admin.laporan.show', $report) }}"
                            class="flex min-h-11 flex-wrap items-center justify-between gap-3 px-4 py-4 transition-colors duration-150 hover:bg-subtle sm:px-5">
                            <div class="min-w-0">
                                <p class="flex flex-wrap items-center gap-2 text-sm font-semibold text-ink">
                                    {{ $report->categoryLabel() }}
                                    @if ($report->is_urgent && $report->isOpen())
                                        <x-chip tone="danger" icon="priority_high">Mendesak</x-chip>
                                    @endif
                                    @if ($report->is_appeal)
                                        <x-chip tone="info">Banding</x-chip>
                                    @endif
                                    @if ($report->status === 'diproses' && $report->isAwaitingAdmin())
                                        <x-chip tone="warning" icon="mark_chat_unread">Menunggu balasanmu</x-chip>
                                    @endif
                                </p>
                                <p class="mt-0.5 text-sm text-muted">
                                    {{ $report->subject_label ?? 'Tanpa objek' }} · dari {{ $report->reporter?->name ?? 'akun dihapus' }}
                                </p>
                                <p class="mt-0.5 text-xs text-muted">
                                    {{ $report->code() }} · masuk {{ $report->created_at?->locale('id')->diffForHumans() }}
                                </p>
                            </div>
                            <x-status-chip type="report" :status="$report->status" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    @if ($reports->hasPages())
        <nav aria-label="Halaman laporan" class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-muted">Halaman {{ $reports->currentPage() }} dari {{ $reports->lastPage() }}</p>
            <div class="flex gap-2">
                @unless ($reports->onFirstPage())
                    <x-button variant="secondary" :href="$reports->previousPageUrl()" rel="prev">Sebelumnya</x-button>
                @endunless
                @if ($reports->hasMorePages())
                    <x-button variant="secondary" :href="$reports->nextPageUrl()" rel="next">Berikutnya</x-button>
                @endif
            </div>
        </nav>
    @endif
@endsection
