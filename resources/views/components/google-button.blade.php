{{--
    Tombol masuk/daftar dengan Google + pemisah "atau pakai email" (design.md §8 Auth).
    BELUM BERFUNGSI: saat diklik hanya menampilkan pesan bahwa fitur ini belum tersedia.
    Saat login Google dibuat, ganti <button> di bawah dengan <x-button variant="secondary" :href="route('auth.google')">.
    Logo Google memakai file asli di public/images/google-g.svg (warna merek tidak boleh diubah).
    Contoh: <x-google-button>Masuk dengan Google</x-google-button>
--}}
<div x-data="{ soon: false }" {{ $attributes }}>
    <x-button type="button" variant="secondary" size="lg" class="w-full" x-on:click="soon = true"
        aria-describedby="google-soon">
        <img src="{{ asset('images/google-g.svg') }}" alt="" width="20" height="20" class="size-5">
        {{ $slot }}
    </x-button>

    {{-- Live region selalu ada di DOM supaya pembaca layar mengumumkan isinya saat muncul. --}}
    <div id="google-soon" aria-live="polite">
        <p class="mt-2 flex items-start gap-1.5 text-sm text-info" x-show="soon" x-cloak>
            <x-icon name="info" size="18" class="mt-px" />
            <span>Login pakai Google belum bisa dipakai. Pakai email dulu ya.</span>
        </p>
    </div>

    <div class="mt-6 flex items-center gap-3" aria-hidden="true">
        <span class="h-px flex-1 bg-line"></span>
        <span class="text-sm text-muted">atau pakai email</span>
        <span class="h-px flex-1 bg-line"></span>
    </div>
</div>
