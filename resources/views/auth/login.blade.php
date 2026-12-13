@extends('layouts.auth')

@section('title', 'Masuk · Scholr')

@section('switch')
    <p class="text-sm text-muted">
        <span class="hidden sm:inline">Belum punya akun?</span>
        <a href="{{ route('register') }}"
            class="ml-1 inline-flex min-h-11 items-center rounded-control font-semibold text-primary underline-offset-4 hover:underline">Daftar</a>
    </p>
@endsection

@section('form')
    <h1 class="text-3xl font-bold tracking-tight text-ink">Masuk ke Scholr</h1>
    <p class="mt-2 text-base text-muted">Selamat datang lagi! Masuk buat lanjut cek beasiswa dan lamaranmu.</p>

    @if (session(\App\Http\Controllers\Auth\BandingAkunController::SESSION_KEY))
        <x-alert tone="warning" title="Merasa akunmu tidak melanggar aturan?" class="mt-6">
            Kamu bisa mengajukan banding ke admin Scholr.
            <x-text-link :href="route('banding-akun.show')" class="underline">Ajukan banding</x-text-link>
        </x-alert>
    @endif

    <x-google-button class="mt-8">Masuk dengan Google</x-google-button>

    <form action="{{ route('login.authenticate') }}" method="POST" novalidate x-data="{ loading: false }"
        x-on:submit="loading = true" class="mt-6 space-y-5">
        @csrf

        <x-field name="email" label="Email" type="email" value="{{ old('email') }}" autocomplete="email"
            inputmode="email" placeholder="nama@email.com" required autofocus />

        <x-field name="password" label="Password" type="password" autocomplete="current-password" required />
        <p class="-mt-2 text-right text-sm">
            <x-text-link :href="route('password.request')">Lupa password?</x-text-link>
        </p>

        <x-button size="lg" class="w-full" x-bind:disabled="loading">
            <span x-text="loading ? 'Lagi masuk…' : 'Masuk'">Masuk</span>
        </x-button>
    </form>

    <p class="mt-6 text-center text-sm text-muted">
        Belum punya akun?
        <x-text-link :href="route('register')">Bikin akun dulu</x-text-link>
    </p>
@endsection
