@extends('errors.layout')
@section('code', '404')
@section('title', 'Halaman tidak ditemukan')
@section('message', 'Mungkin link-nya salah ketik, atau beasiswanya sudah tidak tayang.')
@section('actions')<x-button :href="route('beasiswa.publik')">Cari beasiswa</x-button>@endsection
