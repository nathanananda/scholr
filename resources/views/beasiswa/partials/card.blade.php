{{--
    Kartu beasiswa di daftar (publik & penerima).
    Variabel: $scholarship, $href, $eligible (true/false/null = tidak dicek), $applied (bool)
--}}
@php $days = $scholarship->daysLeft(); @endphp
<a href="{{ $href }}"
    class="flex h-full flex-col rounded-card border border-line bg-surface p-5 transition-colors hover:border-primary focus-visible:border-primary">
    <div class="flex flex-wrap items-center gap-2">
        <x-chip tone="neutral">{{ $scholarship->category }}</x-chip>
        <x-chip tone="neutral">{{ $scholarship->educationLabel() }}</x-chip>
        @if ($applied ?? false)
            <x-chip tone="primary" icon="check">Sudah dilamar</x-chip>
        @elseif (($eligible ?? null) === true)
            <x-chip tone="success" icon="check_circle">Kamu memenuhi syarat</x-chip>
        @elseif (($eligible ?? null) === false)
            <x-chip tone="warning" icon="info">Belum memenuhi syarat</x-chip>
        @endif
    </div>

    <h2 class="mt-3 text-lg font-semibold leading-snug text-ink">{{ $scholarship->name }}</h2>
    <p class="mt-1 flex items-center gap-1 text-sm text-muted">
        <span class="truncate">{{ $scholarship->organizationName() }}</span>
        @if ($scholarship->isVerifiedProvider())
            <x-icon name="verified" size="16" class="text-primary" filled />
            <span class="sr-only">Penyalur terverifikasi</span>
        @endif
    </p>

    <dl class="mt-auto grid grid-cols-2 gap-3 pt-5 text-sm">
        <div>
            <dt class="text-muted">Dana</dt>
            <dd class="font-medium text-ink">{{ $scholarship->benefitLabel() ?? 'Tidak dicantumkan' }}</dd>
        </div>
        <div>
            <dt class="text-muted">Pendaftaran</dt>
            <dd class="font-medium text-ink">
                @if ($scholarship->start_date?->isFuture())
                    Buka {{ $scholarship->start_date->translatedFormat('d M') }}
                @elseif ($days === null)
                    Sudah tutup
                @elseif ($days <= 7)
                    <span class="text-danger">Tutup {{ $days }} hari lagi</span>
                @else
                    Tutup {{ $scholarship->end_date->translatedFormat('d M Y') }}
                @endif
            </dd>
        </div>
    </dl>
</a>
