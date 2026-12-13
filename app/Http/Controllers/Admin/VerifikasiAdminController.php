<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\PenyalurProfile;
use App\Support\UserNotice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VerifikasiAdminController extends Controller
{
    /**
     * List semua penyalur (bisa filter by status).
     */
    public function index(Request $request)
    {
        $status = $request->get('status', 'pending');

        $profiles = PenyalurProfile::siapDiverifikasi()
            ->with('user')
            ->when($status !== 'all', fn ($q) => $q->where('verification_status', $status))
            ->orderByRaw("FIELD(verification_status, 'pending', 'rejected', 'verified')")
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $counts = [
            'pending' => PenyalurProfile::siapDiverifikasi()->where('verification_status', 'pending')->count(),
            'verified' => PenyalurProfile::siapDiverifikasi()->where('verification_status', 'verified')->count(),
            'rejected' => PenyalurProfile::siapDiverifikasi()->where('verification_status', 'rejected')->count(),
        ];

        return view('admin.verifikasi.index', compact('profiles', 'counts', 'status'));
    }

    /**
     * Detail profil penyalur.
     */
    public function show($id)
    {
        $profile = PenyalurProfile::siapDiverifikasi()->with('user')->findOrFail($id);

        return view('admin.verifikasi.show', compact('profile'));
    }

    /** Buka KTP penanggung jawab dari disk privat (docs/penyalur.md §3.2). */
    public function idCard($id)
    {
        return PenyalurProfile::findOrFail($id)->idCardResponse();
    }

    /**
     * Approve penyalur. Semua poin checklist wajib dicentang (docs/admin.md §2.1).
     */
    public function approve(Request $request, $id)
    {
        $profile = PenyalurProfile::siapDiverifikasi()->with('user')->findOrFail($id);

        if ($profile->verification_status !== 'pending') {
            return $this->alreadyDecided($profile);
        }

        $rules = [];
        $messages = [];
        foreach (PenyalurProfile::CHECKLIST as $key => $label) {
            $rules["checklist.{$key}"] = 'accepted';
            $messages["checklist.{$key}.accepted"] = 'Centang poin ini dulu sebelum memverifikasi.';
        }
        $request->validate($rules, $messages);

        DB::transaction(function () use ($profile) {
            $profile->update([
                'verification_status' => 'verified',
                'verification_note' => null,
                'verification_checklist' => array_fill_keys(array_keys(PenyalurProfile::CHECKLIST), true),
                'verified_at' => now(),
                'verified_by' => Auth::id(),
            ]);

            AdminActivityLog::record('verifikasi.setujui', 'penyalur', $profile->id, $profile->organization_name);

            UserNotice::send(
                $profile->user,
                'account_verified',
                'Lembagamu sudah terverifikasi',
                "{$profile->organization_name} sudah dicek admin Scholr. Sekarang kamu bisa membuat dan membuka beasiswa.",
                actionUrl: route('penyalur.beasiswa.create'),
                actionLabel: 'Buat beasiswa pertama',
            );
        });

        return redirect()->route('admin.verifikasi-penyalur.index')
            ->with('success', "{$profile->organization_name} berhasil diverifikasi.");
    }

    /**
     * Tolak penyalur dengan catatan. Alasan wajib, karena penyalur perlu tahu apa yang diperbaiki.
     */
    public function reject(Request $request, $id)
    {
        $request->validate([
            'verification_note' => 'required|string|max:1000',
        ], [
            'verification_note.required' => 'Tulis alasan penolakannya, supaya penyalur tahu apa yang harus diperbaiki.',
        ]);

        $profile = PenyalurProfile::siapDiverifikasi()->with('user')->findOrFail($id);

        if ($profile->verification_status !== 'pending') {
            return $this->alreadyDecided($profile);
        }

        DB::transaction(function () use ($request, $profile) {
            $profile->update([
                'verification_status' => 'rejected',
                'verification_note' => $request->verification_note,
                'verification_checklist' => null,
                'verified_at' => null,
                'verified_by' => Auth::id(),
            ]);

            AdminActivityLog::record('verifikasi.tolak', 'penyalur', $profile->id, $profile->organization_name, $request->verification_note);

            UserNotice::send(
                $profile->user,
                'account_rejected',
                'Data lembagamu perlu diperbaiki',
                'Admin Scholr belum bisa memverifikasi lembagamu. Perbaiki datanya sesuai alasan di bawah, lalu simpan profil untuk mengajukan ulang.',
                reason: $request->verification_note,
                actionUrl: route('penyalur.profile'),
                actionLabel: 'Perbaiki profil lembaga',
            );
        });

        return redirect()->route('admin.verifikasi-penyalur.index')
            ->with('info', "{$profile->organization_name} ditolak. Penyalur sudah diberi tahu alasannya.");
    }

    /**
     * Profil yang sudah diputuskan tidak diubah lagi dari sini, mis. karena tombol diklik dua kali
     * atau admin lain sudah memprosesnya lebih dulu.
     */
    private function alreadyDecided(PenyalurProfile $profile)
    {
        $decision = $profile->verification_status === 'verified' ? 'diverifikasi' : 'ditolak';

        return redirect()->route('admin.verifikasi-penyalur.show', $profile->id)
            ->with('info', "{$profile->organization_name} sudah {$decision} sebelumnya, jadi tidak ada yang diubah.");
    }
}
