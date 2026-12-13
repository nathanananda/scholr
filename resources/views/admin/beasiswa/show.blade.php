@extends('layouts.app')

@section('title', $scholarship->name)

@php
    $profile = $scholarship->penyalur?->penyalurProfile;
    $orgName = $profile?->organization_name ?: ($scholarship->penyalur?->name ?? 'Penyalur dihapus');
    $date = fn ($value) => $value?->locale('id')->translatedFormat('j M Y') ?? '-';

    $levelLabel = $scholarship->education_level === 'all' ? 'Semua jenjang' : strtoupper((string) $scholarship->education_level);
    $periodLabels = ['monthly' => 'per bulan', 'per_semester' => 'per semester', 'yearly' => 'per tahun', 'once' => 'sekali cair'];
    $benefit = $scholarship->benefit_amount
        ? 'Rp ' . number_format($scholarship->benefit_amount, 0, ',', '.') . ' ' . ($periodLabels[$scholarship->benefit_period] ?? '')
        : null;

    $totalApplicants = $applicationCounts->sum();
    $totalWeight = $scholarship->criteria->sum('weight');
@endphp

@section('content')
    <x-button variant="ghost" :href="route('admin.beasiswa.index')" class="-ml-3 mb-2">
        <x-icon name="arrow_back" size="20" />
        Semua beasiswa
    </x-button>

    <x-page-header :title="$scholarship->name">
        <x-slot:actions>
            @if ($hasResults)
                <x-button :href="route('admin.beasiswa.hasil-seleksi', $scholarship)">
                    <x-icon name="leaderboard" size="20" />
                    Lihat hasil seleksi
                </x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if ($scholarship->isSuspended())
        <x-alert tone="danger" title="Beasiswa ini sedang ditangguhkan" class="mb-6">
            Ditangguhkan {{ $scholarship->taken_down_at?->locale('id')->translatedFormat('j M Y, H:i') }}
            oleh {{ $scholarship->takenDownBy?->name ?? 'admin' }}.
            @if ($scholarship->taken_down_with_account)
                Ikut ditangguhkan karena akun penyalurnya di-suspend.
            @endif
            Alasan: {{ $scholarship->takedown_reason }}
        </x-alert>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
        {{-- ============ KOLOM UTAMA: isi beasiswa ============ --}}
        <div class="min-w-0 space-y-6">
            <x-card title="Tentang beasiswa">
                <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-3">
                    <div>
                        <dt class="text-muted">Kategori</dt>
                        <dd class="mt-0.5 font-semibold text-ink">{{ $scholarship->category }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Jenjang</dt>
                        <dd class="mt-0.5 font-semibold text-ink">{{ $levelLabel }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Manfaat</dt>
                        <dd class="mt-0.5 font-semibold text-ink">{{ $benefit ?? 'Belum diisi' }}</dd>
                    </div>
                </dl>

                @if ($scholarship->benefit_detail)
                    <p class="mt-4 whitespace-pre-line text-sm text-ink">{{ $scholarship->benefit_detail }}</p>
                @endif

                <div class="mt-4 border-t border-line pt-4">
                    @if ($scholarship->description)
                        <p class="whitespace-pre-line text-base text-ink">{{ $scholarship->description }}</p>
                    @else
                        <p class="text-sm text-muted">Penyalur belum menulis deskripsi.</p>
                    @endif
                </div>
            </x-card>

            <x-card title="Kriteria SPK"
                description="Bobot yang dipakai SAW dan SMART untuk meranking pelamar." padding="none">
                @if ($scholarship->criteria->isEmpty())
                    <x-empty-state icon="tune" title="Kriteria belum diatur">
                        Penyalur belum menambahkan kriteria, jadi perhitungan SPK belum bisa dijalankan.
                    </x-empty-state>
                @else
                    <x-table caption="Kriteria SPK" :bordered="false" min-width="520px">
                        <x-slot:head>
                            <tr>
                                <th scope="col">Kriteria</th>
                                <th scope="col">Jenis</th>
                                <th scope="col">Cara isi</th>
                                <th scope="col" class="text-right">Bobot</th>
                            </tr>
                        </x-slot:head>
                        @foreach ($scholarship->criteria as $criterion)
                            <tr>
                                <td class="font-semibold">{{ $criterion->name }}</td>
                                <td class="text-muted">
                                    {{ $criterion->type === 'Benefit' ? 'Makin tinggi makin baik' : 'Makin rendah makin baik' }}
                                </td>
                                <td class="text-muted">
                                    {{ $criterion->input_type === 'range' ? 'Pilih rentang (' . $criterion->ranges->count() . ' pilihan)' : 'Isi angka' }}
                                </td>
                                <td class="text-right font-semibold tabular-nums">{{ rtrim(rtrim(number_format($criterion->weight, 2, ',', '.'), '0'), ',') }}%</td>
                            </tr>
                        @endforeach
                    </x-table>
                    @if (round($totalWeight, 2) != 100)
                        <x-alert tone="warning" class="m-4 sm:m-5">
                            Total bobot {{ rtrim(rtrim(number_format($totalWeight, 2, ',', '.'), '0'), ',') }}%, belum 100%.
                        </x-alert>
                    @endif
                @endif
            </x-card>

            <x-card title="Dokumen syarat" padding="none">
                @if ($scholarship->documents->isEmpty())
                    <x-empty-state icon="description" title="Belum ada dokumen syarat">
                        Penyalur belum menentukan dokumen yang harus diupload pelamar.
                    </x-empty-state>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($scholarship->documents as $document)
                            <li class="flex items-start gap-3 px-4 py-3.5 sm:px-5">
                                <x-icon name="description" size="20" class="mt-0.5 shrink-0 text-faint" />
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold text-ink">{{ $document->name }}</p>
                                    <p class="mt-0.5 text-xs text-muted">
                                        {{ strtoupper(implode(', ', $document->allowed_types ?? [])) ?: 'Format belum diatur' }}
                                        · maks {{ number_format(($document->max_size_kb ?? 0) / 1024, 1, ',', '.') }} MB
                                    </p>
                                </div>
                                <x-chip :tone="$document->is_required ? 'primary' : 'neutral'">
                                    {{ $document->is_required ? 'Wajib' : 'Opsional' }}
                                </x-chip>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>

        {{-- ============ KOLOM SAMPING: ringkasan ============ --}}
        <div class="min-w-0 space-y-6">
            <x-card title="Ringkasan">
                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-muted">Status</dt>
                        <dd><x-status-chip type="scholarship" :status="$scholarship->status" /></dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Pendaftaran</dt>
                        <dd class="text-right font-semibold text-ink">{{ $date($scholarship->start_date) }} sampai {{ $date($scholarship->end_date) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Pengumuman</dt>
                        <dd class="text-right font-semibold text-ink">{{ $date($scholarship->announcement_date) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-muted">Kuota</dt>
                        <dd class="font-semibold tabular-nums text-ink">{{ number_format($scholarship->quota, 0, ',', '.') }} penerima</dd>
                    </div>
                </dl>
            </x-card>

            <x-card title="Pelamar">
                @if ($totalApplicants === 0)
                    <p class="text-sm text-muted">Belum ada yang melamar.</p>
                @else
                    <p class="text-3xl font-bold tabular-nums text-ink">{{ number_format($totalApplicants, 0, ',', '.') }}</p>
                    <ul class="mt-3 space-y-2">
                        @foreach (['submitted', 'under_review', 'shortlisted', 'offered', 'waitlisted', 'accepted', 'declined', 'rejected', 'disqualified', 'terminated', 'draft'] as $appStatus)
                            @if ($applicationCounts[$appStatus] ?? 0)
                                <li class="flex items-center justify-between gap-3">
                                    <x-status-chip type="application" :status="$appStatus" />
                                    <span class="text-sm font-semibold tabular-nums text-ink">{{ $applicationCounts[$appStatus] }}</span>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @endif
                @unless ($hasResults)
                    <p class="mt-4 border-t border-line pt-3 text-sm text-muted">Penyalur belum menjalankan perhitungan SPK.</p>
                @endunless
            </x-card>

            @if ($scholarship->isAwaitingReview())
                <x-card title="Menunggu review">
                    <p class="text-sm text-muted">
                        Dikirim {{ $scholarship->submitted_for_review_at?->locale('id')->diffForHumans() }}.
                        Cek isinya terhadap <x-text-link :href="route('aturan-beasiswa')" target="_blank" data-no-skeleton class="underline">aturan beasiswa Scholr</x-text-link>.
                        Kalau disetujui, beasiswa langsung berstatus Buka.
                    </p>
                    <form method="POST" action="{{ route('admin.review.setujui', $scholarship) }}" class="mt-4">
                        @csrf
                        <x-button class="w-full" data-loading-text="Menyetujui…">Setujui dan tayangkan</x-button>
                    </form>
                    <x-button variant="secondary" class="mt-2 w-full" x-data
                        x-on:click="$dispatch('open-modal', 'tolak-review')" type="button">
                        Minta penyalur memperbaiki
                    </x-button>
                </x-card>

                <x-modal name="tolak-review" title="Kembalikan ke penyalur?" :show="$errors->has('review_note')">
                    <form method="POST" action="{{ route('admin.review.tolak', $scholarship) }}">
                        @csrf
                        <p class="mb-4 text-sm">{{ $scholarship->name }} tetap Draft. Penyalur bisa memperbaikinya lalu mengirim ulang.</p>
                        <x-textarea name="review_note" label="Apa yang perlu diperbaiki" rows="4" required
                            hint="Sebutkan bagian dan aturan yang belum terpenuhi.">{{ old('review_note') }}</x-textarea>
                        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <x-button type="button" variant="secondary" x-on:click="close()">Batal</x-button>
                            <x-button data-loading-text="Mengirim…">Kirim catatan</x-button>
                        </div>
                    </form>
                </x-modal>
            @endif

            <x-card title="Moderasi">
                @if ($scholarship->isSuspended() && $scholarship->taken_down_with_account && $scholarship->penyalur?->isSuspended())
                    <p class="text-sm text-muted">
                        Beasiswa ini ikut ditangguhkan karena akun penyalurnya di-suspend.
                        Begitu akunnya diaktifkan lagi, beasiswa ini otomatis dipulihkan.
                    </p>
                    <x-button variant="secondary" class="mt-4 w-full" :href="route('admin.akun.show', $scholarship->penyalur_id)">
                        Buka akun penyalur
                    </x-button>
                @elseif ($scholarship->isSuspended())
                    <p class="text-sm text-muted">
                        Memulihkan beasiswa mengembalikan statusnya ke
                        <span class="font-semibold text-ink">{{ ['Aktif' => 'Buka'][$scholarship->status_before_takedown] ?? ($scholarship->status_before_takedown ?: 'Draft') }}</span>.
                        Penyalur dan pelamarnya diberi tahu.
                    </p>
                    <x-button variant="secondary" class="mt-4 w-full" x-data
                        x-on:click="$dispatch('open-modal', 'pulihkan-beasiswa')" type="button">
                        Pulihkan beasiswa
                    </x-button>
                @else
                    <p class="text-sm text-muted">
                        Tangguhkan kalau beasiswa ini melanggar aturan, mis. meminta biaya pendaftaran.
                        Beasiswanya langsung hilang dari daftar pelamar dan penyalur tidak bisa mengubahnya. Datanya tidak dihapus.
                    </p>
                    <x-button variant="danger" class="mt-4 w-full" x-data
                        x-on:click="$dispatch('open-modal', 'tangguhkan-beasiswa')" type="button">
                        Tangguhkan beasiswa
                    </x-button>
                @endif
            </x-card>

            <x-card title="Penyalur">
                <div class="flex items-center gap-3">
                    <x-avatar :name="$orgName" />
                    <div class="min-w-0">
                        <p class="truncate text-base font-semibold text-ink">{{ $orgName }}</p>
                        @if ($profile)
                            <x-status-chip type="verification" :status="$profile->verification_status" class="mt-1" />
                        @endif
                    </div>
                </div>
                @if ($profile?->pic_name || $profile?->pic_phone)
                    <p class="mt-3 text-sm text-muted">
                        PJ {{ $profile->pic_name ?? '-' }}
                        @if ($profile->pic_phone)
                            · {{ $profile->pic_phone }}
                        @endif
                    </p>
                @endif
                @if ($profile && $profile->organization_name)
                    <x-button variant="secondary" :href="route('admin.verifikasi-penyalur.show', $profile->id)" class="mt-4 w-full">
                        Lihat data verifikasi
                    </x-button>
                @endif
            </x-card>
        </div>
    </div>

    @if ($scholarship->isSuspended())
        <x-modal name="pulihkan-beasiswa" title="Pulihkan beasiswa ini?" :show="$errors->has('restore_note')">
            <form method="POST" action="{{ route('admin.beasiswa.pulihkan', $scholarship) }}">
                @csrf
                <p class="mb-4 text-sm">{{ $scholarship->name }} bakal tampil lagi seperti sebelum ditangguhkan.</p>
                <x-textarea name="restore_note" label="Catatan (opsional)" rows="3"
                    hint="Dikirim ke penyalur, mis. hasil pengecekan laporan.">{{ old('restore_note') }}</x-textarea>
                <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-button type="button" variant="secondary" x-on:click="close()">Batal</x-button>
                    <x-button data-loading-text="Memulihkan…">Pulihkan beasiswa</x-button>
                </div>
            </form>
        </x-modal>
    @else
        <x-modal name="tangguhkan-beasiswa" title="Tangguhkan beasiswa ini?" :show="$errors->has('takedown_reason')">
            <form method="POST" action="{{ route('admin.beasiswa.tangguhkan', $scholarship) }}">
                @csrf
                <p class="mb-4 text-sm">
                    {{ $scholarship->name }} langsung disembunyikan dari pelamar.
                    Alasan di bawah dikirim ke penyalur dan {{ $totalApplicants }} pelamarnya lewat notifikasi dan email.
                </p>
                <x-textarea name="takedown_reason" label="Alasan penangguhan" rows="4" required
                    hint="Tulis yang spesifik dan sopan, karena pelamar juga membacanya. Sebutkan aturan beasiswa yang dilanggar.">{{ old('takedown_reason') }}</x-textarea>
                <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-button type="button" variant="secondary" x-on:click="close()">Batal</x-button>
                    <x-button variant="danger" data-loading-text="Menangguhkan…">Tangguhkan beasiswa</x-button>
                </div>
            </form>
        </x-modal>
    @endif
@endsection
