@extends('layouts.app')

@section('title', 'Hasil seleksi · ' . $scholarship->name)

@php
    $score = fn ($value) => $value === null ? '-' : number_format((float) $value, 4, ',', '.');
    $weight = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',') . '%';
    $changed = $applications->filter(fn ($app) => (int) $app->saw_rank !== (int) $app->smart_rank)->count();
@endphp

@section('content')
    <x-button variant="ghost" :href="route('admin.beasiswa.show', $scholarship)" class="-ml-3 mb-2">
        <x-icon name="arrow_back" size="20" />
        Kembali ke detail beasiswa
    </x-button>

    <x-page-header title="Hasil seleksi"
        :description="$scholarship->name . ' · kuota ' . $scholarship->quota . ' penerima. Hanya untuk dilihat, keputusan tetap di tangan penyalur.'" />

    @if ($applications->isEmpty())
        <x-card>
            <x-empty-state icon="leaderboard" title="Belum ada hasil seleksi">
                Penyalur belum menjalankan perhitungan SPK untuk beasiswa ini.
                <x-slot:action>
                    <x-button variant="secondary" :href="route('admin.beasiswa.show', $scholarship)">Kembali ke detail beasiswa</x-button>
                </x-slot:action>
            </x-empty-state>
        </x-card>
    @else
        <x-card title="Peringkat pelamar"
            description="Diurutkan dari peringkat SAW. Selisih menunjukkan seberapa jauh peringkat SMART berbeda."
            padding="none">
            <x-slot:actions>
                <x-chip :tone="$changed ? 'warning' : 'success'">
                    {{ $changed ? $changed . ' pelamar beda peringkat' : 'Peringkat SAW dan SMART sama' }}
                </x-chip>
            </x-slot:actions>

            <x-table caption="Peringkat pelamar SAW dan SMART" :bordered="false" min-width="720px">
                <x-slot:head>
                    <tr>
                        <th scope="col" class="text-right">SAW</th>
                        <th scope="col">Pelamar</th>
                        <th scope="col" class="text-right">Skor SAW</th>
                        <th scope="col" class="text-right">SMART</th>
                        <th scope="col" class="text-right">Skor SMART</th>
                        <th scope="col" class="text-right">Selisih</th>
                        <th scope="col">Status</th>
                    </tr>
                </x-slot:head>
                @foreach ($applications as $app)
                    @php $diff = abs(($app->saw_rank ?? 0) - ($app->smart_rank ?? 0)); @endphp
                    <tr>
                        <td class="text-right font-bold tabular-nums">#{{ $app->saw_rank }}</td>
                        <th scope="row">{{ $app->user?->name ?? 'Akun dihapus' }}</th>
                        <td class="text-right tabular-nums">{{ $score($app->saw_score) }}</td>
                        <td class="text-right tabular-nums">{{ $app->smart_rank ? '#' . $app->smart_rank : '-' }}</td>
                        <td class="text-right tabular-nums">{{ $score($app->smart_score) }}</td>
                        <td @class(['text-right tabular-nums', 'font-semibold text-warning' => $diff > 0, 'text-muted' => $diff === 0])>
                            {{ $diff > 0 ? $diff : '0' }}
                        </td>
                        <td><x-status-chip type="application" :status="$app->status" /></td>
                    </tr>
                @endforeach
            </x-table>
        </x-card>

        <x-card class="mt-6" title="Rincian per kriteria"
            description="Angka atas adalah nilai yang diisi pelamar. Angka bawah adalah nilai setelah dinormalisasi dan dikali bobot."
            padding="none">
            <x-tabs :tabs="['saw' => 'SAW', 'smart' => 'SMART']" group="rincian" label="Metode perhitungan">
                @foreach (['saw' => 'sawResults', 'smart' => 'smartResults'] as $method => $relation)
                    <x-tab-panel :name="$method">
                        <x-table :caption="'Rincian per kriteria metode ' . strtoupper($method)" :bordered="false"
                            :min-width="(260 + $scholarship->criteria->count() * 150) . 'px'">
                            <x-slot:head>
                                <tr>
                                    <th scope="col">Pelamar</th>
                                    @foreach ($scholarship->criteria as $criterion)
                                        <th scope="col" class="text-right">
                                            {{ $criterion->name }}
                                            <span class="block font-medium">{{ $criterion->type === 'Benefit' ? 'Benefit' : 'Cost' }} · {{ $weight($criterion->weight) }}</span>
                                        </th>
                                    @endforeach
                                    <th scope="col" class="text-right">Total</th>
                                </tr>
                            </x-slot:head>
                            @foreach ($method === 'saw' ? $applications : $applications->sortBy('smart_rank') as $app)
                                @php $results = $app->{$relation}->keyBy('criteria_id'); @endphp
                                <tr>
                                    <th scope="row">
                                        <span class="tabular-nums text-muted">#{{ $method === 'saw' ? $app->saw_rank : $app->smart_rank }}</span>
                                        {{ $app->user?->name ?? 'Akun dihapus' }}
                                    </th>
                                    @foreach ($scholarship->criteria as $criterion)
                                        @php $result = $results->get($criterion->id); @endphp
                                        <td class="text-right tabular-nums">
                                            @if ($result)
                                                {{ rtrim(rtrim(number_format((float) $result->raw_value, 4, ',', '.'), '0'), ',') }}
                                                <span class="block text-xs text-muted">{{ $score($result->weighted_value) }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="text-right font-semibold tabular-nums">
                                        {{ $score($method === 'saw' ? $app->saw_score : $app->smart_score) }}
                                    </td>
                                </tr>
                            @endforeach
                        </x-table>
                    </x-tab-panel>
                @endforeach
            </x-tabs>
        </x-card>
    @endif
@endsection
