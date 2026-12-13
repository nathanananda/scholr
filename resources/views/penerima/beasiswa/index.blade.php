@extends('layouts.app')

@section('title', 'Cari beasiswa')

@section('content')
    <x-page-header title="Cari beasiswa" description="Label hijau artinya profilmu sudah memenuhi syarat beasiswa itu." />

    @include('beasiswa.partials.list', [
        'action' => route('penerima.beasiswa'),
        'showRoute' => 'penerima.beasiswa.show',
    ])
@endsection
