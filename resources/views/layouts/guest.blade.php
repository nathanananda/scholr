<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    @include('layouts.partials.head')
    <title>@yield('title', 'Scholr')</title>
    <meta name="description" content="@yield('description', 'Cari beasiswa, lamar, dan pantau hasil seleksinya di Scholr.')">
</head>

<body class="min-h-dvh bg-canvas text-ink antialiased">
    <a href="#konten"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-control focus:bg-surface focus:px-4 focus:py-3 focus:text-sm focus:font-semibold focus:shadow-pop">
        Langsung ke konten utama
    </a>

    @yield('body')
</body>

</html>
