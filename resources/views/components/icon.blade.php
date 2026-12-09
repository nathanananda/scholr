{{--
    Ikon Material Symbols Rounded (design.md §5). Selalu dekoratif (aria-hidden).
    Kalau ikon berdiri sendiri tanpa teks, beri aria-label di elemen pembungkusnya (mis. tombol).
    Contoh: <x-icon name="event" /> · <x-icon name="check" size="16" filled />
--}}
@props(['name', 'size' => 20, 'filled' => false])

<span aria-hidden="true"
    {{ $attributes->class(['material-symbols-rounded shrink-0'])->merge([
        'style' => "font-size: {$size}px;" . ($filled ? " font-variation-settings: 'FILL' 1, 'wght' 500, 'GRAD' 0, 'opsz' 24;" : ''),
    ]) }}>{{ $name }}</span>
