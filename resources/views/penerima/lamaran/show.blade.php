@extends('layouts.app')

@section('title', 'Lamaran ' . $application->number())

@section('content')
    @php
        $scholarship = $application->scholarship;
        $announced = $scholarship->isAnnounced();
        // Jalur Lamaran: 0 dikirim, 1 cek dokumen, 2 seleksi, 3 hasil
        $step = match ($application->status) {
            'draft', 'submitted' => 0,
            'under_review' => 1,
            'shortlisted' => 2,
            default => 3,
        };
        $failedReasons = [
            'disqualified' => $application->disqualified_reason ?: 'Lamaran gugur di tahap cek dokumen.',
            'rejected' => $scholarship->rejection_message ?: 'Lamaranmu belum lolos seleksi kali ini.',
            'terminated' => $application->terminated_reason ?: 'Beasiswamu dihentikan oleh penyalur.',
        ];
    @endphp

    <x-button variant="ghost" :href="route('penerima.lamaran.index')" class="-ml-3 mb-4"><x-icon name="arrow_back" /> Lamaran saya</x-button>

    <x-page-header :title="$scholarship->name" :description="$scholarship->organizationName() . ' · Nomor lamaran ' . $application->number()">
        <x-slot:actions><x-status-chip type="application" :status="$application->status" /></x-slot:actions>
    </x-page-header>

    <x-card class="mb-6">
        <x-stepper :current="$step" />
        <p class="mt-4 text-sm text-muted">
            @if ($application->status === 'draft')
                Lamaranmu masih draft. Lengkapi dokumennya lalu kirim sebelum {{ $scholarship->end_date->translatedFormat('d F Y') }}.
            @elseif ($application->submitted_at)
                Dikirim {{ $application->submitted_at->translatedFormat('d F Y, H:i') }} WIB.
            @endif
            @if (! $announced && $scholarship->announcement_date)
                Hasil diumumkan {{ $scholarship->announcement_date->translatedFormat('d F Y') }}.
            @endif
        </p>
    </x-card>

    @if (isset($failedReasons[$application->status]))
        <x-alert tone="{{ $application->status === 'rejected' ? 'info' : 'danger' }}" :title="$application->status === 'rejected' ? 'Belum lolos kali ini' : 'Lamaran tidak dilanjutkan'" class="mb-6">
            {{ $failedReasons[$application->status] }}
            @if ($application->status === 'terminated')
                Kalau menurutmu keputusan ini keliru, <x-text-link :href="route('laporan.create', ['kategori' => 'banding_penghentian'])">ajukan banding</x-text-link>.
            @endif
        </x-alert>
    @endif

    @include('penerima.lamaran.partials.tindak-lanjut')

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="flex min-w-0 flex-col gap-6">
            <x-card title="Dokumen" description="Dokumen yang kamu kirim dan hasil pengecekan penyalur.">
                @forelse ($applicationDocuments as $doc)
                    <div class="border-t border-line py-4 first:border-t-0 first:pt-0">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-medium text-ink">{{ $doc->scholarshipDocument?->name ?? 'Dokumen' }}</p>
                                @if ($doc->file_path)
                                    <a href="{{ route('penerima.lamaran.dokumen', [$application->id, $doc->id]) }}"
                                        target="_blank" rel="noopener" data-no-skeleton
                                        class="text-sm text-primary underline-offset-4 hover:underline">{{ $doc->original_filename ?? 'Lihat file' }}</a>
                                @endif
                            </div>
                            <x-status-chip type="document" :status="$doc->status" />
                        </div>

                        @if ($doc->status === 'rejected')
                            @if ($doc->rejection_note)
                                <p class="mt-2 text-sm text-ink"><span class="font-semibold">Catatan penyalur:</span> {{ $doc->rejection_note }}</p>
                            @endif

                            @if ($doc->canBeRevised() && in_array($application->status, \App\Models\Application::DISQUALIFIABLE_STATUSES, true))
                                @if ($doc->revision_deadline)
                                    <p class="mt-1 text-sm text-danger">Perbaiki sebelum {{ $doc->revision_deadline->translatedFormat('d M Y, H:i') }}.</p>
                                @endif
                                <form method="POST" enctype="multipart/form-data"
                                    action="{{ route('lamaran.reupload', [$application->id, $doc->scholarship_document_id]) }}"
                                    x-data="{ loading: false }" x-on:submit="loading = true" class="mt-3 flex flex-col gap-3">
                                    @csrf
                                    @method('PATCH')
                                    <x-file-upload name="document" label="Upload file pengganti"
                                        :formats="$doc->scholarshipDocument->formats()" :max-kb="$doc->scholarshipDocument->max_size_kb ?? 2048" required />
                                    <div><x-button x-bind:disabled="loading">Kirim perbaikan</x-button></div>
                                </form>
                            @elseif ($doc->revision_deadline?->isPast())
                                <p class="mt-1 text-sm text-muted">Tenggat perbaikan sudah lewat.</p>
                            @endif
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-muted">Belum ada dokumen yang diupload.</p>
                @endforelse
            </x-card>

            <x-card title="Skor seleksi">
                @if ($announced && $application->saw_score !== null && $sawResults->isNotEmpty())
                    <p class="text-sm text-muted">Peringkatmu</p>
                    <p class="text-3xl font-bold tabular-nums text-ink">#{{ $application->saw_rank }} <span class="text-base font-normal text-muted">dari {{ $totalApplicants }} pelamar</span></p>
                    <x-table caption="Rincian skor per kriteria" min-width="480px" class="mt-4">
                        <x-slot:head>
                            <tr>
                                <th scope="col">Kriteria</th>
                                <th scope="col" class="text-right tabular-nums">Nilaimu</th>
                                <th scope="col" class="text-right tabular-nums">Bobot</th>
                                <th scope="col" class="text-right tabular-nums">Skor</th>
                            </tr>
                        </x-slot:head>
                        @foreach ($sawResults as $result)
                            <tr>
                                <td>{{ $result->criteria?->name }}</td>
                                <td class="text-right tabular-nums">{{ rtrim(rtrim(number_format((float) $result->raw_value, 2, ',', '.'), '0'), ',') }}</td>
                                <td class="text-right tabular-nums">{{ number_format((float) $result->weight * 100, 0) }}%</td>
                                <td class="text-right tabular-nums">{{ number_format((float) $result->weighted_value, 3, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td colspan="3" class="font-semibold">Total</td>
                            <td class="text-right font-semibold tabular-nums">{{ number_format((float) $application->saw_score, 3, ',', '.') }}</td>
                        </tr>
                    </x-table>
                @else
                    <p class="text-sm text-muted">Skormu muncul di sini setelah hasil seleksi diumumkan.</p>
                @endif
            </x-card>
        </div>

        <aside class="flex flex-col gap-6">
            <x-card title="Riwayat">
                @if ($statusLogs->isEmpty())
                    <p class="text-sm text-muted">Belum ada riwayat.</p>
                @else
                    <ol class="flex flex-col gap-4">
                        @foreach ($statusLogs->reverse() as $log)
                            <li class="flex gap-3">
                                <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $loop->first ? 'bg-primary' : 'bg-line' }}" aria-hidden="true"></span>
                                <div class="min-w-0">
                                    <x-status-chip type="application" :status="$log->status" />
                                    @if ($log->note)
                                        <p class="mt-1 text-sm text-ink">{{ $log->note }}</p>
                                    @endif
                                    <p class="mt-0.5 text-xs text-muted">{{ $log->created_at?->translatedFormat('d M Y, H:i') }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-card>

            <x-card>
                <x-button variant="secondary" class="w-full" :href="route('penerima.beasiswa.show', $scholarship->id)">Lihat detail beasiswa</x-button>

                @if ($canWithdraw)
                    <x-button type="button" variant="ghost" class="mt-2 w-full"
                        x-data x-on:click="$dispatch('open-modal', 'tarik-lamaran')">Tarik lamaran</x-button>
                @endif
            </x-card>
        </aside>
    </div>

    @if ($canWithdraw)
        <x-modal name="tarik-lamaran" title="Tarik lamaran ini?" :show="$errors->has('reason')">
            <p class="text-sm text-muted">Lamaranmu untuk {{ $scholarship->name }} tidak akan diproses lagi, dan kamu tidak bisa melamar beasiswa ini lagi.</p>
            <form id="form-tarik" method="POST" action="{{ route('penerima.lamaran.tarik', $application->id) }}" class="mt-4">
                @csrf
                <x-textarea name="reason" label="Alasan (opsional)" rows="3">{{ old('reason') }}</x-textarea>
            </form>
            <x-slot:footer>
                <x-button type="button" variant="secondary" x-on:click="close()">Batal</x-button>
                <x-button variant="danger" form="form-tarik">Ya, tarik lamaran</x-button>
            </x-slot:footer>
        </x-modal>
    @endif
@endsection
