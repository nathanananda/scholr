@extends('layouts.app')

{{-- SEMENTARA: halaman ini belum di-restyle ke design.md (docs/admin.md fase 7), masih butuh Font Awesome. --}}
@push('head')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
        integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
@endpush

@section('title', 'Detail penyalur: ' . ($profile->organization_name ?? 'Tanpa nama'))

@section('content')

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 text-sm text-slate-400 mb-5">
        <a href="{{ route('admin.verifikasi-penyalur.index') }}" class="hover:text-teal-600 transition-colors">
            Verifikasi Penyalur
        </a>
        <i class="fa-solid fa-chevron-right text-[10px]"></i>
        <span class="text-slate-600 font-medium">{{ Str::limit($profile->organization_name ?? 'Detail', 40) }}</span>
    </div>

    @php
        $statusConfig = [
            'pending' => ['bg-amber-50 text-amber-700 border-amber-200', 'fa-clock', 'Menunggu Verifikasi'],
            'verified' => ['bg-emerald-50 text-emerald-700 border-emerald-200', 'fa-circle-check', 'Terverifikasi'],
            'rejected' => ['bg-red-50 text-red-600 border-red-200', 'fa-circle-xmark', 'Ditolak'],
        ];
        [$sc, $si, $sl] = $statusConfig[$profile->verification_status] ?? [
            'bg-slate-100 text-slate-500 border-slate-200',
            'fa-circle',
            $profile->verification_status,
        ];

        $typeLabel =
            [
                'perusahaan' => 'Perusahaan',
                'yayasan' => 'Yayasan',
                'pemerintah' => 'Pemerintah',
                'perguruan_tinggi' => 'Perguruan Tinggi',
                'lainnya' => 'Lainnya',
            ][$profile->organization_type] ?? $profile->organization_type;
    @endphp

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div class="flex items-center gap-4">
            @if ($profile->logo_path)
                <img src="{{ Storage::url($profile->logo_path) }}" alt="Logo"
                    class="w-14 h-14 rounded-2xl object-cover border border-slate-200 flex-shrink-0">
            @else
                <div
                    class="w-14 h-14 rounded-2xl bg-teal-50 border border-teal-100 flex items-center justify-center flex-shrink-0">
                    <i class="fa-solid fa-building text-teal-400 text-2xl"></i>
                </div>
            @endif
            <div>
                <h1 class="font-display text-xl font-bold text-slate-800">{{ $profile->organization_name ?? '-' }}</h1>
                <p class="text-slate-400 text-sm mt-0.5">{{ $profile->user->email }}</p>
            </div>
        </div>
        <div class="flex items-center gap-2 px-4 py-2 rounded-xl border {{ $sc }} text-sm font-semibold">
            <i class="fa-solid {{ $si }}"></i> {{ $sl }}
        </div>
    </div>

    {{-- Catatan penolakan sebelumnya --}}
    @if ($profile->verification_status === 'rejected' && $profile->verification_note)
        <div class="mb-5 flex items-start gap-3 bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-3 text-sm">
            <i class="fa-solid fa-triangle-exclamation mt-0.5 flex-shrink-0"></i>
            <div>
                <p class="font-semibold">Catatan penolakan sebelumnya:</p>
                <p class="mt-0.5">{{ $profile->verification_note }}</p>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- ===== Kolom Kiri ===== --}}
        <div class="lg:col-span-1 flex flex-col gap-4">

            {{-- Info Singkat --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-4">Info Akun</p>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Nama Akun</span>
                        <span class="font-medium text-slate-700 text-right">{{ $profile->user->name }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Email</span>
                        <span class="font-medium text-slate-700 text-right">{{ $profile->user->email }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Tipe</span>
                        <span class="font-medium text-slate-700">{{ $typeLabel }}</span>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Daftar</span>
                        <span class="font-medium text-slate-700">{{ $profile->created_at->format('d M Y') }}</span>
                    </div>
                    @if ($profile->verified_at)
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-400">Diverifikasi</span>
                            <span class="font-medium text-slate-700">{{ $profile->verified_at->format('d M Y') }}</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- KTP PIC --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <p class="text-xs font-semibold text-slate-400 uppercase tracking-wide mb-3">Foto KTP PIC</p>
                @if ($profile->pic_id_card_path)
                    @php $ext = pathinfo($profile->pic_id_card_path, PATHINFO_EXTENSION); @endphp
                    @if (in_array(strtolower($ext), ['jpg', 'jpeg', 'png']))
                        <a href="{{ route('admin.verifikasi-penyalur.ktp', $profile->id) }}" target="_blank" rel="noopener" data-no-skeleton>
                            <img src="{{ route('admin.verifikasi-penyalur.ktp', $profile->id) }}" alt="KTP PIC"
                                class="w-full rounded-xl border border-slate-200 object-cover hover:opacity-90 transition-opacity">
                        </a>
                    @else
                        <a href="{{ route('admin.verifikasi-penyalur.ktp', $profile->id) }}" target="_blank" rel="noopener" data-no-skeleton
                            class="flex items-center gap-3 p-3 bg-slate-50 border border-slate-200 rounded-xl hover:bg-slate-100 transition-colors">
                            <i class="fa-solid fa-file-pdf text-red-500 text-xl"></i>
                            <span class="text-sm text-teal-600 font-medium hover:underline">Lihat File KTP</span>
                        </a>
                    @endif
                @else
                    <div
                        class="w-full h-24 rounded-xl border-2 border-dashed border-slate-200 flex flex-col items-center justify-center gap-2">
                        <i class="fa-solid fa-id-card text-slate-300 text-xl"></i>
                        <p class="text-slate-400 text-xs">Belum ada foto KTP</p>
                    </div>
                @endif
            </div>

        </div>

        {{-- ===== Kolom Kanan ===== --}}
        <div class="lg:col-span-2 flex flex-col gap-5">

            {{-- Detail Organisasi --}}
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h2 class="font-display font-bold text-slate-800">Informasi Organisasi</h2>
                </div>
                <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-4 text-sm">
                    <div>
                        <p class="text-xs text-slate-400 mb-0.5">Nama Organisasi</p>
                        <p class="font-semibold text-slate-800">{{ $profile->organization_name ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 mb-0.5">Tipe Organisasi</p>
                        <p class="font-semibold text-slate-800">{{ $typeLabel }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 mb-0.5">NPWP</p>
                        <p class="font-semibold text-slate-800">{{ $profile->npwp ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 mb-0.5">Nomor Telepon</p>
                        <p class="font-semibold text-slate-800">{{ $profile->phone ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 mb-0.5">Website</p>
                        @if ($profile->website)
                            <a href="{{ $profile->website }}" target="_blank"
                                class="font-semibold text-teal-600 hover:underline">{{ $profile->website }}</a>
                        @else
                            <p class="font-semibold text-slate-800">-</p>
                        @endif
                    </div>
                    <div class="sm:col-span-2">
                        <p class="text-xs text-slate-400 mb-0.5">Alamat</p>
                        <p class="font-semibold text-slate-800">{{ $profile->address ?? '-' }}</p>
                    </div>
                </div>
            </div>

            {{-- Data PIC --}}
            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h2 class="font-display font-bold text-slate-800">Penanggung Jawab (PIC)</h2>
                </div>
                <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-4 text-sm">
                    <div>
                        <p class="text-xs text-slate-400 mb-0.5">Nama PIC</p>
                        <p class="font-semibold text-slate-800">{{ $profile->pic_name ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-400 mb-0.5">Nomor HP PIC</p>
                        <p class="font-semibold text-slate-800">{{ $profile->pic_phone ?? '-' }}</p>
                    </div>
                </div>
            </div>

            {{-- ===== Action Panel ===== --}}
            {{-- Keputusan hanya untuk profil pending. Profil ditolak kembali ke pending saat penyalur mengajukan ulang. --}}
            @if ($profile->verification_status === 'pending')
                {{-- Checklist wajib lengkap sebelum verifikasi (docs/admin.md §2.1, PenyalurProfile::CHECKLIST). --}}
                <x-card title="Keputusan verifikasi"
                    description="Cek setiap poin di bawah dari data dan dokumen di halaman ini. Semua poin harus dicentang sebelum lembaga ini bisa diverifikasi.">
                    <form id="form-verifikasi" method="POST" action="{{ route('admin.verifikasi-penyalur.approve', $profile->id) }}">
                        @csrf
                        <fieldset>
                            <legend class="sr-only">Checklist verifikasi</legend>
                            <div class="divide-y divide-line">
                                @foreach (\App\Models\PenyalurProfile::CHECKLIST as $key => $label)
                                    <x-checkbox :name="'checklist[' . $key . ']'" :checked="old('checklist.' . $key)">{{ $label }}</x-checkbox>
                                @endforeach
                            </div>
                        </fieldset>
                    </form>

                    <div class="mt-5 flex flex-col-reverse gap-2 border-t border-line pt-4 sm:flex-row sm:justify-end">
                        <x-button type="button" variant="secondary" x-data x-on:click="$dispatch('open-modal', 'tolak-penyalur')">
                            Tolak dengan alasan
                        </x-button>
                        <x-button form="form-verifikasi" data-loading-text="Memverifikasi…">
                            Verifikasi lembaga ini
                        </x-button>
                    </div>
                </x-card>
            @elseif ($profile->verification_status === 'verified')
                <div class="bg-emerald-50 border border-emerald-200 rounded-2xl px-5 py-4 flex items-center gap-3">
                    <i class="fa-solid fa-circle-check text-emerald-600 text-lg flex-shrink-0"></i>
                    <div>
                        <p class="font-semibold text-emerald-700 text-sm">Akun sudah terverifikasi</p>
                        <p class="text-emerald-600 text-xs mt-0.5">Diverifikasi pada
                            {{ $profile->verified_at?->format('d M Y, H:i') }}</p>
                    </div>
                </div>
            @endif

        </div>
    </div>

    @if ($profile->verification_status === 'pending')
        <x-modal name="tolak-penyalur" :title="'Tolak ' . $profile->organization_name . '?'"
            :show="$errors->has('verification_note')">
            <form method="POST" action="{{ route('admin.verifikasi-penyalur.reject', $profile->id) }}">
                @csrf
                <p class="mb-4 text-sm">Penyalur bakal dapat alasan ini lewat notifikasi dan email, lalu bisa memperbaiki data dan mengajukan ulang.</p>
                <x-textarea name="verification_note" label="Alasan penolakan" rows="4" required
                    hint="Tulis yang spesifik, mis. foto KTP penanggung jawab buram, upload ulang yang lebih jelas.">{{ old('verification_note') }}</x-textarea>
                <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-button type="button" variant="secondary" x-on:click="close()">Batal</x-button>
                    <x-button variant="danger" data-loading-text="Menolak…">Tolak penyalur ini</x-button>
                </div>
            </form>
        </x-modal>
    @endif
@endsection
