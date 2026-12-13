@extends('layouts.app')

@section('title', 'Lamar · ' . $scholarship->name)

@section('content')
    <x-button variant="ghost" :href="route('penerima.beasiswa.show', $scholarship->id)" class="-ml-3 mb-2">
        <x-icon name="arrow_back" /> Detail beasiswa
    </x-button>

    <x-page-header :title="'Lamar ' . $scholarship->name"
        :description="'Pendaftaran tutup ' . $scholarship->end_date->translatedFormat('d F Y') . '. Lamaran yang sudah dikirim tidak bisa diubah, jadi cek lagi sebelum kirim.'" />

    @if ($errors->any())
        <x-alert tone="danger" title="Ada isian yang perlu dibenerin" class="mb-6">
            <ul class="list-disc pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    {{-- step: isi → ringkasan (docs/penerima.md §4.4: ringkasan sebelum kirim) --}}
    <form action="{{ route('penerima.beasiswa.store', $scholarship->id) }}" method="POST" enctype="multipart/form-data"
        x-data="applyForm()" x-on:submit="loading = true" class="mx-auto flex max-w-3xl flex-col gap-6">
        @csrf

        <div x-show="step === 'isi'" class="flex flex-col gap-6">
            @if ($scholarship->criteria->isNotEmpty())
                <x-card title="Data penilaian" description="Isi sesuai dokumenmu. Penyalur mencocokkan nilai ini dengan dokumen buktinya.">
                    <div class="flex flex-col gap-5">
                        @foreach ($scholarship->criteria as $criterion)
                            @php $proof = $criterion->proofDocument?->name; @endphp
                            @if ($criterion->input_type === 'number')
                                <x-field :name="'criteria[' . $criterion->id . ']'" :label="$criterion->name" type="number" step="0.01" min="0"
                                    inputmode="decimal" :value="old('criteria.' . $criterion->id)" required
                                    :hint="$proof ? 'Dibuktikan dengan ' . $proof . '.' : null"
                                    data-summary="{{ $criterion->name }}" />
                            @else
                                <fieldset data-summary-group="{{ $criterion->name }}">
                                    <legend class="text-sm font-semibold text-ink">{{ $criterion->name }}</legend>
                                    @if ($proof)
                                        <p class="mt-0.5 text-sm text-muted">Dibuktikan dengan {{ $proof }}.</p>
                                    @endif
                                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                        @foreach ($criterion->ranges->sortByDesc('score') as $range)
                                            <x-radio-card :name="'criteria[' . $criterion->id . ']'" :value="$range->id" :title="$range->label"
                                                :checked="(string) old('criteria.' . $criterion->id) === (string) $range->id" required />
                                        @endforeach
                                    </div>
                                    <x-input-message :id="'criteria-' . $criterion->id" :error="$errors->first('criteria.' . $criterion->id)" />
                                </fieldset>
                            @endif
                        @endforeach
                    </div>
                </x-card>
            @endif

            @if ($scholarship->documents->isNotEmpty())
                <x-card title="Dokumen" description="Kalau ada dokumen yang belum siap, simpan sebagai draft dan lengkapi nanti dari menu Dokumen.">
                    <div class="flex flex-col gap-5">
                        @foreach ($scholarship->documents as $doc)
                            <x-file-upload :name="'documents[' . $doc->id . ']'" :label="$doc->name . ($doc->is_required ? '' : ' (opsional)')"
                                :formats="$doc->formats()" :max-kb="$doc->max_size_kb ?? 2048" :hint="$doc->description"
                                data-summary="{{ $doc->name }}" />
                        @endforeach
                    </div>
                </x-card>
            @endif

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <x-button type="submit" name="action" value="draft" variant="secondary" formnovalidate x-bind:disabled="loading">
                    Simpan sebagai draft
                </x-button>
                <x-button type="button" x-on:click="review()">Cek ringkasan</x-button>
            </div>
        </div>

        <div x-show="step === 'ringkasan'" x-cloak class="flex flex-col gap-6">
            <x-card title="Ringkasan lamaran" description="Pastikan semuanya sudah benar. Setelah dikirim, lamaran tidak bisa diubah.">
                <dl class="divide-y divide-line">
                    <template x-for="row in rows" :key="row.label">
                        <div class="flex flex-col gap-1 py-3 sm:flex-row sm:justify-between sm:gap-6">
                            <dt class="text-sm text-muted" x-text="row.label"></dt>
                            <dd class="text-sm font-medium sm:text-right" :class="row.empty ? 'text-danger' : 'text-ink'" x-text="row.value"></dd>
                        </div>
                    </template>
                </dl>
            </x-card>

            <x-card>
                <div class="flex flex-col gap-4">
                    <x-checkbox name="confirm" :checked="old('confirm')">
                        Data dan dokumen yang aku kirim benar dan milikku sendiri.
                    </x-checkbox>
                    <x-checkbox name="consent" :checked="old('consent')">
                        Aku setuju profil, nilai, dan dokumen lamaranku dibagikan ke {{ $scholarship->organizationName() }} untuk seleksi beasiswa ini
                        (<x-text-link :href="route('legal.privasi')" target="_blank">Kebijakan Privasi</x-text-link>).
                    </x-checkbox>
                </div>
            </x-card>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <x-button type="button" variant="secondary" x-on:click="step = 'isi'; window.scrollTo({ top: 0 })">Ubah isian</x-button>
                <x-button type="submit" name="action" value="submit" x-bind:disabled="loading">
                    <span x-text="loading ? 'Lagi mengirim…' : 'Kirim lamaran'">Kirim lamaran</span>
                </x-button>
            </div>
        </div>
    </form>
@endsection

@section('script')
    <script>
        function applyForm() {
            return {
                step: @js($errors->has('confirm') || $errors->has('consent') ? 'ringkasan' : 'isi'),
                loading: false,
                rows: [],
                review() {
                    const form = this.$root;
                    // Cek isian wajib di browser dulu (kecuali checkbox persetujuan di langkah berikutnya)
                    const firstInvalid = [...form.querySelectorAll('[x-show="step === \'isi\'"] :is(input, select)')]
                        .find(el => !el.checkValidity());
                    if (firstInvalid) {
                        firstInvalid.reportValidity();
                        return;
                    }

                    this.rows = [];
                    form.querySelectorAll('[data-summary]').forEach(el => {
                        const input = el.matches('input') ? el : el.querySelector('input');
                        if (input?.type === 'file') {
                            const file = input.files[0];
                            this.rows.push({ label: el.dataset.summary, value: file ? file.name : 'Belum diupload', empty: !file });
                        } else {
                            this.rows.push({ label: el.dataset.summary, value: input?.value || 'Belum diisi', empty: !input?.value });
                        }
                    });
                    form.querySelectorAll('[data-summary-group]').forEach(group => {
                        const checked = group.querySelector('input:checked');
                        const label = checked?.closest('label')?.querySelector('[data-title]')?.textContent ?? checked?.closest('label')?.innerText.trim();
                        this.rows.push({ label: group.dataset.summaryGroup, value: label || 'Belum dipilih', empty: !checked });
                    });

                    this.step = 'ringkasan';
                    window.scrollTo({ top: 0 });
                },
            };
        }
    </script>
@endsection
