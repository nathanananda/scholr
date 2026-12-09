{{--
    Tabel data (design.md §9). Scroll horizontal di dalam kontainernya sendiri, halaman tidak ikut melebar.
    Isi slot `head` dengan <tr><th scope="col">...</th></tr>, slot utama dengan baris <tr>.
    Kolom angka: tambahkan class "text-right tabular-nums" di <th>/<td>.
    caption: wajib, judul tabel untuk pembaca layar (disembunyikan secara visual).
    Contoh:
    <x-table caption="Daftar pelamar">
        <x-slot:head><tr><th scope="col">Nama</th><th scope="col" class="text-right">Skor</th></tr></x-slot:head>
        @foreach ($rows as $row)
            <tr><td>{{ $row->name }}</td><td class="text-right tabular-nums">{{ $row->score }}</td></tr>
        @endforeach
    </x-table>
--}}
@props(['caption', 'minWidth' => '640px', 'bordered' => true])

<div {{ $attributes->class([
    'overflow-x-auto bg-surface',
    'rounded-card border border-line' => $bordered,
]) }}>
    <table class="w-full text-sm" style="min-width: {{ $minWidth }}">
        <caption class="sr-only">{{ $caption }}</caption>
        <thead
            class="bg-subtle text-left text-xs text-muted [&_th]:whitespace-nowrap [&_th]:px-4 [&_th]:py-3 [&_th]:font-semibold">
            {{ $head }}
        </thead>
        <tbody
            class="divide-y divide-line text-ink [&_td]:px-4 [&_td]:py-3.5 [&_th]:px-4 [&_th]:py-3.5 [&_th]:text-left [&_th]:font-semibold [&_tr]:transition-colors [&_tr:hover]:bg-subtle">
            {{ $slot }}
        </tbody>
    </table>
</div>
