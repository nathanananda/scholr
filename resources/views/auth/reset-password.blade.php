@extends('layouts.auth')

@section('title', 'Atur ulang password · Scholr')

@section('form')
    <h1 class="text-3xl font-bold tracking-tight text-ink">Atur ulang password</h1>
    <p class="mt-2 text-base text-muted">Bikin password baru untuk akunmu.</p>

    <form action="{{ route('password.update') }}" method="POST" novalidate x-data="{ loading: false }"
        x-on:submit="loading = true" class="mt-8 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <x-field name="email" label="Email" type="email" value="{{ old('email', $email) }}" autocomplete="email"
            inputmode="email" required />

        <x-field name="password" label="Password baru" type="password" autocomplete="new-password"
            hint="Minimal 8 karakter." required autofocus />

        <x-field name="password_confirmation" label="Ulangi password baru" type="password" autocomplete="new-password" required />

        <x-button size="lg" class="w-full" x-bind:disabled="loading">
            <span x-text="loading ? 'Lagi menyimpan…' : 'Simpan password baru'">Simpan password baru</span>
        </x-button>
    </form>
@endsection
