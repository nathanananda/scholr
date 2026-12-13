{{--
    Isi detail beasiswa, dipakai halaman publik, halaman pelamar, dan pratinjau penyalur.
    Variabel: $scholarship, slot aksi melamar lewat $applyPanel (HTML dari view pemanggil)
--}}
@php
    $days = $scholarship->daysLeft();
    $rules = $scholarship->eligibilityRules();
@endphp

<div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
    <div class="flex min-w-0 flex-col gap-6">
        <x-card>
            @if ($scholarship->banner_image)
                <img src="{{ Storage::url($scholarship->banner_image) }}" alt=""
                    class="mb-5 aspect-[3/1] w-full rounded-control object-cover">
            @endif

            <div class="flex flex-wrap gap-2">
                <x-chip>{{ $scholarship->category }}</x-chip>
                <x-chip>{{ $scholarship->educationLabel() }}</x-chip>
                @if ($scholarship->isOpen() && $days <= 7)
                    <x-chip tone="sun" icon="event">Tutup {{ $days }} hari lagi</x-chip>
                @endif
            </div>

            <h1 class="mt-3 text-2xl font-bold tracking-tight text-ink sm:text-3xl">{{ $scholarship->name }}</h1>
            <p class="mt-2 flex items-center gap-1.5 text-base text-muted">
                {{ $scholarship->organizationName() }}
                @if ($scholarship->isVerifiedProvider())
                    <x-chip tone="primary" icon="verified">Penyalur terverifikasi</x-chip>
                @endif
            </p>

            @if ($scholarship->description)
                <div class="mt-5 text-base leading-relaxed text-ink">{!! nl2br(e($scholarship->description)) !!}</div>
            @endif

            @if ($scholarship->benefit_detail)
                <h2 class="mt-6 text-base font-semibold text-ink">Yang kamu dapat</h2>
                <div class="mt-1 text-base leading-relaxed text-muted">{!! nl2br(e($scholarship->benefit_detail)) !!}</div>
            @endif
        </x-card>

        <x-card title="Syarat melamar">
            <ul class="flex flex-col gap-2">
                <li class="flex items-start gap-2 text-sm text-ink"><x-icon name="check" size="18" class="text-primary" />
                    Jenjang {{ $scholarship->educationLabel() }}</li>
                @foreach ($rules as $rule)
                    <li class="flex items-start gap-2 text-sm text-ink"><x-icon name="check" size="18" class="text-primary" /> {{ $rule }}</li>
                @endforeach
                <li class="flex items-start gap-2 text-sm text-ink"><x-icon name="check" size="18" class="text-primary" />
                    Profil Scholr lengkap dan email terverifikasi</li>
            </ul>
        </x-card>

        <x-card title="Penilaian" description="Lamaran yang lolos cek dokumen diperingkat dari kriteria ini. Bobot makin besar, makin berpengaruh.">
            @forelse ($scholarship->criteria as $criterion)
                <div class="border-t border-line py-3 first:border-t-0 first:pt-0">
                    <div class="flex items-center justify-between gap-3">
                        <p class="font-medium text-ink">{{ $criterion->name }}</p>
                        <span class="text-sm font-semibold tabular-nums text-ink">{{ rtrim(rtrim(number_format((float) $criterion->weight, 2, ',', ''), '0'), ',') }}%</span>
                    </div>
                    <p class="mt-0.5 text-sm text-muted">
                        {{ $criterion->type === 'Cost' ? 'Makin kecil nilainya, makin tinggi skornya.' : 'Makin besar nilainya, makin tinggi skornya.' }}
                        @if ($criterion->proofDocument)
                            Dibuktikan dengan {{ $criterion->proofDocument->name }}.
                        @endif
                    </p>
                    @if ($criterion->input_type === 'range' && $criterion->ranges->isNotEmpty())
                        <ul class="mt-2 flex flex-wrap gap-2">
                            @foreach ($criterion->ranges->sortByDesc('score') as $range)
                                <li><x-chip>{{ $range->label }}</x-chip></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @empty
                <p class="text-sm text-muted">Penyalur belum mengatur kriteria penilaian.</p>
            @endforelse
        </x-card>

        <x-card title="Dokumen yang perlu disiapkan">
            @forelse ($scholarship->documents as $doc)
                <div class="flex items-start gap-3 border-t border-line py-3 first:border-t-0 first:pt-0">
                    <x-icon name="description" class="mt-0.5 text-muted" />
                    <div class="min-w-0">
                        <p class="font-medium text-ink">
                            {{ $doc->name }}
                            <span class="text-sm font-normal text-muted">{{ $doc->is_required ? '(wajib)' : '(opsional)' }}</span>
                        </p>
                        @if ($doc->description)
                            <p class="text-sm text-muted">{{ $doc->description }}</p>
                        @endif
                        <p class="mt-0.5 text-sm text-muted">{{ strtoupper(implode(', ', $doc->formats())) }} · maks {{ number_format(($doc->max_size_kb ?? 2048) / 1024, 1, ',', '') }} MB</p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-muted">Tidak ada dokumen yang perlu diupload.</p>
            @endforelse
        </x-card>

        @if ($scholarship->faqs->isNotEmpty())
            <x-card title="Pertanyaan yang sering ditanya">
                @foreach ($scholarship->faqs as $faq)
                    <details class="group border-t border-line py-3 first:border-t-0 first:pt-0">
                        <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 font-medium text-ink">
                            {{ $faq->question }}
                            <x-icon name="expand_more" class="text-muted transition-transform group-open:rotate-180" />
                        </summary>
                        <p class="mt-1 text-sm leading-relaxed text-muted">{{ $faq->answer }}</p>
                    </details>
                @endforeach
            </x-card>
        @endif
    </div>

    <aside class="flex flex-col gap-6 lg:sticky lg:top-6 lg:self-start">
        <x-card>
            <dl class="grid gap-4 text-sm">
                <div>
                    <dt class="text-muted">Dana</dt>
                    <dd class="text-lg font-semibold text-ink">{{ $scholarship->benefitLabel() ?? 'Tidak dicantumkan' }}</dd>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <dt class="text-muted">Kuota</dt>
                        <dd class="font-medium tabular-nums text-ink">{{ $scholarship->quota }} orang</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Pengumuman</dt>
                        <dd class="font-medium text-ink">{{ $scholarship->announcement_date?->translatedFormat('d M Y') ?? 'Belum ditentukan' }}</dd>
                    </div>
                </div>
                <div>
                    <dt class="text-muted">Pendaftaran</dt>
                    <dd class="font-medium text-ink">{{ $scholarship->start_date?->translatedFormat('d M Y') }} sampai {{ $scholarship->end_date?->translatedFormat('d M Y') }}</dd>
                </div>
            </dl>

            <div class="mt-5 border-t border-line pt-5">{!! $applyPanel !!}</div>
        </x-card>

        <p class="flex flex-wrap items-center gap-x-1 text-sm text-muted">
            <x-icon name="flag" size="18" />
            Ada yang janggal, misalnya diminta biaya pendaftaran?
            @auth
                <x-text-link :href="route('laporan.create', ['kategori' => 'biaya_pendaftaran', 'objek' => $scholarship->id])">Laporkan beasiswa ini</x-text-link>
            @else
                <x-text-link :href="route('login')">Masuk untuk melapor</x-text-link>
            @endauth
        </p>
    </aside>
</div>
