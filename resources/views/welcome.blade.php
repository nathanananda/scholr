@extends('layouts.guest')

@section('title', 'Scholr · Cari dan lamar beasiswa, pantau hasilnya')

@php
    $today = now()->startOfDay();

    // DUMMY: semua data contoh ada di App\Support\LandingContent (design.md §11).
    $scholarships = collect(\App\Support\LandingContent::scholarships())->map(function ($item) use ($today) {
        $deadline = \Illuminate\Support\Carbon::parse($item['deadline'])->startOfDay();
        $daysLeft = (int) $today->diffInDays($deadline, false);

        return $item + [
            'deadline_label' => $deadline->locale('id')->translatedFormat('j M Y'),
            'days_left' => $daysLeft,
        ];
    });
    $testimonials = \App\Support\LandingContent::testimonials();
    $stats = \App\Support\LandingContent::stats();
    $reasons = \App\Support\LandingContent::reasons();

    $dashboardRoute = match (auth()->user()?->role) {
        'penyalur' => 'penyalur.dashboard',
        'penerima' => 'penerima.dashboard',
        'admin' => 'admin.dashboard',
        default => null,
    };

    $navLinks = [
        ['href' => '#kenapa', 'label' => 'Kenapa Scholr'],
        ['href' => '#beasiswa', 'label' => 'Beasiswa'],
        ['href' => '#seleksi', 'label' => 'Cara seleksi'],
        ['href' => '#penyalur', 'label' => 'Untuk penyalur'],
    ];

    // Contoh perhitungan yang benar-benar dihitung dengan rumus di PelamarBeasiswaPenyalurController::runSpk.
    // Bobot: IPK 40% (Benefit), penghasilan orang tua 35% (Cost), prestasi 25% (Benefit).
    $example = [
        ['name' => 'Pelamar B', 'ipk' => '3,50', 'income' => 'Rp 1,5 jt', 'achievement' => 3, 'saw' => '0,8590', 'smart' => '0,3500', 'rank_saw' => 1, 'rank_smart' => 3],
        ['name' => 'Pelamar A', 'ipk' => '3,80', 'income' => 'Rp 3 jt', 'achievement' => 4, 'saw' => '0,7647', 'smart' => '0,6250', 'rank_saw' => 2, 'rank_smart' => 2],
        ['name' => 'Pelamar C', 'ipk' => '3,90', 'income' => 'Rp 5 jt', 'achievement' => 5, 'saw' => '0,7550', 'smart' => '0,6500', 'rank_saw' => 3, 'rank_smart' => 1],
    ];
@endphp

