{{--
    Notifikasi singkat dari flash session: success, info, error (design.md §9).
    Taruh SEKALI di layout aplikasi: <x-toast />
    Hilang otomatis setelah 5 detik, bisa ditutup manual.
--}}
@php
    $tones = [
        'success' => ['text-success', 'check_circle'],
        'info' => ['text-info', 'info'],
        'error' => ['text-danger', 'error'],
    ];
@endphp

<div aria-live="polite"
    class="pointer-events-none fixed inset-x-4 top-4 z-50 flex flex-col items-center gap-2 sm:inset-x-auto sm:right-6 sm:items-end">
    @foreach ($tones as $key => [$text, $icon])
        @if (session($key))
            <div x-data="{ open: true }" x-init="setTimeout(() => open = false, 5000)" x-show="open"
                x-transition.opacity.duration.200ms role="{{ $key === 'error' ? 'alert' : 'status' }}"
                class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-control border border-line bg-surface p-4 shadow-pop">
                <x-icon :name="$icon" size="22" class="{{ $text }}" />
                <p class="min-w-0 flex-1 text-sm font-medium text-ink">{{ session($key) }}</p>
                <button type="button" x-on:click="open = false" aria-label="Tutup notifikasi"
                    class="-m-2 flex size-11 shrink-0 items-center justify-center rounded-control text-muted hover:bg-subtle hover:text-ink">
                    <x-icon name="close" size="20" />
                </button>
            </div>
        @endif
    @endforeach
</div>
