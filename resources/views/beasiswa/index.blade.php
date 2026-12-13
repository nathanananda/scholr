@extends('layouts.public')

@section('title', 'Cari beasiswa · Scholr')
@section('description', 'Daftar beasiswa yang sedang dibuka di Scholr. Cek syaratnya, lalu lamar langsung dari HP.')

@section('content')
    <h1 class="text-3xl font-bold tracking-tight text-ink">Cari beasiswa</h1>
    <p class="mt-2 mb-6 text-base text-muted">Semua beasiswa di sini gratis dilamar. Daftar akun dulu untuk melamar dan memantau hasilnya.</p>

    @include('beasiswa.partials.list', [
        'action' => route('beasiswa.publik'),
        'showRoute' => 'beasiswa.publik.show',
    ])
@endsection
