@extends('layouts.app')

@section('title', 'Detail Pelamar · ' . $application->user->name)

@section('content')

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-sm text-muted mb-5">
        <a href="{{ route('penyalur.pelamar.index') }}" class="hover:text-primary transition-colors">Manajemen Pelamar</a>
        <span class="material-symbols-rounded shrink-0 text-xs" aria-hidden="true">chevron_right</span>
        <a href="{{ route('penyalur.pelamar.show', $scholarship->id) }}" class="hover:text-primary transition-colors">
            {{ Str::limit($scholarship->name, 30) }}
        </a>
        <span class="material-symbols-rounded shrink-0 text-xs" aria-hidden="true">chevron_right</span>
        <span class="text-muted font-medium">{{ $application->user->name }}</span>
    </div>

    {{-- Alert --}}
    @if (session('success'))
        <x-alert tone="success" class="mb-4">{{ session('success') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert tone="danger" class="mb-4">{{ session('error') }}</x-alert>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- ========== Kolom Kiri: Profil Pelamar ========== --}}
        <div class="lg:col-span-1 flex flex-col gap-4">

            {{-- Kartu profil --}}
            <div class="bg-surface rounded-2xl border border-line p-5">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-12 h-12 rounded-2xl bg-primary-soft flex items-center justify-center flex-shrink-0">
                        <span class="font-display text-primary font-bold text-lg uppercase">
                            {{ substr($application->user->name, 0, 2) }}
                        </span>
                    </div>
                    <div>
                        <p class="font-display font-bold text-ink">{{ $application->user->name }}</p>
                        <p class="text-muted text-xs">{{ $application->user->email }}</p>
                    </div>
                </div>

                @php $profile = $application->user->penerimaProfile; @endphp

                @if ($profile)
                    <div class="space-y-2.5 text-sm">
                        <div class="flex justify-between">
                            <span class="text-muted">Jenjang</span>
                            <span
                                class="font-medium text-ink">{{ strtoupper($profile->education_level ?? 'Belum diisi') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted">Institusi</span>
                            <span
                                class="font-medium text-ink text-right max-w-[60%]">{{ $profile->institution ?? 'Belum diisi' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted">IPK</span>
                            <span class="font-medium text-ink">{{ $profile->gpa ?? 'Belum diisi' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted">Semester</span>
                            <span class="font-medium text-ink">{{ $profile->semester ?? 'Belum diisi' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted">Penghasilan OT</span>
                            <span class="font-medium text-ink">
                                Rp {{ number_format($profile->parent_income ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                @else
                    <p class="text-muted text-sm">Data profil tidak tersedia.</p>
                @endif
            </div>

            {{-- Status lamaran --}}
            @php
                // Dokumen bisa diputuskan & lamaran bisa digugurkan selama belum ada keputusan akhir
                $canDecide = in_array($application->status, \App\Models\Application::DISQUALIFIABLE_STATUSES, true)
                    && !$scholarship->isSuspended();
            @endphp
            <x-card title="Status lamaran">
                <div class="space-y-3">
                    <x-status-chip type="application" :status="$application->status" />
                    <p class="text-sm text-muted">Diajukan {{ $application->created_at->translatedFormat('d M Y, H:i') }}</p>

                    @if ($application->status === 'disqualified')
                        <x-alert tone="danger" title="Gugur administrasi">
                            {{ $application->disqualified_reason }}
                            @if ($application->disqualified_at)
                                <span class="block">Sejak {{ $application->disqualified_at->translatedFormat('d M Y, H:i') }}.</span>
                            @endif
                        </x-alert>
                    @endif

                    @if ($application->saw_score !== null)
                        <dl class="space-y-1 border-t border-line pt-3 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-muted">Skor SAW</dt>
                                <dd class="font-semibold text-ink">{{ number_format($application->saw_score, 4) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-muted">Ranking</dt>
                                <dd class="font-semibold text-ink">#{{ $application->saw_rank }}</dd>
                            </div>
                        </dl>
                    @endif

                    @if ($canDecide)
                        <div class="border-t border-line pt-3">
                            <x-button type="button" variant="ghost" class="w-full" x-data
                                x-on:click="$dispatch('open-modal', 'gugurkan-lamaran')">
                                <x-icon name="block" size="20" /> Gugurkan lamaran
                            </x-button>
                            <p class="mt-1 text-xs text-muted">
                                Untuk kasus seperti dokumen palsu. Lamaran yang tenggat perbaikannya lewat gugur otomatis.
                            </p>
                        </div>
                    @endif

                    {{-- Laporkan pelamar ke admin (docs/penyalur.md §4.2) --}}
                    <div class="border-t border-line pt-3">
                        <x-text-link :href="route('laporan.create', ['kategori' => 'dokumen_palsu', 'objek' => $application->id])" class="text-sm">
                            Laporkan dugaan dokumen palsu ke admin
                        </x-text-link>
                    </div>
                </div>
            </x-card>

        </div>

        {{-- ========== Kolom Kanan: Dokumen + Kriteria ========== --}}
        <div class="lg:col-span-2 flex flex-col gap-5">

            {{-- Dokumen persyaratan: daftar di kiri, pratinjau + keputusan di kanan (design.md §8, docs/penyalur.md §4.2) --}}
            <x-card title="Dokumen persyaratan" padding="none"
                description="Pilih dokumen untuk melihat isinya, lalu tandai valid atau perlu diperbaiki.">
                @if ($application->documents->isEmpty())
                    <div class="p-4 sm:p-5">
                        <x-empty-state title="Belum ada dokumen" icon="description">
                            Pelamar ini belum mengupload dokumen apa pun.
                        </x-empty-state>
                    </div>
                @else
                    <div x-data="{ active: {{ $application->documents->first()->id }} }"
                        class="grid xl:grid-cols-[minmax(0,16rem)_minmax(0,1fr)]">

                        {{-- Daftar dokumen --}}
                        <ul class="space-y-1 border-b border-line p-2 xl:border-b-0 xl:border-r">
                            @foreach ($application->documents as $doc)
                                <li>
                                    <button type="button" x-on:click="active = {{ $doc->id }}"
                                        x-bind:aria-current="active === {{ $doc->id }} ? 'true' : 'false'"
                                        x-bind:class="active === {{ $doc->id }} ? 'bg-primary-soft' : 'hover:bg-subtle'"
                                        class="flex min-h-11 w-full flex-col items-start gap-1 rounded-control px-3 py-2 text-left">
                                        <span class="text-sm font-semibold text-ink">{{ $doc->template->name }}</span>
                                        <span class="flex flex-wrap items-center gap-1.5">
                                            <x-status-chip type="document" :status="$doc->status" />
                                            <span class="text-xs text-muted">{{ $doc->template->is_required ? 'Wajib' : 'Opsional' }}</span>
                                        </span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>

                        {{-- Pratinjau dokumen yang dipilih --}}
                        <div class="min-w-0 p-4 sm:p-5">
                            @foreach ($application->documents as $doc)
                                <section x-show="active === {{ $doc->id }}" x-cloak class="space-y-4"
                                    aria-label="{{ $doc->template->name }}">

                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <h3 class="text-base font-semibold text-ink">{{ $doc->template->name }}</h3>
                                            @if ($doc->original_filename)
                                                <p class="mt-0.5 break-all text-sm text-muted">{{ $doc->original_filename }}</p>
                                            @endif
                                        </div>
                                        <x-status-chip type="document" :status="$doc->status" />
                                    </div>

                                    @if ($doc->status === 'rejected')
                                        <x-alert tone="danger" title="Menunggu perbaikan dari pelamar">
                                            @if ($doc->rejection_note)
                                                Catatanmu: {{ $doc->rejection_note }}
                                            @endif
                                            @if ($doc->revision_deadline)
                                                <span class="block">
                                                    {{ $doc->revision_deadline->isFuture() ? 'Tenggat upload ulang' : 'Tenggat sudah lewat sejak' }}
                                                    {{ $doc->revision_deadline->translatedFormat('d M Y, H:i') }}.
                                                </span>
                                            @endif
                                        </x-alert>
                                    @endif

                                    @if (!$doc->file_url)
                                        <p class="text-sm text-muted">Pelamar belum mengupload file untuk dokumen ini.</p>
                                    @else
                                        {{-- Pratinjau dimuat hanya saat dokumen dipilih, dengan skeleton selama loading --}}
                                        <template x-if="active === {{ $doc->id }}">
                                            <div x-data="{ loaded: false, failed: false }" class="relative">
                                                @if ($doc->preview_type === 'pdf')
                                                    <x-skeleton x-show="!loaded" class="absolute inset-0 h-full w-full rounded-control" />
                                                    <iframe src="{{ $doc->file_url }}" title="Pratinjau {{ $doc->template->name }}"
                                                        x-on:load="loaded = true"
                                                        class="h-[28rem] w-full rounded-control border border-line bg-surface sm:h-[36rem]"></iframe>
                                                @elseif ($doc->preview_type === 'image')
                                                    <x-skeleton x-show="!loaded && !failed" class="h-80 w-full rounded-control" />
                                                    <img src="{{ $doc->file_url }}" alt="Pratinjau {{ $doc->template->name }}"
                                                        x-show="loaded" x-on:load="loaded = true" x-on:error="failed = true"
                                                        class="max-h-[36rem] w-full rounded-control border border-line bg-surface object-contain">
                                                    <p x-show="failed" class="text-sm text-danger">
                                                        Gambar tidak bisa dimuat. Coba buka di tab baru.
                                                    </p>
                                                @else
                                                    <p class="rounded-control bg-subtle p-4 text-sm text-muted">
                                                        Format file ini tidak bisa ditampilkan di halaman. Buka di tab baru untuk memeriksanya.
                                                    </p>
                                                @endif
                                            </div>
                                        </template>

                                        <x-text-link :href="$doc->file_url" target="_blank" rel="noopener" data-no-skeleton
                                            class="inline-flex min-h-11 items-center gap-1 text-sm">
                                            <x-icon name="open_in_new" size="16" /> Buka di tab baru
                                        </x-text-link>

                                        {{-- Log akses dokumen (docs/penyalur.md §4.7) --}}
                                        @if ($doc->accessLogs->isNotEmpty())
                                            @php $lastAccess = $doc->accessLogs->first(); @endphp
                                            <p class="text-xs text-muted">
                                                Dibuka {{ $doc->accessLogs->count() }} kali. Terakhir oleh {{ $lastAccess->user?->name ?? 'akun dihapus' }},
                                                {{ $lastAccess->accessed_at->diffForHumans() }}.
                                            </p>
                                        @endif
                                    @endif

                                    {{-- Keputusan --}}
                                    @if ($canDecide && $doc->file_path)
                                        <div class="flex flex-wrap gap-2 border-t border-line pt-4">
                                            @if ($doc->status !== 'approved')
                                                <form action="{{ route('penyalur.pelamar.document.approve', $doc->id) }}" method="POST">
                                                    @csrf
                                                    <x-button>
                                                        <x-icon name="check_circle" size="20" /> Valid
                                                    </x-button>
                                                </form>
                                            @endif
                                            @if ($doc->status !== 'rejected')
                                                <x-button type="button" variant="secondary"
                                                    data-doc-id="{{ $doc->id }}" data-doc-name="{{ $doc->template->name }}"
                                                    onclick="openRejectModal(this.dataset.docId, this.dataset.docName)">
                                                    Perlu diperbaiki
                                                </x-button>
                                            @endif
                                        </div>
                                    @endif
                                </section>
                            @endforeach
                        </div>
                    </div>
                @endif
            </x-card>

            {{-- Nilai Kriteria SAW --}}
            <div class="bg-surface rounded-2xl border border-line overflow-hidden">
                <div class="px-5 py-4 border-b border-line">
                    <h2 class="font-display font-bold text-ink">Nilai Kriteria SAW</h2>
                    <p class="text-muted text-xs mt-0.5">Nilai yang diisi pelamar untuk setiap kriteria penilaian.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-subtle border-b border-line">
                                <th
                                    class="text-left px-5 py-3 text-xs font-semibold text-muted uppercase tracking-wide">
                                    Kriteria</th>
                                <th
                                    class="text-left px-5 py-3 text-xs font-semibold text-muted uppercase tracking-wide">
                                    Tipe</th>
                                <th
                                    class="text-left px-5 py-3 text-xs font-semibold text-muted uppercase tracking-wide">
                                    Bobot</th>
                                <th
                                    class="text-right px-5 py-3 text-xs font-semibold text-muted uppercase tracking-wide">
                                    Nilai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($scholarship->criteria as $criteria)
                                @php
                                    $val = $application->criteriaValues->firstWhere('criteria_id', $criteria->id);
                                @endphp
                                <tr class="hover:bg-subtle">
                                    <td class="px-5 py-3 font-medium text-ink">
                                        {{ $criteria->name }}
                                        @if ($criteria->proofDocument)
                                            <span class="block text-xs font-normal text-muted">Cocokkan dengan {{ $criteria->proofDocument->name }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3">
                                        @if ($criteria->type === 'Benefit')
                                            <span
                                                class="text-xs bg-primary-soft text-primary font-semibold px-2 py-0.5 rounded-full">Benefit</span>
                                        @else
                                            <span
                                                class="text-xs bg-danger-soft text-danger font-semibold px-2 py-0.5 rounded-full">Cost</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-muted">{{ $criteria->weight / 1 }}%</td>
                                    <td class="px-5 py-3 text-right font-display font-bold text-ink">
                                        {{ $val ? $val->value : 'Belum diisi' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    {{-- Modal: dokumen perlu diperbaiki (catatan wajib + tenggat, docs/penyalur.md §4.2) --}}
    @php
        $rejectTemplates = [
            'Foto buram' => 'Foto dokumennya buram, tulisannya tidak terbaca. Upload ulang dengan foto atau scan yang lebih jelas.',
            'Sudah tidak berlaku' => 'Dokumen ini sudah tidak berlaku. Upload versi yang masih berlaku.',
            'Bukan dokumen yang diminta' => 'File yang kamu upload bukan dokumen yang diminta. Cek lagi nama dokumennya, lalu upload ulang.',
            'Terpotong' => 'Ada halaman atau bagian dokumen yang terpotong. Upload ulang versi lengkapnya.',
            'Nama tidak sesuai' => 'Nama di dokumen tidak sama dengan nama di profilmu. Upload dokumen atas nama kamu sendiri.',
        ];
        $revisionOptions = collect(\App\Models\ApplicationDocument::REVISION_DAY_OPTIONS)
            ->mapWithKeys(fn ($d) => [$d => "{$d} hari (sampai " . now()->addDays($d)->translatedFormat('d M') . ', 23:59)']);
        $oldRejectDoc = $application->documents->firstWhere('id', (int) old('reject_doc_id'));
    @endphp
    <x-modal name="tolak-dokumen" title="Minta pelamar memperbaiki dokumen"
        :show="$errors->hasAny(['note', 'revision_days']) && $oldRejectDoc">
        <form id="form-reject" method="POST"
            action="{{ $oldRejectDoc ? route('penyalur.pelamar.document.reject', $oldRejectDoc->id) : '' }}" class="space-y-4">
            @csrf
            <input type="hidden" name="reject_doc_id" id="reject-doc-id" value="{{ old('reject_doc_id') }}">
            <p class="text-sm">
                Dokumen: <strong id="reject-doc-name" class="text-ink">{{ $oldRejectDoc?->template->name }}</strong>.
                Pelamar bakal melihat catatanmu dan bisa upload ulang sampai tenggat. Kalau lewat, lamarannya gugur otomatis.
            </p>

            <fieldset class="min-w-0">
                <legend class="mb-1.5 text-sm font-semibold text-ink">Pakai alasan yang sering dipakai</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach ($rejectTemplates as $label => $text)
                        <x-button type="button" variant="secondary" data-template="{{ $text }}"
                            onclick="useRejectTemplate(this)">{{ $label }}</x-button>
                    @endforeach
                </div>
            </fieldset>

            <x-textarea name="note" id="reject-note" label="Catatan untuk pelamar" rows="3" required maxlength="500"
                placeholder="Contoh: Foto KTP terpotong di bagian bawah, upload ulang versi lengkapnya.">{{ old('note') }}</x-textarea>

            <x-select name="revision_days" label="Tenggat upload ulang" :options="$revisionOptions"
                :selected="old('revision_days', \App\Models\ApplicationDocument::DEFAULT_REVISION_DAYS)" />
        </form>
        <x-slot:footer>
            <x-button type="button" variant="secondary" x-on:click="close()">Batal</x-button>
            <x-button form="form-reject" variant="danger">Kirim permintaan perbaikan</x-button>
        </x-slot:footer>
    </x-modal>

    {{-- Modal: gugurkan lamaran manual --}}
    @if ($canDecide)
        <x-modal name="gugurkan-lamaran" title="Gugurkan lamaran {{ $application->user->name }}?" :show="$errors->has('reason')">
            <form id="form-disqualify" method="POST" action="{{ route('penyalur.pelamar.disqualify', $application->id) }}"
                class="space-y-4">
                @csrf
                <p class="text-sm">
                    Lamaran ini dikeluarkan dari seleksi dan tidak ikut dihitung SPK. Pelamar bakal membaca alasan yang kamu tulis.
                    Keputusan ini tidak bisa dibatalkan.
                </p>
                <x-textarea name="reason" label="Alasan" rows="3" required maxlength="1000"
                    placeholder="Contoh: Surat keterangan tidak mampu terbukti bukan atas nama pelamar.">{{ old('reason') }}</x-textarea>
            </form>
            <x-slot:footer>
                <x-button type="button" variant="secondary" x-on:click="close()">Batal</x-button>
                <x-button form="form-disqualify" variant="danger">Gugurkan lamaran</x-button>
            </x-slot:footer>
        </x-modal>
    @endif

@endsection

@section('script')
    <script>
        function openRejectModal(docId, docName) {
            const base = "{{ url('penyalur/pelamar/document') }}";
            document.getElementById('form-reject').action = `${base}/${docId}/reject`;
            document.getElementById('reject-doc-id').value = docId;
            document.getElementById('reject-doc-name').textContent = docName;
            window.dispatchEvent(new CustomEvent('open-modal', { detail: 'tolak-dokumen' }));
        }

        // Template ditambahkan di baris baru kalau catatan sudah berisi, supaya tulisan penyalur tidak hilang
        function useRejectTemplate(button) {
            const note = document.getElementById('reject-note');
            const text = button.dataset.template;
            note.value = note.value.trim() ? `${note.value.trim()}\n${text}` : text;
            note.focus();
        }
    </script>
@endsection
