@extends('errors.layout')
@section('code', '419')
@section('title', 'Sesi kamu sudah habis')
@section('message', 'Halaman terlalu lama dibuka, jadi formnya kedaluwarsa demi keamanan. Muat ulang halaman lalu kirim lagi.')
@section('actions')<x-button :href="url()->previous()">Kembali ke halaman tadi</x-button>@endsection
