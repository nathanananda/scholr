@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')

    {{-- Page Header --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="font-display font-bold text-ink text-xl">Notifikasi</h1>
            <p class="text-muted text-sm mt-0.5">Semua kabar terbaru untuk akunmu</p>
        </div>
        <form action="{{ route($routePrefix.'.markAllRead') }}" method="POST">
            @csrf
            <button type="submit"
                class="text-sm font-semibold text-primary bg-primary-soft border border-primary/30
                   px-4 py-2 rounded-xl hover:bg-primary-soft transition-all">
                Tandai semua dibaca
            </button>
        </form>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-3 gap-4 mb-6">
        <div class="bg-subtle rounded-xl p-4">
            <p class="text-xs text-muted mb-1">Total notifikasi</p>
            <p class="text-2xl font-bold text-ink">{{ $notifications->total() }}</p>
        </div>
        <div class="bg-subtle rounded-xl p-4">
            <p class="text-xs text-muted mb-1">Belum dibaca</p>
            <p class="text-2xl font-bold text-primary">{{ $unreadCount }}</p>
        </div>
        <div class="bg-subtle rounded-xl p-4">
            <p class="text-xs text-muted mb-1">Hari ini</p>
            <p class="text-2xl font-bold text-ink">{{ $todayCount }}</p>
        </div>
    </div>

    {{-- Filters --}}
    <div class="flex items-center gap-2 mb-4 flex-wrap">
        @if ($routePrefix === 'penyalur.notifikasi')
        @foreach (['all' => 'Semua', 'pelamar' => 'Pelamar', 'dokumen' => 'Dokumen', 'seleksi' => 'Seleksi', 'beasiswa' => 'Beasiswa'] as $val => $label)
            <a href="{{ request()->fullUrlWithQuery(['type' => $val, 'page' => 1]) }}"
                class="text-xs font-medium px-3 py-1.5 rounded-lg border transition-all
                   {{ request('type', 'all') === $val
                       ? 'bg-primary-soft text-primary border-primary/30 font-semibold'
                       : 'bg-surface text-muted border-line hover:bg-subtle' }}">
                {{ $label }}
            </a>
        @endforeach
        @endif

        <form class="ml-auto" method="GET">
            <input type="hidden" name="type" value="{{ request('type', 'all') }}">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari notifikasi..."
                class="text-xs border border-line rounded-lg px-3 py-1.5 pl-8 w-48
                   focus:outline-none focus:border-primary bg-surface" />
        </form>
    </div>

    {{-- Notification List --}}
    <div class="space-y-2">
        @forelse ($notifications as $notif)
            @php
                $isUnread = is_null($notif->read_at);
                $typeConfig = [
                    'pelamar' => ['bg-primary-soft text-primary', 'person', 'bg-primary-soft text-primary'],
                    'dokumen' => ['bg-info-soft text-info', 'description', 'bg-info-soft text-info'],
                    'seleksi' => ['bg-primary-soft text-primary', 'emoji_events', 'bg-primary-soft text-primary'],
                    'beasiswa' => [
                        'bg-warning-soft text-warning',
                        'school',
                        'bg-warning-soft text-warning',
                    ],
                    'sistem' => ['bg-subtle text-muted', 'notifications', 'bg-subtle text-muted'],
                ];
                $cfg = $typeConfig[$notif->type] ?? $typeConfig['sistem'];
            @endphp

            <div
                class="bg-surface rounded-xl border border-line flex items-start gap-4 px-4 py-3.5
                    hover:bg-subtle transition-all group relative
                    {{ $isUnread ? 'border-l-[3px] border-l-primary bg-primary-soft/30' : '' }}">

                {{-- Icon --}}
                <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0 {{ $cfg[0] }}">
                    <x-icon :name="$cfg[1]" size="18" />
                </div>

                {{-- Body --}}
                <div class="flex-1 min-w-0">
                    <p
                        class="text-[13px] font-semibold mb-0.5
                          {{ $isUnread ? 'text-primary' : 'text-ink' }}">
                        {{ $notif->title }}
                    </p>
                    <p class="text-[12px] text-muted leading-relaxed mb-1.5">
                        {{ $notif->body }}
                    </p>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-muted">
                            {{ $notif->created_at->diffForHumans() }}
                        </span>
                        <span class="text-xs font-semibold px-2 py-0.5 rounded-md {{ $cfg[2] }}">
                            {{ $notif->type }}
                        </span>
                    </div>
                </div>

                {{-- Right --}}
                <div class="flex flex-col items-end gap-2 flex-shrink-0">
                    @if ($isUnread)
                        <span class="w-2 h-2 bg-primary rounded-full mt-1"></span>
                    @endif
                    <form action="{{ route($routePrefix.'.dismiss', $notif->id) }}" method="POST">
                        @csrf @method('DELETE')
                        <button type="submit"
                            class="w-7 h-7 rounded-lg flex items-center justify-center text-muted
                               hover:bg-subtle hover:text-muted transition-all
                               opacity-0 group-hover:opacity-100">
                            <span class="material-symbols-rounded shrink-0 text-[12px]" aria-hidden="true">close</span>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div
                class="bg-surface rounded-xl border border-line flex flex-col items-center
                    justify-center py-16 gap-3 text-muted">
                <span class="material-symbols-rounded shrink-0 text-4xl opacity-40" aria-hidden="true">notifications_off</span>
                <p class="text-sm">Tidak ada notifikasi</p>
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    <div class="mt-6">
        {{ $notifications->withQueryString()->links() }}
    </div>

@endsection