@section('body')
    {{-- ============ NAVBAR ============ --}}
    <header x-data="{ open: false }" x-on:keydown.escape.window="open = false"
        class="sticky top-0 z-40 border-b border-line bg-canvas">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-5 sm:px-8">
            <x-wordmark />

            <nav aria-label="Navigasi utama" class="hidden items-center gap-1 md:flex">
                @foreach ($navLinks as $link)
                    <a href="{{ $link['href'] }}"
                        class="inline-flex min-h-11 items-center rounded-control px-3 text-sm font-medium text-muted transition-colors duration-150 hover:bg-subtle hover:text-ink">
                        {{ $link['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2">
                @if ($dashboardRoute)
                    <x-button :href="route($dashboardRoute)">Buka dashboard</x-button>
                @else
                    <x-button variant="ghost" :href="route('login')" class="hidden sm:inline-flex">Masuk</x-button>
                    <x-button :href="route('register')">Daftar</x-button>
                @endif

                <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open.toString()"
                    aria-expanded="false" aria-controls="menu-mobile"
                    x-bind:aria-label="open ? 'Tutup menu' : 'Buka menu'" aria-label="Buka menu"
                    class="flex size-11 items-center justify-center rounded-control text-ink transition-colors duration-150 hover:bg-subtle md:hidden">
                    <x-icon name="menu" size="24" x-text="open ? 'close' : 'menu'" />
                </button>
            </div>
        </div>

        {{-- Menu mobile --}}
        <nav id="menu-mobile" aria-label="Navigasi utama" x-show="open" x-cloak x-transition.opacity.duration.150ms
            class="border-t border-line bg-canvas px-5 pb-5 pt-2 md:hidden">
            <ul class="space-y-1">
                @foreach ($navLinks as $link)
                    <li>
                        <a href="{{ $link['href'] }}" x-on:click="open = false"
                            class="flex min-h-12 items-center rounded-control px-3 text-base font-medium text-ink hover:bg-subtle">
                            {{ $link['label'] }}
                        </a>
                    </li>
                @endforeach
                @unless ($dashboardRoute)
                    <li>
                        <a href="{{ route('login') }}"
                            class="flex min-h-12 items-center rounded-control px-3 text-base font-semibold text-primary hover:bg-primary-soft">
                            Masuk
                        </a>
                    </li>
                @endunless
            </ul>
        </nav>
    </header>

    <main id="konten">
        {{-- ============ HERO ============ --}}
        <section class="mx-auto grid max-w-6xl items-center gap-12 px-5 pb-16 pt-12 sm:px-8 lg:grid-cols-[1.1fr_1fr] lg:gap-16 lg:pb-24 lg:pt-20">
            <div>
                {{-- Motion: kata muncul berurutan sekali saat dibuka, menarik mata ke pesan utama. --}}
                <h1 class="text-4xl font-extrabold leading-[1.15] tracking-tight text-ink sm:text-5xl sm:leading-[1.1]">
                    @foreach (explode(' ', 'Cari beasiswa, lamar, dan pantau hasilnya di satu tempat.') as $i => $word)
                        <span class="hero-word" style="--i: {{ $i }}">{{ $word }}</span>
                    @endforeach
                </h1>
                <p style="--delay: 650ms" class="hero-late mt-5 max-w-xl text-base leading-relaxed text-muted sm:text-lg">
                    Isi data dan upload dokumen sekali jalan. Setelah itu kamu bisa lihat lamaranmu lagi di tahap
                    mana, dari dikirim sampai diumumkan, tanpa perlu nanya ke panitia.
                </p>

                <div style="--delay: 800ms" class="hero-late mt-8 flex flex-col gap-3 sm:flex-row">
                    <x-button size="lg" :href="route('register')">Daftar & cari beasiswa</x-button>
                    <x-button size="lg" variant="secondary" :href="route('register', ['role' => 'penyalur'])">
                        Aku penyalur beasiswa
                    </x-button>
                </div>

                @unless ($dashboardRoute)
                    <p style="--delay: 900ms" class="hero-late mt-5 text-sm text-muted">
                        Udah punya akun?
                        <x-text-link :href="route('login')">Masuk di sini</x-text-link>
                    </p>
                @endunless
            </div>

            {{-- Pratinjau produk: contoh kartu lamaran, dibangun dari komponen asli. --}}
            {{-- Motion: kartu masuk, lalu jalur lamaran terisi sampai "Diseleksi" dan pesan status muncul,
                 memperlihatkan inti produk (status yang bergerak) tanpa perlu dijelaskan. --}}
            <figure style="--delay: 300ms" class="hero-late mx-auto w-full max-w-md lg:max-w-none">
                <div class="rounded-card border border-line bg-surface p-5 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm text-muted">Yayasan Cahaya Nusantara</p>
                            <p class="mt-1 text-lg font-bold text-ink">Beasiswa Cahaya Prestasi</p>
                        </div>
                        <x-chip tone="sun" icon="event">Tutup 5 hari lagi</x-chip>
                    </div>

                    <dl class="mt-5 grid grid-cols-2 gap-4 rounded-control bg-subtle p-4 text-sm">
                        <div>
                            <dt class="text-muted">Manfaat</dt>
                            <dd class="mt-0.5 font-semibold text-ink">Rp 6 jt / semester</dd>
                        </div>
                        <div>
                            <dt class="text-muted">Jenjang</dt>
                            <dd class="mt-0.5 font-semibold text-ink">S1</dd>
                        </div>
                    </dl>

                    <div class="mt-6 border-t border-line pt-5">
                        <p class="text-sm font-semibold text-ink">Status lamaranmu</p>
                        <x-stepper :current="2" compact animate class="mt-4" />
                        <p style="--delay: 2300ms" class="hero-late mt-5 flex items-start gap-2 rounded-control bg-primary-soft p-3 text-sm text-ink">
                            <x-icon name="check_circle" class="text-primary" />
                            Semua dokumenmu udah valid. Tinggal tunggu hasil seleksi ya.
                        </p>
                    </div>
                </div>
                <figcaption class="mt-3 text-center text-xs text-muted">Contoh tampilan halaman lamaran di Scholr</figcaption>
            </figure>
        </section>

        {{-- ============ BEDANYA KALAU LEWAT SCHOLR (DUMMY dari LandingContent::reasons) ============ --}}
        {{-- Motion: cara lama tercoret setelah barisnya muncul, lalu cara di Scholr terbaca sebagai gantinya. --}}
        <section id="kenapa" aria-labelledby="kenapa-judul" class="scroll-mt-16 border-t border-line">
            <div class="mx-auto max-w-6xl px-5 py-14 sm:px-8 lg:py-24">
                <div data-reveal class="max-w-2xl">
                    <h2 id="kenapa-judul" class="text-2xl font-bold text-ink sm:text-3xl">Bedanya kalau lewat Scholr</h2>
                    <p class="mt-3 text-base leading-relaxed text-muted sm:text-lg">
                        Ngurus beasiswa udah cukup bikin deg-degan. Bagian yang ribetnya kami rapikan, buat pelamar
                        maupun lembaga yang membuka beasiswa.
                    </p>
                </div>

                <div class="mt-10 grid gap-12 lg:grid-cols-2 lg:gap-16">
                    @foreach ($reasons as $group)
                        <div>
                            <h3 data-reveal class="flex items-center gap-3 text-lg font-bold text-ink">
                                <span class="flex size-10 items-center justify-center rounded-control bg-primary-soft text-primary">
                                    <x-icon :name="$group['icon']" size="22" />
                                </span>
                                {{ $group['audience'] }}
                            </h3>
                            <ul class="mt-5 divide-y divide-line border-y border-line">
                                @foreach ($group['rows'] as $row)
                                    <li data-reveal style="--reveal-delay: {{ $loop->index * 100 }}ms" class="py-5">
                                        <p class="text-sm text-muted">
                                            <span class="sr-only">Biasanya:</span>
                                            <span class="strike">{{ $row['before'] }}</span>
                                        </p>
                                        <p class="mt-2 flex gap-2.5 text-base font-semibold leading-snug text-ink">
                                            <x-icon name="check_circle" size="22" filled class="text-primary" />
                                            <span><span class="sr-only">Di Scholr:</span> {{ $row['after'] }}</span>
                                        </p>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- ============ BEASISWA YANG LAGI BUKA ============ --}}
        <section id="beasiswa" aria-labelledby="beasiswa-judul" class="scroll-mt-16 border-t border-line bg-surface">
            <div class="mx-auto max-w-6xl px-5 py-14 sm:px-8 lg:py-20">
                <div data-reveal class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 id="beasiswa-judul" class="text-2xl font-bold text-ink sm:text-3xl">Beasiswa yang lagi buka</h2>
                        <p class="mt-2 text-base text-muted">Masuk dulu buat lihat syarat lengkap dan langsung melamar.</p>
                    </div>
                    <x-button variant="ghost" :href="route('login')" class="self-start sm:self-auto">
                        Lihat semua beasiswa
                    </x-button>
                </div>

                @if ($scholarships->isEmpty())
                    <x-empty-state icon="school" title="Belum ada beasiswa yang buka"
                        class="mt-8 rounded-card border border-dashed border-line-strong">
                        Daftar sekarang biar kamu dapat notifikasi pas ada yang baru.
                    </x-empty-state>
                @else
                    <ul class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($scholarships as $item)
                            @php
                                $closed = $item['days_left'] < 0;
                                $urgent = !$closed && $item['days_left'] <= 7;
                            @endphp
                            <li data-reveal style="--reveal-delay: {{ $loop->index * 100 }}ms"
                                class="flex flex-col rounded-card border border-line bg-canvas p-5">
                                <p class="text-sm text-muted">{{ $item['penyalur'] }}</p>
                                <h3 class="mt-1 text-lg font-bold leading-snug text-ink">{{ $item['name'] }}</h3>

                                <dl class="mt-4 space-y-2 text-sm">
                                    <div class="flex justify-between gap-4">
                                        <dt class="text-muted">Manfaat</dt>
                                        <dd class="text-right font-semibold text-ink">{{ $item['benefit'] }}</dd>
                                    </div>
                                    <div class="flex justify-between gap-4">
                                        <dt class="text-muted">Jenjang</dt>
                                        <dd class="text-right font-semibold text-ink">{{ $item['level'] }}</dd>
                                    </div>
                                    <div class="flex justify-between gap-4">
                                        <dt class="text-muted">Kuota</dt>
                                        <dd class="text-right font-semibold text-ink tabular-nums">{{ $item['quota'] }} orang</dd>
                                    </div>
                                </dl>

                                <div class="mt-auto pt-5">
                                    <x-chip :tone="$urgent ? 'sun' : 'neutral'" icon="event">
                                        @if ($closed)
                                            Sudah tutup
                                        @elseif ($item['days_left'] === 0)
                                            Tutup hari ini
                                        @elseif ($urgent)
                                            Tutup {{ $item['days_left'] }} hari lagi
                                        @else
                                            Tutup {{ $item['deadline_label'] }}
                                        @endif
                                    </x-chip>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        {{-- ============ CARA SELEKSI ============ --}}
        <section id="seleksi" aria-labelledby="seleksi-judul" class="scroll-mt-16">
            <div class="mx-auto max-w-6xl px-5 py-14 sm:px-8 lg:py-24">
                <div data-reveal class="max-w-2xl">
                    <h2 id="seleksi-judul" class="text-2xl font-bold text-ink sm:text-3xl">Gimana seleksinya?</h2>
                    <p class="mt-3 text-base leading-relaxed text-muted sm:text-lg">
                        Setiap lamaran lewat jalur yang sama. Kamu selalu tahu sekarang lagi di tahap mana.
                    </p>
                </div>

                <x-stepper :current="1" data-reveal style="--reveal-delay: 100ms" class="mt-10" />

                <div class="mt-16 grid items-start gap-10 lg:grid-cols-[1fr_1.4fr] lg:gap-14">
                    <div data-reveal>
                        <h3 class="text-xl font-bold text-ink">Nilainya dihitung, bukan ditebak</h3>
                        <p class="mt-3 text-base leading-relaxed text-muted">
                            Penyalur menentukan kriteria dan bobotnya sebelum seleksi, misalnya IPK atau penghasilan orang
                            tua. Semua pelamar lalu dinilai dengan rumus yang sama.
                        </p>
                        <p class="mt-3 text-base leading-relaxed text-muted">
                            Scholr menghitung dua metode sekaligus, <strong class="font-semibold text-ink">SAW</strong> dan
                            <strong class="font-semibold text-ink">SMART</strong>. Hasilnya bisa beda, jadi penyalur bisa
                            membandingkan keduanya sebelum menetapkan penerima.
                        </p>
                    </div>

                    {{-- Interaksi: ganti urutan SAW/SMART, baris bergeser ke ranking barunya. --}}
                    <figure x-data="rankingDemo" data-reveal style="--reveal-delay: 150ms"
                        class="min-w-0 rounded-card border border-line bg-surface">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
                                <span class="font-semibold text-ink">Bobot</span>
                                <span class="text-muted">IPK 40%</span>
                                <span class="text-muted">Penghasilan ortu 35%</span>
                                <span class="text-muted">Prestasi 25%</span>
                            </div>
                            <div role="group" aria-label="Urutkan berdasarkan metode"
                                class="inline-flex rounded-control border border-line-strong p-0.5">
                                @foreach (['saw' => 'SAW', 'smart' => 'SMART'] as $key => $text)
                                    <button type="button" x-on:click="sort('{{ $key }}')"
                                        x-bind:aria-pressed="(by === '{{ $key }}').toString()"
                                        aria-pressed="{{ $key === 'saw' ? 'true' : 'false' }}"
                                        x-bind:class="by === '{{ $key }}' ? 'bg-primary text-white' : 'text-muted hover:text-ink'"
                                        class="min-h-11 rounded-[8px] px-4 text-sm font-semibold transition-colors duration-150">{{ $text }}</button>
                                @endforeach
                            </div>
                        </div>
                        <x-table caption="Contoh perhitungan skor SAW dan SMART" min-width="560px" :bordered="false">
                            <x-slot:head>
                                <tr>
                                    <th scope="col" class="w-14 text-center">#</th>
                                    <th scope="col">Pelamar</th>
                                    <th scope="col" class="text-right">IPK</th>
                                    <th scope="col" class="text-right">Penghasilan ortu</th>
                                    <th scope="col" class="text-right">Prestasi</th>
                                    <th scope="col" class="text-right">Skor SAW</th>
                                    <th scope="col" class="text-right">Skor SMART</th>
                                </tr>
                            </x-slot:head>
                            @foreach ($example as $row)
                                <tr data-saw="{{ $row['rank_saw'] }}" data-smart="{{ $row['rank_smart'] }}" class="bg-surface">
                                    <td class="text-center">
                                        <span x-text="by === 'saw' ? {{ $row['rank_saw'] }} : {{ $row['rank_smart'] }}"
                                            x-bind:class="(by === 'saw' ? {{ $row['rank_saw'] }} : {{ $row['rank_smart'] }}) === 1 ? 'bg-primary text-white' : 'bg-subtle text-ink'"
                                            class="inline-flex size-7 items-center justify-center rounded-full text-xs font-bold tabular-nums">{{ $row['rank_saw'] }}</span>
                                    </td>
                                    <th scope="row">{{ $row['name'] }}</th>
                                    <td class="text-right tabular-nums">{{ $row['ipk'] }}</td>
                                    <td class="text-right tabular-nums">{{ $row['income'] }}</td>
                                    <td class="text-right tabular-nums">{{ $row['achievement'] }}/5</td>
                                    <td x-bind:class="by === 'saw' ? 'font-bold text-ink' : 'text-muted'"
                                        class="text-right tabular-nums">{{ $row['saw'] }}</td>
                                    <td x-bind:class="by === 'smart' ? 'font-bold text-ink' : 'text-muted'"
                                        class="text-right tabular-nums">{{ $row['smart'] }}</td>
                                </tr>
                            @endforeach
                        </x-table>
                        <figcaption class="border-t border-line px-5 py-4 text-sm text-muted">
                            Contoh perhitungan. Coba ganti ke SMART: Pelamar B yang juara di SAW turun ke posisi 3.
                            Makanya penyalur bisa membandingkan keduanya sebelum memutuskan.
                        </figcaption>
                    </figure>
                </div>
            </div>
        </section>

        {{-- ============ UNTUK PENYALUR ============ --}}
        <section id="penyalur" aria-labelledby="penyalur-judul" data-surface="ink" class="scroll-mt-16 bg-ink text-white">
            <div class="mx-auto grid max-w-6xl gap-12 px-5 py-14 sm:px-8 lg:grid-cols-[1fr_1.3fr] lg:gap-16 lg:py-24">
                <div data-reveal>
                    <h2 id="penyalur-judul" class="text-2xl font-bold sm:text-3xl">
                        Punya program beasiswa? Salurkan lewat Scholr.
                    </h2>
                    <p class="mt-4 text-base leading-relaxed text-ink-muted sm:text-lg">
                        Dari buka pendaftaran sampai menetapkan penerima, semuanya di satu dashboard.
                    </p>
                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <x-button size="lg" variant="sun" :href="route('register', ['role' => 'penyalur'])">
                            Daftar sebagai penyalur
                        </x-button>
                    </div>
                    <p class="mt-4 text-sm text-ink-muted">
                        Akun penyalur diverifikasi admin dulu sebelum bisa membuka beasiswa.
                    </p>
                </div>

                <ul class="grid gap-x-8 gap-y-8 sm:grid-cols-2">
                    @foreach ([
                        ['icon' => 'description', 'title' => 'Buka beasiswa', 'desc' => 'Atur kuota, periode, jenjang, dan dokumen yang wajib diupload pelamar.'],
                        ['icon' => 'tune', 'title' => 'Tentukan kriteria', 'desc' => 'Kasih bobot ke tiap kriteria, misalnya IPK 40%. Totalnya harus pas 100%.'],
                        ['icon' => 'fact_check', 'title' => 'Cek dokumen pelamar', 'desc' => 'Tandai valid, atau minta pelamar memperbaiki dengan catatan yang jelas.'],
                        ['icon' => 'leaderboard', 'title' => 'Tetapkan penerima', 'desc' => 'Ranking SAW dan SMART keluar sekaligus. Pilih penerima sesuai kuota.'],
                    ] as $feature)
                        <li data-reveal style="--reveal-delay: {{ $loop->index * 100 }}ms" class="border-t border-ink-line pt-5">
                            <x-icon :name="$feature['icon']" size="28" class="text-brand" />
                            <h3 class="mt-3 text-lg font-semibold">{{ $feature['title'] }}</h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-ink-muted">{{ $feature['desc'] }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- ============ SCHOLR SEJAUH INI (DUMMY dari LandingContent::stats) ============ --}}
        {{-- Motion: angka dihitung naik sekali saat terlihat, memberi kesan "sudah banyak yang pakai". --}}
        <section id="dampak" aria-labelledby="dampak-judul" class="scroll-mt-16">
            <div class="mx-auto max-w-6xl px-5 pt-14 sm:px-8 lg:pt-24">
                <div class="grid gap-8 lg:grid-cols-[1fr_1.3fr] lg:items-end lg:gap-16">
                    <div data-reveal>
                        <h2 id="dampak-judul" class="text-2xl font-bold text-ink sm:text-3xl">Scholr sejauh ini</h2>
                        <p class="mt-3 text-base leading-relaxed text-muted sm:text-lg">
                            Dari pelajar yang lagi nyari beasiswa sampai lembaga yang membukanya.
                        </p>
                    </div>
                    <div data-reveal style="--reveal-delay: 100ms">
                        <p class="text-5xl font-extrabold tracking-tight text-primary sm:text-6xl">
                            <x-count-up :value="$stats['featured']['value']" :decimals="$stats['featured']['decimals']"
                                :prefix="$stats['featured']['prefix']" :suffix="$stats['featured']['suffix']" />
                        </p>
                        <p class="mt-2 max-w-md text-lg font-semibold text-ink">{{ $stats['featured']['label'] }}</p>
                    </div>
                </div>

                <dl class="mt-10 grid gap-6 border-t border-line pt-8 sm:grid-cols-3">
                    @foreach ($stats['items'] as $stat)
                        <div data-reveal style="--reveal-delay: {{ $loop->index * 100 }}ms" class="flex flex-col-reverse gap-1">
                            <dt class="flex items-center gap-2 text-sm text-muted">
                                <x-icon :name="$stat['icon']" size="18" class="text-faint" />
                                {{ $stat['label'] }}
                            </dt>
                            <dd class="text-3xl font-bold text-ink">
                                <x-count-up :value="$stat['value']" :decimals="$stat['decimals']"
                                    :prefix="$stat['prefix']" :suffix="$stat['suffix']" />
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </section>

        {{-- ============ KATA MEREKA (DUMMY dari LandingContent::testimonials) ============ --}}
        @if (count($testimonials))
            <section id="testimoni" aria-labelledby="testimoni-judul" class="scroll-mt-16">
                <div class="mx-auto max-w-6xl px-5 py-14 sm:px-8 lg:py-24">
                    <h2 id="testimoni-judul" data-reveal class="text-2xl font-bold text-ink sm:text-3xl">
                        Kata mereka yang udah pakai
                    </h2>

                    <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($testimonials as $t)
                            <figure data-reveal style="--reveal-delay: {{ ($loop->index % 3) * 120 }}ms" @class([
                                'flex flex-col justify-between rounded-card border border-line p-6',
                                'bg-surface md:col-span-2 sm:p-8' => $loop->first,
                                'bg-sun-soft' => $loop->index === 1,
                                'bg-surface' => $loop->index > 1,
                            ])>
                                <div>
                                    <x-chip :tone="$t['type'] === 'penyalur' ? 'primary' : 'neutral'"
                                        :icon="$t['type'] === 'penyalur' ? 'apartment' : 'school'">
                                        {{ $t['type'] === 'penyalur' ? 'Penyalur' : 'Pelamar' }}
                                    </x-chip>
                                    <blockquote @class([
                                        'mt-4 leading-relaxed text-ink',
                                        'text-lg sm:text-xl' => $loop->first,
                                        'text-base' => !$loop->first,
                                    ])>
                                        <p>“{{ $t['quote'] }}”</p>
                                    </blockquote>
                                </div>
                                <figcaption class="mt-6 flex items-center gap-3">
                                    <x-avatar :name="$t['name']" />
                                    <span>
                                        <span class="block text-sm font-semibold text-ink">{{ $t['name'] }}</span>
                                        <span class="block text-sm text-muted">{{ $t['role'] }}</span>
                                    </span>
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- ============ AJAKAN PENUTUP ============ --}}
        <section aria-labelledby="ajakan-judul" class="border-t border-line bg-surface">
            <div data-reveal class="mx-auto flex max-w-6xl flex-col gap-6 px-5 py-14 sm:px-8 md:flex-row md:items-center md:justify-between lg:py-16">
                <div>
                    <h2 id="ajakan-judul" class="text-2xl font-bold text-ink sm:text-3xl">Beasiswa berikutnya bisa jadi punyamu</h2>
                    <p class="mt-2 text-base text-muted">Daftar gratis, lengkapi profil sekali, lalu lamar beasiswa yang cocok.</p>
                </div>
                @if ($dashboardRoute)
                    <x-button size="lg" :href="route($dashboardRoute)" class="shrink-0">Buka dashboard</x-button>
                @else
                    <x-button size="lg" :href="route('register')" class="shrink-0">Daftar & cari beasiswa</x-button>
                @endif
            </div>
        </section>
    </main>

    {{-- ============ FOOTER ============ --}}
    <footer class="border-t border-line bg-surface">
        <div class="mx-auto flex max-w-6xl flex-col gap-8 px-5 py-10 sm:px-8 md:flex-row md:items-start md:justify-between">
            <div>
                <x-wordmark />
                <p class="mt-1 max-w-xs text-sm text-muted">Tempat cari, lamar, dan pantau beasiswa.</p>
            </div>

            <nav aria-label="Navigasi footer">
                <ul class="flex flex-wrap gap-x-2 gap-y-1">
                    @foreach ($navLinks as $link)
                        <li>
                            <a href="{{ $link['href'] }}"
                                class="inline-flex min-h-11 items-center rounded-control px-2 text-sm text-muted hover:text-ink hover:underline underline-offset-4">
                                {{ $link['label'] }}
                            </a>
                        </li>
                    @endforeach
                    <li>
                        <a href="{{ route('aturan-beasiswa') }}"
                            class="inline-flex min-h-11 items-center rounded-control px-2 text-sm text-muted hover:text-ink hover:underline underline-offset-4">Aturan beasiswa</a>
                    </li>
                    <li>
                        <a href="{{ route('legal.privasi') }}"
                            class="inline-flex min-h-11 items-center rounded-control px-2 text-sm text-muted hover:text-ink hover:underline underline-offset-4">Kebijakan privasi</a>
                    </li>
                    <li>
                        <a href="{{ route('legal.syarat') }}"
                            class="inline-flex min-h-11 items-center rounded-control px-2 text-sm text-muted hover:text-ink hover:underline underline-offset-4">Syarat &amp; ketentuan</a>
                    </li>
                    @unless ($dashboardRoute)
                        <li>
                            <a href="{{ route('login') }}"
                                class="inline-flex min-h-11 items-center rounded-control px-2 text-sm text-muted hover:text-ink hover:underline underline-offset-4">Masuk</a>
                        </li>
                        <li>
                            <a href="{{ route('register') }}"
                                class="inline-flex min-h-11 items-center rounded-control px-2 text-sm text-muted hover:text-ink hover:underline underline-offset-4">Daftar</a>
                        </li>
                    @endunless
                </ul>
            </nav>
        </div>
        <div class="border-t border-line">
            <p class="mx-auto max-w-6xl px-5 py-5 text-xs text-muted sm:px-8">© {{ date('Y') }} Scholr</p>
        </div>
    </footer>
@endsection
