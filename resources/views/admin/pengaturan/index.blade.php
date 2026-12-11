@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
    <x-page-header title="Pengaturan" description="Aturan yang berlaku untuk seluruh platform." />

    @foreach (['success' => 'success', 'info' => 'info'] as $key => $tone)
        @if (session($key))
            <x-alert :tone="$tone" class="mb-6">{{ session($key) }}</x-alert>
        @endif
    @endforeach

    <div class="max-w-3xl">
        <x-card title="Mode moderasi beasiswa"
            description="Menentukan kapan admin mengecek beasiswa baru dari penyalur terverifikasi.">
            <form method="POST" action="{{ route('admin.pengaturan.update') }}" class="space-y-5">
                @csrf
                @method('PUT')
                <fieldset>
                    <legend class="sr-only">Mode moderasi</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-radio-card name="moderation_mode" value="setelah_tayang" :checked="$mode === 'setelah_tayang'" title="Setelah tayang">
                            Beasiswa langsung tayang. Admin menangguhkan kalau ada laporan atau pelanggaran. Penyalur yang ditandai wajib review tetap dicek dulu.
                        </x-radio-card>
                        <x-radio-card name="moderation_mode" value="sebelum_tayang" :checked="$mode === 'sebelum_tayang'" title="Sebelum tayang">
                            Setiap beasiswa yang mau dibuka masuk antrian review dulu. Lebih aman, tapi penyalur menunggu persetujuanmu.
                        </x-radio-card>
                    </div>
                </fieldset>
                <p class="text-sm text-muted">
                    Sekarang {{ $requiresReviewCount }} penyalur ditandai wajib review dan {{ $waitingCount }} beasiswa ada di
                    <x-text-link :href="route('admin.review.index')" class="underline">antrian review</x-text-link>.
                    Beasiswa yang sudah tayang tidak terpengaruh perubahan mode.
                </p>
                <div class="flex justify-end">
                    <x-button data-loading-text="Menyimpan…">Simpan mode moderasi</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
