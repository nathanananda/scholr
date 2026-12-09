<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PenyalurProfile;
use App\Models\Scholarships;
use App\Models\User;
use App\Support\AdminDashboardDummy;

class DashboardAdminController extends Controller
{
    /**
     * Dashboard admin: antrian pekerjaan dulu, ringkasan platform di samping (docs/admin.md §2.7).
     */
    public function index()
    {
        // Antrian verifikasi: yang paling lama menunggu tampil paling atas.
        $pendingProfiles = PenyalurProfile::with('user')
            ->where('verification_status', 'pending')
            ->oldest()
            ->take(6)
            ->get();

        $verificationCounts = PenyalurProfile::selectRaw('verification_status, COUNT(*) as total')
            ->groupBy('verification_status')
            ->pluck('total', 'verification_status');

        $stats = [
            'active_scholarships' => Scholarships::where('status', 'Aktif')->count(),
            'penerima' => User::where('role', 'penerima')->count(),
            'penyalur' => User::where('role', 'penyalur')->count(),
        ];

        // DUMMY: bagian yang fiturnya belum dibuat (docs/admin.md). Ganti dengan query asli per fitur.
        $dummy = AdminDashboardDummy::data();

        return view('admin.dashboard', compact('pendingProfiles', 'verificationCounts', 'stats', 'dummy'));
    }
}
