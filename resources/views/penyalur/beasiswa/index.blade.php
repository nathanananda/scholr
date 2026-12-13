@extends('layouts.app')

@section('content')
    <div class="container mx-auto px-4 py-4">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
            <div>
                <h2 class="text-2xl font-bold text-ink tracking-tight">
                    {{ $showArchived ? 'Arsip Beasiswa' : 'Master Data Beasiswa' }}
                </h2>
                <p class="text-sm text-muted mt-1">
                    @if ($showArchived)
                        Beasiswa yang kamu arsipkan. Tidak tampil untuk pelamar, datanya tetap tersimpan.
                        <x-text-link :href="route('penyalur.beasiswa')" class="underline">Kembali ke daftar utama</x-text-link>
                    @else
                        Kelola program dan kuota beasiswa yang sedang berjalan.
                        @if ($archivedCount > 0)
                            <x-text-link :href="route('penyalur.beasiswa', ['arsip' => 1])" class="underline">Lihat arsip ({{ $archivedCount }})</x-text-link>
                        @endif
                    @endif
                </p>
            </div>
            <a href="{{ route('penyalur.beasiswa.create') }}"
                class="bg-primary hover:bg-primary-hover text-white font-medium py-2.5 px-4 rounded-lg shadow-sm transition duration-150 ease-in-out flex items-center gap-2">
                <span class="material-symbols-rounded shrink-0 text-sm" aria-hidden="true">add</span> Tambah Beasiswa
            </a>
        </div>

        {{-- Flash message --}}
        @if (session('success'))
            <div
                class="mb-4 flex items-center gap-3 bg-primary-soft border border-primary/30 text-primary rounded-xl px-5 py-3 text-sm">
                <span class="material-symbols-rounded shrink-0 text-primary" aria-hidden="true">check_circle</span>
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <x-alert tone="danger" class="mb-4">{{ session('error') }}</x-alert>
        @endif

        <div class="bg-surface rounded-xl shadow-sm border border-line overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse" id="myTable">
                    <thead>
                        <tr
                            class="bg-subtle border-b border-line text-xs font-semibold text-muted uppercase tracking-wider">
                            <th class="px-6 py-4">Nama Beasiswa</th>
                            <th class="px-6 py-4">Periode Pendaftaran</th>
                            <th class="px-6 py-4">Kuota</th>
                            <th class="px-6 py-4">Status</th>
                            <th class="px-6 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line text-sm text-ink">

                        @forelse ($scholarships as $scholarship)
                            @php
                                $categoryIcon = match ($scholarship->category) {
                                    'Prestasi' => [
                                        'icon' => 'school',
                                        'bg' => 'bg-primary-soft',
                                        'text' => 'text-primary',
                                    ],
                                    'Sosial' => [
                                        'icon' => 'workspace_premium',
                                        'bg' => 'bg-warning-soft',
                                        'text' => 'text-warning',
                                    ],
                                    'Internal' => [
                                        'icon' => 'account_balance',
                                        'bg' => 'bg-info-soft',
                                        'text' => 'text-info',
                                    ],
                                    'Eksternal' => [
                                        'icon' => 'public',
                                        'bg' => 'bg-primary-soft',
                                        'text' => 'text-primary',
                                    ],
                                    default => [
                                        'icon' => 'receipt_long',
                                        'bg' => 'bg-subtle',
                                        'text' => 'text-muted',
                                    ],
                                };

                                $statusBadge = match ($scholarship->status) {
                                    'Draft' => [
                                        'label' => 'Draft',
                                        'bg' => 'bg-subtle',
                                        'text' => 'text-ink',
                                        'border' => 'border-line',
                                        'dot' => 'bg-line-strong',
                                    ],
                                    'Aktif' => [
                                        'label' => 'Aktif',
                                        'bg' => 'bg-primary-soft',
                                        'text' => 'text-primary',
                                        'border' => 'border-primary/30',
                                        'dot' => 'bg-primary',
                                    ],
                                    'Seleksi' => [
                                        'label' => 'Tahap Seleksi (SAW)',
                                        'bg' => 'bg-warning-soft',
                                        'text' => 'text-warning',
                                        'border' => 'border-sun',
                                        'dot' => 'bg-sun',
                                    ],
                                    'Selesai' => [
                                        'label' => 'Selesai',
                                        'bg' => 'bg-subtle',
                                        'text' => 'text-ink',
                                        'border' => 'border-line',
                                        'dot' => 'bg-line-strong',
                                    ],
                                    'Ditangguhkan' => [
                                        'label' => 'Ditangguhkan admin',
                                        'bg' => 'bg-danger-soft',
                                        'text' => 'text-danger',
                                        'border' => 'border-danger-soft',
                                        'dot' => 'bg-danger',
                                    ],
                                    'Diarsipkan' => [
                                        'label' => 'Diarsipkan',
                                        'bg' => 'bg-neutral-soft',
                                        'text' => 'text-neutral',
                                        'border' => 'border-line',
                                        'dot' => 'bg-neutral',
                                    ],
                                    default => [
                                        'label' => $scholarship->status,
                                        'bg' => 'bg-subtle',
                                        'text' => 'text-ink',
                                        'border' => 'border-line',
                                        'dot' => 'bg-line-strong',
                                    ],
                                };
                                // Draft yang sedang/pernah direview admin (mode moderasi "sebelum tayang").
                                if ($scholarship->status === 'Draft' && $scholarship->review_status === 'menunggu') {
                                    $statusBadge = ['label' => 'Menunggu review', 'bg' => 'bg-info-soft', 'text' => 'text-info', 'border' => 'border-info-soft', 'dot' => 'bg-info'];
                                } elseif ($scholarship->status === 'Draft' && $scholarship->review_status === 'ditolak') {
                                    $statusBadge = ['label' => 'Perlu diperbaiki', 'bg' => 'bg-warning-soft', 'text' => 'text-warning', 'border' => 'border-warning-soft', 'dot' => 'bg-warning'];
                                }
                            @endphp

                            <tr class="hover:bg-subtle transition duration-150">

                                {{-- Nama & Kategori --}}
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-10 h-10 {{ $categoryIcon['bg'] }} rounded-lg flex items-center justify-center {{ $categoryIcon['text'] }}">
                                            <span class="material-symbols-rounded shrink-0 text-lg" aria-hidden="true">{{ $categoryIcon['icon'] }}</span>
                                        </div>
                                        <div>
                                            <span class="font-semibold text-ink block">{{ $scholarship->name }}</span>
                                            <span class="text-xs text-muted">Kategori:
                                                {{ $scholarship->category }}</span>
                                        </div>
                                    </div>
                                </td>

                                {{-- Periode --}}
                                <td class="px-6 py-4">
                                    <div class="flex flex-col">
                                        @if ($scholarship->status === 'Selesai')
                                            <span class="font-medium text-muted">Selesai pada</span>
                                            <span class="text-xs text-muted">
                                                {{ \Carbon\Carbon::parse($scholarship->end_date)->format('d M Y') }}
                                            </span>
                                        @else
                                            <span class="font-medium text-ink">
                                                {{ \Carbon\Carbon::parse($scholarship->start_date)->format('d M Y') }}
                                            </span>
                                            @if ($scholarship->status === 'Seleksi')
                                                <span class="text-xs text-danger font-medium">Pendaftaran Ditutup</span>
                                            @else
                                                <span class="text-xs text-muted">
                                                    s/d {{ \Carbon\Carbon::parse($scholarship->end_date)->format('d M Y') }}
                                                </span>
                                            @endif
                                        @endif
                                    </div>
                                </td>

                                {{-- Kuota --}}
                                <td class="px-6 py-4">
                                    <div
                                        class="flex items-center gap-1 {{ $scholarship->status === 'Selesai' ? 'text-muted' : '' }}">
                                        <span class="font-semibold text-ink">{{ $scholarship->quota }}</span>
                                        <span class="text-muted">orang</span>
                                    </div>
                                </td>

                                {{-- Status --}}
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-full text-xs font-medium
                                        {{ $statusBadge['bg'] }} {{ $statusBadge['text'] }} border {{ $statusBadge['border'] }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $statusBadge['dot'] }}"></span>
                                        {{ $statusBadge['label'] }}
                                    </span>
                                </td>

                                {{-- Aksi --}}
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">

                                        @if ($scholarship->status === 'Seleksi')
                                            <a href="{{ route('penyalur.pelamar.show', $scholarship->id) }}" title="Hitung SPK"
                                                class="bg-primary-soft text-primary hover:bg-primary-soft font-medium text-xs py-1.5 px-3 rounded-md transition flex items-center gap-1">
                                                <span class="material-symbols-rounded shrink-0" aria-hidden="true">calculate</span> Hitung SPK
                                            </a>
                                        @endif

                                        @if ($scholarship->status === 'Selesai')
                                            <a href="{{ route('penyalur.pelamar.ranking', $scholarship->id) }}" title="Lihat hasil seleksi"
                                                class="text-muted hover:text-ink font-medium text-xs py-1.5 px-3 border border-line-strong rounded-md hover:bg-subtle transition flex items-center gap-1 ml-auto">
                                                <span class="material-symbols-rounded shrink-0" aria-hidden="true">leaderboard</span> Hasil seleksi
                                            </a>
                                        @endif

                                        @if (in_array($scholarship->status, ['Draft', 'Aktif']))
                                            <a href="{{ route('penyalur.beasiswa.criteria', $scholarship->id) }}"
                                                title="Atur Kriteria SPK"
                                                class="p-2 text-warning hover:bg-warning-soft rounded-lg transition">
                                                <span class="material-symbols-rounded shrink-0" aria-hidden="true">tune</span>
                                            </a>
                                        @endif

                                        @if (!in_array($scholarship->status, ['Selesai', 'Diarsipkan', 'Ditangguhkan']))
                                            <a href="{{ route('penyalur.beasiswa.edit', $scholarship->id) }}"
                                                title="Edit Beasiswa"
                                                class="p-2 text-info hover:bg-info-soft rounded-lg transition">
                                                <span class="material-symbols-rounded shrink-0" aria-hidden="true">edit</span>
                                            </a>
                                        @endif

                                        {{-- Beasiswa berpelamar tidak bisa dihapus (docs/penyalur.md §3.4) --}}
                                        @if ($scholarship->status === 'Draft' && $scholarship->applications_count === 0)
                                            <form action="{{ route('penyalur.beasiswa.destroy', $scholarship->id) }}"
                                                method="POST"
                                                onsubmit="return confirm('Hapus beasiswa ini? Semua kriteria dan dokumen syaratnya ikut terhapus.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Hapus"
                                                    class="p-2 text-danger hover:bg-danger-soft rounded-lg transition">
                                                    <span class="material-symbols-rounded shrink-0" aria-hidden="true">delete</span>
                                                </button>
                                            </form>
                                        @endif

                                        <a href="{{ route('penyalur.beasiswa.show', $scholarship->id) }}"
                                            title="Lihat Detail"
                                            class="p-2 text-muted hover:bg-subtle rounded-lg transition">
                                            <span class="material-symbols-rounded shrink-0" aria-hidden="true">visibility</span>
                                        </a>

                                    </div>
                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-16 text-center">
                                    <div class="flex flex-col items-center gap-3 text-muted">
                                        <span class="material-symbols-rounded shrink-0 text-4xl" aria-hidden="true">folder_open</span>
                                        @if ($showArchived)
                                            <p class="text-sm font-medium">Belum ada beasiswa yang diarsipkan</p>
                                        @else
                                            <p class="text-sm font-medium">Belum ada data beasiswa</p>
                                            <a href="{{ route('penyalur.beasiswa.create') }}"
                                                class="text-primary hover:underline text-xs font-medium">
                                                + Tambah beasiswa pertama
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse

                    </tbody>
                </table>
            </div>
        </div>
    </div>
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
            $('#myTable').DataTable({
                language: {
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ data",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                    infoEmpty: "Tidak ada data tersedia",
                    infoFiltered: "(difilter dari _MAX_ total data)",
                    zeroRecords: "Tidak ada data yang cocok",
                    paginate: {
                        first: "Pertama",
                        last: "Terakhir",
                        next: "Selanjutnya",
                        previous: "Sebelumnya",
                    },
                },
                columnDefs: [{
                    orderable: false,
                    targets: [3, 4]
                }]
            });
        });
    </script>
@endsection
