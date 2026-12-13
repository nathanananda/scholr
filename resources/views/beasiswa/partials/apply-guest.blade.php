@if ($scholarship->isOpen())
    <p class="mb-3 text-sm text-muted">Masuk atau daftar akun Scholr untuk melamar beasiswa ini.</p>
    <x-button class="w-full" :href="route('register')">Daftar untuk melamar</x-button>
    <x-button variant="secondary" class="mt-2 w-full" :href="route('login')">Sudah punya akun? Masuk</x-button>
@else
    <p class="text-sm text-muted">Pendaftaran {{ $scholarship->start_date?->isFuture() ? 'dibuka ' . $scholarship->start_date->translatedFormat('d F Y') : 'sudah ditutup' }}.</p>
@endif
