@extends('layouts.app')

@section('title', 'Profil Organisasi')

@section('content')

    @php
        $profile = auth()->user()->penyalurProfile;
        $statusConfig = [
            'pending' => ['bg-warning-soft text-warning border-sun', 'schedule', 'Menunggu Verifikasi'],
            'verified' => ['bg-primary-soft text-primary border-primary/30', 'check_circle', 'Terverifikasi'],
            'rejected' => ['bg-danger-soft text-danger border-danger/30', 'cancel', 'Ditolak'],
        ];
        $status = $profile?->verification_status ?? 'pending';
        [$sc, $si, $sl] = $statusConfig[$status];
    @endphp

    {{-- Page Header --}}
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-bold text-ink">Profil Organisasi</h1>
            <p class="text-muted text-sm mt-1">Kelola informasi organisasi dan data penanggung jawab.</p>
        </div>
        {{-- Status Badge --}}
        <div class="flex items-center gap-2 px-4 py-2 rounded-xl border {{ $sc }} text-sm font-semibold">
            <span class="material-symbols-rounded shrink-0 text-sm" aria-hidden="true">{{ $si }}</span>
            {{ $sl }}
        </div>
    </div>

    {{-- Alert verifikasi ditolak --}}
    @if ($status === 'rejected' && $profile?->verification_note)
        <x-alert tone="danger" title="Verifikasi lembagamu ditolak admin" class="mb-5">
            Catatan: {{ $profile->verification_note }}
            <span class="mt-1 block">
                Perbaiki data di bawah lalu simpan untuk mengajukan ulang. Kalau datamu sudah benar,
                <x-text-link :href="route('laporan.create', ['kategori' => 'banding_verifikasi'])" class="underline">ajukan banding</x-text-link>.
            </span>
        </x-alert>
    @endif

    {{-- Alert info pending --}}
    @if ($status === 'pending')
        <div
            class="mb-5 flex items-start gap-3 bg-warning-soft border border-sun text-warning rounded-xl px-4 py-3 text-sm">
            <span class="material-symbols-rounded shrink-0 mt-0.5 flex-shrink-0" aria-hidden="true">schedule</span>
            <div>
                <p class="font-semibold">Profil sedang menunggu verifikasi admin.</p>
                <p class="mt-0.5 text-warning">Kamu bisa memperbarui data sambil menunggu. Admin akan mereview kembali
                    setelah ada perubahan.</p>
            </div>
        </div>
    @endif

    {{-- Session alerts --}}
    @if (session('success'))
        <div
            class="mb-5 flex items-center gap-3 bg-primary-soft border border-primary/30 text-primary rounded-xl px-4 py-3 text-sm">
            <span class="material-symbols-rounded shrink-0" aria-hidden="true">check_circle</span> {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="mb-5 flex items-center gap-3 bg-danger-soft border border-danger/30 text-danger rounded-xl px-4 py-3 text-sm">
            <span class="material-symbols-rounded shrink-0" aria-hidden="true">error</span> {{ session('error') }}
        </div>
    @endif
    @if (session('info'))
        <x-alert tone="info" class="mb-5">{{ session('info') }}</x-alert>
    @endif

    <form action="{{ route('penyalur.profile.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

            {{-- ========== Kolom Kiri: Logo + Info Singkat ========== --}}
            <div class="lg:col-span-1 flex flex-col gap-4">

                {{-- Logo --}}
                <div class="bg-surface rounded-2xl border border-line p-5 flex flex-col items-center text-center gap-4">
                    <div class="relative group">
                        @if ($profile?->logo_path)
                            <img src="{{ Storage::url($profile->logo_path) }}" alt="Logo"
                                class="w-24 h-24 rounded-2xl object-cover border-2 border-line">
                        @else
                            <div
                                class="w-24 h-24 rounded-2xl bg-primary-soft border-2 border-dashed border-primary/30 flex items-center justify-center">
                                <span class="material-symbols-rounded shrink-0 text-primary text-3xl" aria-hidden="true">apartment</span>
                            </div>
                        @endif
                        {{-- Overlay upload --}}
                        <label for="logo"
                            class="absolute inset-0 rounded-2xl bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer flex items-center justify-center">
                            <span class="material-symbols-rounded shrink-0 text-white text-xl" aria-hidden="true">photo_camera</span>
                        </label>
                        <input type="file" id="logo" name="logo" accept="image/*" class="hidden"
                            onchange="previewLogo(this)">
                    </div>
                    <div>
                        <p class="font-display font-bold text-ink">{{ $profile?->organization_name ?? '—' }}</p>
                        <p class="text-muted text-xs mt-0.5">{{ auth()->user()->email }}</p>
                    </div>
                    <label for="logo"
                        class="inline-flex items-center gap-2 text-xs text-primary hover:text-ink hover:bg-primary-soft px-3 py-1.5 rounded-lg transition-all cursor-pointer font-medium border border-primary/30">
                        <span class="material-symbols-rounded shrink-0 text-xs" aria-hidden="true">upload</span> Upload Logo
                    </label>
                    <p class="text-muted text-xs">JPG, PNG, maks. 2MB</p>
                </div>

                {{-- KTP PIC --}}
                <div class="bg-surface rounded-2xl border border-line p-5">
                    <p class="text-xs font-semibold text-muted uppercase tracking-wide mb-3">KTP Penanggung Jawab</p>
                    @if ($profile?->pic_id_card_path)
                        <img src="{{ route('penyalur.profile.ktp') }}" alt="KTP PIC"
                            class="w-full rounded-xl border border-line object-cover mb-3">
                    @else
                        <div
                            class="w-full h-28 rounded-xl border-2 border-dashed border-line flex flex-col items-center justify-center gap-2 mb-3">
                            <span class="material-symbols-rounded shrink-0 text-muted text-2xl" aria-hidden="true">badge</span>
                            <p class="text-muted text-xs">Belum ada foto KTP</p>
                        </div>
                    @endif
                    <label for="pic_id_card"
                        class="w-full inline-flex items-center justify-center gap-2 text-xs text-primary hover:bg-primary-soft px-3 py-2 rounded-lg transition-all cursor-pointer font-medium border border-primary/30">
                        <span class="material-symbols-rounded shrink-0 text-xs" aria-hidden="true">upload</span> Upload Foto KTP
                    </label>
                    <input type="file" id="pic_id_card" name="pic_id_card" accept="image/*,application/pdf"
                        class="hidden">
                    <p class="text-muted text-xs mt-2 text-center">JPG, PNG, PDF · maks. 5MB</p>
                </div>

            </div>

            {{-- ========== Kolom Kanan: Form ========== --}}
            <div class="lg:col-span-2 flex flex-col gap-5">

                {{-- Informasi Organisasi --}}
                <div class="bg-surface rounded-2xl border border-line overflow-hidden">
                    <div class="px-5 py-4 border-b border-line">
                        <h2 class="font-display font-bold text-ink">Informasi Organisasi</h2>
                    </div>
                    <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">

                        {{-- Nama Organisasi --}}
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-ink mb-1.5">
                                Nama Organisasi <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="organization_name"
                                value="{{ old('organization_name', $profile?->organization_name) }}"
                                placeholder="PT. Maju Bersama / Yayasan Peduli Pendidikan"
                                class="w-full border border-line rounded-xl px-4 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent @error('organization_name') border-danger @enderror">
                            @error('organization_name')
                                <p class="text-xs text-danger mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Tipe Organisasi --}}
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1.5">
                                Tipe Organisasi <span class="text-danger">*</span>
                            </label>
                            <select name="organization_type"
                                class="w-full border border-line rounded-xl px-4 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent @error('organization_type') border-danger @enderror">
                                <option value="">-- Pilih Tipe --</option>
                                @foreach (['perusahaan' => 'Perusahaan', 'yayasan' => 'Yayasan', 'pemerintah' => 'Pemerintah', 'perguruan_tinggi' => 'Perguruan Tinggi', 'lainnya' => 'Lainnya'] as $val => $label)
                                    <option value="{{ $val }}"
                                        {{ old('organization_type', $profile?->organization_type) === $val ? 'selected' : '' }}>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                            @error('organization_type')
                                <p class="text-xs text-danger mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- NPWP --}}
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1.5">NPWP</label>
                            <input type="text" name="npwp" value="{{ old('npwp', $profile?->npwp) }}"
                                placeholder="00.000.000.0-000.000"
                                class="w-full border border-line rounded-xl px-4 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                        </div>

                        {{-- Nomor Telepon --}}
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1.5">
                                Nomor Telepon <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="phone" value="{{ old('phone', $profile?->phone) }}"
                                placeholder="021-xxxx-xxxx"
                                class="w-full border border-line rounded-xl px-4 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent @error('phone') border-danger @enderror">
                            @error('phone')
                                <p class="text-xs text-danger mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Website --}}
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1.5">Website</label>
                            <input type="url" name="website" value="{{ old('website', $profile?->website) }}"
                                placeholder="https://organisasi.co.id"
                                class="w-full border border-line rounded-xl px-4 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                        </div>

                        {{-- Alamat --}}
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-ink mb-1.5">
                                Alamat <span class="text-danger">*</span>
                            </label>
                            <textarea name="address" rows="3" placeholder="Jl. Sudirman No. 1, Jakarta Pusat, DKI Jakarta 10220"
                                class="w-full border border-line rounded-xl px-4 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent resize-none @error('address') border-danger @enderror">{{ old('address', $profile?->address) }}</textarea>
                            @error('address')
                                <p class="text-xs text-danger mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>
                </div>

                {{-- Data Penanggung Jawab (PIC) --}}
                <div class="bg-surface rounded-2xl border border-line overflow-hidden">
                    <div class="px-5 py-4 border-b border-line">
                        <h2 class="font-display font-bold text-ink">Penanggung Jawab (PIC)</h2>
                        <p class="text-muted text-xs mt-0.5">Data ini digunakan untuk keperluan verifikasi oleh admin.
                        </p>
                    </div>
                    <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">

                        {{-- Nama PIC --}}
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1.5">
                                Nama PIC <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="pic_name" value="{{ old('pic_name', $profile?->pic_name) }}"
                                placeholder="Nama lengkap penanggung jawab"
                                class="w-full border border-line rounded-xl px-4 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent @error('pic_name') border-danger @enderror">
                            @error('pic_name')
                                <p class="text-xs text-danger mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Telepon PIC --}}
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1.5">
                                Nomor HP PIC <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="pic_phone" value="{{ old('pic_phone', $profile?->pic_phone) }}"
                                placeholder="08xx-xxxx-xxxx"
                                class="w-full border border-line rounded-xl px-4 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent @error('pic_phone') border-danger @enderror">
                            @error('pic_phone')
                                <p class="text-xs text-danger mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>
                </div>

                {{-- Akun --}}
                <div class="bg-surface rounded-2xl border border-line overflow-hidden">
                    <div class="px-5 py-4 border-b border-line">
                        <h2 class="font-display font-bold text-ink">Informasi Akun</h2>
                    </div>
                    <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1.5">Nama</label>
                            <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}"
                                class="w-full border border-line rounded-xl px-4 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1.5">Email</label>
                            <input type="email" value="{{ auth()->user()->email }}" disabled
                                class="w-full border border-line rounded-xl px-4 py-2.5 text-sm text-muted bg-subtle cursor-not-allowed">
                            <p class="text-xs text-muted mt-1">Email tidak dapat diubah.</p>
                        </div>
                    </div>
                </div>

                {{-- Submit --}}
                <div class="flex items-center justify-end gap-3">
                    <a href="{{ route('penyalur.dashboard') }}"
                        class="px-5 py-2.5 text-sm font-medium text-muted hover:bg-subtle rounded-xl transition-colors">
                        Batal
                    </a>
                    <button type="submit"
                        class="inline-flex items-center gap-2 bg-primary hover:bg-primary-hover text-white text-sm font-semibold px-6 py-2.5 rounded-xl transition-colors shadow-sm ">
                        <span class="material-symbols-rounded shrink-0" aria-hidden="true">save</span> Simpan Perubahan
                    </button>
                </div>

            </div>
        </div>
    </form>

@endsection

@section('script')
    <script>
        function previewLogo(input) {
            if (!input.files || !input.files[0]) return;
            const reader = new FileReader();
            reader.onload = (e) => {
                const existing = document.querySelector('.w-24.h-24');
                if (existing.tagName === 'IMG') {
                    existing.src = e.target.result;
                } else {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.className = 'w-24 h-24 rounded-2xl object-cover border-2 border-line';
                    img.alt = 'Logo Preview';
                    existing.replaceWith(img);
                }
            };
            reader.readAsDataURL(input.files[0]);
        }
    </script>
@endsection
