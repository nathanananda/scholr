{{--
    Jalur Lamaran: motif identitas Scholr (design.md §1 dan §9).
    current  : indeks langkah aktif (0 sampai 3). Langkah sebelumnya dianggap selesai.
    compact  : selalu horizontal, tanpa deskripsi (untuk kartu kecil).
    ink      : dipasang di atas section gelap.
    animate  : (hanya compact) titik muncul dan garis tergambar satu per satu saat halaman dibuka.
--}}
@props(['current' => 0, 'compact' => false, 'ink' => false, 'animate' => false])

@php
    $animate = $animate && $compact;
@endphp

@php
    $steps = [
        ['label' => 'Terkirim', 'desc' => 'Lamaran dan dokumenmu masuk ke penyalur.'],
        ['label' => 'Dicek', 'desc' => 'Penyalur ngecek dokumenmu. Kalau ada yang kurang, kamu bisa upload ulang.'],
        ['label' => 'Diseleksi', 'desc' => 'Semua pelamar dinilai pakai kriteria dan bobot yang sama, dengan metode SAW dan SMART.'],
        ['label' => 'Diumumkan', 'desc' => 'Penyalur menetapkan penerima. Hasilnya langsung muncul di akunmu.'],
    ];
@endphp

<ol {{ $attributes->class([
    'grid',
    'stepper-animate' => $animate,
    'grid-cols-4' => $compact,
    'gap-0 lg:grid-cols-4' => !$compact,
]) }}>
    @foreach ($steps as $i => $step)
        @php
            $state = $i < $current ? 'done' : ($i === $current ? 'active' : 'next');
            $isLast = $loop->last;
        @endphp

        <li @if ($state === 'active') aria-current="step" @endif @if ($animate) style="--step: {{ $i }}" @endif
            @class([
                'relative flex',
                'flex-col items-center text-center' => $compact,
                'gap-4 pb-8 last:pb-0 lg:flex-col lg:gap-3 lg:pb-0 lg:pr-6' => !$compact,
            ])>

            {{-- Garis penghubung ke langkah berikutnya --}}
            @unless ($isLast)
                <span aria-hidden="true"
                    @class([
                        'absolute',
                        'stepper-line' => $animate && $state === 'done',
                        'left-[calc(50%+14px)] right-[calc(-50%+14px)] top-3 h-0.5' => $compact,
                        'bottom-1 left-[11px] top-8 w-0.5 lg:bottom-auto lg:left-8 lg:right-2 lg:top-3 lg:h-0.5 lg:w-auto' => !$compact,
                        'bg-brand' => $state === 'done',
                        'bg-line' => $state !== 'done' && !$ink,
                        'bg-ink-line' => $state !== 'done' && $ink,
                    ])></span>
            @endunless

            {{-- Titik langkah --}}
            <span aria-hidden="true"
                @class([
                    'relative flex size-6 shrink-0 items-center justify-center rounded-full',
                    'stepper-dot' => $animate,
                    'bg-brand text-ink' => $state === 'done',
                    'bg-primary ring-4 ring-primary-soft' => $state === 'active' && !$ink,
                    'bg-sun ring-4 ring-ink-soft' => $state === 'active' && $ink,
                    'border-2 border-line-strong bg-surface' => $state === 'next' && !$ink,
                    'border-2 border-ink-line bg-ink' => $state === 'next' && $ink,
                ])>
                @if ($state === 'done')
                    <x-icon name="check" size="16" />
                @elseif ($state === 'active')
                    <span @class(['size-2 rounded-full', 'bg-white' => !$ink, 'bg-ink' => $ink])></span>
                @endif
            </span>

            <div @class(['mt-2' => $compact, 'lg:pr-2' => !$compact])>
                <p @class([
                    'text-xs' => $compact,
                    'text-base' => !$compact,
                    'font-bold' => $state === 'active',
                    'font-semibold' => $state !== 'active',
                    'text-ink' => !$ink,
                    'text-white' => $ink,
                ])>
                    {{ $step['label'] }}
                    <span class="sr-only">
                        ({{ ['done' => 'selesai', 'active' => 'tahap sekarang', 'next' => 'belum'][$state] }})
                    </span>
                </p>

                @unless ($compact)
                    <p @class(['mt-1 text-sm leading-relaxed', 'text-muted' => !$ink, 'text-ink-muted' => $ink])>
                        {{ $step['desc'] }}
                    </p>
                @endunless
            </div>
        </li>
    @endforeach
</ol>
