{{-- Detail beasiswa untuk pelamar. Juga dipakai pratinjau penyalur ($isPreview, docs/penyalur.md §4.1): tombol lamar dimatikan. --}}
@extends('layouts.app')

@section('title', $scholarship->name)

@section('content')
    @php $isPreview = $isPreview ?? false; @endphp

    @if ($isPreview)
        <x-alert tone="info" title="Pratinjau" class="mb-6">
            Begini beasiswamu tampil ke pelamar. Tombol lamar tidak aktif di pratinjau.
            <x-text-link :href="route('penyalur.beasiswa.show', $scholarship->id)">Kembali ke detail beasiswa</x-text-link>
        </x-alert>
    @else
        <x-button variant="ghost" :href="route('penerima.beasiswa')" class="-ml-3 mb-4"><x-icon name="arrow_back" /> Semua beasiswa</x-button>
    @endif

    @php
        $applyPanel = view('penerima.beasiswa.partials.apply-panel', [
            'scholarship' => $scholarship,
            'isPreview' => $isPreview,
            'userApplication' => $userApplication,
            'eligibilityFailures' => $eligibilityFailures ?? [],
            'missingProfile' => $missingProfile ?? [],
        ])->render();
    @endphp
    @include('beasiswa.partials.detail')
@endsection
