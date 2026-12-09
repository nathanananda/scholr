@extends('layouts.guest')

@section('body')
    <div class="min-h-dvh lg:grid lg:grid-cols-[1fr_minmax(0,560px)]">
        <div class="flex min-h-dvh flex-col px-5 py-4 sm:px-10">
            <header class="flex items-center justify-between gap-4">
                <x-wordmark />
                @yield('switch')
            </header>

            <main id="konten" class="flex flex-1 items-center justify-center py-10">
                <div class="w-full max-w-md">
                    @foreach (['success' => 'success', 'info' => 'info', 'error' => 'danger'] as $key => $tone)
                        @if (session($key))
                            <x-alert :tone="$tone" class="mb-6">{{ session($key) }}</x-alert>
                        @endif
                    @endforeach

                    @yield('form')
                </div>
            </main>
        </div>

        {{-- Panel nilai Scholr, hanya di layar lebar (design.md §8 Auth). --}}
        <aside data-surface="ink" class="hidden bg-ink px-12 py-16 text-white lg:flex lg:flex-col lg:justify-center">
            <p class="max-w-md text-3xl font-bold leading-tight">
                Dari daftar sampai diumumkan, semuanya kelihatan.
            </p>
            <p class="mt-4 max-w-md text-base leading-relaxed text-ink-muted">
                Setiap lamaran punya jalur yang sama. Kamu nggak perlu nebak lagi lamaranmu sampai mana.
            </p>
            <div class="mt-12 rounded-card bg-ink-soft p-6">
                <x-stepper :current="1" compact ink animate />
            </div>
        </aside>
    </div>
@endsection
