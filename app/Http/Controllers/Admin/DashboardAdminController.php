<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\PenyalurProfile;
use App\Models\Report;
use App\Models\Scholarships;
use App\Models\User;

class DashboardAdminController extends Controller
{
    /**
     * Dashboard admin: antrian pekerjaan dulu, ringkasan platform di samping (docs/admin.md §2.7).
     * Hanya data asli.
     */
    public function index()
    {
        // Antrian verifikasi: yang paling lama menunggu tampil paling atas.
        $pendingProfiles = PenyalurProfile::siapDiverifikasi()
            ->with('user')
            ->where('verification_status', 'pending')
            ->oldest()
            ->take(6)
            ->get();

        $verificationCounts = PenyalurProfile::siapDiverifikasi()
            ->selectRaw('verification_status, COUNT(*) as total')
            ->groupBy('verification_status')
            ->pluck('total', 'verification_status');

        $latestScholarships = Scholarships::with('penyalur.penyalurProfile')
            ->withCount('applications')
            ->where('status', 'Aktif')
            ->latest()
            ->take(5)
            ->get();

        $stats = [
            'active_scholarships' => Scholarships::where('status', 'Aktif')->count(),
            'selection_scholarships' => Scholarships::where('status', 'Seleksi')->count(),
            'suspended_scholarships' => Scholarships::where('status', 'Ditangguhkan')->count(),
            'suspended_accounts' => User::whereIn('role', ['penyalur', 'penerima'])->where('status', 'suspended')->count(),
            'open_reports' => Report::whereIn('status', ['baru', 'diproses'])->count(),
            'urgent_reports' => Report::whereIn('status', ['baru', 'diproses'])->where('is_urgent', true)->count(),
            'waiting_review' => Scholarships::where('review_status', 'menunggu')->count(),
            'penerima' => User::where('role', 'penerima')->count(),
            'penyalur' => User::where('role', 'penyalur')->count(),
        ];

        // Laporan & banding yang belum selesai: yang mendesak dan paling lama menunggu di atas.
        $openReports = Report::with(['reporter', 'latestMessage'])->whereIn('status', ['baru', 'diproses'])
            ->orderByDesc('is_urgent')->orderBy('created_at')->take(5)->get();

        $activity = AdminActivityLog::with('admin')->latest('created_at')->latest('id')->take(5)->get();

        return view('admin.dashboard', compact('pendingProfiles', 'verificationCounts', 'latestScholarships', 'stats', 'activity', 'openReports'));
    }
}
