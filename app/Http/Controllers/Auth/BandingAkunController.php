<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LaporanController;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Banding suspend akun (docs/admin.md §2.4, keputusan §3.2).
 * Pemilik akun yang di-suspend tidak bisa masuk, jadi aksesnya dibuka lewat session setelah
 * email & password-nya terbukti benar di halaman login (atau sesinya diputus EnsureUserActive).
 * Ini bukan akses tamu: kritik & saran tetap wajib login (keputusan §3.5).
 */
class BandingAkunController extends Controller
{
    public const SESSION_KEY = 'banding_akun_user';

    public function show(Request $request)
    {
        $user = $this->suspendedUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        $report = $this->latestAppeal($user);
        $report?->load('messages');

        return view('auth.banding-akun', compact('user', 'report'));
    }

    public function store(Request $request)
    {
        $user = $this->suspendedUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        $report = $this->latestAppeal($user);
        $open = $report?->isOpen();

        $request->validate([
            'body' => $open ? 'required|string|max:3000' : 'required|string|min:20|max:3000',
            'attachment' => LaporanController::ATTACHMENT_RULE,
        ], [
            'body.required' => $open ? 'Tulis balasanmu dulu.' : 'Jelaskan kenapa menurutmu akunmu tidak melanggar aturan.',
            'body.min' => 'Ceritakan sedikit lebih lengkap, minimal 20 karakter.',
            'body.max' => 'Maksimal 3.000 karakter.',
            'attachment.mimes' => 'Lampiran harus JPG, PNG, atau PDF.',
            'attachment.max' => 'Lampiran maksimal 5 MB.',
        ]);

        DB::transaction(function () use ($request, $user, $open, &$report) {
            if (! $open) {
                $report = Report::create([
                    'reporter_id' => $user->id,
                    'category' => 'banding_suspend',
                    'is_appeal' => true,
                    'subject_type' => 'akun',
                    'subject_id' => $user->id,
                    'subject_label' => $user->name,
                    'description' => $request->body,
                ]);
            }

            LaporanController::addMessage($report, $request, $request->body);
            $report->touch();
        });

        return redirect()->route('banding-akun.show')->with('success', $open
            ? 'Balasan terkirim.'
            : 'Banding terkirim. Admin bakal membalas lewat email dan di halaman ini.');
    }

    private function suspendedUser(Request $request): ?User
    {
        $user = User::find($request->session()->get(self::SESSION_KEY));

        // Akunnya sudah aktif lagi: tidak perlu banding, langsung masuk seperti biasa.
        if (! $user?->isSuspended()) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        return $user;
    }

    private function latestAppeal(User $user): ?Report
    {
        return $user->reports()->where('category', 'banding_suspend')->latest()->first();
    }
}
