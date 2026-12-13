<?php

namespace App\Http\Controllers\Penerima;

use App\Http\Controllers\Controller;
use App\Models\PenerimaProfile;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProfilePenerimaController extends Controller
{

    /**
     * GET /penerima/profil
     */
    public function index()
    {
        $user = Auth::user();
        $profile = $user->penerimaProfile;

        return view('penerima.profile', [
            'user' => $user,
            'profile' => $profile,
            'checklist' => PenerimaProfile::checklist($user, $profile),
        ]);
    }

    /**
     * PUT /penerima/profil
     */
    public function update(Request $request)
    {
        $request->validate([
            // users
            'name'            => ['required', 'string', 'max:255'],
            // penerima_profiles
            'phone'           => ['nullable', 'string', 'max:20'],
            'gender'          => ['nullable', 'in:male,female'],
            'birth_place'     => ['nullable', 'string', 'max:100'],
            'birth_date'      => ['nullable', 'date', 'before:today'],
            'address'         => ['nullable', 'string', 'max:500'],
            'province'        => ['nullable', Rule::in(PenerimaProfile::PROVINCES)],
            'education_level' => ['nullable', 'in:sd,smp,sma,d3,s1,s2,s3'],
            'school_name'     => ['nullable', 'string', 'max:255'],
            'major'           => ['nullable', 'string', 'max:255'],
            'semester'        => ['nullable', 'integer', 'min:1', 'max:14'],
            'gpa'             => ['nullable', 'numeric', 'min:0', 'max:4'],
            'student_id_path' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,application/pdf', 'max:2048'],
            'parent_income'   => ['nullable', 'integer', 'min:0'],
            'dependents'      => ['nullable', 'integer', 'min:0', 'max:20'],
        ], [
            'name.required'       => 'Nama lengkap wajib diisi.',
            'birth_date.before'   => 'Tanggal lahir harus sebelum hari ini.',
            'gpa.max'             => 'IPK maksimal 4.00.',
            'gpa.min'             => 'IPK tidak boleh negatif.',
            'student_id_path.max' => 'Ukuran file KTM maksimal 2 MB.',
        ]);

        $user = Auth::user();

        // Update nama di tabel users
        $user->update(['name' => $request->name]);

        // Resolve atau buat profil
        $profile = PenerimaProfile::firstOrNew(['user_id' => $user->id]);

        $profile->fill([
            'phone'           => $request->phone,
            'gender'          => $request->gender,
            'birth_place'     => $request->birth_place,
            'birth_date'      => $request->birth_date,
            'address'         => $request->address,
            'province'        => $request->province,
            'education_level' => $request->education_level,
            'school_name'     => $request->school_name,
            'major'           => $request->major,
            'semester'        => $request->semester,
            'gpa'             => $request->gpa,
            'parent_income'   => $request->parent_income,
            'dependents'      => $request->dependents,
        ]);

        // Handle upload KTM
        if ($request->hasFile('student_id_path')) {
            // Hapus file lama
            if ($profile->student_id_path) {
                Storage::disk('local')->delete($profile->student_id_path);
            }

            $profile->student_id_path = $request->file('student_id_path')
                ->store("penerima/{$user->id}/ktm", 'local');
        }

        $profile->save();

        return redirect()->route('penerima.profile')
            ->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * PUT /penerima/profile/rekening
     * Rekening untuk pencairan dana (docs/penerima.md §4.8). Nomor rekening disimpan terenkripsi.
     */
    public function updateBank(Request $request)
    {
        $data = $request->validateWithBag('bank', [
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'string', 'regex:/^[0-9]{6,20}$/'],
            'bank_account_holder' => ['required', 'string', 'max:150'],
        ], [
            'bank_name.required' => 'Nama bank diisi dulu ya.',
            'bank_account_number.required' => 'Nomor rekening diisi dulu ya.',
            'bank_account_number.regex' => 'Nomor rekening hanya angka, 6 sampai 20 digit.',
            'bank_account_holder.required' => 'Nama pemilik rekening diisi dulu ya.',
        ]);

        PenerimaProfile::firstOrNew(['user_id' => Auth::id()])->fill($data)->save();

        return redirect()->route('penerima.profile')->with('success', 'Rekening tersimpan.');
    }

    /**
     * GET /penerima/profile/unduh-data
     * Salinan data pribadi milik sendiri dalam JSON (hak subjek data, docs/penerima.md §4.9).
     */
    public function export()
    {
        $user = Auth::user()->load([
            'penerimaProfile',
            'applications.scholarship:id,name',
            'applications.criteriaValues.criteria:id,name',
            'applications.documents.scholarshipDocument:id,name',
            'applications.statusLogs',
        ]);
        $profile = $user->penerimaProfile;

        $data = [
            'diunduh_pada' => now()->toIso8601String(),
            'akun' => $user->only('name', 'email', 'created_at', 'email_verified_at', 'consented_at'),
            'profil' => $profile
                ? $profile->makeVisible('bank_account_number')->only([
                    'phone', 'birth_place', 'birth_date', 'gender', 'address', 'province', 'education_level',
                    'school_name', 'major', 'semester', 'gpa', 'parent_income', 'dependents',
                    'bank_name', 'bank_account_number', 'bank_account_holder',
                ])
                : null,
            'lamaran' => $user->applications->map(fn ($app) => [
                'nomor' => $app->number(),
                'beasiswa' => $app->scholarship?->name,
                'status' => $app->publicStatus(),
                'dikirim' => $app->submitted_at?->toIso8601String(),
                'nilai_kriteria' => $app->criteriaValues->map(fn ($v) => ['kriteria' => $v->criteria?->name, 'nilai' => $v->value]),
                'dokumen' => $app->documents->map(fn ($d) => ['dokumen' => $d->scholarshipDocument?->name, 'file' => $d->original_filename, 'status' => $d->status]),
                'riwayat' => $app->statusLogs->map(fn ($l) => ['status' => $l->status, 'catatan' => $l->note, 'waktu' => $l->created_at?->toIso8601String()]),
            ]),
        ];

        return response()->streamDownload(
            fn () => print json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'data-scholr-'.now()->format('Ymd').'.json',
            ['Content-Type' => 'application/json'],
        );
    }

    /**
     * DELETE /penerima/profile
     * Hapus akun (docs/penerima.md §4.1, §4.9). Data pribadi & file dihapus. Lamaran yang sudah
     * diproses penyalur disimpan tanpa identitas supaya ranking dan catatan dana tetap utuh.
     */
    public function destroy(Request $request)
    {
        $request->validateWithBag('deleteAccount', [
            'password' => ['required', 'current_password'],
        ], [
            'password.required' => 'Masukkan password untuk mengonfirmasi.',
            'password.current_password' => 'Password salah.',
        ]);

        $user = Auth::user();

        if ($user->applications()->whereIn('status', ['offered', 'accepted'])->exists()) {
            return back()->with('error', 'Kamu masih punya tawaran atau beasiswa aktif. Tolak tawarannya atau hubungi penyalur dulu sebelum menghapus akun.');
        }

        $user->anonymize();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Akunmu sudah dihapus.');
    }

    /**
     * GET /penerima/profile/ktm
     * KTM tersimpan di disk privat, jadi hanya bisa dibuka pemiliknya lewat route ini.
     */
    public function ktm()
    {
        $path = PenerimaProfile::where('user_id', Auth::id())->value('student_id_path');

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }
}
