<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Scholarships;
use App\Support\UserNotice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Antrian review beasiswa untuk mode moderasi "sebelum tayang" (docs/admin.md §2.2).
 * Beasiswa yang menunggu tetap berstatus Draft; disetujui = langsung Aktif.
 */
class ReviewBeasiswaAdminController extends Controller
{
    public function index()
    {
        $scholarships = Scholarships::with('penyalur.penyalurProfile')
            ->where('review_status', 'menunggu')
            ->orderBy('submitted_for_review_at')
            ->paginate(20);

        return view('admin.review.index', compact('scholarships'));
    }

    public function setujui(Scholarships $scholarship)
    {
        if (! $scholarship->isAwaitingReview()) {
            return redirect()->route('admin.beasiswa.show', $scholarship)
                ->with('info', 'Beasiswa ini tidak sedang menunggu review, jadi tidak ada yang diubah.');
        }

        DB::transaction(function () use ($scholarship) {
            $scholarship->update([
                'status' => 'Aktif',
                'published_at' => now(),
                'review_status' => 'disetujui',
                'review_note' => null,
                'reviewed_at' => now(),
                'reviewed_by' => Auth::id(),
            ]);

            AdminActivityLog::record('review.setujui', 'beasiswa', $scholarship->id, $scholarship->name);

            UserNotice::send($scholarship->penyalur, 'scholarship_review', 'Beasiswamu sudah tayang',
                "Admin Scholr menyetujui {$scholarship->name}. Beasiswanya sekarang berstatus Buka dan bisa dilamar.",
                actionUrl: route('penyalur.beasiswa.show', $scholarship), actionLabel: 'Lihat beasiswa');
        });

        return redirect()->route('admin.review.index')
            ->with('success', "{$scholarship->name} disetujui dan sudah tayang. Penyalur sudah diberi tahu.");
    }

    public function tolak(Request $request, Scholarships $scholarship)
    {
        $request->validate(['review_note' => 'required|string|max:1000'], [
            'review_note.required' => 'Tulis apa yang perlu diperbaiki. Penyalur bakal membaca catatan ini.',
            'review_note.max' => 'Catatan maksimal 1.000 karakter.',
        ]);

        if (! $scholarship->isAwaitingReview()) {
            return redirect()->route('admin.beasiswa.show', $scholarship)
                ->with('info', 'Beasiswa ini tidak sedang menunggu review, jadi tidak ada yang diubah.');
        }

        DB::transaction(function () use ($request, $scholarship) {
            $scholarship->update([
                'review_status' => 'ditolak',
                'review_note' => $request->review_note,
                'reviewed_at' => now(),
                'reviewed_by' => Auth::id(),
            ]);

            AdminActivityLog::record('review.tolak', 'beasiswa', $scholarship->id, $scholarship->name, $request->review_note);

            UserNotice::send($scholarship->penyalur, 'scholarship_review', 'Beasiswamu perlu diperbaiki dulu',
                "Admin Scholr belum menyetujui {$scholarship->name}. Perbaiki sesuai catatan, lalu klik Terbitkan lagi untuk mengirim ulang.",
                reason: $request->review_note,
                actionUrl: route('penyalur.beasiswa.edit', $scholarship), actionLabel: 'Perbaiki beasiswa');
        });

        return redirect()->route('admin.review.index')
            ->with('success', "{$scholarship->name} dikembalikan ke penyalur dengan catatanmu.");
    }
}
