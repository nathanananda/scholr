@extends('layouts.auth')

@section('title', 'Daftar · Scholr')

@php
    $roles = [
        'penerima' => [
            'title' => 'Aku cari beasiswa',
            'desc' => 'Pelajar atau mahasiswa yang mau melamar beasiswa.',
        ],
        'penyalur' => [
            'title' => 'Aku mau menyalurkan beasiswa',
            'desc' => 'Lembaga, perusahaan, atau yayasan. Diverifikasi admin dulu.',
        ],
    ];

    // Role bisa dipilih dari landing page lewat ?role=penyalur.
    $selectedRole = old('role', request('role'));
    $selectedRole = array_key_exists($selectedRole ?? '', $roles) ? $selectedRole : 'penerima';
@endphp

@section('switch')
    <p class="text-sm text-muted">
        <span class="hidden sm:inline">Udah punya akun?</span>
        <a href="{{ route('login') }}"
            class="ml-1 inline-flex min-h-11 items-center rounded-control font-semibold text-primary underline-offset-4 hover:underline">Masuk</a>
    </p>
@endsection

@section('form')
    <h1 class="text-3xl font-bold tracking-tight text-ink">Bikin akun Scholr</h1>
    <p class="mt-2 text-base text-muted">Cuma sebentar. Setelah ini kamu tinggal lengkapi profil.</p>

    <x-google-button class="mt-8">Daftar dengan Google</x-google-button>

    <form action="{{ route('register.store') }}" method="POST" novalidate x-data="{ loading: false }"
        x-on:submit="loading = true" class="mt-6 space-y-5">
        @csrf

        <fieldset>
            <legend class="text-sm font-semibold text-ink">Kamu daftar sebagai</legend>
            <div class="mt-2 grid gap-3 sm:grid-cols-2">
                @foreach ($roles as $value => $role)
                    <x-radio-card name="role" :value="$value" :title="$role['title']" :checked="$selectedRole === $value">
                        {{ $role['desc'] }}
                    </x-radio-card>
                @endforeach
            </div>
            <x-input-message id="role" :error="$errors->first('role')" />
        </fieldset>

        <x-field name="nama_lengkap" label="Nama lengkap" value="{{ old('nama_lengkap') }}" autocomplete="name"
            placeholder="Nama lengkap kamu" hint="Kalau daftar sebagai penyalur, isi nama penanggung jawabnya." required />

        <x-field name="email" label="Email" type="email" value="{{ old('email') }}" autocomplete="email"
            inputmode="email" placeholder="nama@email.com" required />

        <x-field name="password" label="Password" type="password" autocomplete="new-password"
            hint="Minimal 8 karakter." required />

        <x-checkbox name="consent" :checked="old('consent')">
            Saya sudah membaca dan setuju dengan
            <x-text-link :href="route('legal.syarat')" target="_blank">Syarat &amp; Ketentuan</x-text-link> dan
            <x-text-link :href="route('legal.privasi')" target="_blank">Kebijakan Privasi</x-text-link> Scholr.
        </x-checkbox>

        <x-button size="lg" class="w-full" x-bind:disabled="loading">
            <span x-text="loading ? 'Lagi bikin akun…' : 'Bikin akun'">Bikin akun</span>
        </x-button>
    </form>

    <p class="mt-6 text-center text-sm text-muted">
        Udah punya akun?
        <x-text-link :href="route('login')">Masuk di sini</x-text-link>
    </p>
@endsection
