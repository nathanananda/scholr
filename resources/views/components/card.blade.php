{{--
    Kartu: wadah putih dengan border, tanpa shadow (design.md §4, §9).
    title/description opsional; slot `actions` untuk tombol di kanan judul.
    padding: md (default) | none (mis. untuk tabel di dalam kartu)
    Contoh:
    <x-card title="Dokumen syarat" description="Wajib diupload pelamar.">
        <x-slot:actions><x-button variant="secondary">Tambah</x-button></x-slot:actions>
        ...isi...
    </x-card>
--}}
@props(['title' => null, 'description' => null, 'padding' => 'md'])

<section {{ $attributes->class(['rounded-card border border-line bg-surface']) }}>
    @if ($title || isset($actions))
        <header @class([
            'flex flex-wrap items-start justify-between gap-3',
            'p-4 sm:p-5 border-b border-line' => $padding === 'none',
            'px-4 pt-4 sm:px-5 sm:pt-5' => $padding !== 'none',
        ])>
            <div class="min-w-0">
                @if ($title)
                    <h3 class="text-lg font-semibold text-ink">{{ $title }}</h3>
                @endif
                @if ($description)
                    <p class="mt-1 text-sm text-muted">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    <div @class(['p-4 sm:p-5' => $padding !== 'none'])>
        {{ $slot }}
    </div>
</section>
