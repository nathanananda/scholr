{{--
    Bagian form buat/edit beasiswa: pencairan, syarat melamar, dan alur seleksi (docs/penyalur.md §4.1, §4.3, §4.4).
    Butuh: $scholarship (null saat buat), $locked (aturan main dikunci karena sudah ada pelamar), $provinces.
--}}
@php
    $s = $scholarship ?? null;
    $locked = $locked ?? false;
    $selectedProvinces = old('allowed_provinces', $s?->allowed_provinces ?? []);
@endphp

<x-card title="Pencairan dana" description="Jadwal pencairan untuk tiap penerima dibuat otomatis dari nominal, periode, dan jumlah pencairan ini.">
    <div class="grid gap-4 sm:grid-cols-2">
        <x-field name="benefit_total_periods" type="number" min="1" max="120" label="Jumlah pencairan"
            :value="old('benefit_total_periods', $s?->benefit_total_periods ?? 1)" :disabled="$locked" required
            hint="Mis. 12 untuk dana bulanan selama setahun. Diabaikan kalau periodenya sekali cair." />
    </div>
</x-card>

<x-card title="Syarat melamar" description="Pelamar yang tidak memenuhi syarat ini tidak bisa melamar, jadi kamu tidak perlu memeriksa lamaran yang pasti gugur. Kosongkan kalau tidak perlu.">
    <fieldset @disabled($locked) class="grid gap-4 sm:grid-cols-2">
        <legend class="sr-only">Syarat melamar</legend>
        <x-field name="min_gpa" type="number" step="0.01" min="0" max="4" label="IPK minimal"
            :value="old('min_gpa', $s?->min_gpa)" hint="Skala 4,00. Hanya berlaku untuk jenjang kuliah." />
        <div class="grid grid-cols-2 gap-3">
            <x-field name="min_semester" type="number" min="1" max="14" label="Semester dari" :value="old('min_semester', $s?->min_semester)" />
            <x-field name="max_semester" type="number" min="1" max="14" label="sampai" :value="old('max_semester', $s?->max_semester)" />
        </div>
        <div class="grid grid-cols-2 gap-3">
            <x-field name="min_age" type="number" min="5" max="60" label="Usia dari" :value="old('min_age', $s?->min_age)" />
            <x-field name="max_age" type="number" min="5" max="60" label="sampai" :value="old('max_age', $s?->max_age)" />
        </div>

        <div class="sm:col-span-2" x-data="{ open: {{ count($selectedProvinces) ? 'true' : 'false' }} }">
            <p class="text-sm font-semibold text-ink">Domisili</p>
            <p class="mt-1 text-sm text-muted">
                {{ count($selectedProvinces) ? count($selectedProvinces).' provinsi dipilih.' : 'Semua provinsi.' }}
                <button type="button" class="font-semibold text-primary underline" x-on:click="open = !open"
                    x-text="open ? 'Tutup daftar' : 'Batasi provinsi'">Batasi provinsi</button>
            </p>
            <div x-show="open" x-cloak class="mt-3 grid max-h-72 gap-x-4 overflow-y-auto rounded-control border border-line p-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($provinces as $i => $province)
                    <x-checkbox name="allowed_provinces[]" id="province-{{ $i }}" value="{{ $province }}" :checked="in_array($province, $selectedProvinces, true)">{{ $province }}</x-checkbox>
                @endforeach
            </div>
            @error('allowed_provinces.*')
                <p class="mt-1.5 text-sm text-danger">{{ $message }}</p>
            @enderror
        </div>
    </fieldset>
</x-card>

<x-card title="Alur seleksi">
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <input type="hidden" name="has_extra_stage" value="0" @disabled($locked)>
            <x-checkbox name="has_extra_stage" value="1" :checked="old('has_extra_stage', $s?->has_extra_stage)" :disabled="$locked"
                hint="SPK menghasilkan shortlist, lalu kamu menjadwalkan wawancara/tes dan mengisi hasilnya sebelum menetapkan penerima.">
                Ada tahap lanjutan (wawancara/tes)
            </x-checkbox>
        </div>
        <x-select name="offer_response_days" label="Batas waktu penerima menjawab tawaran"
            :options="collect(\App\Models\Scholarships::OFFER_RESPONSE_DAY_OPTIONS)->mapWithKeys(fn ($d) => [$d => $d.' hari'])->all()"
            :selected="old('offer_response_days', $s?->offer_response_days ?? 7)"
            hint="Tidak dijawab sampai batas ini dianggap menolak, dan kursinya pindah ke cadangan." />
    </div>
</x-card>
