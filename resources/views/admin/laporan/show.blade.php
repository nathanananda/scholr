@extends('layouts.app')

@section('title', $report->code())

@php
    $reporter = $report->reporter;
    $canTakeDown = $scholarship && ! $scholarship->isSuspended()
        && in_array($report->category, ['biaya_pendaftaran', 'data_mencurigakan', 'penyalur_tidak_responsif'], true);
    $canRestore = $scholarship && $scholarship->isSuspended() && $report->category === 'banding_penangguhan';
    $canSuspend = $suspendable && ! $suspendable->isSuspended();
    $canActivate = $appealUser && $appealUser->isSuspended();
    $canReopenVerification = $report->category === 'banding_verifikasi' && $profile?->verification_status === 'rejected';
    $hasActions = $canTakeDown || $canRestore || $canSuspend || $canActivate || $canReopenVerification
        || $report->category === 'keberatan_seleksi' || $report->category === 'dana_belum_masuk' || $report->parent;
@endphp

@section('content')
    <x-button variant="ghost" :href="route('admin.laporan.index')" class="-ml-3 mb-2">
        <x-icon name="arrow_back" size="20" /> Kembali ke laporan
    </x-button>

    <x-page-header :title="$report->categoryLabel()"
        :description="$report->code() . ' · masuk ' . $report->created_at?->locale('id')->translatedFormat('j M Y, H:i')">
        <x-slot:actions>
            @if ($report->is_urgent && $report->isOpen())
                <x-chip tone="danger" icon="priority_high">Mendesak</x-chip>
            @endif
            <x-status-chip type="report" :status="$report->status" />
        </x-slot:actions>
    </x-page-header>

    @foreach (['success' => 'success', 'info' => 'info', 'error' => 'danger'] as $key => $tone)
        @if (session($key))
            <x-alert :tone="$tone" class="mb-6">{{ session($key) }}</x-alert>
        @endif
    @endforeach

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        {{-- ============ THREAD ============ --}}
        <div class="min-w-0 space-y-6">
            @unless ($report->isOpen())
                <x-alert tone="info" :title="$report->status === 'selesai' ? 'Ditandai selesai' : 'Ditolak'">
                    {{ $report->handler?->name ?? 'Admin' }} · {{ $report->resolved_at?->locale('id')->translatedFormat('j M Y, H:i') }}.
                    Catatan: {{ $report->resolution_note }}
                </x-alert>
            @endunless

            @include('laporan.partials.thread', ['viewer' => 'admin'])

            @if ($report->isOpen())
                <x-card title="Balas {{ $report->category === 'konfirmasi_dana' ? 'penyalur' : 'pelapor' }}"
                    description="Balasan dikirim lewat notifikasi dan email.">
                    <form method="POST" action="{{ route('admin.laporan.reply', $report) }}" enctype="multipart/form-data" novalidate class="space-y-5">
                        @csrf
                        <x-textarea name="body" label="Balasan" rows="4" required>{{ old('body') }}</x-textarea>
                        <x-file-upload name="attachment" label="Lampiran (opsional)" :formats="['jpg', 'png', 'pdf']" :max-kb="5120" />
                        <div class="flex justify-end">
                            <x-button data-loading-text="Mengirim…">Kirim balasan</x-button>
                        </div>
                    </form>
                </x-card>
            @endif
        </div>

        {{-- ============ SAMPING ============ --}}
        <div class="space-y-6">
            <x-card title="Status">
                @if ($report->isOpen())
                    <div class="space-y-2">
                        @if ($report->status === 'baru')
                            <form method="POST" action="{{ route('admin.laporan.status', $report) }}">
                                @csrf
                                <input type="hidden" name="status" value="diproses">
                                <x-button variant="secondary" class="w-full" data-loading-text="Menyimpan…">Tandai sedang diproses</x-button>
                            </form>
                        @endif
                        <x-button class="w-full" type="button" x-data x-on:click="$dispatch('open-modal', 'laporan-selesai')">
                            Tandai selesai
                        </x-button>
                        <x-button variant="ghost" class="w-full" type="button" x-data x-on:click="$dispatch('open-modal', 'laporan-tolak')">
                            Tolak laporan
                        </x-button>
                    </div>
                @else
                    <form method="POST" action="{{ route('admin.laporan.status', $report) }}">
                        @csrf
                        <input type="hidden" name="status" value="diproses">
                        <p class="text-sm text-muted">Buka lagi kalau pelapor masih perlu dibalas atau ada tindakan yang belum diambil.</p>
                        <x-button variant="secondary" class="mt-4 w-full" data-loading-text="Membuka…">Buka laporan lagi</x-button>
                    </form>
                @endif
            </x-card>

            @if ($hasActions)
                <x-card title="Tindakan">
                    <div class="space-y-3">
                        @if ($canTakeDown)
                            <x-button variant="danger" class="w-full" type="button" x-data x-on:click="$dispatch('open-modal', 'tangguhkan-beasiswa')">
                                Tangguhkan beasiswa
                            </x-button>
                        @endif
                        @if ($canRestore)
                            <x-button class="w-full" type="button" x-data x-on:click="$dispatch('open-modal', 'pulihkan-beasiswa')">
                                Terima banding, pulihkan beasiswa
                            </x-button>
                        @endif
                        @if ($canSuspend)
                            <x-button variant="danger" class="w-full" type="button" x-data x-on:click="$dispatch('open-modal', 'suspend-akun')">
                                Suspend akun {{ $suspendable->role === 'penyalur' ? 'penyalur' : 'pelamar' }}
                            </x-button>
                        @endif
                        @if ($canActivate)
                            <x-button class="w-full" type="button" x-data x-on:click="$dispatch('open-modal', 'aktifkan-akun')">
                                Terima banding, aktifkan akun
                            </x-button>
                        @endif
                        @if ($canReopenVerification)
                            <form method="POST" action="{{ route('admin.laporan.buka-verifikasi', $report) }}">
                                @csrf
                                <p class="mb-3 text-sm text-muted">Status lembaga kembali ke menunggu verifikasi, lalu kamu cek ulang dengan checklist.</p>
                                <x-button class="w-full" data-loading-text="Membuka…">Terima banding, verifikasi ulang</x-button>
                            </form>
                        @endif
                        @if ($report->category === 'keberatan_seleksi' && $scholarship)
                            <x-button variant="secondary" class="w-full" :href="route('admin.beasiswa.hasil-seleksi', $scholarship)">
                                Cek hasil seleksi SPK
                            </x-button>
                        @endif
                        @if ($report->category === 'dana_belum_masuk')
                            @forelse ($report->children as $child)
                                <x-button variant="secondary" class="w-full" :href="route('admin.laporan.show', $child)">
                                    Buka thread dengan penyalur ({{ $child->code() }})
                                </x-button>
                            @empty
                                <p class="text-sm text-muted">Penyalur belum tahu soal laporan ini. Minta konfirmasinya lewat thread terpisah, jadi pelapor dan penyalur tidak saling membaca balasan.</p>
                                <x-button class="w-full" type="button" x-data x-on:click="$dispatch('open-modal', 'konfirmasi-dana')">
                                    Minta konfirmasi penyalur
                                </x-button>
                            @endforelse
                        @endif
                        @if ($report->parent)
                            <x-button variant="secondary" class="w-full" :href="route('admin.laporan.show', $report->parent)">
                                Buka laporan asal ({{ $report->parent->code() }})
                            </x-button>
                        @endif
                    </div>
                </x-card>
            @endif

            <x-card title="{{ $report->category === 'konfirmasi_dana' ? 'Penyalur' : 'Pelapor' }}">
                @if ($reporter)
                    <div class="flex items-center gap-3">
                        <x-avatar :name="$reporter->name" />
                        <div class="min-w-0">
                            <p class="truncate text-base font-semibold text-ink">{{ $reporter->name }}</p>
                            <p class="truncate text-sm text-muted">{{ $reporter->email }} · {{ ucfirst($reporter->role) }}</p>
                        </div>
                    </div>
                    <x-button variant="secondary" class="mt-4 w-full" :href="route('admin.akun.show', $reporter)">
                        Lihat akun {{ $reporter->name }}
                    </x-button>
                    @if ($report->category !== 'konfirmasi_dana' && ! $report->is_appeal)
                        <p class="mt-3 text-xs text-muted">Identitas pelapor tidak pernah ditampilkan ke pihak yang dilaporkan. Jangan sebut namanya di alasan tindakan.</p>
                    @endif
                @else
                    <p class="text-sm text-muted">Akun pelapor sudah dihapus.</p>
                @endif
            </x-card>

            @if ($report->subject_label)
                <x-card title="Yang dilaporkan">
                    <p class="text-base font-semibold text-ink">{{ $report->subject_label }}</p>
                    <div class="mt-4 space-y-2">
                        @if ($scholarship)
                            <x-status-chip type="scholarship" :status="$scholarship->status" />
                            <x-button variant="secondary" class="w-full" :href="route('admin.beasiswa.show', $scholarship)">Lihat beasiswa</x-button>
                        @endif
                        @if ($application?->user && $report->category !== 'konfirmasi_dana')
                            <x-button variant="secondary" class="w-full" :href="route('admin.akun.show', $application->user)">
                                Lihat akun {{ $application->user->name }}
                            </x-button>
                        @endif
                        @if ($profile)
                            <x-button variant="secondary" class="w-full" :href="route('admin.verifikasi-penyalur.show', $profile->id)">Lihat data lembaga</x-button>
                        @endif
                        @if ($scholarship?->penyalur && $report->category !== 'konfirmasi_dana')
                            <x-button variant="ghost" class="w-full" :href="route('admin.akun.show', $scholarship->penyalur)">Lihat akun penyalur</x-button>
                        @endif
                    </div>
                </x-card>
            @endif
        </div>
    </div>

    {{-- ============ MODAL ============ --}}
    @if ($report->isOpen())
        @php
            $closeModals = [
                'selesai' => ['laporan-selesai', 'Tandai laporan selesai?', 'Apa hasil penanganannya', 'Tandai selesai', 'primary'],
                'ditolak' => ['laporan-tolak', 'Tolak laporan ini?', 'Kenapa laporan ini ditolak', 'Tolak laporan', 'danger'],
            ];
        @endphp
        @foreach ($closeModals as $value => [$modal, $title, $label, $cta, $variant])
            <x-modal :name="$modal" :title="$title" :show="$errors->has('resolution_note') && old('status') === $value">
                <form method="POST" action="{{ route('admin.laporan.status', $report) }}">
                    @csrf
                    <input type="hidden" name="status" value="{{ $value }}">
                    <x-textarea name="resolution_note" :label="$label" rows="4" required
                        hint="Dikirim ke pelapor lewat notifikasi dan email.">{{ old('status') === $value ? old('resolution_note') : '' }}</x-textarea>
                    <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <x-button type="button" variant="secondary" x-on:click="close()">Batal</x-button>
                        <x-button :variant="$variant" data-loading-text="Menyimpan…">{{ $cta }}</x-button>
                    </div>
                </form>
            </x-modal>
        @endforeach
    @endif

    @if ($canTakeDown)
        <x-modal name="tangguhkan-beasiswa" title="Tangguhkan beasiswa ini?" :show="$errors->has('takedown_reason')">
            <form method="POST" action="{{ route('admin.beasiswa.tangguhkan', $scholarship) }}">
                @csrf
                <input type="hidden" name="report_id" value="{{ $report->id }}">
                <p class="mb-4 text-sm">{{ $scholarship->name }} langsung disembunyikan dari pelamar. Alasannya dikirim ke penyalur dan semua pelamarnya.</p>
                <x-textarea name="takedown_reason" label="Alasan penangguhan" rows="4" required
                    hint="Sebutkan aturan yang dilanggar. Jangan sebut nama pelapor.">{{ old('takedown_reason') }}</x-textarea>
                <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-button type="button" variant="secondary" x-on:click="close()">Batal</x-button>
                    <x-button variant="danger" data-loading-text="Menangguhkan…">Tangguhkan beasiswa</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    @if ($canRestore)
        <x-modal name="pulihkan-beasiswa" title="Pulihkan beasiswa ini?" :show="$errors->has('restore_note')">
            <form method="POST" action="{{ route('admin.beasiswa.pulihkan', $scholarship) }}">
                @csrf
                <input type="hidden" name="report_id" value="{{ $report->id }}">
                <p class="mb-4 text-sm">{{ $scholarship->name }} kembali ke status sebelum ditangguhkan. Penyalur dan pelamarnya diberi tahu.</p>
                <x-textarea name="restore_note" label="Catatan (opsional)" rows="3">{{ old('restore_note') }}</x-textarea>
                <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-button type="button" variant="secondary" x-on:click="close()">Batal</x-button>
                    <x-button data-loading-text="Memulihkan…">Pulihkan beasiswa</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    @if ($canSuspend)
        <x-modal name="suspend-akun" title="Suspend akun {{ $suspendable->name }}?" :show="$errors->has('suspended_reason')">
            <form method="POST" action="{{ route('admin.akun.suspend', $suspendable) }}">
                @csrf
                <input type="hidden" name="report_id" value="{{ $report->id }}">
                <p class="mb-4 text-sm">
                    Pemilik akun langsung keluar dan tidak bisa masuk.
                    @if ($suspendable->role === 'penyalur')
                        Beasiswanya yang buka atau sedang seleksi ikut ditangguhkan.
                    @endif
                </p>
                <x-textarea name="suspended_reason" label="Alasan suspend" rows="4" required
                    hint="Pemilik akun membaca alasan ini. Jangan sebut nama pelapor.">{{ old('suspended_reason') }}</x-textarea>
                <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-button type="button" variant="secondary" x-on:click="close()">Batal</x-button>
                    <x-button variant="danger" data-loading-text="Men-suspend…">Suspend akun</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    @if ($canActivate)
        <x-modal name="aktifkan-akun" title="Aktifkan akun {{ $appealUser->name }} lagi?" :show="$errors->has('activation_note')">
            <form method="POST" action="{{ route('admin.akun.aktifkan', $appealUser) }}">
                @csrf
                <input type="hidden" name="report_id" value="{{ $report->id }}">
                <x-textarea name="activation_note" label="Catatan (opsional)" rows="3">{{ old('activation_note') }}</x-textarea>
                <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-button type="button" variant="secondary" x-on:click="close()">Batal</x-button>
                    <x-button data-loading-text="Mengaktifkan…">Aktifkan akun</x-button>
                </div>
            </form>
        </x-modal>
    @endif

    @if ($report->category === 'dana_belum_masuk' && $report->children->isEmpty())
        <x-modal name="konfirmasi-dana" title="Minta konfirmasi ke penyalur" :show="$errors->has('request_message')">
            <form method="POST" action="{{ route('admin.laporan.konfirmasi-dana', $report) }}">
                @csrf
                <p class="mb-4 text-sm">Penyalur dapat notifikasi dan email, lalu membalas di thread terpisah. Nama penerima disebut ke penyalur.</p>
                <x-textarea name="request_message" label="Pesan untuk penyalur" rows="5" required
                    hint="Mis. minta tanggal pencairan dan bukti transfernya.">{{ old('request_message') }}</x-textarea>
                <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-button type="button" variant="secondary" x-on:click="close()">Batal</x-button>
                    <x-button data-loading-text="Mengirim…">Kirim permintaan</x-button>
                </div>
            </form>
        </x-modal>
    @endif
@endsection
