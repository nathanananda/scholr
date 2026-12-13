{{--
    App shell bersama untuk semua role (design.md §7).
    Menu sidebar: App\View\Composers\SidebarComposer. Notifikasi: NotificationViewComposer.
    Halaman: @extends('layouts.app'), @section('title'), @section('content').
--}}
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">

<head>
    @include('layouts.partials.head')
    {{-- Lebar sidebar dibaca sebelum render supaya tidak berkedip. --}}
    <script>
        try { document.documentElement.dataset.sidebar = localStorage.getItem('scholr-sidebar') || 'open' } catch (e) {}
    </script>
    <title>@yield('title', 'Dashboard') · Scholr</title>
    @stack('head')
</head>

<body class="min-h-dvh bg-canvas text-ink antialiased" x-data="appShell" x-on:keydown.escape.window="closeOverlays()">
    <a href="#konten"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-control focus:bg-surface focus:px-4 focus:py-3 focus:text-sm focus:font-semibold focus:shadow-pop">
        Langsung ke konten utama
    </a>

    <div class="lg:flex">
        {{-- Latar gelap drawer (mobile & tablet) --}}
        <div x-show="drawer" x-cloak x-transition.opacity.duration.200ms x-on:click="drawer = false"
            class="fixed inset-0 z-40 bg-ink/40 lg:hidden" aria-hidden="true"></div>

        {{-- ============ SIDEBAR ============ --}}
        <aside id="sidebar" x-ref="sidebar" aria-label="Menu utama" x-bind:inert="notif"
            x-bind:class="drawer && 'translate-x-0!'"
            class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] -translate-x-full flex-col border-r border-line bg-surface transition-transform duration-200 lg:sticky lg:top-0 lg:z-auto lg:h-dvh lg:max-w-none lg:translate-x-0 lg:transition-[width]">

            <div class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-line px-3">
                <div class="sidebar-text flex min-w-0 items-center gap-2 pl-1">
                    <x-wordmark />
                    @if ($roleLabel)
                        <x-chip tone="primary">{{ $roleLabel }}</x-chip>
                    @endif
                </div>

                {{-- Ciutkan sidebar (desktop) --}}
                <button type="button" x-on:click="toggleCollapse()"
                    x-bind:aria-label="collapsed ? 'Lebarkan menu' : 'Ciutkan menu'" aria-label="Ciutkan menu"
                    x-bind:aria-expanded="(!collapsed).toString()" aria-controls="sidebar"
                    class="hidden size-11 shrink-0 items-center justify-center rounded-control text-muted transition-colors duration-150 hover:bg-subtle hover:text-ink lg:flex">
                    <x-icon name="left_panel_close" size="22" x-text="collapsed ? 'left_panel_open' : 'left_panel_close'" />
                </button>

                {{-- Tutup drawer (mobile) --}}
                <button type="button" x-on:click="closeOverlays()" aria-label="Tutup menu"
                    class="flex size-11 shrink-0 items-center justify-center rounded-control text-muted transition-colors duration-150 hover:bg-subtle hover:text-ink lg:hidden">
                    <x-icon name="close" size="22" />
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto p-3" aria-label="Navigasi">
                @foreach ($navGroups as $group)
                    @if ($group['label'])
                        <p class="sidebar-text px-3 pb-2 pt-5 text-xs font-semibold text-muted">{{ $group['label'] }}</p>
                    @endif
                    <ul class="space-y-1">
                        @foreach ($group['items'] as $item)
                            @php $active = request()->routeIs($item['active']); @endphp
                            <li>
                                <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}"
                                    @if ($active) aria-current="page" @endif
                                    @class([
                                        'flex min-h-11 items-center gap-3 rounded-control px-3 text-sm transition-colors duration-150',
                                        'bg-primary-soft font-semibold text-primary' => $active,
                                        'font-medium text-ink hover:bg-subtle' => !$active,
                                    ])>
                                    <span class="relative flex">
                                        <x-icon :name="$item['icon']" size="22" :filled="$active" />
                                        @if (!empty($item['badge']))
                                            <span class="sidebar-dot absolute -right-0.5 -top-0.5 hidden size-2.5 rounded-full border-2 border-surface bg-warning" aria-hidden="true"></span>
                                        @endif
                                    </span>
                                    <span class="sidebar-text min-w-0 flex-1 truncate">{{ $item['label'] }}</span>
                                    @if (!empty($item['badge']))
                                        <span class="sidebar-text rounded-full bg-sun px-2 py-0.5 text-xs font-bold tabular-nums text-ink" aria-hidden="true">
                                            {{ $item['badge'] }}
                                        </span>
                                        <span class="sr-only">, {{ $item['badge_label'] }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </nav>

            <div class="shrink-0 border-t border-line p-3">
                <div class="flex items-center gap-3 px-1.5 py-2">
                    <x-avatar :name="auth()->user()->name" size="sm" />
                    <div class="sidebar-text min-w-0">
                        <p class="truncate text-sm font-semibold text-ink">{{ auth()->user()->name }}</p>
                        <p class="truncate text-xs text-muted">{{ auth()->user()->email }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Keluar"
                        class="flex min-h-11 w-full items-center gap-3 rounded-control px-3 text-sm font-medium text-ink transition-colors duration-150 hover:bg-danger-soft hover:text-danger">
                        <x-icon name="logout" size="22" />
                        <span class="sidebar-text">Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- ============ AREA UTAMA ============ --}}
        <div class="flex min-h-dvh min-w-0 flex-1 flex-col" x-bind:inert="drawer || notif">
            <header class="sticky top-0 z-30 flex h-16 shrink-0 items-center gap-2 border-b border-line bg-surface px-3 sm:px-6 lg:px-8">
                <button type="button" x-ref="menuButton" x-on:click="openDrawer()" aria-label="Buka menu"
                    aria-controls="sidebar" x-bind:aria-expanded="drawer.toString()" aria-expanded="false"
                    class="flex size-11 shrink-0 items-center justify-center rounded-control text-ink transition-colors duration-150 hover:bg-subtle lg:hidden">
                    <x-icon name="menu" size="24" />
                </button>

                <p class="min-w-0 flex-1 truncate text-base font-semibold text-ink">@yield('title', 'Dashboard')</p>

                <button type="button" x-ref="notifButton" x-on:click="openNotif()" aria-haspopup="dialog"
                    aria-label="Notifikasi{{ $unreadNotifCount ? ", {$unreadNotifCount} belum dibaca" : '' }}"
                    class="relative flex size-11 shrink-0 items-center justify-center rounded-control text-ink transition-colors duration-150 hover:bg-subtle">
                    <x-icon name="notifications" size="24" />
                    @if ($unreadNotifCount)
                        <span class="absolute right-2 top-2 size-2.5 rounded-full border-2 border-surface bg-danger" aria-hidden="true"></span>
                    @endif
                </button>
            </header>

            <main id="konten" data-page aria-busy="false" class="flex-1">
                <div class="mx-auto w-full max-w-[1200px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                    <div data-page-content>
                        @yield('content')
                    </div>
                    {{-- Skeleton saat pindah halaman (design.md §10.1), diatur oleh resources/js/app.js --}}
                    <div data-page-skeleton hidden>
                        <x-page-skeleton />
                    </div>
                </div>
            </main>
        </div>
    </div>

    {{-- ============ PANEL NOTIFIKASI ============ --}}
    <div x-show="notif" x-cloak class="fixed inset-0 z-50">
        <div x-show="notif" x-transition.opacity.duration.200ms x-on:click="closeOverlays()" class="absolute inset-0 bg-ink/40"
            aria-hidden="true"></div>

        <section x-show="notif" role="dialog" aria-modal="true" aria-labelledby="notif-title"
            x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0" x-transition:leave="transition duration-150 ease-in"
            x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
            class="absolute inset-y-0 right-0 flex w-full max-w-[400px] flex-col bg-surface shadow-overlay">
            <div class="flex h-16 shrink-0 items-center justify-between gap-3 border-b border-line px-5">
                <div class="flex items-center gap-2">
                    <h2 id="notif-title" class="text-lg font-semibold text-ink">Notifikasi</h2>
                    @if ($unreadNotifCount)
                        <x-chip tone="primary">{{ $unreadNotifCount }} baru</x-chip>
                    @endif
                </div>
                <button type="button" x-ref="notifClose" x-on:click="closeOverlays()" aria-label="Tutup notifikasi"
                    class="-mr-2 flex size-11 items-center justify-center rounded-control text-muted transition-colors duration-150 hover:bg-subtle hover:text-ink">
                    <x-icon name="close" size="22" />
                </button>
            </div>

            @if ($notifications->isEmpty())
                <x-empty-state icon="notifications_off" title="Belum ada notifikasi" class="flex-1 justify-center">
                    Kabar penting soal akunmu bakal muncul di sini.
                </x-empty-state>
            @else
                <div role="group" aria-label="Filter notifikasi" class="flex gap-1 border-b border-line px-4 py-2">
                    @foreach (['all' => 'Semua', 'unread' => 'Belum dibaca'] as $key => $text)
                        <button type="button" x-on:click="notifTab = '{{ $key }}'"
                            x-bind:aria-pressed="(notifTab === '{{ $key }}').toString()"
                            x-bind:class="notifTab === '{{ $key }}' ? 'bg-primary-soft text-primary' : 'text-muted hover:bg-subtle hover:text-ink'"
                            class="min-h-11 rounded-control px-3 text-sm font-semibold transition-colors duration-150">{{ $text }}</button>
                    @endforeach
                </div>

                <ul class="flex-1 divide-y divide-line overflow-y-auto">
                    @foreach ($notifications as $n)
                        <li @if ($n['read']) x-show="notifTab === 'all'" @endif class="flex gap-3 px-5 py-4">
                            <span @class(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-primary' => !$n['read'], 'bg-transparent' => $n['read']])
                                aria-hidden="true"></span>
                            <div class="min-w-0">
                                <p @class(['text-sm text-ink', 'font-semibold' => !$n['read'], 'font-medium' => $n['read']])>
                                    {{ $n['title'] }}
                                    @unless ($n['read'])
                                        <span class="sr-only">(belum dibaca)</span>
                                    @endunless
                                </p>
                                <p class="mt-0.5 text-sm text-muted">{{ $n['desc'] }}</p>
                                <p class="mt-1 text-xs text-muted">{{ $n['time'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <p x-show="notifTab === 'unread' && {{ $unreadNotifCount }} === 0" x-cloak
                    class="px-5 py-10 text-center text-sm text-muted">Semua notifikasi udah kamu baca.</p>
            @endif
            @if (in_array(auth()->user()?->role, ['penyalur', 'penerima'], true))
                <div class="border-t border-line p-3">
                    <x-button variant="ghost" class="w-full" :href="route(auth()->user()->role.'.notifikasi')">Lihat semua notifikasi</x-button>
                </div>
            @endif
        </section>
    </div>

    <x-toast />

    @yield('script')
    @stack('scripts')
</body>

</html>
