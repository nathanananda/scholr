{{-- Wordmark sementara (design.md §5): belum ada logo resmi, jangan diganti simbol buatan. --}}
@props(['light' => false])

<a href="{{ url('/') }}" aria-label="Scholr, ke beranda"
    {{ $attributes->class([
        'inline-flex min-h-11 items-center rounded-control text-2xl font-extrabold tracking-tight',
        'text-white' => $light,
        'text-ink' => !$light,
    ]) }}>Scholr</a>
