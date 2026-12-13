{{--
    Tindak lanjut setelah seleksi di detail lamaran penerima (docs/penyalur.md §4.3, §4.4):
    tawaran, cadangan, jadwal tahap lanjutan, pencairan dana, laporan monitoring, dan penghentian.
    Butuh: $application (status sudah disamarkan sesuai pengumuman), $stages, $disbursements, $monitoring.
--}}
<div class="mb-4 flex flex-col gap-4">
    @if ($application->status === 'offered' && $application->offer_expires_at)
        <x-card title="Kamu terpilih sebagai penerima!"
            description="Jawab sebelum {{ $application->offer_expires_at->translatedFormat('d M Y, H:i') }}. Kalau tidak dijawab sampai batas itu, tawaran dianggap kamu tolak dan kursinya pindah ke cadangan.">
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('penerima.lamaran.tawaran', $application->id) }}">
                    @csrf
                    <input type="hidden" name="answer" value="terima">
                    <x-button variant="sun" data-loading-text="Menyimpan…">Terima beasiswa</x-button>
                </form>
                <x-button variant="secondary" type="button" x-data @click="$dispatch('open-modal', 'tolak-tawaran')">
                    Tolak tawaran
                </x-button>
            </div>
        </x-card>

        <x-modal name="tolak-tawaran" title="Tolak tawaran beasiswa ini?" size="sm">
            <p class="text-sm text-ink">Kursimu akan ditawarkan ke pelamar cadangan. Keputusan ini tidak bisa dibatalkan.</p>
            <form method="POST" action="{{ route('penerima.lamaran.tawaran', $application->id) }}" class="mt-5 flex justify-end gap-2">
                @csrf
                <input type="hidden" name="answer" value="tolak">
                <x-button variant="secondary" type="button" @click="$dispatch('close-modal', 'tolak-tawaran')">Batal</x-button>
                <x-button variant="danger" data-loading-text="Menyimpan…">Ya, tolak tawaran</x-button>
            </form>
        </x-modal>
    @elseif ($application->status === 'waitlisted')
        <x-alert tone="info" title="Kamu cadangan nomor {{ $application->waitlist_position }}">
            Kalau ada penerima yang mundur atau tidak menjawab, kursinya otomatis ditawarkan ke cadangan teratas. Kami kabari lewat Scholr dan email.
        </x-alert>
    @elseif ($application->status === 'terminated')
        <x-alert tone="danger" title="Beasiswamu dihentikan penyalur">
            {{ $application->terminated_reason }}
            <x-text-link :href="route('laporan.create', ['kategori' => 'banding_penghentian', 'objek' => $application->id])" class="underline">Ajukan banding</x-text-link>
        </x-alert>
    @endif

    @if ($stages->isNotEmpty())
        <x-card title="Jadwal tahap seleksi">
            <ul class="divide-y divide-line">
                @foreach ($stages as $stage)
                    @php($result = $application->stageResults->firstWhere('selection_stage_id', $stage->id))
                    <li class="py-3 first:pt-0 last:pb-0">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-semibold text-ink">{{ $stage->name }}</p>
                            @if ($result && $application->scholarship->isAnnounced())
                                <x-chip :tone="$result->result === 'lolos' ? 'success' : 'danger'">
                                    {{ $result->result === 'lolos' ? 'Lolos' : 'Tidak lolos' }}
                                </x-chip>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-ink">{{ $stage->scheduled_at->translatedFormat('d M Y, H:i') }} · {{ $stage->location }}</p>
                        @if ($stage->notes)
                            <p class="mt-1 text-sm text-muted">{{ $stage->notes }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endif

    @if ($disbursements->isNotEmpty())
        <x-card title="Pencairan dana" description="Scholr hanya mencatat. Uangnya dikirim langsung oleh penyalur.">
            <ul class="divide-y divide-line">
                @foreach ($disbursements as $d)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                        <div>
                            <p class="font-semibold text-ink">Pencairan ke-{{ $d->period_number }} · <span class="tabular-nums">Rp {{ number_format((float) $d->amount, 0, ',', '.') }}</span></p>
                            <p class="text-sm text-muted">
                                @if ($d->disbursed_at)
                                    Dicairkan {{ $d->disbursed_at->translatedFormat('d M Y') }}
                                    @if ($d->proof_path)
                                        · <x-text-link :href="route('penerima.lamaran.dana.bukti', [$application->id, $d->id])" target="_blank" data-no-skeleton>Lihat bukti</x-text-link>
                                    @endif
                                @else
                                    Dijadwalkan {{ $d->scheduled_date->translatedFormat('d M Y') }}
                                @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-status-chip type="disbursement" :status="$d->status" />
                            @if ($d->status === 'disbursed')
                                <form method="POST" action="{{ route('penerima.lamaran.dana', [$application->id, $d->id]) }}" class="flex gap-2">
                                    @csrf
                                    <x-button size="md" name="answer" value="diterima" data-loading-text="Menyimpan…">Sudah masuk</x-button>
                                    <x-button size="md" variant="secondary" name="answer" value="belum">Belum masuk</x-button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endif

    @if ($monitoring->isNotEmpty())
        <x-card title="Laporan berkala" description="Unggah sebelum tenggatnya supaya beasiswamu tetap lanjut.">
            <ul class="divide-y divide-line">
                @foreach ($monitoring as $req)
                    @php($report = $req->reports->first())
                    <li class="py-4 first:pt-0 last:pb-0">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-semibold text-ink">{{ $req->title }}</p>
                            @if ($report?->decision)
                                <x-status-chip type="monitoring" :status="$report->decision" />
                            @elseif ($report)
                                <x-chip tone="info">Menunggu dinilai</x-chip>
                            @elseif ($req->due_date->isPast())
                                <x-chip tone="danger">Lewat tenggat</x-chip>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-muted">
                            Tenggat {{ $req->due_date->translatedFormat('d M Y') }}
                            @if ($req->min_gpa !== null) · IPK minimal {{ number_format((float) $req->min_gpa, 2, ',', '') }} @endif
                        </p>
                        @if ($req->description)
                            <p class="mt-1 text-sm text-ink">{{ $req->description }}</p>
                        @endif
                        @if ($report?->review_note)
                            <p class="mt-2 text-sm text-ink"><span class="font-semibold">Catatan penyalur:</span> {{ $report->review_note }}</p>
                        @endif

                        @if ($application->status === 'accepted' && ! $report?->reviewed_at)
                            <form method="POST" enctype="multipart/form-data"
                                action="{{ route('penerima.lamaran.laporan', [$application->id, $req->id]) }}"
                                class="mt-3 grid gap-3 sm:grid-cols-2">
                                @csrf
                                <div class="sm:col-span-2">
                                    <x-file-upload name="report" :label="$report ? 'Ganti file laporan' : 'File laporan'" :formats="['pdf', 'jpg', 'png']" :max-kb="5120" required />
                                </div>
                                <x-field name="gpa" type="number" step="0.01" min="0" max="4" label="IPK terbaru"
                                    :value="old('gpa', $report?->gpa)" :required="$req->min_gpa !== null" />
                                <x-field name="note" label="Catatan (opsional)" :value="old('note', $report?->note)" />
                                <div class="sm:col-span-2">
                                    <x-button data-loading-text="Mengunggah…">{{ $report ? 'Kirim ulang laporan' : 'Kirim laporan' }}</x-button>
                                </div>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endif
</div>
