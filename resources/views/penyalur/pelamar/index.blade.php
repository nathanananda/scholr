@extends('layouts.app')

@section('title', 'Manajemen Pelamar')

@section('content')

    {{-- Page Header --}}
    <div class="mb-6">
        <h1 class="font-display text-2xl font-bold text-ink">Manajemen Pelamar</h1>
        <p class="text-muted text-sm mt-1">Pilih beasiswa untuk melihat dan mengelola pelamar.</p>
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

    {{-- Grid beasiswa --}}
    @if ($scholarships->isEmpty())
        <div class="flex flex-col items-center justify-center py-20 text-center">
            <div class="w-16 h-16 bg-primary-soft rounded-2xl flex items-center justify-center mb-4">
                <span class="material-symbols-rounded shrink-0 text-primary text-2xl" aria-hidden="true">group</span>
            </div>
            <p class="font-display font-semibold text-ink">Belum Ada Beasiswa Aktif</p>
            <p class="text-muted text-sm mt-1">Publikasikan beasiswa terlebih dahulu untuk mulai menerima pelamar.</p>
            <a href="{{ route('penyalur.beasiswa') }}"
                class="mt-4 inline-flex items-center gap-2 bg-primary hover:bg-primary-hover text-white text-sm font-medium px-4 py-2 rounded-xl transition-colors">
                <span class="material-symbols-rounded shrink-0" aria-hidden="true">arrow_back</span> Ke Halaman Beasiswa
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach ($scholarships as $s)
                @php
                    $total = $s->applications_count;
                    $statusColor = match ($s->status) {
                        'active' => 'bg-primary-soft text-primary',
                        'completed' => 'bg-subtle text-muted',
                        default => 'bg-warning-soft text-warning',
                    };
                    $statusLabel = match ($s->status) {
                        'active' => 'Aktif',
                        'completed' => 'Selesai',
                        default => $s->status,
                    };
                @endphp
                <a href="{{ route('penyalur.pelamar.show', $s->id) }}"
                    class="group bg-surface rounded-2xl border border-line p-5 hover:border-primary/30 hover:shadow-md  transition-all duration-200 flex flex-col gap-4">

                    {{-- Header --}}
                    <div class="flex items-start justify-between gap-3">
                        <div class="w-10 h-10 bg-primary-soft rounded-xl flex items-center justify-center flex-shrink-0">
                            <span class="material-symbols-rounded shrink-0 text-primary" aria-hidden="true">school</span>
                        </div>
                        <span
                            class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $statusColor }}">{{ $statusLabel }}</span>
                    </div>

                    {{-- Info --}}
                    <div>
                        <p
                            class="font-display font-semibold text-ink group-hover:text-primary transition-colors line-clamp-2 leading-snug">
                            {{ $s->name }}
                        </p>
                        <p class="text-muted text-xs mt-1">
                            Kuota: <span class="font-medium text-muted">{{ $s->quota }} orang</span>
                        </p>
                    </div>

                    {{-- Stats --}}
                    <div class="flex items-center justify-between pt-3 border-t border-line">
                        <div class="flex items-center gap-2 text-muted text-sm">
                            <span class="material-symbols-rounded shrink-0 text-primary text-xs" aria-hidden="true">group</span>
                            <span><span class="font-semibold text-ink">{{ $total }}</span> pelamar</span>
                        </div>
                        <span class="text-primary text-xs font-medium group-hover:underline">Lihat Detail →</span>
                    </div>
                </a>
            @endforeach
        </div>
    @endif

@endsection
