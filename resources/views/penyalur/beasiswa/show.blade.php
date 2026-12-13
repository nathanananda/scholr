@extends('layouts.app')

@section('content')
    <div class="container mx-auto px-4 py-4">

        {{-- Header --}}
        <div class="flex items-start justify-between gap-4 mb-6">
            <div class="flex items-center gap-3">
                <a href="{{ route('penyalur.beasiswa') }}"
                    class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-line bg-surface text-muted hover:bg-subtle hover:text-ink transition shadow-sm">
                    <span class="material-symbols-rounded shrink-0 text-xs" aria-hidden="true">chevron_left</span>
                </a>
                <div>
                    <h2 class="text-xl font-bold text-ink leading-tight">Detail Beasiswa</h2>
                    <p class="text-sm text-muted mt-0.5">Informasi lengkap & kriteria penilaian</p>
                </div>
            </div>

            {{-- Aksi cepat --}}
            <div class="flex flex-wrap items-center justify-end gap-2">
                <x-button variant="ghost" :href="route('penyalur.beasiswa.preview', $scholarship->id)">
                    <x-icon name="visibility" /> Pratinjau
                </x-button>
                <form method="POST" action="{{ route('penyalur.beasiswa.duplicate', $scholarship->id) }}">
                    @csrf
                    <x-button variant="ghost" data-loading-text="Menyalin…"><x-icon name="content_copy" /> Duplikat</x-button>
                </form>
                @if (!in_array($scholarship->status, ['Selesai', 'Ditangguhkan', 'Diarsipkan']))
                    <x-button variant="secondary" :href="route('penyalur.beasiswa.edit', $scholarship->id)">
                        <x-icon name="edit" /> Edit
                    </x-button>
                @endif
                @if (in_array($scholarship->status, ['Draft', 'Aktif']))
                    <x-button :href="route('penyalur.beasiswa.criteria', $scholarship->id)">
                        <x-icon name="tune" /> Atur kriteria
                    </x-button>
                @endif
            </div>
        </div>

        @if (session('success'))
            <x-alert tone="success" class="mb-6">{{ session('success') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert tone="danger" class="mb-6">{{ session('error') }}</x-alert>
        @endif

        @if ($scholarship->isArchived())
            <x-alert tone="info" icon="inventory_2" title="Beasiswa ini diarsipkan" class="mb-6">
                Tidak tampil untuk pelamar dan tidak muncul di daftar utama. Data lamaran dan hasil seleksinya tetap tersimpan.
            </x-alert>
        @elseif ($scholarship->isSuspended())
            <x-alert tone="danger" title="Beasiswa ini lagi ditangguhkan admin Scholr" class="mb-6">
                Selama ditangguhkan, beasiswa ini tidak tampil untuk pelamar dan belum bisa kamu ubah atau seleksi.
                Alasan: {{ $scholarship->takedown_reason }}
            </x-alert>
            <p class="-mt-4 mb-6 text-sm text-muted">
                Merasa beasiswamu tidak melanggar aturan?
                <x-text-link :href="route('laporan.create', ['kategori' => 'banding_penangguhan'])" class="underline">Ajukan banding</x-text-link>
            </p>
        @elseif ($scholarship->isAwaitingReview())
            <x-alert tone="info" title="Menunggu review admin Scholr" class="mb-6">
                Beasiswa ini tayang otomatis setelah disetujui admin. Kamu tetap bisa mengubahnya selama menunggu.
            </x-alert>
        @elseif ($scholarship->review_status === 'ditolak')
            <x-alert tone="warning" title="Admin Scholr belum menyetujui beasiswa ini" class="mb-6">
                Perbaiki dulu sesuai catatan admin, lalu klik Terbitkan lagi untuk mengirim ulang.
                Catatan admin: {{ $scholarship->review_note }}
            </x-alert>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- Kiri: Detail Beasiswa --}}
            <div class="lg:col-span-2 space-y-5">

                {{-- Card Utama --}}
                <div class="bg-surface rounded-2xl border border-line shadow-sm overflow-hidden">

                    {{-- Banner atas dengan warna sesuai status --}}
                    @php
                        $bannerColor = match ($scholarship->status) {
                            'Aktif' => 'from-primary to-primary',
                            'Seleksi' => 'from-primary to-primary',
                            'Selesai' => 'from-ink to-ink',
                            default => 'from-primary to-primary',
                        };
                        $categoryIcon = match ($scholarship->category) {
                            'Prestasi' => 'school',
                            'Sosial' => 'volunteer_activism',
                            'Internal' => 'account_balance',
                            'Eksternal' => 'public',
                            default => 'workspace_premium',
                        };
                    @endphp

                    <div class="bg-gradient-to-r {{ $bannerColor }} px-6 py-5">
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 bg-surface/20 rounded-xl flex items-center justify-center flex-shrink-0">
                                <span class="material-symbols-rounded shrink-0 text-white text-xl" aria-hidden="true">{{ $categoryIcon }}</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="text-lg font-bold text-white leading-snug">{{ $scholarship->name }}</h3>
                                <p class="text-white/70 text-sm mt-1">Kategori: {{ $scholarship->category }}</p>
                            </div>
                            @php
                                $statusBadge = match ($scholarship->status) {
                                    'Draft' => 'bg-subtle text-ink',
                                    'Aktif' => 'bg-primary-soft text-primary',
                                    'Seleksi' => 'bg-warning-soft text-warning',
                                    'Selesai' => 'bg-primary-soft text-primary',
                                    default => 'bg-subtle text-ink',
                                };
                            @endphp
                            <span
                                class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $statusBadge }} flex-shrink-0">
                                {{ $scholarship->status }}
                            </span>
                        </div>
                    </div>

                    {{-- Info Grid --}}
                    <div class="grid grid-cols-2 sm:grid-cols-3 divide-x divide-y divide-line border-b border-line">
                        <div class="px-5 py-4">
                            <p class="text-xs text-muted mb-1">Kuota</p>
                            <p class="text-lg font-bold text-ink">{{ number_format($scholarship->quota) }}</p>
                            <p class="text-xs text-muted">orang</p>
                        </div>
                        <div class="px-5 py-4">
                            <p class="text-xs text-muted mb-1">Tanggal Mulai</p>
                            <p class="text-sm font-semibold text-ink">
                                {{ \Carbon\Carbon::parse($scholarship->start_date)->translatedFormat('d M Y') }}
                            </p>
                        </div>
                        <div class="px-5 py-4">
                            <p class="text-xs text-muted mb-1">Tanggal Selesai</p>
                            <p class="text-sm font-semibold text-ink">
                                {{ \Carbon\Carbon::parse($scholarship->end_date)->translatedFormat('d M Y') }}
                            </p>
                        </div>
                    </div>

                    {{-- Deskripsi --}}
                    <div class="px-6 py-5">
                        <p class="text-xs font-semibold text-muted uppercase tracking-wider mb-2">Deskripsi</p>
                        @if ($scholarship->description)
                            <p class="text-sm text-ink leading-relaxed whitespace-pre-line">
                                {{ $scholarship->description }}</p>
                        @else
                            <p class="text-sm text-muted italic">Tidak ada deskripsi.</p>
                        @endif
                    </div>

                </div>

                {{-- Card Kriteria --}}
                <div class="bg-surface rounded-2xl border border-line shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-line bg-subtle/60 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <div class="w-7 h-7 rounded-lg bg-primary-soft flex items-center justify-center">
                                <span class="material-symbols-rounded shrink-0 text-primary text-xs" aria-hidden="true">tune</span>
                            </div>
                            <h3 class="text-sm font-semibold text-ink">Kriteria Penilaian SPK</h3>
                        </div>
                        @if ($scholarship->criteria->count() > 0)
                            <span class="text-xs text-muted">
                                {{ $scholarship->criteria->count() }} kriteria &bull;
                                total bobot
                                <span
                                    class="{{ $scholarship->criteria->sum('weight') == 100 ? 'text-primary font-semibold' : 'text-danger font-semibold' }}">
                                    {{ $scholarship->criteria->sum('weight') }}%
                                </span>
                            </span>
                        @endif
                    </div>

                    @if ($scholarship->criteria->count() > 0)
                        <div class="divide-y divide-line">
                            @foreach ($scholarship->criteria as $criteria)
                                <div class="px-6 py-4">
                                    <div class="flex items-start justify-between gap-4 mb-3">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0
                                                {{ $criteria->type === 'Benefit' ? 'bg-primary-soft text-primary' : 'bg-danger-soft text-danger' }}">
                                                <span class="material-symbols-rounded shrink-0 text-sm" aria-hidden="true">{{ $criteria->type === 'Benefit' ? 'trending_up' : 'trending_down' }}</span>
                                            </div>
                                            <div>
                                                <p class="text-sm font-semibold text-ink">{{ $criteria->name }}</p>
                                                <p class="text-xs text-muted mt-0.5">
                                                    {{ $criteria->input_type === 'number' ? 'Input angka langsung' : 'Input pilihan rentang' }}
                                                </p>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2 flex-shrink-0">
                                            <span
                                                class="text-xs px-2.5 py-1 rounded-full font-medium
                                                {{ $criteria->type === 'Benefit' ? 'bg-primary-soft text-primary border border-primary/30' : 'bg-danger-soft text-danger border border-danger/30' }}">
                                                {{ $criteria->type }}
                                            </span>
                                            <span
                                                class="text-sm font-bold text-primary bg-primary-soft px-3 py-1 rounded-full border border-primary/30">
                                                {{ $criteria->weight }}%
                                            </span>
                                        </div>
                                    </div>

                                    {{-- Bobot bar --}}
                                    <div class="w-full bg-subtle rounded-full h-1.5 mb-3 overflow-hidden">
                                        <div class="h-1.5 rounded-full bg-primary transition-all"
                                            style="width: {{ $criteria->weight }}%"></div>
                                    </div>

                                    {{-- Range tabel --}}
                                    @if ($criteria->input_type === 'range' && $criteria->ranges->count() > 0)
                                        <div class="mt-2 rounded-xl border border-line overflow-hidden">
                                            <table class="w-full text-xs">
                                                <thead>
                                                    <tr class="bg-subtle text-muted font-semibold">
                                                        <th class="px-4 py-2.5 text-left">Label</th>
                                                        <th class="px-4 py-2.5 text-center">Min</th>
                                                        <th class="px-4 py-2.5 text-center">Max</th>
                                                        <th class="px-4 py-2.5 text-center">Skor</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-line">
                                                    @foreach ($criteria->ranges as $range)
                                                        <tr class="hover:bg-subtle">
                                                            <td class="px-4 py-2.5 text-ink">{{ $range->label }}</td>
                                                            <td class="px-4 py-2.5 text-center text-muted">
                                                                {{ $range->min_value !== null ? number_format($range->min_value) : '—' }}
                                                            </td>
                                                            <td class="px-4 py-2.5 text-center text-muted">
                                                                {{ $range->max_value !== null ? number_format($range->max_value) : '—' }}
                                                            </td>
                                                            <td class="px-4 py-2.5 text-center">
                                                                <span
                                                                    class="inline-flex items-center justify-center w-7 h-7 rounded-lg font-bold
                                                                    {{ $range->score >= 4 ? 'bg-primary-soft text-primary' : ($range->score >= 3 ? 'bg-warning-soft text-warning' : 'bg-danger-soft text-danger') }}">
                                                                    {{ $range->score }}
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @elseif ($criteria->input_type === 'number')
                                        <p class="text-xs text-muted italic mt-1">
                                            <span class="material-symbols-rounded shrink-0 mr-1" aria-hidden="true">info</span>
                                            Nilai diisi langsung oleh pelamar, dinormalisasi otomatis oleh SAW.
                                        </p>
                                    @else
                                        <p class="text-xs text-warning italic mt-1">
                                            <span class="material-symbols-rounded shrink-0 mr-1" aria-hidden="true">warning</span>
                                            Belum ada rentang nilai yang didefinisikan.
                                        </p>
                                    @endif

                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center gap-3 text-muted">
                                <span class="material-symbols-rounded shrink-0 text-3xl" aria-hidden="true">tune</span>
                                <p class="text-sm font-medium">Belum ada kriteria yang ditentukan</p>
                                @if (in_array($scholarship->status, ['Draft', 'Aktif']))
                                    <a href="{{ route('penyalur.beasiswa.criteria', $scholarship->id) }}"
                                        class="text-primary hover:underline text-xs font-medium">
                                        + Tambah kriteria sekarang
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>


                {{-- Syarat melamar & alur seleksi (docs/penyalur.md §4.1, §4.3) --}}
                <x-card title="Syarat melamar & seleksi"
                    description="Syarat melamar menyaring pelamar sebelum masuk. Kriteria SPK di atas dipakai untuk meranking.">
                    @php $rules = $scholarship->eligibilityRules(); @endphp
                    @if ($rules)
                        <ul class="space-y-1.5">
                            @foreach ($rules as $rule)
                                <li class="flex items-start gap-2 text-sm text-ink"><x-icon name="check" size="18" class="text-primary" /> {{ $rule }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-sm text-muted">Belum ada syarat khusus. Semua pelamar di jenjang ini bisa melamar.</p>
                    @endif
                    <dl class="mt-4 grid gap-3 border-t border-line pt-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-muted">Tahap lanjutan</dt>
                            <dd class="font-semibold text-ink">{{ $scholarship->has_extra_stage ? 'Ada (wawancara/tes setelah SPK)' : 'Tidak ada' }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted">Batas jawab tawaran</dt>
                            <dd class="font-semibold text-ink">{{ $scholarship->offer_response_days }} hari</dd>
                        </div>
                    </dl>
                </x-card>

                {{-- FAQ beasiswa (docs/penyalur.md §4.1). Tetap boleh diubah setelah ada pelamar. --}}
                @php
                    $faqRows = old('faqs', $scholarship->faqs->sortBy('order')->map(fn ($f) => ['id' => $f->id, 'question' => $f->question, 'answer' => $f->answer])->values()->all());
                @endphp
                <x-card title="FAQ" description="Jawab pertanyaan yang sering muncul supaya pelamar tidak perlu bertanya satu per satu.">
                    <form method="POST" action="{{ route('penyalur.beasiswa.faqs.store', $scholarship->id) }}"
                        x-data="{ faqs: @js(array_values($faqRows)) }">
                        @csrf
                        <template x-if="faqs.length === 0">
                            <p class="text-sm text-muted">Belum ada FAQ.</p>
                        </template>
                        <ol class="space-y-4">
                            <template x-for="(faq, i) in faqs" :key="i">
                                <li class="rounded-control border border-line p-4">
                                    <input type="hidden" :name="`faqs[${i}][id]`" :value="faq.id ?? ''">
                                    <label class="block text-sm font-semibold text-ink" :for="`faq-q-${i}`">Pertanyaan</label>
                                    <input :id="`faq-q-${i}`" type="text" :name="`faqs[${i}][question]`" x-model="faq.question" required maxlength="255"
                                        class="mt-1.5 w-full rounded-control border border-line-strong bg-surface px-3 py-2.5 text-sm text-ink hover:border-ink">
                                    <label class="mt-3 block text-sm font-semibold text-ink" :for="`faq-a-${i}`">Jawaban</label>
                                    <textarea :id="`faq-a-${i}`" :name="`faqs[${i}][answer]`" x-model="faq.answer" rows="3" required maxlength="2000"
                                        class="mt-1.5 w-full rounded-control border border-line-strong bg-surface px-3 py-2.5 text-sm text-ink hover:border-ink"></textarea>
                                    <x-button type="button" variant="ghost" class="mt-2 -ml-3" x-on:click="faqs.splice(i, 1)">
                                        <x-icon name="delete" /> Hapus pertanyaan
                                    </x-button>
                                </li>
                            </template>
                        </ol>
                        @if ($errors->has('faqs.*'))
                            <p class="mt-3 text-sm text-danger">{{ $errors->first('faqs.*') }}</p>
                        @endif
                        <div class="mt-4 flex flex-wrap gap-2">
                            <x-button type="button" variant="secondary" x-on:click="faqs.push({ id: null, question: '', answer: '' })">
                                <x-icon name="add" /> Tambah pertanyaan
                            </x-button>
                            <x-button data-loading-text="Menyimpan…">Simpan FAQ</x-button>
                        </div>
                    </form>
                </x-card>
            </div>

            {{-- Kanan: Sidebar Info --}}
            <div class="space-y-5">

                {{-- Siklus hidup beasiswa (docs/penyalur.md §4.1). Status hanya berubah lewat aksi di sini. --}}
                @if ($scholarship->status === 'Draft' && !$scholarship->isAwaitingReview())
                    @php $ready = collect($checklist)->every(fn ($item) => $item['ok']); @endphp
                    <x-card title="Siap diterbitkan?"
                        description="Beasiswa baru bisa dilamar setelah semua poin ini terpenuhi.">
                        <ul class="space-y-3">
                            @foreach ($checklist as $item)
                                <li class="flex items-start gap-2.5">
                                    @if ($item['ok'])
                                        <x-icon name="check_circle" size="20" class="mt-0.5 shrink-0 text-success" />
                                    @else
                                        <x-icon name="radio_button_unchecked" size="20" class="mt-0.5 shrink-0 text-faint" />
                                    @endif
                                    <div class="min-w-0 text-sm">
                                        <p class="font-medium text-ink">
                                            {{ $item['label'] }}
                                            <span class="sr-only">{{ $item['ok'] ? '(sudah)' : '(belum)' }}</span>
                                        </p>
                                        @unless ($item['ok'])
                                            <p class="mt-0.5 text-muted">
                                                {{ $item['hint'] }}
                                                <x-text-link :href="$item['url']" class="underline">Lengkapi</x-text-link>
                                            </p>
                                        @endunless
                                    </div>
                                </li>
                            @endforeach
                        </ul>

                        <form method="POST" action="{{ route('penyalur.beasiswa.publish', $scholarship->id) }}"
                            class="mt-5 space-y-2">
                            @csrf
                            <x-button class="w-full" :disabled="!$ready" aria-describedby="publish-note"
                                data-loading-text="Menerbitkan…">
                                {{ $needsReview ? 'Kirim ke admin untuk direview' : 'Terbitkan beasiswa' }}
                            </x-button>
                            <p id="publish-note" class="text-sm text-muted">
                                @if (!$ready)
                                    Tombol ini aktif setelah semua poin di atas tercentang.
                                @elseif ($needsReview)
                                    Admin Scholr perlu menyetujui dulu. Beasiswa langsung tayang setelah disetujui.
                                @else
                                    Setelah terbit, pelamar bisa langsung melamar sampai
                                    {{ $scholarship->end_date->translatedFormat('d M Y') }}.
                                @endif
                            </p>
                        </form>
                    </x-card>
                @elseif ($scholarship->status === 'Aktif')
                    <x-card title="Pendaftaran buka">
                        <p class="text-sm text-muted">
                            Ditutup otomatis setelah {{ $scholarship->end_date->translatedFormat('d M Y') }}.
                            Sudah ada {{ $applicantCount }} pelamar.
                        </p>
                        <x-button type="button" variant="secondary" class="mt-4 w-full" x-data
                            x-on:click="$dispatch('open-modal', 'tutup-pendaftaran')">
                            Tutup pendaftaran sekarang
                        </x-button>
                    </x-card>

                    <x-modal name="tutup-pendaftaran" title="Tutup pendaftaran sekarang?" size="sm">
                        <p class="text-sm text-muted">
                            Pelamar baru tidak bisa melamar lagi, dan {{ $applicantCount }} pelamar yang sudah masuk
                            dikabari bahwa seleksi dimulai. Pendaftaran yang sudah ditutup tidak bisa dibuka lagi.
                        </p>
                        <x-slot:footer>
                            <x-button type="button" variant="secondary" x-on:click="close()">Batal</x-button>
                            <form method="POST" action="{{ route('penyalur.beasiswa.close', $scholarship->id) }}">
                                @csrf
                                <x-button data-loading-text="Menutup…">Tutup pendaftaran</x-button>
                            </form>
                        </x-slot:footer>
                    </x-modal>
                @elseif ($scholarship->status === 'Seleksi')
                    <x-card title="Pendaftaran ditutup">
                        <p class="text-sm text-muted">
                            Ditutup {{ ($scholarship->closed_at ?? $scholarship->end_date)->translatedFormat('d M Y') }}
                            dengan {{ $applicantCount }} pelamar.
                        </p>
                        @if ($applicantCount > 0)
                            <x-button :href="route('penyalur.pelamar.show', $scholarship->id)" class="mt-4 w-full">
                                Seleksi pelamar
                            </x-button>
                        @endif
                    </x-card>
                @elseif ($scholarship->isArchived())
                    <x-card title="Diarsipkan">
                        <p class="text-sm text-muted">
                            Sejak {{ $scholarship->archived_at?->translatedFormat('d M Y') }}.
                            Kembalikan kalau kamu masih perlu memakainya di daftar utama.
                        </p>
                        <form method="POST" action="{{ route('penyalur.beasiswa.unarchive', $scholarship->id) }}" class="mt-4">
                            @csrf
                            <x-button variant="secondary" class="w-full">Kembalikan dari arsip</x-button>
                        </form>
                    </x-card>
                @endif

                @if ($scholarship->canArchive($applicantCount > 0))
                    <div>
                        <x-button type="button" variant="ghost" class="w-full" x-data
                            x-on:click="$dispatch('open-modal', 'arsipkan-beasiswa')">
                            <x-icon name="inventory_2" size="20" /> Arsipkan beasiswa
                        </x-button>
                    </div>

                    <x-modal name="arsipkan-beasiswa" title="Arsipkan beasiswa ini?" size="sm">
                        <p class="text-sm text-muted">
                            Beasiswa pindah ke daftar arsip dan tidak tampil untuk pelamar. Data lamaran dan hasil
                            seleksinya tetap tersimpan, dan kamu bisa mengembalikannya kapan saja.
                        </p>
                        <x-slot:footer>
                            <x-button type="button" variant="secondary" x-on:click="close()">Batal</x-button>
                            <form method="POST" action="{{ route('penyalur.beasiswa.archive', $scholarship->id) }}">
                                @csrf
                                <x-button>Arsipkan</x-button>
                            </form>
                        </x-slot:footer>
                    </x-modal>
                @endif

                {{-- Ringkasan --}}
                <div class="bg-surface rounded-2xl border border-line shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-line bg-subtle/60">
                        <h3 class="text-sm font-semibold text-ink">Ringkasan</h3>
                    </div>
                    <div class="px-5 py-4 space-y-3 text-sm">
                        <div class="flex justify-between items-center">
                            <span class="text-muted">Status</span>
                            @php
                                $pill = match ($scholarship->status) {
                                    'Draft' => 'bg-subtle text-muted',
                                    'Aktif' => 'bg-primary-soft text-primary',
                                    'Seleksi' => 'bg-warning-soft text-warning',
                                    'Selesai' => 'bg-primary-soft text-primary',
                                    default => 'bg-subtle text-muted',
                                };
                            @endphp
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $pill }}">
                                {{ $scholarship->status }}
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted">Kategori</span>
                            <span class="font-medium text-ink">{{ $scholarship->category }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted">Kuota</span>
                            <span class="font-medium text-ink">{{ number_format($scholarship->quota) }} orang</span>
                        </div>
                        <div class="border-t border-line pt-3 flex justify-between">
                            <span class="text-muted">Dibuat</span>
                            <span class="text-ink">{{ $scholarship->created_at->translatedFormat('d M Y') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted">Diperbarui</span>
                            <span class="text-ink">{{ $scholarship->updated_at->translatedFormat('d M Y') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Periode --}}
                <div class="bg-surface rounded-2xl border border-line shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-line bg-subtle/60">
                        <h3 class="text-sm font-semibold text-ink">Periode Pendaftaran</h3>
                    </div>
                    <div class="px-5 py-4">
                        @php
                            $start = \Carbon\Carbon::parse($scholarship->start_date);
                            $end = \Carbon\Carbon::parse($scholarship->end_date);
                            $today = now();
                            $duration = $start->diffInDays($end);

                            if ($today->lt($start)) {
                                $progressPct = 0;
                                $progressLabel = 'Belum dimulai';
                                $progressColor = 'bg-line';
                            } elseif ($today->gt($end)) {
                                $progressPct = 100;
                                $progressLabel = 'Sudah berakhir';
                                $progressColor = 'bg-line-strong';
                            } else {
                                $elapsed = $start->diffInDays($today);
                                $progressPct = $duration > 0 ? round(($elapsed / $duration) * 100) : 100;
                                $progressLabel = $end->diffForHumans() . ' lagi';
                                $progressColor = 'bg-primary';
                            }
                        @endphp

                        <div class="flex items-center justify-between text-xs text-muted mb-1.5">
                            <span>{{ $start->translatedFormat('d M Y') }}</span>
                            <span>{{ $end->translatedFormat('d M Y') }}</span>
                        </div>
                        <div class="w-full bg-subtle rounded-full h-2 overflow-hidden mb-2">
                            <div class="h-2 rounded-full {{ $progressColor }} transition-all"
                                style="width: {{ $progressPct }}%"></div>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-muted">{{ $duration }} hari total</span>
                            <span class="text-xs font-medium text-muted">{{ $progressLabel }}</span>
                        </div>
                    </div>
                </div>

                {{-- Bobot Kriteria Visual --}}
                @if ($scholarship->criteria->count() > 0)
                    <div class="bg-surface rounded-2xl border border-line shadow-sm overflow-hidden">
                        <div class="px-5 py-4 border-b border-line bg-subtle/60">
                            <h3 class="text-sm font-semibold text-ink">Distribusi Bobot</h3>
                        </div>
                        <div class="px-5 py-4 space-y-2.5">
                            @foreach ($scholarship->criteria as $criteria)
                                <div>
                                    <div class="flex justify-between text-xs mb-1">
                                        <span class="text-muted truncate max-w-[70%]">{{ $criteria->name }}</span>
                                        <span class="font-semibold text-ink">{{ $criteria->weight }}%</span>
                                    </div>
                                    <div class="w-full bg-subtle rounded-full h-1.5 overflow-hidden">
                                        <div class="h-1.5 rounded-full bg-primary transition-all"
                                            style="width: {{ $criteria->weight }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

            </div>
        </div>
    </div>
@endsection
