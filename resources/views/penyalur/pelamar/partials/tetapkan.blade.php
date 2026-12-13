{{--
    Tab aksi di halaman ranking, mengikuti tahap seleksi (docs/penyalur.md §4.3):
    shortlist → tahap (lanjutan) → tetapkan → hasil.
    Butuh: $scholarship, $applications, $phase, $candidates, $stagesComplete.
--}}
@if ($phase === 'hasil')
    @php
        $byStatus = $applications->groupBy('status');
        $count = fn ($status) => $byStatus->get($status, collect())->count();
    @endphp

    @if (! $scholarship->isAnnounced())
        <x-alert tone="info" title="Hasil belum dikirim ke pelamar" class="mb-4">
            Pelamar akan menerima hasilnya otomatis pada {{ $scholarship->announcement_date?->translatedFormat('d M Y') }}.
            Sampai saat itu mereka masih melihat status "Lagi diseleksi".
        </x-alert>
    @endif

    <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ([['accepted', 'Menerima tawaran'], ['offered', 'Menunggu jawaban'], ['waitlisted', 'Cadangan'], ['declined', 'Menolak tawaran']] as [$status, $label])
            <div class="rounded-card border border-line bg-surface px-4 py-4">
                <p class="text-sm text-muted">{{ $label }}</p>
                <p class="font-display text-2xl font-bold text-ink tabular-nums">{{ $count($status) }}</p>
            </div>
        @endforeach
    </div>

    <x-card title="Status penerima" description="Kursi yang ditolak atau tidak dijawab otomatis ditawarkan ke cadangan teratas.">
        <x-slot:actions>
            @if ($scholarship->status === 'Selesai')
                <x-button variant="secondary" :href="route('penyalur.penerima.index', $scholarship->id)">Kelola penerima & dana</x-button>
            @endif
        </x-slot:actions>
        <ul class="divide-y divide-line">
            @foreach ($applications->whereIn('status', ['accepted', 'offered', 'waitlisted', 'declined', 'terminated'])->sortBy(fn ($a) => [$a->status === 'waitlisted' ? 1 : 0, $a->waitlist_position ?? 0, $a->saw_rank]) as $app)
                <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                    <div class="min-w-0">
                        <p class="font-semibold text-ink">{{ $app->user->name }}</p>
                        <p class="text-sm text-muted">
                            Rank SAW #{{ $app->saw_rank }}
                            @if ($app->status === 'waitlisted') · Cadangan nomor {{ $app->waitlist_position }} @endif
                            @if ($app->status === 'offered' && $app->offer_expires_at) · Jawab sebelum {{ $app->offer_expires_at->translatedFormat('d M Y') }} @endif
                        </p>
                    </div>
                    <x-status-chip type="application" :status="$app->status" />
                </li>
            @endforeach
        </ul>
    </x-card>
@elseif ($phase === 'tahap' && ! $stagesComplete)
    <x-empty-state icon="groups" title="Selesaikan tahap seleksi lanjutan dulu">
        Atur jadwal wawancara/tes dan isi hasilnya untuk setiap pelamar di shortlist. Setelah itu kamu bisa menetapkan penerima di sini.
        <x-slot:action>
            <x-button :href="route('penyalur.pelamar.tahap', $scholarship->id)">Buka tahap seleksi</x-button>
        </x-slot:action>
    </x-empty-state>
@elseif ($scholarship->status !== 'Seleksi')
    <x-empty-state icon="lock_clock" title="Pendaftaran masih dibuka">
        Penerima baru bisa ditetapkan setelah pendaftaran ditutup. Tutup pendaftaran dari halaman detail beasiswa.
    </x-empty-state>
