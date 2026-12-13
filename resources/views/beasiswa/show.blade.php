@extends('layouts.public')

@section('title', $scholarship->name . ' · Scholr')
@section('description', Str::limit(strip_tags($scholarship->description ?? 'Beasiswa dari ' . $scholarship->organizationName()), 155))

@section('content')
    <x-button variant="ghost" :href="route('beasiswa.publik')" class="-ml-3 mb-4"><x-icon name="arrow_back" /> Semua beasiswa</x-button>

    @php
        $applyPanel = view('beasiswa.partials.apply-guest', compact('scholarship'))->render();
    @endphp
    @include('beasiswa.partials.detail')
@endsection
