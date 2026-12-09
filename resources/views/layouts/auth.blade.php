@extends('layouts.guest')

@php
    // DUMMY: testimoni & angka diambil dari App\Support\LandingContent (design.md §11).
    $authTestimonial = \App\Support\LandingContent::testimonials()[0];
    $authStats = \App\Support\LandingContent::stats();
    $authStatItems = [
        $authStats['featured'] + ['short' => 'penerima beasiswa'],
        $authStats['items'][0] + ['short' => 'pengguna terdaftar'],
        $authStats['items'][1] + ['short' => 'lembaga penyalur'],
    ];
@endphp

@section('body')
    {{-- Desktop: informasi di kiri (porsi besar), form di kanan (lebar tetap). Mobile: hanya form (design.md §8 Auth). --}}
    <div class="min-h-dvh lg:grid lg:grid-cols-[minmax(0,1fr)_520px] xl:grid-cols-[minmax(0,1fr)_560px]">
        {{-- ============ PANEL INFORMASI ============ --}}
        <aside data-surface="ink"
            class="hidden bg-ink text-white lg:sticky lg:top-0 lg:flex lg:h-dvh lg:flex-col lg:overflow-y-auto lg:px-12 lg:py-4 xl:px-16">
            <div>
                <x-wordmark light />
            </div>

            <div class="mx-auto flex w-full max-w-3xl flex-1 flex-col justify-center gap-10 py-10">
                <div>
                    <p class="max-w-xl text-4xl font-bold leading-tight xl:text-5xl xl:leading-[1.1]">
                        Dari daftar sampai diumumkan, semuanya kelihatan.
                    </p>
                    <p class="mt-4 max-w-xl text-base leading-relaxed text-ink-muted xl:text-lg">
                        Setiap lamaran punya jalur yang sama. Kamu nggak perlu nebak lagi lamaranmu sampai mana.
                    </p>
                </div>

                <div class="grid items-center gap-8 xl:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)]">
                    {{-- Contoh kartu lamaran, sama seperti di hero landing. --}}
                    <figure class="rounded-card bg-surface p-6 text-ink">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm text-muted">Yayasan Cahaya Nusantara</p>
                                <p class="mt-1 text-lg font-bold">Beasiswa Cahaya Prestasi</p>
                            </div>
                            <x-chip tone="sun" icon="event">Tutup 5 hari lagi</x-chip>
                        </div>
                        <x-stepper :current="2" compact animate class="mt-6" />
                        <p style="--delay: 2300ms"
                            class="hero-late mt-5 flex items-start gap-2 rounded-control bg-primary-soft p-3 text-sm">
                            <x-icon name="check_circle" class="text-primary" />
                            Semua dokumenmu udah valid. Tinggal tunggu hasil seleksi ya.
                        </p>
                        <figcaption class="sr-only">Contoh tampilan status lamaran di Scholr</figcaption>
                    </figure>

                    <figure>
                        <blockquote class="text-base leading-relaxed xl:text-lg">
                            <p>“{{ $authTestimonial['quote'] }}”</p>
                        </blockquote>
                        <figcaption class="mt-4 flex items-center gap-3">
                            <x-avatar :name="$authTestimonial['name']" />
                            <span>
                                <span class="block text-sm font-semibold">{{ $authTestimonial['name'] }}</span>
                                <span class="block text-sm text-ink-muted">{{ $authTestimonial['role'] }}</span>
                            </span>
                        </figcaption>
                    </figure>
                </div>

                <dl class="grid grid-cols-3 gap-6 border-t border-ink-line pt-6">
                    @foreach ($authStatItems as $stat)
                        <div class="flex flex-col-reverse gap-0.5">
                            <dt class="text-sm text-ink-muted">{{ $stat['short'] }}</dt>
                            <dd class="text-2xl font-bold xl:text-3xl">
                                <x-count-up :value="$stat['value']" :decimals="$stat['decimals']"
                                    :prefix="$stat['prefix']" :suffix="$stat['suffix']" />
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </aside>

        {{-- ============ FORM ============ --}}
        <div class="flex min-h-dvh flex-col bg-canvas px-5 py-4 sm:px-10">
            <header class="flex items-center justify-between gap-4 lg:justify-end">
                <x-wordmark class="lg:hidden" />
                @yield('switch')
            </header>

            <main id="konten" class="flex flex-1 items-center justify-center py-8">
                <div class="w-full max-w-md">
                    @foreach (['success' => 'success', 'info' => 'info', 'error' => 'danger'] as $key => $tone)
                        @if (session($key))
                            <x-alert :tone="$tone" class="mb-6">{{ session($key) }}</x-alert>
                        @endif
                    @endforeach

                    @yield('form')
                </div>
            </main>
        </div>
    </div>
@endsection
