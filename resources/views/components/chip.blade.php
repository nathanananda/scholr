{{--
    Chip/label kecil berbentuk pil (design.md §2.3, §9). Selalu berisi teks.
    tone: success | warning | danger | info | neutral | primary | sun
    Contoh: <x-chip tone="sun" icon="event">Tutup 5 hari lagi</x-chip>
--}}
@props(['tone' => 'neutral', 'icon' => null])

@php
    $tones = [
        'success' => 'bg-success-soft text-success',
        'warning' => 'bg-warning-soft text-warning',
        'danger' => 'bg-danger-soft text-danger',
        'info' => 'bg-info-soft text-info',
        'neutral' => 'bg-neutral-soft text-neutral',
        'primary' => 'bg-primary-soft text-primary',
        'sun' => 'bg-sun text-ink',
    ];
@endphp

<span {{ $attributes->class([
    'inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold',
    $tones[$tone] ?? $tones['neutral'],
]) }}>
    @if ($icon)
        <x-icon :name="$icon" size="16" />
    @endif
    {{ $slot }}
</span>
