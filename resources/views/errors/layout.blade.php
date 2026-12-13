{{--
    Kerangka halaman error. Sengaja tanpa query database (tidak memanggil composer notifikasi/sidebar),
    supaya tetap tampil walaupun database sedang bermasalah.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · Scholr</title>
    @vite('resources/css/app.css')
</head>
<body class="min-h-dvh bg-canvas text-ink antialiased">
    <main class="mx-auto flex min-h-dvh max-w-lg flex-col items-start justify-center px-6 py-12">
        <x-wordmark />
        <p class="mt-10 text-sm font-semibold tabular-nums text-muted">Error @yield('code')</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-ink">@yield('title')</h1>
        <p class="mt-3 text-base leading-relaxed text-muted">@yield('message')</p>
        <div class="mt-8 flex flex-wrap gap-3">
            @yield('actions')
            <x-button variant="secondary" :href="url('/')">Ke beranda</x-button>
        </div>
    </main>
</body>
</html>
