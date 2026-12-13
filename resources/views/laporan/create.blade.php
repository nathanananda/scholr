{{-- Penerima masih memakai layout lamanya; role lain sudah pindah ke layouts.app (design.md §7). --}}
@extends('layouts.app')

@section('title', 'Buat laporan')

@php
    $groups = [
        'Laporkan masalah' => collect($categories)->filter(fn ($c, $key) => ! $c['appeal'] && $key !== 'kritik_saran'),
        'Ajukan banding' => collect($categories)->filter(fn ($c) => $c['appeal']),
        'Masukan untuk Scholr' => collect($categories)->only('kritik_saran'),
    ];
    $meta = $category ? $categories[$category] : null;
    $subjectLabel = match ($meta['subject'] ?? null) {
        'pelamar' => 'Pelamar yang dilaporkan',
        'lamaran', 'lamaran_diterima', 'lamaran_dihentikan' => 'Lamaran',
        'penyalur' => 'Lembaga',
        default => 'Beasiswa',
    };
@endphp

@section('content')
    <div class="mx-auto max-w-3xl">
        <x-button variant="ghost" :href="$category ? route('laporan.create', array_filter(['objek' => $selectedSubject])) : route('laporan.index')" class="-ml-3 mb-2">
            <x-icon name="arrow_back" size="20" /> {{ $category ? 'Ganti jenis laporan' : 'Kembali ke laporan' }}
        </x-button>

        @unless ($category)
            <x-page-header title="Mau melaporkan apa?"
                description="Pilih yang paling mendekati. Admin Scholr membaca setiap laporan dan membalas di halaman laporanmu." />

            <div class="space-y-8">
                @foreach ($groups as $heading => $items)
                    @continue($items->isEmpty())
                    <section>
                        <h2 class="mb-3 text-sm font-semibold text-muted">{{ $heading }}</h2>
                        <ul class="grid gap-3 sm:grid-cols-2">
                            @foreach ($items as $key => $item)
                                <li>
                                    <a href="{{ route('laporan.create', array_filter(['kategori' => $key, 'objek' => $selectedSubject])) }}"
                                        class="flex h-full min-h-11 flex-col rounded-card border border-line bg-surface p-4 transition-colors duration-150 hover:border-line-strong">
                                        <span class="text-base font-semibold text-ink">{{ $item['label'] }}</span>
                                        <span class="mt-1 text-sm leading-relaxed text-muted">{{ $item['hint'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        @else
            <x-page-header :title="$meta['label']" :description="$meta['hint']" />

            @if ($meta['subject'] && $subjects->isEmpty())
                <x-card>
                    <x-empty-state icon="search_off" title="Belum ada yang bisa kamu laporkan di sini">
                        @switch($meta['subject'])
                            @case('lamaran')
                                Kategori ini untuk lamaran yang sudah diumumkan hasilnya.
                                @break
                            @case('lamaran_diterima')
                                Kategori ini untuk beasiswa yang sudah menerimamu.
                                @break
                            @case('lamaran_dihentikan')
                                Tidak ada beasiswamu yang dihentikan penyalur.
                                @break
                            @case('penyalur')
                                Kategori ini hanya untuk lembaga yang verifikasinya ditolak.
                                @break
                            @case('beasiswa_ditangguhkan')
                                Tidak ada beasiswamu yang sedang ditangguhkan admin.
                                @break
                            @default
                                Belum ada data yang cocok untuk kategori ini.
                        @endswitch
                    </x-empty-state>
                </x-card>
            @else
                <x-card>
                    <form method="POST" action="{{ route('laporan.store') }}" enctype="multipart/form-data" novalidate
                        x-data="{ loading: false }" x-on:submit="loading = true" class="space-y-5">
                        @csrf
                        <input type="hidden" name="category" value="{{ $category }}">

                        @if ($meta['subject'])
                            <x-select name="subject_id" :label="$subjectLabel" :options="$subjects->all()" :selected="old('subject_id', $selectedSubject)"
                                placeholder="Pilih salah satu" required />
                        @endif

                        <x-textarea name="description" label="Ceritakan apa yang terjadi" rows="6" required
                            hint="Sertakan kapan kejadiannya dan detail yang bisa dicek admin, misalnya nominal yang diminta atau nama kontak.">{{ old('description') }}</x-textarea>

                        <x-file-upload name="attachment" label="Bukti (opsional)" :formats="['jpg', 'png', 'pdf']" :max-kb="5120"
                            hint="Tangkapan layar chat, bukti transfer, atau dokumen pendukung." />

                        @unless ($meta['appeal'] || $category === 'dana_belum_masuk' || $category === 'kritik_saran')
                            <p class="flex items-start gap-2 text-sm text-muted">
                                <x-icon name="shield_person" size="18" class="mt-0.5 shrink-0" />
                                Identitasmu tidak ditampilkan ke pihak yang kamu laporkan.
                            </p>
                        @endunless

                        <div class="flex justify-end">
                            <x-button x-bind:disabled="loading" x-bind:aria-busy="loading">
                                <span x-show="!loading">{{ $meta['appeal'] ? 'Kirim banding' : ($category === 'kritik_saran' ? 'Kirim masukan' : 'Kirim laporan') }}</span>
                                <span x-show="loading" x-cloak>Mengirim…</span>
                            </x-button>
                        </div>
                    </form>
                </x-card>
            @endif
        @endunless
    </div>
@endsection
