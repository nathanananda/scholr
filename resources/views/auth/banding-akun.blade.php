@extends('layouts.auth')

@section('title', 'Banding suspend akun · Scholr')

@section('switch')
    <p class="text-sm text-muted">
        <a href="{{ route('login') }}"
            class="inline-flex min-h-11 items-center rounded-control font-semibold text-primary underline-offset-4 hover:underline">Kembali ke halaman masuk</a>
    </p>
@endsection

@section('form')
    <h1 class="text-3xl font-bold tracking-tight text-ink">Banding suspend akun</h1>
    <p class="mt-2 text-base text-muted">
        Akun {{ $user->email }} sedang ditangguhkan admin Scholr.
        @if ($user->suspended_reason)
            Alasannya: {{ $user->suspended_reason }}
        @endif
    </p>

    @if (session('success'))
        <x-alert tone="success" class="mt-6">{{ session('success') }}</x-alert>
    @endif

    @if ($report)
        <div class="mt-6 flex items-center justify-between gap-3">
            <p class="text-sm font-semibold text-ink">Banding {{ $report->code() }}</p>
            <x-status-chip type="report" :status="$report->status" />
        </div>
        @unless ($report->isOpen())
            <x-alert tone="info" class="mt-3" :title="$report->status === 'selesai' ? 'Bandingmu sudah diputuskan' : 'Bandingmu ditolak'">
                @if ($report->resolution_note)
                    Catatan admin: {{ $report->resolution_note }}
                @endif
                Kamu bisa mengajukan banding baru kalau ada informasi tambahan.
            </x-alert>
        @endunless
        <div class="mt-4">
            @include('laporan.partials.thread', ['viewer' => 'pelapor', 'downloadable' => false])
        </div>
    @endif

    <form method="POST" action="{{ route('banding-akun.store') }}" enctype="multipart/form-data" novalidate
        x-data="{ loading: false }" x-on:submit="loading = true" class="mt-6 space-y-5">
        @csrf
        @php $open = $report?->isOpen(); @endphp
        <x-textarea name="body" :label="$open ? 'Tambahkan balasan' : 'Kenapa menurutmu akunmu tidak melanggar aturan?'" rows="5" required>{{ old('body') }}</x-textarea>
        <x-file-upload name="attachment" label="Bukti pendukung (opsional)" :formats="['jpg', 'png', 'pdf']" :max-kb="5120" />
        <x-button class="w-full" x-bind:disabled="loading" x-bind:aria-busy="loading">
            <span x-show="!loading">{{ $open ? 'Kirim balasan' : 'Kirim banding' }}</span>
            <span x-show="loading" x-cloak>Mengirim…</span>
        </x-button>
    </form>
@endsection
