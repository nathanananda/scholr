<?php

namespace App\Http\Controllers\Penerima;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\PenerimaProfile;
use App\Models\Scholarships;
use Illuminate\Support\Facades\Auth;

class DashboardPenerimaController extends Controller
{
    public function dashboard()
    {
        $user = Auth::user();
        $profil = $user->penerimaProfile;

        $profilItems = PenerimaProfile::checklist($user, $profil);
        $profilPct = (int) round(collect($profilItems)->where('done', true)->count() / count($profilItems) * 100);

        // Semua lamaran diambil sekali, lalu dipilah di memori
        $lamaran = Application::where('user_id', $user->id)
            ->with('scholarship.penyalur.penyalurProfile')
            ->orderByDesc('updated_at')
            ->get();
        // Hasil seleksi baru terlihat pada tanggal pengumuman (docs/penyalur.md §4.3)
        Application::maskForApplicant($lamaran);

        $selesai = ['accepted', 'rejected', 'declined', 'disqualified', 'terminated', 'withdrawn'];
        $stats = [
            'aktif' => $lamaran->whereNotIn('status', $selesai)->count(),
            'diproses' => $lamaran->whereIn('status', ['submitted', 'under_review', 'shortlisted'])->count(),
            'diterima' => $lamaran->where('status', 'accepted')->count(),
        ];

        // Tawaran yang menunggu jawaban
        $tawaran = $lamaran->where('status', 'offered');

        $docDitolak = ApplicationDocument::whereHas('application', fn ($q) => $q
            ->where('user_id', $user->id)
            ->whereIn('status', Application::DISQUALIFIABLE_STATUSES))
            ->where('status', 'rejected')
            ->with(['application.scholarship', 'scholarshipDocument'])
            ->get();

        // Lamaran aktif (draft/submitted) yang pendaftarannya tutup <= 7 hari lagi
        $deadlineMendekat = $lamaran
            ->whereIn('status', ['draft', 'submitted'])
            ->filter(fn ($app) => $app->scholarship
                && $app->scholarship->end_date->endOfDay()->isFuture()
                && now()->diffInDays($app->scholarship->end_date->endOfDay()) <= 7)
            ->sortBy(fn ($app) => $app->scholarship->end_date);

        $rekomendasi = Scholarships::where('status', 'Aktif')
            ->whereDate('end_date', '>=', today())
            ->when($profil?->education_level, fn ($q) => $q->whereIn('education_level', [$profil->education_level, 'all']))
            ->whereNotIn('id', $lamaran->pluck('scholarship_id'))
            ->with('penyalur.penyalurProfile')
            ->orderBy('end_date')
            ->limit(4)
            ->get();

        return view('penerima.dashboard', [
            'profilPct' => $profilPct,
            'profilItems' => $profilItems,
            'stats' => $stats,
            'tawaran' => $tawaran,
            'docDitolak' => $docDitolak,
            'lamaranTerbaru' => $lamaran->take(5),
            'deadlineMendekat' => $deadlineMendekat,
            'rekomendasi' => $rekomendasi,
        ]);
    }
}
