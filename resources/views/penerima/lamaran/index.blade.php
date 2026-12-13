@extends('layouts.app')

@section('title', 'Lamaran saya')

@section('content')
    <x-page-header title="Lamaran saya" description="Hasil seleksi muncul di sini pada tanggal pengumuman tiap beasiswa." />

    @if ($applications->isEmpty())
        <x-empty-state icon="description" title="Kamu belum melamar beasiswa apa pun">
            Cari beasiswa yang cocok dengan profilmu, lalu lamar dari halaman detailnya.
            <x-slot:action><x-button :href="route('penerima.beasiswa')">Cari beasiswa</x-button></x-slot:action>
        </x-empty-state>
    @else
        <ul class="flex flex-col gap-3">
            @foreach ($applications as $app)
                <li>
                    <a href="{{ route('penerima.lamaran.show', $app->id) }}"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-card border border-line bg-surface p-4 transition-colors hover:border-primary">
                        <div class="min-w-0">
                            <p class="font-semibold text-ink">{{ $app->scholarship->name }}</p>
                            <p class="text-sm text-muted">
                                {{ $app->scholarship->organizationName() }}
                                · {{ $app->submitted_at ? $app->number() . ' · dikirim ' . $app->submitted_at->translatedFormat('d M Y') : 'Draft, belum dikirim' }}
                            </p>
                        </div>
                        <x-status-chip type="application" :status="$app->status" />
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
