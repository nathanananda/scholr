{{-- Tombol Scholr (design.md §9). Pakai `href` untuk navigasi (<a>), tanpa `href` untuk aksi (<button>). --}}
@props(['variant' => 'primary', 'size' => 'md', 'href' => null])

@php
    $sizes = [
        'md' => 'min-h-11 px-5 text-sm',
        'lg' => 'min-h-12 px-6 text-base',
    ];

    $variants = [
        'primary' => 'bg-primary text-white hover:bg-primary-hover active:bg-ink',
        'secondary' => 'border border-line-strong bg-surface text-ink hover:bg-subtle active:bg-line',
        'ghost' => 'text-primary hover:bg-primary-soft active:bg-primary-soft',
        'sun' => 'bg-sun text-ink hover:bg-sun-hover active:bg-sun-hover',
        'outline-light' => 'border border-ink-line text-white hover:bg-ink-soft active:bg-ink-soft',
        'danger' => 'bg-danger text-white hover:bg-danger-hover active:bg-danger-hover',
    ];

    $classes = implode(' ', [
        'inline-flex items-center justify-center gap-2 rounded-control font-semibold whitespace-nowrap',
        'transition-[background-color,transform] duration-150 ease-out active:scale-[0.98]',
        'disabled:pointer-events-none disabled:opacity-50',
        $sizes[$size] ?? $sizes['md'],
        $variants[$variant] ?? $variants['primary'],
    ]);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit'])->class($classes) }}>{{ $slot }}</button>
@endif
