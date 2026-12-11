@extends('layouts.app')

@php
    $profile = $user->penyalurProfile;
    $isPenyalur = $user->role === 'penyalur';
    $displayName = $isPenyalur && $profile?->organization_name ? $profile->organization_name : $user->name;
    $date = fn ($value) => $value?->locale('id')->translatedFormat('j M Y') ?? '-';
    $ago = fn ($value) => $value?->locale('id')->diffForHumans();
    $liveScholarships = $scholarships->whereIn('status', ['Aktif', 'Seleksi'])->count();
@endphp

@section('title', $displayName)

@section('content')
    <x-button variant="ghost" :href="route('admin.akun.index')" class="-ml-3 mb-2">
        <x-icon name="arrow_back" size="20" />
        Semua akun
    </x-button>

    <x-page-header :title="$displayName"
        :description="($isPenyalur ? 'Penyalur' : 'Penerima') . ' · ' . $user->email . ' · bergabung ' . $date($user->created_at)" />

    @if ($user->isSuspended())
        <x-alert tone="danger" title="Akun ini sedang di-suspend" class="mb-6">
            Di-suspend {{ $date($user->suspended_at) }} oleh {{ $user->suspendedBy?->name ?? 'admin' }}.
            Alasan: {{ $user->suspended_reason }}
        </x-alert>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        {{-- ============ KOLOM UTAMA: isi akun ============ --}}
        <div class="min-w-0 space-y-6">
            @if ($isPenyalur)
                <x-card title="Beasiswa" padding="none">
                    @if ($scholarships->isEmpty())
                        <x-empty-state icon="school" title="Belum membuat beasiswa">
                            Beasiswa yang dibuat penyalur ini bakal muncul di sini.
                        </x-empty-state>
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($scholarships as $scholarship)
                                <li>
                                    <a href="{{ route('admin.beasiswa.show', $scholarship) }}"
                                        class="group flex items-center gap-4 px-4 py-3.5 transition-colors duration-150 hover:bg-subtle sm:px-5">
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-semibold text-ink">{{ $scholarship->name }}</p>
                                            <p class="mt-0.5 text-xs text-muted">{{ $scholarship->applications_count }} pelamar</p>
                                        </div>
                                        <x-status-chip type="scholarship" :status="$scholarship->status" />
                                        <x-icon name="chevron_right" size="22" class="shrink-0 text-primary transition-transform duration-150 group-hover:translate-x-0.5" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            @else
                <x-card title="Lamaran" padding="none">
                    @if ($applications->isEmpty())
                        <x-empty-state icon="description" title="Belum melamar beasiswa">
                            Lamaran penerima ini bakal muncul di sini.
                        </x-empty-state>
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($applications as $application)
                                <li class="flex items-center gap-4 px-4 py-3.5 sm:px-5">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-sm font-semibold text-ink">{{ $application->scholarship?->name ?? 'Beasiswa dihapus' }}</p>
                                        <p class="mt-0.5 text-xs text-muted">Dibuat {{ $date($application->created_at) }}</p>
                                    </div>
                                    <x-status-chip type="application" :status="$application->status" />
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-card>
            @endif

            <x-card title="Riwayat tindakan admin" description="Suspend dan aktivasi untuk akun ini.">
                @if ($logs->isEmpty())
                    <p class="text-sm text-muted">Belum ada tindakan admin untuk akun ini.</p>
                @else
                    <ol class="space-y-4">
                        @foreach ($logs as $log)
                            <li class="flex gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-subtle text-muted">
                                    <x-icon :name="$log->icon()" size="20" />
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm text-ink"><span class="font-semibold">{{ $log->label() }}</span> · {{ $log->admin?->name ?? 'Admin dihapus' }}</p>
                                    @if ($log->reason)
                                        <p class="mt-0.5 text-sm text-muted">Alasan: {{ $log->reason }}</p>
                                    @endif
                                    <p class="mt-0.5 text-xs text-muted">{{ $ago($log->created_at) }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-card>
        </div>

        {{-- ============ KOLOM SAMPING ============ --}}
        <div class="min-w-0 space-y-6">
            <x-card title="Status akun">
                @if ($user->isSuspended())
                    <x-chip tone="danger" icon="block">Di-suspend</x-chip>
                    <p class="mt-3 text-sm text-muted">
                        Mengaktifkan akun ini membuat pemiliknya bisa masuk lagi.
                        @if ($isPenyalur)
                            Beasiswa yang ikut ditangguhkan saat suspend juga dipulihkan.
                        @endif
                    </p>
                    <x-button variant="secondary" class="mt-4 w-full" type="button" x-data
                        x-on:click="$dispatch('open-modal', 'aktifkan-akun')">
                        Aktifkan akun lagi
                    </x-button>
                @else
                    <x-chip tone="success">Aktif</x-chip>
                    <p class="mt-3 text-sm text-muted">
                        Suspend membuat pemiliknya langsung keluar dan tidak bisa masuk.
                        @if ($isPenyalur && $liveScholarships)
                            {{ $liveScholarships }} beasiswa yang sedang buka atau diseleksi ikut ditangguhkan.
                        @elseif (!$isPenyalur)
                            Lamarannya tetap tersimpan.
                        @endif
                    </p>
                    <x-button variant="danger" class="mt-4 w-full" type="button" x-data
                        x-on:click="$dispatch('open-modal', 'suspend-akun')">
                        Suspend akun
                    </x-button>
                @endif
            </x-card>

            @if ($isPenyalur && $profile)
                <x-card title="Lembaga">
                    @if ($profile->organization_name)
                        <x-status-chip type="verification" :status="$profile->verification_status" />
                        <p class="mt-3 text-sm text-muted">PJ {{ $profile->pic_name ?? '-' }} · {{ $profile->pic_phone ?? $profile->phone ?? '-' }}</p>
                        <x-button variant="secondary" class="mt-4 w-full" :href="route('admin.verifikasi-penyalur.show', $profile->id)">
                            Lihat data verifikasi
                        </x-button>
                    @else
                        <p class="text-sm text-muted">Profil lembaga belum diisi.</p>
                    @endif
                </x-card>

                @if ($profile)
                    <x-card title="Review sebelum tayang">
                        <p class="text-sm text-muted">
                            @if ($profile->requires_review)
                                Setiap beasiswa baru dari penyalur ini harus kamu setujui dulu sebelum tayang.
                            @else
                                Tandai kalau penyalur ini pernah melanggar atau sering dilaporkan. Beasiswa barunya harus kamu setujui dulu sebelum tayang.
                            @endif
                        </p>
                        <form method="POST" action="{{ route('admin.akun.wajib-review', $user) }}" class="mt-4">
                            @csrf
                            <input type="hidden" name="requires_review" value="{{ $profile->requires_review ? 0 : 1 }}">
                            <x-button variant="secondary" class="w-full" data-loading-text="Menyimpan…">
                                {{ $profile->requires_review ? 'Hapus tanda wajib review' : 'Tandai wajib review' }}
                            </x-button>
                        </form>
                    </x-card>
                @endif
            @endif
        </div>
    </div>

    @if ($user->isSuspended())
        <x-modal name="aktifkan-akun" title="Aktifkan akun ini lagi?" :show="$errors->has('activation_note')">
            <form method="POST" action="{{ route('admin.akun.aktifkan', $user) }}">
                @csrf
                <x-textarea name="activation_note" label="Catatan (opsional)" rows="3"
                    hint="Dikirim ke pemilik akun lewat notifikasi dan email.">{{ old('activation_note') }}</x-textarea>
                <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-button type="button" variant="secondary" x-on:click="close()">Batal</x-button>
                    <x-button data-loading-text="Mengaktifkan…">Aktifkan akun</x-button>
                </div>
            </form>
        </x-modal>
    @else
        <x-modal name="suspend-akun" :title="'Suspend ' . $displayName . '?'" :show="$errors->has('suspended_reason')">
            <form method="POST" action="{{ route('admin.akun.suspend', $user) }}">
                @csrf
                <p class="mb-4 text-sm">
                    Pemilik akun langsung keluar dan melihat alasan ini saat mencoba masuk.
                    @if ($isPenyalur && $liveScholarships)
                        {{ $liveScholarships }} beasiswanya ikut ditangguhkan, dan pelamarnya juga membaca alasan ini.
                    @endif
                </p>
                <x-textarea name="suspended_reason" label="Alasan suspend" rows="4" required
                    hint="Tulis yang spesifik, mis. memungut biaya pendaftaran di 2 beasiswa.">{{ old('suspended_reason') }}</x-textarea>
                <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-button type="button" variant="secondary" x-on:click="close()">Batal</x-button>
                    <x-button variant="danger" data-loading-text="Men-suspend…">Suspend akun</x-button>
                </div>
            </form>
        </x-modal>
    @endif
@endsection
