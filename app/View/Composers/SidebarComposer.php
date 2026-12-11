<?php

namespace App\View\Composers;

use App\Models\PenyalurProfile;
use App\Models\Report;
use App\Models\Scholarships;
use Illuminate\View\View;

/**
 * Menu sidebar untuk layouts/app, per role (design.md §7).
 *
 * Aturan: hanya tampilkan menu yang halamannya sudah ada (docs/admin.md §7).
 * Role penyalur & penerima ditambahkan di sini saat halamannya dimigrasi ke layouts/app.
 */
class SidebarComposer
{
    public function compose(View $view): void
    {
        $user = auth()->user();

        $view->with('navGroups', match ($user?->role) {
            'admin' => $this->admin(),
            default => [],
        });

        $view->with('roleLabel', match ($user?->role) {
            'admin' => 'Admin',
            'penyalur' => 'Penyalur',
            'penerima' => 'Penerima',
            default => null,
        });
    }

    private function admin(): array
    {
        $pendingVerification = PenyalurProfile::siapDiverifikasi()->where('verification_status', 'pending')->count();
        $openReports = Report::awaitingAdmin()->count();
        $waitingReview = Scholarships::where('review_status', 'menunggu')->count();

        return [
            [
                'label' => null,
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'icon' => 'space_dashboard',
                        'route' => 'admin.dashboard',
                        'active' => 'admin.dashboard',
                    ],
                ],
            ],
            [
                'label' => 'Moderasi',
                'items' => [
                    [
                        'label' => 'Verifikasi penyalur',
                        'icon' => 'verified_user',
                        'route' => 'admin.verifikasi-penyalur.index',
                        'active' => 'admin.verifikasi-penyalur.*',
                        'badge' => $pendingVerification ?: null,
                        'badge_label' => "{$pendingVerification} penyalur menunggu verifikasi",
                    ],
                    [
                        'label' => 'Laporan',
                        'icon' => 'flag',
                        'route' => 'admin.laporan.index',
                        'active' => 'admin.laporan.*',
                        'badge' => $openReports ?: null,
                        'badge_label' => "{$openReports} laporan menunggu balasanmu",
                    ],
                    [
                        'label' => 'Antrian review',
                        'icon' => 'rule',
                        'route' => 'admin.review.index',
                        'active' => 'admin.review.*',
                        'badge' => $waitingReview ?: null,
                        'badge_label' => "{$waitingReview} beasiswa menunggu review",
                    ],
                    [
                        'label' => 'Beasiswa',
                        'icon' => 'school',
                        'route' => 'admin.beasiswa.index',
                        'active' => 'admin.beasiswa.*',
                    ],
                    [
                        'label' => 'Akun',
                        'icon' => 'group',
                        'route' => 'admin.akun.index',
                        'active' => 'admin.akun.*',
                    ],
                ],
            ],
            [
                'label' => 'Sistem',
                'items' => [
                    [
                        'label' => 'Log aktivitas',
                        'icon' => 'history',
                        'route' => 'admin.aktivitas.index',
                        'active' => 'admin.aktivitas.*',
                    ],
                    [
                        'label' => 'Pengaturan',
                        'icon' => 'tune',
                        'route' => 'admin.pengaturan.index',
                        'active' => 'admin.pengaturan.*',
                    ],
                ],
            ],
        ];
    }
}
