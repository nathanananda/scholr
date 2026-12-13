@extends('layouts.app')

@section('title', 'Penerima · ' . $scholarship->name)

@php
    $rupiah = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
@endphp

@section('content')
    <x-button variant="ghost" :href="route('penyalur.penerima.overview')" class="-ml-3 mb-2">
        <x-icon name="arrow_back" /> Semua beasiswa
    </x-button>

    <x-page-header title="Penerima beasiswa"
        :description="$scholarship->name . ' · ' . $recipients->where('status', 'accepted')->count() . ' dari ' . $scholarship->quota . ' kuota aktif'" />

    @if ($pendingOffers->isNotEmpty())
        <x-alert tone="info" title="Masih ada tawaran berjalan" class="mb-6">
            {{ $pendingOffers->where('status', 'offered')->count() }} pelamar belum menjawab tawaran dan
            {{ $pendingOffers->where('status', 'waitlisted')->count() }} orang di daftar cadangan.
            Kursi yang ditolak otomatis ditawarkan ke cadangan teratas.
        </x-alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
        <div class="flex min-w-0 flex-col gap-6">
            @forelse ($recipients as $app)
                <x-card :title="$app->user->name" :description="$app->user->penerimaProfile?->school_name">
                    <x-slot:actions>
                        <x-status-chip type="application" :status="$app->status" />
                    </x-slot:actions>

                    @if ($app->status === 'terminated')
                        <x-alert tone="danger" class="mb-4">Dihentikan {{ $app->terminated_at?->translatedFormat('d M Y') }}: {{ $app->terminated_reason }}</x-alert>
                    @endif

                    {{-- Rekening penerima (docs/penerima.md §4.8) --}}
                    @php $profile = $app->user->penerimaProfile; @endphp
                    <p class="mb-4 text-sm text-ink">
                        <span class="text-muted">Rekening:</span>
                        @if ($profile?->hasBankAccount())
                            {{ $profile->bank_name }} {{ $profile->bank_account_number }} a.n. {{ $profile->bank_account_holder }}
                        @else
                            <span class="text-muted">belum diisi penerima</span>
                        @endif
                    </p>

                    {{-- Pencairan dana --}}
                    <h3 class="text-base font-semibold text-ink">Pencairan dana</h3>
                    @if ($app->disbursements->isEmpty())
                        <p class="mt-2 text-sm text-muted">Belum ada jadwal pencairan. Jadwal dibuat otomatis kalau nominal dana beasiswa diisi.</p>
                    @else
                        <ul class="mt-2 divide-y divide-line">
                            @foreach ($app->disbursements as $d)
                                <li class="py-3" x-data="{ open: false }">
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <p class="font-semibold text-ink">Ke-{{ $d->period_number }} · <span class="tabular-nums">{{ $rupiah($d->amount) }}</span></p>
                                            <p class="text-sm text-muted">
                                                Jadwal {{ $d->scheduled_date->translatedFormat('d M Y') }}
                                                @if ($d->disbursed_at) · dicairkan {{ $d->disbursed_at->translatedFormat('d M Y') }} @endif
                                                @if ($d->received_at) · diterima {{ $d->received_at->translatedFormat('d M Y') }} @endif
                                                @if ($d->proof_path)
                                                    · <x-text-link :href="route('penyalur.penerima.proof', $d->id)" target="_blank" data-no-skeleton>Bukti</x-text-link>
                                                @endif
                                            </p>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <x-status-chip type="disbursement" :status="$d->status" />
                                            @if ($d->status === 'scheduled' && $app->status === 'accepted')
                                                <x-button type="button" variant="secondary" x-on:click="open = !open">Tandai dicairkan</x-button>
                                            @endif
                                        </div>
                                    </div>
                                    @if ($d->status === 'scheduled' && $app->status === 'accepted')
                                        <form x-show="open" x-cloak method="POST" enctype="multipart/form-data"
                                            action="{{ route('penyalur.penerima.disburse', $d->id) }}" class="mt-3 grid gap-3 rounded-control bg-subtle p-4">
                                            @csrf
                                            <x-file-upload name="proof" label="Bukti transfer" :formats="['pdf', 'jpg', 'png']" :max-kb="5120" required />
                                            <x-field name="note" id="note-{{ $d->id }}" label="Catatan (opsional)" placeholder="Mis. ditransfer ke rekening BRI atas nama penerima" />
                                            <div><x-button data-loading-text="Menyimpan…">Simpan & kabari penerima</x-button></div>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    {{-- Laporan berkala --}}
                    @if ($requirements->isNotEmpty())
                        <h3 class="mt-6 text-base font-semibold text-ink">Laporan berkala</h3>
                        <ul class="mt-2 divide-y divide-line">
                            @foreach ($requirements as $req)
                                @php $report = $app->monitoringReports->firstWhere('monitoring_requirement_id', $req->id); @endphp
                                <li class="py-3">
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <p class="font-semibold text-ink">{{ $req->title }}</p>
                                            <p class="text-sm text-muted">
                                                Tenggat {{ $req->due_date->translatedFormat('d M Y') }}
                                                @if ($report)
                                                    · dikirim {{ $report->submitted_at->translatedFormat('d M Y') }}
                                                    @if ($report->gpa !== null) · IPK <span class="tabular-nums">{{ number_format((float) $report->gpa, 2, ',', '') }}</span> @endif
                                                    · <x-text-link :href="route('penyalur.penerima.report.file', $report->id)" target="_blank" data-no-skeleton>Lihat file</x-text-link>
                                                @endif
                                            </p>
                                        </div>
                                        @if ($report?->decision)
                                            <x-status-chip type="monitoring" :status="$report->decision" />
                                        @elseif ($report)
                                            <x-chip tone="info">Perlu dinilai</x-chip>
                                        @elseif ($req->due_date->isPast())
                                            <x-chip tone="danger">Belum mengirim</x-chip>
                                        @else
                                            <x-chip>Belum mengirim</x-chip>
                                        @endif
                                    </div>
                                    @if ($report?->belowMinGpa())
                                        <p class="mt-2 text-sm text-danger">IPK di bawah syarat minimal {{ number_format((float) $req->min_gpa, 2, ',', '') }}.</p>
                                    @endif
                                    @if ($report && ! $report->reviewed_at && $app->status === 'accepted')
                                        <form method="POST" action="{{ route('penyalur.penerima.report.review', $report->id) }}"
                                            class="mt-3 grid gap-3 rounded-control bg-subtle p-4 sm:grid-cols-2"
                                            x-data="{ decision: '' }"
                                            x-on:submit="decision === 'hentikan' && ! confirm('Hentikan beasiswa {{ $app->user->name }}? Pencairan berikutnya dibatalkan.') && $event.preventDefault()">
                                            @csrf
                                            <x-select name="decision" id="decision-{{ $report->id }}" label="Penilaian" placeholder="Pilih penilaian"
                                                :options="\App\Models\MonitoringReport::DECISIONS" x-model="decision" required />
                                            <x-field name="review_note" id="review-note-{{ $report->id }}" label="Catatan untuk penerima"
                                                hint="Wajib kalau peringatan atau dihentikan." />
                                            <div class="sm:col-span-2"><x-button data-loading-text="Menyimpan…">Simpan penilaian</x-button></div>
                                        </form>
                                    @elseif ($report?->review_note)
                                        <p class="mt-2 text-sm text-muted">Catatanmu: {{ $report->review_note }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($app->status === 'accepted')
                        <div class="mt-6 border-t border-line pt-4">
                            <x-button type="button" variant="ghost" class="-ml-3 text-danger"
                                x-on:click="$dispatch('open-modal', 'hentikan-{{ $app->id }}')">Hentikan beasiswa</x-button>
                        </div>
                        <x-modal name="hentikan-{{ $app->id }}" title="Hentikan beasiswa {{ $app->user->name }}?">
                            <form method="POST" action="{{ route('penyalur.penerima.terminate', $app->id) }}" class="flex flex-col gap-4">
                                @csrf
                                <p class="text-sm text-ink">Pencairan yang belum jalan dibatalkan. Penerima dikabari beserta alasannya dan bisa mengajukan banding ke admin Scholr.</p>
                                <x-textarea name="reason" id="reason-{{ $app->id }}" label="Alasan" rows="3" required>{{ old('reason') }}</x-textarea>
                                <div class="flex justify-end gap-2">
                                    <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'hentikan-{{ $app->id }}')">Batal</x-button>
                                    <x-button variant="danger" data-loading-text="Menyimpan…">Hentikan beasiswa</x-button>
                                </div>
                            </form>
                        </x-modal>
                    @endif
                </x-card>
            @empty
                <x-card>
                    <x-empty-state icon="hourglass_top" title="Belum ada penerima yang mengonfirmasi">
                        Penerima muncul di sini setelah mereka menerima tawaranmu.
                    </x-empty-state>
                </x-card>
            @endforelse
        </div>

        <div class="flex flex-col gap-6 lg:sticky lg:top-6 lg:self-start">
            <x-card title="Laporan berkala" description="Laporan yang wajib diunggah semua penerima, mis. KHS tiap semester.">
                @if ($requirements->isNotEmpty())
                    <ul class="mb-4 divide-y divide-line">
                        @foreach ($requirements as $req)
                            <li class="flex items-start justify-between gap-2 py-2">
                                <div>
                                    <p class="text-sm font-semibold text-ink">{{ $req->title }}</p>
                                    <p class="text-sm text-muted">
                                        {{ $req->due_date->translatedFormat('d M Y') }}
                                        @if ($req->min_gpa !== null) · IPK min. {{ number_format((float) $req->min_gpa, 2, ',', '') }} @endif
                                    </p>
                                </div>
                                <form method="POST" action="{{ route('penyalur.penerima.requirement.destroy', [$scholarship->id, $req->id]) }}"
                                    onsubmit="return confirm('Hapus laporan berkala ini?')">
                                    @csrf @method('DELETE')
                                    <x-button variant="ghost" aria-label="Hapus {{ $req->title }}"><x-icon name="delete" /></x-button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <form method="POST" action="{{ route('penyalur.penerima.requirement.store', $scholarship->id) }}" class="flex flex-col gap-4">
                    @csrf
                    <x-field name="title" label="Nama laporan" placeholder="KHS semester ganjil" :value="old('title')" required />
                    <x-field name="due_date" type="date" label="Tenggat" :value="old('due_date')" required />
                    <x-field name="min_gpa" type="number" step="0.01" min="0" max="4" label="IPK minimal (opsional)" :value="old('min_gpa')"
                        hint="Laporan dengan IPK di bawah ini ditandai saat kamu menilai." />
                    <x-textarea name="description" label="Keterangan (opsional)" rows="2">{{ old('description') }}</x-textarea>
                    <x-button data-loading-text="Menyimpan…">Tambah & kabari penerima</x-button>
                </form>
            </x-card>
        </div>
    </div>
@endsection
