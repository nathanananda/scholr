{{-- Penerima masih memakai layout lamanya; role lain sudah pindah ke layouts.app (design.md §7). --}}
@extends('layouts.app')

@section('title', $report->code())

@section('content')
    <div class="mx-auto max-w-3xl">
        <x-button variant="ghost" :href="route('laporan.index')" class="-ml-3 mb-2">
            <x-icon name="arrow_back" size="20" /> Kembali ke laporan
        </x-button>

        <x-page-header :title="$report->categoryLabel()"
            :description="$report->code() . ($report->subject_label ? ' · ' . $report->subject_label : '') . ' · dikirim ' . $report->created_at?->locale('id')->translatedFormat('j M Y')">
            <x-slot:actions>
                <x-status-chip type="report" :status="$report->status" />
            </x-slot:actions>
        </x-page-header>

        @foreach (['success' => 'success', 'info' => 'info', 'error' => 'danger'] as $key => $tone)
            @if (session($key))
                <x-alert :tone="$tone" class="mb-5">{{ session($key) }}</x-alert>
            @endif
        @endforeach

        @if ($report->category === 'konfirmasi_dana')
            <x-alert tone="info" class="mb-5" title="Admin Scholr meminta konfirmasimu">
                Penerima beasiswamu melaporkan dananya belum masuk. Balas dengan status pencairan dan lampirkan bukti transfer kalau ada.
            </x-alert>
        @endif

        @unless ($report->isOpen())
            <x-alert :tone="$report->status === 'selesai' ? 'success' : 'info'" class="mb-5"
                :title="$report->status === 'selesai' ? 'Laporan ini sudah selesai' : 'Laporan ini ditutup tanpa tindakan'">
                @if ($report->resolution_note)
                    Catatan admin: {{ $report->resolution_note }}
                @endif
                Kalau masalahnya muncul lagi, kirim laporan baru.
            </x-alert>
        @endunless

        @include('laporan.partials.thread', ['viewer' => 'pelapor'])

        @if ($report->isOpen())
            <x-card class="mt-6" title="Tambahkan balasan">
                <form method="POST" action="{{ route('laporan.reply', $report) }}" enctype="multipart/form-data" novalidate
                    x-data="{ loading: false }" x-on:submit="loading = true" class="space-y-5">
                    @csrf
                    <x-textarea name="body" label="Balasanmu" rows="4" required>{{ old('body') }}</x-textarea>
                    <x-file-upload name="attachment" label="Lampiran (opsional)" :formats="['jpg', 'png', 'pdf']" :max-kb="5120" />
                    <div class="flex justify-end">
                        <x-button x-bind:disabled="loading" x-bind:aria-busy="loading">
                            <span x-show="!loading">Kirim balasan</span>
                            <span x-show="loading" x-cloak>Mengirim…</span>
                        </x-button>
                    </div>
                </form>
            </x-card>
        @endif
    </div>
@endsection
