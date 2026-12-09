{{--
    Angka yang dihitung naik dari 0 sekali saat masuk layar (design.md §12).
    Server sudah merender angka akhirnya, jadi tanpa JS atau dengan reduced motion angka tetap benar.
    Lebar angka akhir dipesan lebih dulu, jadi layout tidak bergeser selama animasi.
    Contoh: <x-count-up :value="1236" /> · <x-count-up :value="9.8" :decimals="1" prefix="Rp " suffix=" miliar" />
--}}
@props(['value', 'decimals' => 0, 'prefix' => '', 'suffix' => ''])

@php
    $final = $prefix . number_format($value, $decimals, ',', '.') . $suffix;
@endphp

<span data-count-up="{{ $value }}" data-decimals="{{ $decimals }}" data-prefix="{{ $prefix }}" data-suffix="{{ $suffix }}"
    {{ $attributes->class(['inline-grid tabular-nums']) }}>
    <span class="sr-only">{{ $final }}</span>
    <span aria-hidden="true" class="invisible col-start-1 row-start-1">{{ $final }}</span>
    <span aria-hidden="true" data-count-value class="col-start-1 row-start-1">{{ $final }}</span>
</span>
