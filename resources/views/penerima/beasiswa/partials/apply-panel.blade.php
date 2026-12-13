{{-- Panel aksi melamar di detail beasiswa pelamar. Urutan cek sama dengan BeasiswaPenerimaController::applyGuard(). --}}
@if ($isPreview)
    <x-button class="w-full" disabled>Lamar beasiswa ini</x-button>
@elseif ($userApplication)
    <p class="mb-3 flex items-center gap-2 text-sm text-ink">Status lamaranmu: <x-status-chip type="application" :status="$userApplication->publicStatus()" /></p>
    <x-button variant="secondary" class="w-full" :href="route('penerima.lamaran.show', $userApplication->id)">Lihat lamaran</x-button>
@elseif (! $scholarship->isOpen())
    <p class="text-sm text-muted">Pendaftaran {{ $scholarship->start_date?->isFuture() ? 'dibuka ' . $scholarship->start_date->translatedFormat('d F Y') : 'sudah ditutup' }}.</p>
@elseif (! auth()->user()->hasVerifiedEmail())
    <x-alert tone="warning" title="Verifikasi email dulu">Kami sudah kirim link verifikasi ke {{ auth()->user()->email }}.</x-alert>
    <form method="POST" action="{{ route('verification.send') }}" class="mt-3">
        @csrf
        <x-button variant="secondary" class="w-full">Kirim ulang link verifikasi</x-button>
    </form>
@elseif ($missingProfile)
    <x-alert tone="warning" title="Lengkapi profilmu dulu">Yang belum diisi: {{ implode(', ', $missingProfile) }}.</x-alert>
    <x-button class="mt-3 w-full" :href="route('penerima.profile')">Lengkapi profil</x-button>
@elseif ($eligibilityFailures)
    <x-alert tone="warning" title="Kamu belum memenuhi syarat">
        <ul class="list-disc pl-4">
            @foreach ($eligibilityFailures as $failure)
                <li>{{ $failure }}</li>
            @endforeach
        </ul>
    </x-alert>
    <x-button variant="secondary" class="mt-3 w-full" :href="route('penerima.profile')">Cek profilmu</x-button>
@else
    <p class="mb-3 flex items-center gap-2 text-sm text-success"><x-icon name="check_circle" size="18" filled /> Kamu memenuhi syarat beasiswa ini.</p>
    <x-button class="w-full" :href="route('penerima.beasiswa.apply', $scholarship->id)">Lamar beasiswa ini</x-button>
@endif
