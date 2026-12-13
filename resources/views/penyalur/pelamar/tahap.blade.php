@extends('layouts.app')

@section('title', 'Tahap seleksi · ' . $scholarship->name)

@section('content')
    <x-button variant="ghost" :href="route('penyalur.pelamar.ranking', $scholarship->id)" class="-ml-3 mb-2">
        <x-icon name="arrow_back" /> Kembali ke ranking
    </x-button>

    <x-page-header title="Tahap seleksi lanjutan"
        :description="$scholarship->name . ' · ' . $shortlist->count() . ' pelamar di shortlist'" />

    @if ($locked)
        <x-alert tone="info" class="mb-6">Penerima sudah ditetapkan, jadi jadwal dan hasil tahap tidak bisa diubah lagi.</x-alert>
    @else
        <x-alert tone="info" class="mb-6">
            Jadwal langsung dikirim ke pelamar di shortlist lewat Scholr dan email. Hasil lolos/tidak baru mereka lihat saat hasil akhir diumumkan.
            Setelah semua hasil terisi, tetapkan penerima dari halaman ranking.
        </x-alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
        <div class="flex min-w-0 flex-col gap-6">
            @forelse ($scholarship->stages as $stage)
                @php $results = $stage->results->keyBy('application_id'); @endphp
                <x-card :title="$stage->name"
                    :description="$stage->scheduled_at->translatedFormat('d M Y, H:i') . ' · ' . $stage->location"
                    padding="none" x-data="{ edit: false }">
                    @unless ($locked)
                        <x-slot:actions>
                            <x-button type="button" variant="ghost" x-on:click="edit = !edit" x-text="edit ? 'Tutup' : 'Ubah jadwal'">Ubah jadwal</x-button>
                            @if ($stage->results->isEmpty())
                                <form method="POST" action="{{ route('penyalur.pelamar.tahap.destroy', [$scholarship->id, $stage->id]) }}"
                                    onsubmit="return confirm('Hapus tahap ini? Pelamar di shortlist akan dikabari.')">
                                    @csrf @method('DELETE')
                                    <x-button variant="ghost" data-loading-text="Menghapus…">Hapus</x-button>
                                </form>
                            @endif
                        </x-slot:actions>
                    @endunless

                    @if ($stage->notes)
                        <p class="px-5 pb-4 text-sm text-muted sm:px-6">{{ $stage->notes }}</p>
                    @endif

                    @unless ($locked)
                        <form x-show="edit" x-cloak method="POST" action="{{ route('penyalur.pelamar.tahap.update', [$scholarship->id, $stage->id]) }}"
                            class="grid gap-4 border-t border-line px-5 py-5 sm:grid-cols-2 sm:px-6">
                            @csrf @method('PUT')
                            <x-field name="name" id="name-{{ $stage->id }}" label="Nama tahap" :value="$stage->name" required />
                            <x-field name="scheduled_at" id="scheduled-{{ $stage->id }}" type="datetime-local" label="Tanggal & jam"
                                :value="$stage->scheduled_at->format('Y-m-d\TH:i')" required />
                            <div class="sm:col-span-2">
                                <x-field name="location" id="location-{{ $stage->id }}" label="Lokasi atau link meeting" :value="$stage->location" required />
                            </div>
                            <div class="sm:col-span-2">
                                <x-textarea name="notes" id="notes-{{ $stage->id }}" label="Catatan untuk pelamar (opsional)" rows="2">{{ $stage->notes }}</x-textarea>
                            </div>
                            <div><x-button data-loading-text="Menyimpan…">Simpan & kabari pelamar</x-button></div>
                        </form>
                    @endunless

                    <form method="POST" action="{{ route('penyalur.pelamar.tahap.results', [$scholarship->id, $stage->id]) }}">
                        @csrf
                        <x-table caption="Hasil {{ $stage->name }}" :bordered="false" min-width="640px">
                            <x-slot:head>
                                <tr>
                                    <th scope="col">Pelamar</th>
                                    <th scope="col">Hasil</th>
                                    <th scope="col">Catatan</th>
                                </tr>
                            </x-slot:head>
                            @foreach ($shortlist as $app)
                                @php $result = $results->get($app->id); @endphp
                                <tr>
                                    <td>
                                        <p class="font-semibold text-ink">{{ $app->user->name }}</p>
                                        <p class="text-sm text-muted tabular-nums">Rank SAW #{{ $app->saw_rank }}</p>
                                    </td>
                                    <td>
                                        <fieldset @disabled($locked) class="flex gap-2">
                                            <legend class="sr-only">Hasil {{ $app->user->name }}</legend>
                                            @foreach (['lolos' => 'Lolos', 'tidak_lolos' => 'Tidak lolos'] as $value => $label)
                                                <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-control border border-line px-3 text-sm font-semibold text-ink has-[:checked]:border-primary has-[:checked]:bg-primary-soft">
                                                    <input type="radio" name="results[{{ $app->id }}][result]" value="{{ $value }}"
                                                        @checked($result?->result === $value) class="accent-primary">
                                                    {{ $label }}
                                                </label>
                                            @endforeach
                                        </fieldset>
                                    </td>
                                    <td>
                                        <label for="note-{{ $stage->id }}-{{ $app->id }}" class="sr-only">Catatan untuk {{ $app->user->name }}</label>
                                        <input id="note-{{ $stage->id }}-{{ $app->id }}" type="text" name="results[{{ $app->id }}][note]"
                                            value="{{ $result?->note }}" maxlength="500" @disabled($locked)
                                            class="block min-h-11 w-full rounded-control border border-line-strong bg-surface px-3 text-sm text-ink hover:border-ink disabled:bg-subtle">
                                    </td>
                                </tr>
                            @endforeach
                        </x-table>
                        @unless ($locked)
                            <div class="border-t border-line px-5 py-4 sm:px-6">
                                <x-button data-loading-text="Menyimpan…">Simpan hasil {{ $stage->name }}</x-button>
                            </div>
                        @endunless
                    </form>
                </x-card>
            @empty
                <x-card>
                    <x-empty-state icon="event" title="Belum ada tahap">
                        Tambahkan tahap pertama, misalnya wawancara. Jadwalnya langsung dikirim ke pelamar di shortlist.
                    </x-empty-state>
                </x-card>
            @endforelse
        </div>

        @unless ($locked)
            <x-card title="Tambah tahap" class="lg:sticky lg:top-6 lg:self-start">
                <form method="POST" action="{{ route('penyalur.pelamar.tahap.store', $scholarship->id) }}" class="flex flex-col gap-4">
                    @csrf
                    <x-field name="name" label="Nama tahap" placeholder="Wawancara" :value="old('name')" required />
                    <x-field name="scheduled_at" type="datetime-local" label="Tanggal & jam" :value="old('scheduled_at')" required />
                    <x-field name="location" label="Lokasi atau link meeting" :value="old('location')" required />
                    <x-textarea name="notes" label="Catatan untuk pelamar (opsional)" rows="3"
                        hint="Mis. dokumen yang perlu dibawa atau pakaian.">{{ old('notes') }}</x-textarea>
                    <x-button data-loading-text="Menyimpan…">Tambah & kabari pelamar</x-button>
                </form>
            </x-card>
        @endunless
    </div>
@endsection