@else
    @php
        $isShortlist = $phase === 'shortlist';
        $list = $candidates->sortBy('saw_rank');
    @endphp

    @if ($isShortlist)
        <x-alert tone="info" title="Beasiswa ini punya tahap lanjutan" class="mb-4">
            Pilih pelamar yang lanjut ke wawancara/tes, minimal {{ $scholarship->quota }} orang (sebanyak kuota). Biasanya 2 sampai 3 kali kuota supaya ada cadangan.
        </x-alert>
    @elseif ($phase === 'tahap')
        <x-alert tone="success" title="Tahap lanjutan selesai" class="mb-4">
            Yang tampil di sini hanya pelamar yang lolos semua tahap. Yang tidak kamu pilih otomatis jadi cadangan sesuai ranking SAW.
        </x-alert>
    @else
        <x-alert tone="info" class="mb-4">
            Yang tidak kamu pilih otomatis jadi <strong>cadangan</strong> sesuai ranking SAW. Kalau penerima menolak atau tidak menjawab dalam {{ $scholarship->offer_response_days }} hari, kursinya pindah ke cadangan teratas.
            @if ($scholarship->announcement_date?->isFuture())
                Hasilnya dikirim ke pelamar pada {{ $scholarship->announcement_date->translatedFormat('d M Y') }}.
            @else
                Hasilnya langsung dikirim ke pelamar.
            @endif
        </x-alert>
    @endif

    <div class="mb-4 flex flex-wrap gap-2">
        <x-button type="button" variant="secondary" onclick="sortByMethod('saw')" id="btn-sort-saw">Urutkan SAW</x-button>
        <x-button type="button" variant="ghost" onclick="sortByMethod('smart')" id="btn-sort-smart">Urutkan SMART</x-button>
    </div>

    <x-card :title="$isShortlist ? 'Pilih shortlist' : 'Pilih penerima beasiswa'">
        <x-slot:actions>
            <p class="text-sm font-semibold text-ink tabular-nums">
                <span id="selected-count">0</span>
                {{ $isShortlist ? 'dipilih · minimal '.$scholarship->quota : '/ '.$scholarship->quota.' dipilih' }}
            </p>
        </x-slot:actions>

        <form action="{{ $isShortlist ? route('penyalur.pelamar.shortlist', $scholarship->id) : route('penyalur.pelamar.tetapkan', $scholarship->id) }}"
            method="POST" id="form-tetapkan"
            data-confirm="{{ $isShortlist ? 'Masukkan :n pelamar ke shortlist? Mereka langsung dikabari, dan SPK tidak bisa dihitung ulang setelah ini.' : 'Tetapkan :n pelamar sebagai penerima? Keputusan ini tidak bisa dibatalkan.' }}">
            @csrf
            <div class="space-y-2" id="penerima-list">
                @forelse ($list as $app)
                    <label data-saw-rank="{{ $app->saw_rank }}" data-smart-rank="{{ $app->smart_rank }}"
                        class="flex cursor-pointer items-center gap-3 rounded-control border border-line p-3.5 transition-colors duration-150 hover:border-primary has-[:checked]:border-primary has-[:checked]:bg-primary-soft">
                        <input type="checkbox" name="application_ids[]" value="{{ $app->id }}"
                            @checked(in_array($app->id, old('application_ids', [])))
                            class="h-5 w-5 shrink-0 rounded accent-primary" onchange="validateQuota()">
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold text-ink">{{ $app->user->name }}</span>
                                @if ($app->saw_rank <= $scholarship->quota)
                                    <x-chip tone="primary">Top SAW</x-chip>
                                @endif
                                @if ($app->smart_rank <= $scholarship->quota)
                                    <x-chip tone="primary">Top SMART</x-chip>
                                @endif
                            </span>
                            <span class="mt-0.5 block text-sm text-muted tabular-nums">
                                SAW #{{ $app->saw_rank }} · {{ number_format($app->saw_score, 4) }}
                                · SMART #{{ $app->smart_rank }} · {{ number_format($app->smart_score, 4) }}
                            </span>
                        </span>
                    </label>
                @empty
                    <p class="text-sm text-muted">Tidak ada pelamar yang bisa dipilih.</p>
                @endforelse
            </div>

            @unless ($isShortlist)
                <div class="mt-4">
                    <x-textarea name="rejection_message" label="Pesan untuk pelamar yang tidak lolos (opsional)" rows="3" maxlength="1000"
                        hint="Dikirim bersama kabar tidak lolos, termasuk ke cadangan yang akhirnya tidak mendapat kursi. Misalnya ucapan terima kasih atau info periode berikutnya.">{{ old('rejection_message') }}</x-textarea>
                </div>
            @endunless

            <div id="quota-warning" class="mt-4 hidden">
                <x-alert tone="danger">Jumlah yang dipilih melebihi kuota ({{ $scholarship->quota }}). Kurangi pilihan.</x-alert>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
                <p class="text-sm text-muted">Keputusan ini tidak bisa dibatalkan.</p>
                <x-button id="btn-submit-tetapkan" data-loading-text="Menyimpan…">
                    <x-icon name="how_to_reg" /> {{ $isShortlist ? 'Tetapkan shortlist' : 'Tetapkan penerima' }}
                </x-button>
            </div>
        </form>
    </x-card>
@endif
