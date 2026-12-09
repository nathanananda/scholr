{{--
    Tab yang bisa dipakai keyboard (panah kiri/kanan, Home, End). Isi panel pakai <x-tab-panel>.
    tabs : array [key => label]
    group: id unik kalau ada lebih dari satu grup tab di satu halaman
    Contoh:
    <x-tabs :tabs="['saw' => 'SAW', 'smart' => 'SMART', 'banding' => 'Perbandingan']" default="saw">
        <x-tab-panel name="saw">...</x-tab-panel>
        <x-tab-panel name="smart">...</x-tab-panel>
        <x-tab-panel name="banding">...</x-tab-panel>
    </x-tabs>
--}}
@props(['tabs', 'default' => null, 'group' => 'tabs', 'label' => null])

@php
    $keys = array_keys($tabs);
    $default = $default ?? ($keys[0] ?? null);
@endphp

<div x-data="{
        active: @js($default),
        group: @js($group),
        keys: @js($keys),
        select(key) {
            this.active = key;
            this.$nextTick(() => document.getElementById(this.group + '-tab-' + key)?.focus());
        },
        move(step) {
            const i = this.keys.indexOf(this.active);
            this.select(this.keys[(i + step + this.keys.length) % this.keys.length]);
        },
    }" {{ $attributes }}>
    <div role="tablist" @if ($label) aria-label="{{ $label }}" @endif
        x-on:keydown.arrow-right.prevent="move(1)" x-on:keydown.arrow-left.prevent="move(-1)"
        x-on:keydown.home.prevent="select(keys[0])" x-on:keydown.end.prevent="select(keys[keys.length - 1])"
        class="flex gap-1 overflow-x-auto border-b border-line">
        @foreach ($tabs as $key => $text)
            <button type="button" role="tab" id="{{ $group }}-tab-{{ $key }}"
                aria-controls="{{ $group }}-panel-{{ $key }}"
                x-bind:aria-selected="(active === @js($key)).toString()"
                x-bind:tabindex="active === @js($key) ? 0 : -1"
                x-on:click="active = @js($key)"
                x-bind:class="active === @js($key) ? 'border-primary text-primary' : 'border-transparent text-muted hover:text-ink'"
                class="-mb-px inline-flex min-h-11 items-center whitespace-nowrap rounded-t-control border-b-2 px-4 text-sm font-semibold transition-colors duration-150">
                {{ $text }}
            </button>
        @endforeach
    </div>

    <div class="pt-5">
        {{ $slot }}
    </div>
</div>
