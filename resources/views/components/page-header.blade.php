{{--
    Kepala halaman aplikasi: satu h1 + deskripsi + aksi utama (design.md §7.1).
    Contoh:
    <x-page-header title="Beasiswa" description="Kelola program beasiswa kamu.">
        <x-slot:actions><x-button :href="route('penyalur.beasiswa.create')">Buat beasiswa</x-button></x-slot:actions>
    </x-page-header>
--}}
@props(['title', 'description' => null])

<div {{ $attributes->class(['mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="min-w-0">
        <h1 class="text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ $title }}</h1>
        @if ($description)
            <p class="mt-1 text-base text-muted">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
