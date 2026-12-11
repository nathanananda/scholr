{{--
    Dialog modal (design.md §9). Tutup dengan Esc, klik latar, atau tombol tutup. Fokus terkunci di dalam.
    Buka : $dispatch('open-modal', 'nama-modal')
    Tutup: $dispatch('close-modal', 'nama-modal')
    show : true untuk langsung terbuka saat halaman dimuat, mis. form di dalamnya gagal validasi
           (<x-modal name="tolak" title="..." :show="$errors->has('note')">)
    Contoh:
    <x-button type="button" variant="danger" x-data x-on:click="$dispatch('open-modal', 'hapus-beasiswa')">Hapus</x-button>
    <x-modal name="hapus-beasiswa" title="Hapus beasiswa ini?">
        Semua kriteria dan dokumen syaratnya ikut terhapus.
        <x-slot:footer>
            <x-button type="button" variant="secondary" x-on:click="close()">Batal</x-button>
            <form method="POST" action="...">@csrf @method('DELETE')<x-button variant="danger">Ya, hapus</x-button></form>
        </x-slot:footer>
    </x-modal>
--}}
@props(['name', 'title', 'size' => 'md', 'show' => false])

@php
    $sizes = ['sm' => 'max-w-md', 'md' => 'max-w-lg', 'lg' => 'max-w-2xl'];
@endphp

<div x-data="{
        open: false,
        lastFocus: null,
        show() {
            this.lastFocus = document.activeElement;
            this.open = true;
            document.body.classList.add('overflow-hidden');
            this.$nextTick(() => this.focusables()[0]?.focus());
        },
        close() {
            this.open = false;
            document.body.classList.remove('overflow-hidden');
            this.lastFocus?.focus();
        },
        focusables() {
            return [...this.$refs.panel.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=\'-1\'])')];
        },
        trap(e) {
            const items = this.focusables();
            if (!items.length) return;
            const first = items[0], last = items[items.length - 1];
            if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        },
    }"
    @if ($show) x-init="$nextTick(() => show())" @endif
    x-on:open-modal.window="$event.detail === @js($name) && show()"
    x-on:close-modal.window="$event.detail === @js($name) && close()"
    x-on:keydown.escape.window="open && close()">
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center">
        <div x-show="open" x-transition.opacity.duration.200ms x-on:click="close()" class="absolute inset-0 bg-ink/40"
            aria-hidden="true"></div>

        <div x-ref="panel" x-show="open" x-on:keydown.tab="trap($event)"
            x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-y-4 opacity-0"
            x-transition:enter-end="translate-y-0 opacity-100" x-transition:leave="transition duration-150 ease-in"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            role="dialog" aria-modal="true" aria-labelledby="modal-{{ $name }}-title"
            {{ $attributes->class(['relative w-full rounded-card bg-surface shadow-overlay', $sizes[$size] ?? $sizes['md']]) }}>
            <div class="flex items-start justify-between gap-4 p-5 sm:p-6">
                <h2 id="modal-{{ $name }}-title" class="text-lg font-semibold text-ink">{{ $title }}</h2>
                <button type="button" x-on:click="close()" aria-label="Tutup"
                    class="-m-2 flex size-11 shrink-0 items-center justify-center rounded-control text-muted transition-colors duration-150 hover:bg-subtle hover:text-ink">
                    <x-icon name="close" size="22" />
                </button>
            </div>

            <div class="px-5 pb-5 text-base text-muted sm:px-6 sm:pb-6">{{ $slot }}</div>

            @isset($footer)
                <div class="flex flex-col-reverse gap-2 border-t border-line p-4 sm:flex-row sm:justify-end sm:px-6">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
