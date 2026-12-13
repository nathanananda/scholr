{{-- Layout halaman publik tanpa login (beasiswa publik). Header berisi tautan masuk/daftar atau ke dashboard. --}}
@extends('layouts.guest')

@section('body')
    <header class="border-b border-line bg-surface">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-3 sm:px-8">
            <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center rounded-control" aria-label="Beranda Scholr">
                <x-wordmark />
            </a>
            <nav class="flex items-center gap-2" aria-label="Akun">
                @auth
                    <x-button variant="secondary" :href="route(auth()->user()->role.'.dashboard')">Ke dashboard</x-button>
                @else
                    <x-button variant="ghost" :href="route('login')">Masuk</x-button>
                    <x-button :href="route('register')">Daftar</x-button>
                @endauth
            </nav>
        </div>
    </header>

    <main id="konten" class="mx-auto max-w-6xl px-5 py-8 sm:px-8 sm:py-10">
        @yield('content')
    </main>

    <footer class="border-t border-line bg-surface">
        <div class="mx-auto flex max-w-6xl flex-wrap gap-x-6 gap-y-2 px-5 py-6 text-sm text-muted sm:px-8">
            <span>© {{ now()->year }} Scholr</span>
            <x-text-link :href="route('aturan-beasiswa')">Aturan beasiswa</x-text-link>
            <x-text-link :href="route('legal.privasi')">Kebijakan privasi</x-text-link>
            <x-text-link :href="route('legal.syarat')">Syarat &amp; ketentuan</x-text-link>
        </div>
    </footer>
@endsection
