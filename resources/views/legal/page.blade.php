{{--
    Kerangka halaman legal publik (Kebijakan Privasi, Syarat & Ketentuan).
    DRAF: bagian bertanda [ISI: ...] wajib dilengkapi pemilik project, dan isinya perlu dicek ahli hukum sebelum rilis.
--}}
@extends('layouts.guest')

@section('body')
    <header class="border-b border-line bg-surface">
        <div class="mx-auto flex max-w-3xl items-center justify-between px-5 py-3 sm:px-8">
            <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center rounded-control" aria-label="Beranda Scholr">
                <x-wordmark />
            </a>
            @auth
                <x-text-link :href="url('/')">Beranda</x-text-link>
            @else
                <x-text-link :href="route('login')">Masuk</x-text-link>
            @endauth
        </div>
    </header>

    <main id="konten" class="mx-auto max-w-3xl px-5 py-10 sm:px-8 sm:py-14">
        <h1 class="text-3xl font-bold tracking-tight text-ink sm:text-4xl">{{ $heading }}</h1>
        <p class="mt-3 text-sm text-muted">Berlaku sejak [ISI: tanggal berlaku]</p>
        <p class="mt-4 text-base leading-relaxed text-muted sm:text-lg">{{ $intro }}</p>

        <ol class="mt-10 space-y-8">
            @foreach ($sections as [$title, $paragraphs])
                <li>
                    <h2 class="text-lg font-semibold text-ink">{{ $loop->iteration }}. {{ $title }}</h2>
                    @foreach ((array) $paragraphs as $paragraph)
                        <p class="mt-2 text-base leading-relaxed text-muted">{{ $paragraph }}</p>
                    @endforeach
                </li>
            @endforeach
        </ol>

        <p class="mt-12 text-sm text-muted">
            Lihat juga
            @if ($heading === 'Kebijakan Privasi')
                <x-text-link :href="route('legal.syarat')">Syarat &amp; Ketentuan</x-text-link>
            @else
                <x-text-link :href="route('legal.privasi')">Kebijakan Privasi</x-text-link>
            @endif
            dan <x-text-link :href="route('aturan-beasiswa')">Aturan beasiswa</x-text-link>.
        </p>
    </main>
@endsection
