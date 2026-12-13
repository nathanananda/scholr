@extends('layouts.app')

@section('title', 'Pelamar · ' . $scholarship->name)

@section('content')

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-sm text-muted mb-5">
        <a href="{{ route('penyalur.pelamar.index') }}" class="hover:text-primary transition-colors">Manajemen Pelamar</a>
        <span class="material-symbols-rounded shrink-0 text-xs" aria-hidden="true">chevron_right</span>
        <span class="text-muted font-medium">{{ Str::limit($scholarship->name, 40) }}</span>
    </div>

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="font-display text-xl font-bold text-ink">{{ $scholarship->name }}</h1>
            <div class="flex flex-wrap items-center gap-3 mt-1.5">
                <span class="text-muted text-sm">Kuota: <span
                        class="font-semibold text-ink">{{ $scholarship->quota }}</span></span>
                <span class="text-muted">•</span>
                <span class="text-muted text-sm">Total Pelamar: <span
                        class="font-semibold text-ink">{{ $applications->count() }}</span></span>
            </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            {{-- Tombol Run SPK --}}
            @php
                $underReviewCount = $applications->where('status', 'under_review')->count();
                $submittedCount = $applications->where('status', 'submitted')->count();

                $canRunSpk = $underReviewCount >= 2 && $submittedCount === 0
                    && ! $scholarship->isFinalized() && ! $applications->contains('status', 'shortlisted');

                $spkDone =
                    $applications->whereNotNull('saw_rank')->count() > 0 &&
                    $applications->whereNotNull('smart_rank')->count() > 0;
            @endphp

            <x-button variant="ghost" :href="route('penyalur.pelamar.export', $scholarship->id)" data-no-skeleton>
                <x-icon name="download" /> Ekspor Excel
            </x-button>
            <x-button type="button" variant="secondary" x-data x-on:click="$dispatch('open-modal', 'pengumuman')">
                <x-icon name="campaign" /> Kirim pengumuman
            </x-button>

            @if ($spkDone)
                <a href="{{ route('penyalur.pelamar.ranking', $scholarship->id) }}"
                    class="inline-flex items-center gap-2 bg-primary hover:bg-primary-hover text-white text-sm font-medium px-4 py-2.5 rounded-xl transition-colors">
                    <span class="material-symbols-rounded shrink-0" aria-hidden="true">emoji_events</span> Lihat Ranking SPK
                </a>
            @endif

            @if ($canRunSpk)
                <form action="{{ route('penyalur.pelamar.runSpk', $scholarship->id) }}" method="POST"
                    onsubmit="return confirm('Jalankan perhitungan SAW & SMART untuk semua pelamar? Pastikan semua dokumen sudah diverifikasi.')">
                    @csrf
                    <button type="submit"
                        class="inline-flex items-center gap-2 bg-primary hover:bg-primary-hover text-white text-sm font-medium px-4 py-2.5 rounded-xl transition-colors">
                        <span class="material-symbols-rounded shrink-0" aria-hidden="true">calculate</span> Jalankan SPK
                    </button>
                </form>
            @endif
        </div>
    </div>

    {{-- Pengumuman ke semua pelamar (docs/penyalur.md §4.5) --}}
    <x-modal name="pengumuman" title="Kirim pengumuman ke semua pelamar" :show="$errors->has('title') || $errors->has('body')">
        <form method="POST" action="{{ route('penyalur.pelamar.broadcast', $scholarship->id) }}" class="flex flex-col gap-4">
            @csrf
            <p class="text-sm text-ink">Pesan ini dikirim ke {{ $applications->where('status', '!=', 'draft')->count() }} pelamar lewat notifikasi Scholr dan email. Pakai untuk kabar penting, mis. perubahan jadwal.</p>
            <x-field name="title" label="Judul" :value="old('title')" maxlength="120" required />
            <x-textarea name="body" label="Isi pengumuman" rows="5" maxlength="2000" required>{{ old('body') }}</x-textarea>
            <div class="flex justify-end gap-2">
                <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'pengumuman')">Batal</x-button>
                <x-button data-loading-text="Mengirim…">Kirim pengumuman</x-button>
            </div>
        </form>
    </x-modal>

    {{-- Alert --}}
    @if (session('success'))
        <div
            class="mb-4 flex items-center gap-3 bg-primary-soft border border-primary/30 text-primary rounded-xl px-4 py-3 text-sm">
            <span class="material-symbols-rounded shrink-0" aria-hidden="true">check_circle</span> {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="mb-4 flex items-center gap-3 bg-danger-soft border border-danger/30 text-danger rounded-xl px-4 py-3 text-sm">
            <span class="material-symbols-rounded shrink-0" aria-hidden="true">error</span> {{ session('error') }}
        </div>
    @endif

    {{-- Alasan SPK belum bisa dijalankan (design.md §10: disabled dengan alasan) --}}
    @if ($waitingCheck > 0 || $waitingRevision->isNotEmpty())
        <x-alert tone="warning" title="SPK belum bisa dijalankan" class="mb-4">
            <ul class="list-disc space-y-0.5 pl-4">
                @if ($waitingCheck > 0)
                    <li>{{ $waitingCheck }} lamaran masih perlu kamu cek dokumennya.</li>
                @endif
                @if ($waitingRevision->isNotEmpty())
                    <li>
                        {{ $waitingRevision->count() }} lamaran menunggu perbaikan dokumen dari pelamar.
                        Kalau tidak diperbaiki, lamarannya gugur otomatis setelah
                        {{ $latestRevisionDeadline?->translatedFormat('d M Y, H:i') }}.
                    </li>
                @endif
            </ul>
        </x-alert>
    @endif

    {{-- Tabel pelamar --}}
    @if ($applications->isEmpty())
        <div
            class="flex flex-col items-center justify-center py-20 text-center bg-surface rounded-2xl border border-line">
            <div class="w-14 h-14 bg-primary-soft rounded-2xl flex items-center justify-center mb-3">
                <span class="material-symbols-rounded shrink-0 text-primary text-xl" aria-hidden="true">inbox</span>
            </div>
            <p class="font-display font-semibold text-ink">Belum Ada Pelamar</p>
            <p class="text-muted text-sm mt-1">Belum ada penerima yang mengajukan lamaran untuk beasiswa ini.</p>
        </div>
    @else
        <div class="bg-surface rounded-2xl border border-line overflow-hidden">
            <div class="overflow-x-auto">
                <table id="tbl-pelamar" class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-line bg-subtle">
                            <th class="text-left px-5 py-3.5 font-semibold text-muted text-xs uppercase tracking-wide">#
                            </th>
                            <th class="text-left px-5 py-3.5 font-semibold text-muted text-xs uppercase tracking-wide">
                                Pelamar</th>
                            <th class="text-left px-5 py-3.5 font-semibold text-muted text-xs uppercase tracking-wide">
                                Dokumen</th>
                            <th class="text-left px-5 py-3.5 font-semibold text-muted text-xs uppercase tracking-wide">
                                Status</th>
                            <th class="text-left px-5 py-3.5 font-semibold text-muted text-xs uppercase tracking-wide">
                                Skor SAW</th>
                            <th class="text-left px-5 py-3.5 font-semibold text-muted text-xs uppercase tracking-wide">
                                Tanggal Lamar</th>
                            <th class="text-right px-5 py-3.5 font-semibold text-muted text-xs uppercase tracking-wide">
                                Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($applications as $i => $app)
                            <tr class="hover:bg-subtle transition-colors">
                                <td class="px-5 py-4 text-muted font-medium">{{ $i + 1 }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-8 h-8 rounded-full bg-primary-soft flex items-center justify-center flex-shrink-0">
                                            <span class="text-primary text-xs font-bold uppercase">
                                                {{ substr($app->user->name, 0, 2) }}
                                            </span>
                                        </div>
                                        <div>
                                            <p class="font-medium text-ink">{{ $app->user->name }}</p>
                                            <p class="text-muted text-xs">{{ $app->user->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    @php
                                        $totalDoc = $app->doc_total_required;
                                        $approvedDoc = $app->doc_approved;
                                        $rejectedDoc = $app->doc_rejected;
                                    @endphp
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 max-w-[80px] h-1.5 bg-subtle rounded-full overflow-hidden">
                                            <div class="h-full bg-primary rounded-full transition-all"
                                                style="width: {{ $totalDoc > 0 ? ($approvedDoc / $totalDoc) * 100 : 0 }}%">
                                            </div>
                                        </div>
                                        <span
                                            class="text-xs text-muted">{{ $approvedDoc }}/{{ $totalDoc }}</span>
                                        @if ($rejectedDoc > 0)
                                            <span class="text-xs text-danger font-medium">{{ $rejectedDoc }}
                                                perlu diperbaiki</span>
                                        @endif
                                    </div>
                                    @if ($app->status === 'submitted' && $app->next_revision_deadline)
                                        <p class="mt-1 text-xs text-muted">
                                            Tenggat {{ $app->next_revision_deadline->translatedFormat('d M, H:i') }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <x-status-chip type="application" :status="$app->status" />
                                </td>
                                <td class="px-5 py-4">
                                    @if ($app->saw_score !== null)
                                        <div class="flex items-center gap-1.5">
                                            <span
                                                class="font-display font-bold text-primary">{{ number_format($app->saw_score, 4) }}</span>
                                            <span class="text-xs text-muted">#{{ $app->saw_rank }}</span>
                                        </div>
                                    @else
                                        <span class="text-muted text-xs">Belum dihitung</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-muted text-xs">
                                    {{ $app->created_at->format('d M Y') }}
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('penyalur.pelamar.detail', [$scholarship->id, $app->id]) }}"
                                        class="inline-flex items-center gap-1.5 text-xs font-medium text-primary hover:text-ink hover:bg-primary-soft px-3 py-1.5 rounded-lg transition-all">
                                        <span class="material-symbols-rounded shrink-0" aria-hidden="true">visibility</span> Detail
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

@endsection

@push('head')
    {{-- DataTables butuh jQuery; hanya dimuat di halaman yang memakainya (design.md §11). Dimuat di head karena script inisialisasi halaman jalan sebelum stack scripts. --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.8/css/dataTables.dataTables.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://cdn.datatables.net/2.3.8/js/dataTables.js"></script>
@endpush

@section('script')
    <script>
        $(document).ready(function() {
            $('#tbl-pelamar').DataTable({
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                    paginate: {
                        previous: "‹",
                        next: "›"
                    },
                    emptyTable: "Tidak ada data",
                },
                columnDefs: [{
                    orderable: false,
                    targets: [2, 6]
                }],
            });
        });
    </script>
@endsection
