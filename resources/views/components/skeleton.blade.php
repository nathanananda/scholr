{{--
    Balok skeleton untuk loading (design.md §10.1). Atur ukuran & bentuk lewat class.
    Contoh:
    <x-skeleton class="h-4 w-40" />                 (baris teks)
    <x-skeleton class="size-11 rounded-full" />      (avatar)
    <x-skeleton class="h-32 w-full rounded-card" />  (kartu)
--}}
<div aria-hidden="true" {{ $attributes->class(['animate-pulse rounded-control bg-line']) }}></div>
