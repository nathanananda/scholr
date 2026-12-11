{{--
    Thread laporan, dipakai di halaman pelapor, banding akun, dan admin.
    $viewer: 'pelapor' | 'admin'. $downloadable: false di halaman banding akun (pemiliknya tidak login).
--}}
@php $downloadable ??= true; @endphp

<ol class="space-y-4">
    @foreach ($report->messages as $message)
        @if ($message->is_system)
            <li class="flex items-center gap-2 text-sm text-muted">
                <x-icon name="gavel" size="18" />
                <span>{{ $message->body }} · {{ $message->created_at?->locale('id')->translatedFormat('j M Y, H:i') }}</span>
            </li>
            @continue
        @endif

        @php
            $author = $message->is_admin
                ? ($viewer === 'admin' ? ($message->user?->name ?? 'Admin') . ' (admin)' : 'Admin Scholr')
                : ($viewer === 'admin' ? ($message->user?->name ?? 'Akun dihapus') : 'Kamu');
        @endphp

        <li @class([
            'rounded-card border p-4',
            'border-primary-soft bg-primary-soft' => $message->is_admin,
            'border-line bg-surface' => ! $message->is_admin,
        ])>
            <p class="text-sm">
                <span class="font-semibold text-ink">{{ $author }}</span>
                <span class="text-muted">·
                    <time datetime="{{ $message->created_at?->toIso8601String() }}">{{ $message->created_at?->locale('id')->translatedFormat('j M Y, H:i') }}</time>
                </span>
            </p>
            <p class="mt-1.5 whitespace-pre-line text-base leading-relaxed text-ink">{{ $message->body }}</p>
            @if ($message->attachment_path)
                <p class="mt-2 flex items-center gap-1.5 text-sm">
                    <x-icon name="attach_file" size="18" class="text-muted" />
                    @if ($downloadable)
                        <x-text-link :href="route('laporan.lampiran', $message)" data-no-skeleton>{{ $message->attachment_name }}</x-text-link>
                    @else
                        <span class="text-muted">{{ $message->attachment_name }}</span>
                    @endif
                </p>
            @endif
        </li>
    @endforeach
</ol>
