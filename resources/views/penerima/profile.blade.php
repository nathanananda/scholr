@extends('layouts.app')

@section('title', 'Profil')

@section('content')
    @php
        $done = collect($checklist)->where('done', true)->count();
        $pct = (int) round($done / count($checklist) * 100);
        $missing = collect($checklist)->where('done', false)->pluck('label');
        $educationOptions = collect(\App\Models\Scholarships::EDUCATION_LABELS)->except('all')->all();
    @endphp

    <x-page-header title="Profil" description="Data ini dibagikan ke penyalur beasiswa yang kamu lamar." />

    <x-card class="mb-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="font-semibold text-ink">Kelengkapan profil {{ $pct }}%</p>
            @if ($missing->isEmpty())
                <x-chip tone="success" icon="check_circle">Siap melamar</x-chip>
            @endif
        </div>
        <div class="mt-3 h-2 overflow-hidden rounded-full bg-subtle" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Kelengkapan profil">
            <div class="h-full rounded-full bg-primary" style="width: {{ $pct }}%"></div>
        </div>
        @if ($missing->isNotEmpty())
            <p class="mt-3 text-sm text-muted">Isi dulu: {{ $missing->implode(', ') }}. Kamu baru bisa melamar setelah profil lengkap.</p>
        @endif
        @unless ($user->hasVerifiedEmail())
            <x-alert tone="warning" title="Email belum terverifikasi" class="mt-4">
                Cek link verifikasi di {{ $user->email }}.
                <form method="POST" action="{{ route('verification.send') }}" class="mt-2">
                    @csrf
                    <x-button variant="secondary">Kirim ulang link</x-button>
                </form>
            </x-alert>
        @endunless
    </x-card>

    <form method="POST" action="{{ route('penerima.profile.update') }}" enctype="multipart/form-data"
        x-data="{ loading: false, level: @js(old('education_level', $profile?->education_level)) }" x-on:submit="loading = true"
        class="flex flex-col gap-6">
        @csrf
        @method('PUT')

        <x-card title="Data diri">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="name" label="Nama lengkap" :value="old('name', $user->name)" autocomplete="name" required />
                <x-field name="email_display" label="Email" type="email" :value="$user->email" disabled hint="Email tidak bisa diubah." />
                <x-field name="phone" label="Nomor HP" type="tel" inputmode="tel" :value="old('phone', $profile?->phone)" autocomplete="tel" placeholder="08xxxxxxxxxx" />
                <x-select name="gender" label="Jenis kelamin" placeholder="Pilih" :selected="old('gender', $profile?->gender)"
                    :options="['male' => 'Laki-laki', 'female' => 'Perempuan']" />
                <x-field name="birth_place" label="Tempat lahir" :value="old('birth_place', $profile?->birth_place)" />
                <x-field name="birth_date" label="Tanggal lahir" type="date" :value="old('birth_date', $profile?->birth_date?->format('Y-m-d'))" />
                <div class="sm:col-span-2">
                    <x-textarea name="address" label="Alamat" rows="2">{{ old('address', $profile?->address) }}</x-textarea>
                </div>
                <x-select name="province" label="Provinsi" placeholder="Pilih provinsi" :selected="old('province', $profile?->province)"
                    :options="array_combine(\App\Models\PenerimaProfile::PROVINCES, \App\Models\PenerimaProfile::PROVINCES)" />
            </div>
        </x-card>

        <x-card title="Pendidikan">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-select name="education_level" label="Jenjang" placeholder="Pilih jenjang" :selected="old('education_level', $profile?->education_level)"
                    :options="$educationOptions" x-model="level" />
                <x-field name="school_name" label="Nama sekolah / kampus" :value="old('school_name', $profile?->school_name)" />
                <div x-show="@js(\App\Models\PenerimaProfile::COLLEGE_LEVELS).includes(level)" x-cloak>
                    <x-field name="major" label="Jurusan" :value="old('major', $profile?->major)" />
                </div>
                <div x-show="@js(\App\Models\PenerimaProfile::COLLEGE_LEVELS).includes(level)" x-cloak>
                    <x-field name="semester" label="Semester" type="number" inputmode="numeric" min="1" max="14" :value="old('semester', $profile?->semester)" />
                </div>
                <x-field name="gpa" label="IPK / nilai rata-rata" type="number" inputmode="decimal" step="0.01" min="0" max="4"
                    :value="old('gpa', $profile?->gpa)" hint="Skala 0 sampai 4. Untuk rapor, ubah dulu ke skala 4." />
                <div class="sm:col-span-2">
                    @if ($profile?->student_id_path)
                        <p class="mb-2 text-sm text-muted">
                            KTM tersimpan.
                            <a href="{{ route('penerima.profile.ktm') }}" target="_blank" rel="noopener" data-no-skeleton
                                class="font-semibold text-primary underline-offset-4 hover:underline">Lihat file</a>
                        </p>
                    @endif
                    <x-file-upload name="student_id_path" :label="$profile?->student_id_path ? 'Ganti KTM / kartu pelajar' : 'KTM / kartu pelajar'"
                        :formats="['jpg', 'png', 'pdf']" :max-kb="2048" />
                </div>
            </div>
        </x-card>

        <x-card title="Kondisi ekonomi" description="Dipakai penyalur yang menilai kebutuhan ekonomi.">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-field name="parent_income" label="Penghasilan orang tua per bulan (Rp)" type="number" inputmode="numeric" min="0"
                    :value="old('parent_income', $profile?->parent_income !== null ? (int) $profile->parent_income : null)" />
                <x-field name="dependents" label="Jumlah tanggungan keluarga" type="number" inputmode="numeric" min="0" max="20"
                    :value="old('dependents', $profile?->dependents)" />
            </div>
        </x-card>

        <div>
            <x-button size="lg" x-bind:disabled="loading">
                <span x-text="loading ? 'Lagi menyimpan…' : 'Simpan profil'">Simpan profil</span>
            </x-button>
        </div>
    </form>

    <div class="mt-10 grid gap-6 lg:grid-cols-2">
        <x-card title="Rekening untuk pencairan" description="Diperlukan kalau kamu diterima. Nomor rekening disimpan terenkripsi dan hanya dilihat penyalur beasiswa yang menerimamu.">
            <form method="POST" action="{{ route('penerima.profile.rekening') }}" x-data="{ loading: false }" x-on:submit="loading = true" class="flex flex-col gap-4">
                @csrf
                @method('PUT')
                <x-field name="bank_name" label="Nama bank" :value="old('bank_name', $profile?->bank_name)" placeholder="Contoh: BRI" required />
                <x-field name="bank_account_number" label="Nomor rekening" inputmode="numeric" autocomplete="off"
                    :value="old('bank_account_number', $profile?->bank_account_number)" required />
                <x-field name="bank_account_holder" label="Nama pemilik rekening" :value="old('bank_account_holder', $profile?->bank_account_holder)"
                    hint="Sesuai buku tabungan." required />
                @foreach ($errors->getBag('bank')->all() as $message)
                    <p class="text-sm text-danger">{{ $message }}</p>
                @endforeach
                <div><x-button x-bind:disabled="loading">Simpan rekening</x-button></div>
            </form>
        </x-card>

        <x-card title="Ganti password">
            <form method="POST" action="{{ route('akun.password') }}" x-data="{ loading: false }" x-on:submit="loading = true" class="flex flex-col gap-4">
                @csrf
                @method('PUT')
                <x-field name="current_password" label="Password sekarang" type="password" autocomplete="current-password" required />
                <x-field name="password" label="Password baru" type="password" autocomplete="new-password" hint="Minimal 8 karakter." required />
                <x-field name="password_confirmation" label="Ulangi password baru" type="password" autocomplete="new-password" required />
                @foreach ($errors->getBag('password')->all() as $message)
                    <p class="text-sm text-danger">{{ $message }}</p>
                @endforeach
                <div><x-button x-bind:disabled="loading">Ganti password</x-button></div>
            </form>
        </x-card>

        <x-card title="Data kamu" description="Unduh salinan profil, lamaran, dan riwayatnya dalam format JSON.">
            <x-button variant="secondary" :href="route('penerima.profile.export')" data-no-skeleton>Unduh data saya</x-button>
        </x-card>

        <x-card title="Hapus akun" description="Data pribadi dan dokumenmu dihapus permanen. Lamaran yang sudah diproses penyalur tetap tersimpan tanpa namamu.">
            <x-button type="button" variant="danger" x-data x-on:click="$dispatch('open-modal', 'hapus-akun')">Hapus akun</x-button>
        </x-card>
    </div>

    <x-modal name="hapus-akun" title="Hapus akun Scholr kamu?" :show="$errors->getBag('deleteAccount')->isNotEmpty()">
        <p class="text-sm text-muted">Ini tidak bisa dibatalkan. Lamaran yang masih draft atau baru dikirim ikut terhapus.</p>
        <form id="form-hapus-akun" method="POST" action="{{ route('penerima.profile.destroy') }}" class="mt-4">
            @csrf
            @method('DELETE')
            <x-field name="password" id="delete-password" label="Masukkan password untuk konfirmasi" type="password" autocomplete="current-password" required />
            @foreach ($errors->getBag('deleteAccount')->all() as $message)
                <p class="mt-1.5 text-sm text-danger">{{ $message }}</p>
            @endforeach
        </form>
        <x-slot:footer>
            <x-button type="button" variant="secondary" x-on:click="close()">Batal</x-button>
            <x-button variant="danger" form="form-hapus-akun">Ya, hapus akun</x-button>
        </x-slot:footer>
    </x-modal>
@endsection
