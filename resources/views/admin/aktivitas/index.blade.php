@extends('layouts.app')

@section('title', 'Log aktivitas')

@php
    $isFiltered = $action || $adminId || $search !== '';
    $actionOptions = ['' => 'Semua tindakan'] + collect(\App\Models\AdminActivityLog::ACTIONS)->map(fn ($a) => $a[0])->all();
    $adminOptions = ['' => 'Semua admin'] + $admins->all();
@endphp

@section('content')
    <x-page-header title="Log aktivitas"
        description="Semua tindakan admin tercatat di sini beserta alasannya, dan tidak bisa diubah atau dihapus." />

    <form method="GET" action="{{ route('admin.aktivitas.index') }}" @class([
        'mb-6 grid gap-4 rounded-card border border-line bg-surface p-4 sm:grid-cols-2 sm:p-5 lg:items-end',
        'lg:grid-cols-[minmax(0,1fr)_220px_200px_auto]' => $admins->count() > 1,
        'lg:grid-cols-[minmax(0,1fr)_220px_auto]' => $admins->count() <= 1,
    ])>
        <x-field name="q" label="Cari nama objek" type="search" :value="$search"
            placeholder="Nama lembaga, akun, atau beasiswa" />
        <x-select name="aksi" label="Tindakan" :options="$actionOptions" :selected="$action" />
        @if ($admins->count() > 1)
            <x-select name="admin" label="Admin" :options="$adminOptions" :selected="$adminId" />
        @endif
        <div class="flex flex-wrap gap-2">
            <x-button variant="secondary">Terapkan filter</x-button>
            @if ($isFiltered)
                <x-button variant="ghost" :href="route('admin.aktivitas.index')">Hapus filter</x-button>
            @endif
        </div>
    </form>

    <x-card padding="none">
        @if ($logs->isEmpty())
            @if ($isFiltered)
                <x-empty-state icon="manage_search" title="Nggak ada tindakan yang cocok">
                    Coba kata kunci lain atau ganti filternya.
                </x-empty-state>
            @else
                <x-empty-state icon="history" title="Belum ada tindakan admin">
                    Verifikasi, suspend, dan penangguhan beasiswa bakal tercatat di sini.
                </x-empty-state>
            @endif
        @else
            <ol class="divide-y divide-line">
                @foreach ($logs as $log)
                    @php $url = $log->subjectUrl(); @endphp
                    <li class="flex gap-4 px-4 py-4 sm:px-5">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-subtle text-muted">
                            <x-icon :name="$log->icon()" size="20" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm text-ink">
                                <span class="font-semibold">{{ $log->label() }}</span>
                                ·
                                @if ($url)
                                    <x-text-link :href="$url">{{ $log->subject_label }}</x-text-link>
                                @else
                                    {{ $log->subject_label }}
                                @endif
                            </p>
                            @if ($log->reason)
                                <p class="mt-0.5 whitespace-pre-line text-sm text-muted">Alasan: {{ $log->reason }}</p>
                            @endif
                            <p class="mt-0.5 text-xs text-muted">
                                {{ $log->admin?->name ?? 'Admin dihapus' }}
                                · <time datetime="{{ $log->created_at?->toIso8601String() }}">{{ $log->created_at?->locale('id')->translatedFormat('j M Y, H:i') }}</time>
                            </p>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </x-card>

    @if ($logs->hasPages())
        <nav aria-label="Halaman log aktivitas" class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-muted">Halaman {{ $logs->currentPage() }} dari {{ $logs->lastPage() }}</p>
            <div class="flex gap-2">
                @unless ($logs->onFirstPage())
                    <x-button variant="secondary" :href="$logs->previousPageUrl()" rel="prev">Sebelumnya</x-button>
                @endunless
                @if ($logs->hasMorePages())
                    <x-button variant="secondary" :href="$logs->nextPageUrl()" rel="next">Berikutnya</x-button>
                @endif
            </div>
        </nav>
    @endif
@endsection
