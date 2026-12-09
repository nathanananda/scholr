{{--
    Pesan inline di dalam halaman (design.md §10).
    tone: success | info | warning | danger
    Contoh: <x-alert tone="warning" title="SPK belum bisa dijalankan">Masih ada 2 lamaran yang belum dicek.</x-alert>
--}}
@props(['tone' => 'info', 'title' => null, 'icon' => null])

@php
    $tones = [
        'success' => ['bg-success-soft text-success', 'check_circle'],
        'info' => ['bg-info-soft text-info', 'info'],
        'warning' => ['bg-warning-soft text-warning', 'warning'],
        'danger' => ['bg-danger-soft text-danger', 'error'],
    ];
    [$classes, $defaultIcon] = $tones[$tone] ?? $tones['info'];
@endphp

<div role="{{ $tone === 'danger' ? 'alert' : 'status' }}"
    {{ $attributes->class(['flex items-start gap-3 rounded-control p-4 text-sm', $classes]) }}>
    <x-icon :name="$icon ?? $defaultIcon" size="20" />
    <div class="min-w-0 space-y-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div @class(['font-medium' => !$title, 'text-ink' => (bool) $title])>{{ $slot }}</div>
    </div>
</div>
