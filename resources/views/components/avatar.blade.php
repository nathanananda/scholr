{{--
    Avatar inisial 2 huruf (design.md §5). Tidak memakai foto orang.
    size: sm (32px) | md (44px) | lg (56px)
    Contoh: <x-avatar :name="auth()->user()->name" size="sm" />
--}}
@props(['name', 'size' => 'md'])

@php
    $initials = collect(preg_split('/\s+/', trim($name)))
        ->filter()
        ->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');

    $sizes = [
        'sm' => 'size-8 text-xs',
        'md' => 'size-11 text-sm',
        'lg' => 'size-14 text-base',
    ];
@endphp

<span aria-hidden="true"
    {{ $attributes->class([
        'flex shrink-0 items-center justify-center rounded-full bg-primary-soft font-bold text-primary',
        $sizes[$size] ?? $sizes['md'],
    ]) }}>{{ $initials ?: '?' }}</span>
