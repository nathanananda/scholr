{{--
    Pilihan besar berbentuk kartu (radio). Dibungkus dalam <fieldset> oleh pemanggil.
    Contoh:
    <fieldset>
        <legend class="text-sm font-semibold text-ink">Kamu daftar sebagai</legend>
        <x-radio-card name="role" value="penerima" title="Aku cari beasiswa" :checked="$role === 'penerima'">
            Pelajar atau mahasiswa yang mau melamar.
        </x-radio-card>
    </fieldset>
--}}
@props(['name', 'value', 'title', 'checked' => false])

<label class="relative block">
    <input type="radio" name="{{ $name }}" value="{{ $value }}" class="peer sr-only" @checked($checked)
        @if ($errors->has($name)) aria-describedby="{{ $name }}-error" @endif {{ $attributes }}>
    <span
        class="flex h-full flex-col rounded-card border-2 border-line-strong bg-surface p-4 transition-colors duration-150 hover:border-ink peer-checked:border-primary peer-checked:bg-primary-soft peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-primary">
        <span class="pr-8 text-base font-semibold text-ink">{{ $title }}</span>
        @if ($slot->isNotEmpty())
            <span class="mt-1 text-sm leading-snug text-muted">{{ $slot }}</span>
        @endif
    </span>
    {{-- Tanda terpilih berbentuk centang, bukan cuma warna --}}
    <span aria-hidden="true"
        class="absolute right-3 top-3 flex size-6 items-center justify-center rounded-full border-2 border-line-strong bg-surface peer-checked:border-primary peer-checked:bg-primary peer-checked:*:opacity-100">
        <x-icon name="check" size="16" class="text-white opacity-0" />
    </span>
</label>
