@extends('layouts.auth')

@section('title', 'Lupa password · Scholr')

@section('switch')
    <p class="text-sm text-muted">
        <span class="hidden sm:inline">Ingat password-nya?</span>
        <a href="{{ route('login') }}"
            class="ml-1 inline-flex min-h-11 items-center rounded-control font-semibold text-primary underline-offset-4 hover:underline">Masuk</a>
    </p>
@endsection

@section('form')
    <h1 class="text-3xl font-bold tracking-tight text-ink">Lupa password</h1>
    <p class="mt-2 text-base text-muted">Masukkan email akunmu. Kami kirim link untuk mengatur ulang password.</p>

    <form action="{{ route('password.email') }}" method="POST" novalidate x-data="{ loading: false }"
        x-on:submit="loading = true" class="mt-8 space-y-5">
        @csrf

        <x-field name="email" label="Email" type="email" value="{{ old('email') }}" autocomplete="email"
            inputmode="email" placeholder="nama@email.com" required autofocus />

        <x-button size="lg" class="w-full" x-bind:disabled="loading">
            <span x-text="loading ? 'Lagi mengirim…' : 'Kirim link atur ulang'">Kirim link atur ulang</span>
        </x-button>
    </form>
@endsection
