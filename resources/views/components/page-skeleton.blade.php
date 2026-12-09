{{--
    Skeleton satu halaman aplikasi: kepala halaman, kartu, dan baris tabel (design.md §10.1).
    Dipasang otomatis oleh layouts/app saat pindah halaman. rows: jumlah baris tabel tiruan.
--}}
@props(['rows' => 5])

<div aria-hidden="true" class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-3">
            <x-skeleton class="h-8 w-56" />
            <x-skeleton class="h-4 w-80 max-w-full" />
        </div>
        <x-skeleton class="h-11 w-36" />
    </div>

    <div class="rounded-card border border-line bg-surface">
        <div class="flex items-center justify-between gap-4 border-b border-line p-5">
            <x-skeleton class="h-5 w-44" />
            <x-skeleton class="h-5 w-20" />
        </div>
        <div class="divide-y divide-line">
            @for ($i = 0; $i < $rows; $i++)
                <div class="flex items-center gap-4 px-5 py-4">
                    <x-skeleton class="size-10 rounded-full" />
                    <div class="flex-1 space-y-2">
                        <x-skeleton class="h-4 w-1/3" />
                        <x-skeleton class="h-3 w-1/4" />
                    </div>
                    <x-skeleton class="hidden h-6 w-24 rounded-full sm:block" />
                </div>
            @endfor
        </div>
    </div>
</div>
