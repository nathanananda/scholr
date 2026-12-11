@extends('layouts.app')

@section('title', 'Antrian review')

@section('content')
    <x-page-header title="Antrian review"
        description="Beasiswa yang menunggu persetujuan sebelum tayang. Yang paling lama menunggu ada di atas.">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('admin.pengaturan.index')">Atur mode moderasi</x-button>
        </x-slot:actions>
    </x-page-header>

    @if (session('success'))
        <x-alert tone="success" class="mb-6">{{ session('success') }}</x-alert>
    @endif

    <x-card padding="none">
        @if ($scholarships->isEmpty())
            <x-empty-state icon="task_alt" title="Antrian kosong">
                Beasiswa yang perlu kamu setujui sebelum tayang bakal muncul di sini.
            </x-empty-state>
        @else
            <ul class="divide-y divide-line">
                @foreach ($scholarships as $scholarship)
                    @php $org = $scholarship->penyalur?->penyalurProfile?->organization_name ?? $scholarship->penyalur?->name; @endphp
                    <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-5">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-ink">{{ $scholarship->name }}</p>
                            <p class="mt-0.5 text-sm text-muted">
                                {{ $org }}
                                @if ($scholarship->penyalur?->penyalurProfile?->requires_review)
                                    · ditandai wajib review
                                @endif
                            </p>
                            <p class="mt-0.5 text-xs text-muted">Dikirim {{ $scholarship->submitted_for_review_at?->locale('id')->diffForHumans() }}</p>
                        </div>
                        <x-button variant="secondary" :href="route('admin.beasiswa.show', $scholarship)">
                            Review<span class="sr-only"> {{ $scholarship->name }}</span>
                        </x-button>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    @if ($scholarships->hasPages())
        <nav aria-label="Halaman antrian review" class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-muted">Halaman {{ $scholarships->currentPage() }} dari {{ $scholarships->lastPage() }}</p>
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
@endsection
