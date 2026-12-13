@extends('layouts.app')

@section('title', 'Beasiswa')

@php
    $statusLabels = ['Aktif' => 'Buka', 'Seleksi' => 'Seleksi', 'Selesai' => 'Selesai', 'Draft' => 'Draft', 'Ditangguhkan' => 'Ditangguhkan', 'Diarsipkan' => 'Diarsipkan'];
    $statusOptions = ['' => 'Semua status (' . $counts->sum() . ')']
        + collect($statusLabels)
            ->mapWithKeys(fn ($label, $value) => [$value => $label . ' (' . ($counts[$value] ?? 0) . ')'])
            ->all();
    $isFiltered = $status || $search !== '';
@endphp

@section('content')
    <x-page-header title="Beasiswa"
        description="Semua beasiswa dari semua penyalur. Halaman ini cuma untuk dilihat, isinya tetap dikelola penyalur." />

    <form method="GET" action="{{ route('admin.beasiswa.index') }}"
        class="mb-6 grid gap-4 rounded-card border border-line bg-surface p-4 sm:grid-cols-[minmax(0,1fr)_220px_auto] sm:items-end sm:p-5">
        <x-field name="q" label="Cari beasiswa atau lembaga" type="search" :value="$search"
            placeholder="Mis. Beasiswa Prestasi" />
        <x-select name="status" label="Status" :options="$statusOptions" :selected="$status" />
        <div class="flex flex-wrap gap-2">
            <x-button variant="secondary">Terapkan filter</x-button>
            @if ($isFiltered)
                <x-button variant="ghost" :href="route('admin.beasiswa.index')">Hapus filter</x-button>
            @endif
        </div>
    </form>

    @if ($scholarships->isEmpty())
        <x-card>
            @if ($isFiltered)
                <x-empty-state icon="search_off" title="Nggak ada beasiswa yang cocok">
                    Coba kata kunci lain atau ganti statusnya.
                    <x-slot:action>
                        <x-button variant="secondary" :href="route('admin.beasiswa.index')">Hapus filter</x-button>
                    </x-slot:action>
                </x-empty-state>
            @else
                <x-empty-state icon="school" title="Belum ada beasiswa">
                    Beasiswa muncul di sini begitu penyalur yang sudah terverifikasi membuatnya.
                </x-empty-state>
            @endif
        </x-card>
    @else
        <x-table caption="Daftar beasiswa" min-width="760px">
            <x-slot:head>
                <tr>
                    <th scope="col">Beasiswa</th>
                    <th scope="col">Status</th>
                    <th scope="col">Periode daftar</th>
                    <th scope="col" class="text-right">Pelamar</th>
                    <th scope="col"><span class="sr-only">Aksi</span></th>
                </tr>
            </x-slot:head>

            @foreach ($scholarships as $scholarship)
                @php
                    $profile = $scholarship->penyalur?->penyalurProfile;
                    $orgName = $profile?->organization_name ?: ($scholarship->penyalur?->name ?? 'Penyalur dihapus');
                @endphp
                <tr>
                    <td class="max-w-80">
                        <p class="truncate font-semibold text-ink">{{ $scholarship->name }}</p>
                        <p class="mt-0.5 flex items-center gap-1 text-xs text-muted">
                            <span class="truncate">{{ $orgName }}</span>
                            @if ($profile?->verification_status === 'verified')
                                <x-icon name="verified" size="16" class="shrink-0 text-primary" />
                                <span class="sr-only">(penyalur terverifikasi)</span>
                            @endif
                        </p>
                    </td>
                    <td><x-status-chip type="scholarship" :status="$scholarship->status" /></td>
                    <td class="whitespace-nowrap text-muted">
                        {{ $scholarship->start_date?->locale('id')->translatedFormat('j M Y') }}
                        sampai {{ $scholarship->end_date?->locale('id')->translatedFormat('j M Y') }}
                    </td>
                    <td class="text-right font-semibold tabular-nums">{{ number_format($scholarship->applications_count, 0, ',', '.') }}</td>
                    <td class="text-right">
                        <x-button variant="ghost" :href="route('admin.beasiswa.show', $scholarship)">
                            Lihat detail<span class="sr-only"> {{ $scholarship->name }}</span>
                        </x-button>
                    </td>
                </tr>
            @endforeach
        </x-table>

        @if ($scholarships->hasPages())
            <nav aria-label="Halaman daftar beasiswa" class="mt-6 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-muted">
                    Halaman {{ $scholarships->currentPage() }} dari {{ $scholarships->lastPage() }}
                    · {{ number_format($scholarships->total(), 0, ',', '.') }} beasiswa
                </p>
                <div class="flex gap-2">
                    @unless ($scholarships->onFirstPage())
                        <x-button variant="secondary" :href="$scholarships->previousPageUrl()" rel="prev">Sebelumnya</x-button>
                    @endunless
                    @if ($scholarships->hasMorePages())
                        <x-button variant="secondary" :href="$scholarships->nextPageUrl()" rel="next">Berikutnya</x-button>
                    @endif
                </div>
            </nav>
        @endif
    @endif
@endsection
