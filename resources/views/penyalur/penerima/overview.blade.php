@extends('layouts.app')

@section('title', 'Penerima & dana')

@section('content')
    <x-page-header title="Penerima & dana"
        description="Catat pencairan dana dan pantau laporan berkala penerima. Scholr hanya mencatat, uangnya tetap kamu kirim sendiri." />

    @if ($scholarships->isEmpty())
        <x-card>
            <x-empty-state icon="volunteer_activism" title="Belum ada penerima">
                Penerima muncul di sini setelah kamu menetapkannya dari halaman ranking.
                <x-slot:action>
                    <x-button :href="route('penyalur.pelamar.index')">Buka daftar pelamar</x-button>
                </x-slot:action>
            </x-empty-state>
        </x-card>
    @else
        <x-table caption="Beasiswa yang sudah punya penerima">
            <x-slot:head>
                <tr>
                    <th scope="col">Beasiswa</th>
                    <th scope="col" class="text-right">Penerima</th>
                    <th scope="col" class="text-right">Menunggu jawaban</th>
                    <th scope="col"><span class="sr-only">Aksi</span></th>
                </tr>
            </x-slot:head>
            @foreach ($scholarships as $scholarship)
                <tr>
                    <td>
                        <p class="font-semibold text-ink">{{ $scholarship->name }}</p>
                        <p class="text-sm text-muted">Ditetapkan {{ $scholarship->results_finalized_at->translatedFormat('d M Y') }}</p>
                    </td>
                    <td class="text-right tabular-nums">{{ $scholarship->recipients_count }} / {{ $scholarship->quota }}</td>
                    <td class="text-right tabular-nums">{{ $scholarship->pending_offers_count }}</td>
                    <td class="text-right">
                        <x-button variant="secondary" :href="route('penyalur.penerima.index', $scholarship->id)">Kelola</x-button>
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endif
@endsection
