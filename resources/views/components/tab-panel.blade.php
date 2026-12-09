{{-- Panel milik <x-tabs>. name harus sama dengan key di array tabs. --}}
@props(['name'])

<div role="tabpanel" tabindex="0"
    x-bind:id="group + '-panel-{{ $name }}'" x-bind:aria-labelledby="group + '-tab-{{ $name }}'"
    x-show="active === @js($name)" x-cloak
    {{ $attributes->class(['rounded-control']) }}>
    {{ $slot }}
</div>
