@extends('layouts.auth')

@section('title', 'Verifikasi email · Scholr')

@section('form')
    <h1 class="text-3xl font-bold tracking-tight text-ink">Cek email kamu</h1>
    <p class="mt-2 text-base text-muted">
        Kami sudah mengirim link verifikasi ke <strong class="text-ink">{{ auth()->user()->email }}</strong>.
        Klik link itu supaya kamu bisa melamar beasiswa.
    </p>
    <p class="mt-3 text-sm text-muted">Belum masuk? Cek folder spam, atau kirim ulang linknya.</p>

    <form action="{{ route('verification.send') }}" method="POST" x-data="{ loading: false }"
        x-on:submit="loading = true" class="mt-8">
        @csrf
        <x-button size="lg" class="w-full" x-bind:disabled="loading">
            <span x-text="loading ? 'Lagi mengirim…' : 'Kirim ulang link verifikasi'">Kirim ulang link verifikasi</span>
        </x-button>
    </form>

    <div class="mt-4">
        <x-button variant="secondary" size="lg" class="w-full" :href="route('penerima.dashboard')">Nanti saja, ke dashboard</x-button>
    </div>
@endsection
