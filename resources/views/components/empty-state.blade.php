{{--
    Tampilan saat data kosong (design.md §10): bilang kenapa kosong + apa yang bisa dilakukan.
    Contoh:
    <x-empty-state icon="school" title="Kamu belum melamar beasiswa apa pun">
        Yuk cari yang cocok buat kamu.
        <x-slot:action><x-button :href="route('penerima.beasiswa')">Cari beasiswa</x-button></x-slot:action>
    </x-empty-state>
--}}
@props(['title', 'icon' => 'inbox'])

<div {{ $attributes->class(['flex flex-col items-center px-6 py-12 text-center']) }}>
    <x-icon :name="$icon" size="40" class="text-faint" />
    <p class="mt-4 text-lg font-semibold text-ink">{{ $title }}</p>
    @if ($slot->isNotEmpty())
        <p class="mt-1 max-w-sm text-sm text-muted">{{ $slot }}</p>
    @endif
    @isset($action)
        <div class="mt-6">{{ $action }}</div>
    @endisset
</div>
