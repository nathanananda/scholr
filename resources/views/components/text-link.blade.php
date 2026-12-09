{{--
    Link di dalam teks.
    Contoh: Belum punya akun? <x-text-link :href="route('register')">Bikin akun dulu</x-text-link>
--}}
@props(['href'])

<a href="{{ $href }}"
    {{ $attributes->class(['rounded-sm font-semibold text-primary underline-offset-4 hover:underline']) }}>{{ $slot }}</a>
