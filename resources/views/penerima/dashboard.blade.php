@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <x-page-header :title="'Halo, ' . Str::words(auth()->user()->name, 1, '') . '!'"
        :description="now()->translatedFormat('l, d F Y')">
        <x-slot:actions>
            <x-button :href="route('penerima.beasiswa')"><x-icon name="search" /> Cari beasiswa</x-button>
        </x-slot:actions>
    </x-page-header>

    {{-- Hal yang butuh tindakan, paling penting di atas --}}
    <div class="mb-6 flex flex-col gap-3">
        @unless (auth()->user()->hasVerifiedEmail())
            <x-alert tone="warning" title="Email kamu belum terverifikasi">
                Kamu baru bisa melamar setelah klik link verifikasi di email {{ auth()->user()->email }}.
                <form method="POST" action="{{ route('verification.send') }}" class="mt-2">
                    @csrf
                    <x-button variant="secondary">Kirim ulang link</x-button>
                </form>
            </x-alert>
        @endunless

        @foreach ($tawaran as $app)
            <x-alert tone="info" icon="celebration" title="Kamu ditawari beasiswa {{ $app->scholarship->name }}">
                Jawab tawarannya sebelum {{ $app->offer_expires_at?->translatedFormat('d F Y, H:i') ?? 'batas waktu' }} WIB, kalau lewat kursinya pindah ke cadangan.
                <div class="mt-2"><x-button :href="route('penerima.lamaran.show', $app->id)">Jawab tawaran</x-button></div>
            </x-alert>
        @endforeach

        @if ($docDitolak->isNotEmpty())
            <x-alert tone="danger" title="{{ $docDitolak->count() }} dokumen perlu kamu perbaiki">
                {{ $docDitolak->first()->scholarshipDocument?->name }} untuk {{ $docDitolak->first()->application->scholarship->name }}{{ $docDitolak->count() > 1 ? ' dan ' . ($docDitolak->count() - 1) . ' lainnya' : '' }}.
                Upload ulang sebelum tenggatnya lewat, supaya lamaranmu tidak gugur.
                <div class="mt-2"><x-button variant="secondary" :href="route('penerima.persyaratan.index')">Perbaiki dokumen</x-button></div>
            </x-alert>
        @endif
    </div>

    {{-- Ringkasan --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-card>
            <p class="text-sm text-muted">Lamaran aktif</p>
            <p class="mt-1 text-3xl font-bold tabular-nums text-ink">{{ $stats['aktif'] }}</p>
            <p class="mt-1 text-sm text-muted">{{ $stats['diproses'] }} lagi diseleksi</p>
        </x-card>
        <x-card>
            <p class="text-sm text-muted">Beasiswa diterima</p>
            <p class="mt-1 text-3xl font-bold tabular-nums text-ink">{{ $stats['diterima'] }}</p>
        </x-card>
        <x-card>
            <p class="text-sm text-muted">Profil lengkap</p>
            <p class="mt-1 text-3xl font-bold tabular-nums text-ink">{{ $profilPct }}%</p>
            <div class="mt-2 h-2 overflow-hidden rounded-full bg-line" role="progressbar" aria-valuenow="{{ $profilPct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Kelengkapan profil">
                <div class="h-full rounded-full bg-primary" style="width: {{ $profilPct }}%"></div>
            </div>
        </x-card>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        <div class="flex min-w-0 flex-col gap-6">
            <x-card title="Lamaran terbaru" padding="none">
                <x-slot:actions>
                    <x-button variant="ghost" :href="route('penerima.lamaran.index')">Lihat semua</x-button>
                </x-slot:actions>

                @forelse ($lamaranTerbaru as $app)
                    <a href="{{ route('penerima.lamaran.show', $app->id) }}"
                        class="flex items-center gap-4 border-t border-line px-5 py-4 transition-colors hover:bg-subtle">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold text-ink">{{ $app->scholarship->name }}</p>
                            <p class="mt-0.5 truncate text-sm text-muted">{{ $app->scholarship->organizationName() }} · diperbarui {{ $app->updated_at->diffForHumans() }}</p>
                        </div>
                        <x-status-chip type="application" :status="$app->status" />
                    </a>
                @empty
                    <x-empty-state icon="description" title="Kamu belum melamar beasiswa apa pun">
                        Cari beasiswa yang cocok dengan jenjangmu, lalu lamar dari halaman detailnya.
                        <x-slot:action><x-button :href="route('penerima.beasiswa')">Cari beasiswa</x-button></x-slot:action>
                    </x-empty-state>
                @endforelse
            </x-card>

            @if ($deadlineMendekat->isNotEmpty())
                <x-card title="Pendaftaran segera tutup" description="Lamaranmu yang masih bisa dilengkapi atau ditarik.">
                    <ul class="divide-y divide-line">
                        @foreach ($deadlineMendekat as $app)
                            @php $days = $app->scholarship->daysLeft(); @endphp
                            <li class="flex items-center justify-between gap-3 py-3">
                                <a href="{{ route('penerima.lamaran.show', $app->id) }}" class="min-w-0 hover:underline">
                                    <p class="truncate font-medium text-ink">{{ $app->scholarship->name }}</p>
                                    <p class="text-sm text-muted">Tutup {{ $app->scholarship->end_date->translatedFormat('d M Y') }}</p>
                                </a>
                                <x-chip :tone="$days <= 3 ? 'danger' : 'sun'" icon="event">{{ $days }} hari lagi</x-chip>
                            </li>
                        @endforeach
                    </ul>
                </x-card>
            @endif
        </div>

        <div class="flex flex-col gap-6">
            @if ($profilPct < 100)
                <x-card title="Lengkapi profilmu" description="Profil wajib lengkap sebelum kamu bisa melamar.">
                    <ul class="flex flex-col gap-2">
                        @foreach ($profilItems as $item)
                            <li class="flex items-center gap-2 text-sm {{ $item['done'] ? 'text-muted' : 'text-ink' }}">
                                <x-icon :name="$item['done'] ? 'check_circle' : 'radio_button_unchecked'" size="18"
                                    :class="$item['done'] ? 'text-success' : 'text-muted'" :filled="$item['done']" />
                                {{ $item['label'] }}
                            </li>
                        @endforeach
                    </ul>
                    <x-button class="mt-4 w-full" variant="secondary" :href="route('penerima.profile')">Lengkapi profil</x-button>
                </x-card>
            @endif

            <x-card title="Cocok untukmu" padding="none">
                @forelse ($rekomendasi as $bs)
                    <a href="{{ route('penerima.beasiswa.show', $bs->id) }}" class="block border-t border-line px-5 py-4 transition-colors hover:bg-subtle">
                        <p class="font-semibold text-ink">{{ $bs->name }}</p>
                        <p class="mt-0.5 flex items-center gap-1 text-sm text-muted">
                            {{ $bs->organizationName() }}
                            @if ($bs->isVerifiedProvider())
                                <x-icon name="verified" size="16" class="text-primary" filled />
                                <span class="sr-only">Penyalur terverifikasi</span>
                            @endif
                        </p>
                        <p class="mt-2 text-sm text-muted">
                            {{ $bs->benefitLabel() ?? 'Nominal tidak dicantumkan' }} · tutup {{ $bs->end_date->translatedFormat('d M') }}
                        </p>
                    </a>
                @empty
                    <p class="border-t border-line px-5 py-6 text-sm text-muted">Belum ada beasiswa baru yang cocok dengan jenjangmu. Cek lagi nanti, ya.</p>
                @endforelse
            </x-card>
        </div>
    </div>
@endsection
