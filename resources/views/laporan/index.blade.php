{{-- Penerima masih memakai layout lamanya; role lain sudah pindah ke layouts.app (design.md §7). --}}
@extends('layouts.app')

@section('title', 'Laporan & bantuan')

@section('content')
    <div class="mx-auto max-w-4xl">
        <x-page-header title="Laporan & bantuan"
            description="Laporkan masalah, ajukan banding, atau kirim kritik & saran ke admin Scholr. Balasan admin muncul di sini.">
            <x-slot:actions>
                <x-button :href="route('laporan.create')">Buat laporan</x-button>
            </x-slot:actions>
        </x-page-header>

        @if (session('success'))
            <x-alert tone="success" class="mb-5">{{ session('success') }}</x-alert>
        @endif

        <x-card padding="none">
            @if ($reports->isEmpty())
                <x-empty-state icon="support_agent" title="Belum ada laporan">
                    Kalau ada beasiswa yang mencurigakan, keputusan admin yang terasa keliru, atau ide buat Scholr, kirim lewat tombol Buat laporan.
                </x-empty-state>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($reports as $report)
                        <li>
                            <a href="{{ route('laporan.show', $report) }}"
                                class="flex min-h-11 flex-wrap items-center justify-between gap-3 px-4 py-4 transition-colors duration-150 hover:bg-subtle sm:px-5">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-ink">
                                        {{ $report->categoryLabel() }}
                                        @if ($report->subject_label)
                                            <span class="font-normal text-muted">· {{ $report->subject_label }}</span>
                                        @endif
                                    </p>
                                    <p class="mt-0.5 text-xs text-muted">
                                        {{ $report->code() }} · diperbarui {{ $report->updated_at?->locale('id')->diffForHumans() }}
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
    </div>
@endsection
