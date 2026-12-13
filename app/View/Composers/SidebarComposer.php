<?php

namespace App\View\Composers;

use App\Models\Application;
use App\Models\PenyalurProfile;
use App\Models\Report;
use App\Models\Scholarships;
use Illuminate\View\View;

/**
 * Menu sidebar untuk layouts/app, per role (design.md §7).
 *
 * Aturan: hanya tampilkan menu yang halamannya sudah ada (docs/admin.md §7).
 */
class SidebarComposer
{
    public function compose(View $view): void
    {
        $user = auth()->user();

        $view->with('navGroups', match ($user?->role) {
            'admin' => $this->admin(),
            'penyalur' => $this->penyalur(),
            'penerima' => $this->penerima(),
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

    private function penyalur(): array
    {
        $user = auth()->user();
        $verified = $user->penyalurProfile?->verification_status === 'verified';

        // Menu fitur hanya muncul setelah lembaga terverifikasi, sama dengan middleware penyalur.verified.
        if (! $verified) {
            return [
                ['label' => null, 'items' => [
                    ['label' => 'Profil lembaga', 'icon' => 'apartment', 'route' => 'penyalur.profile', 'active' => 'penyalur.profile*'],
                    ['label' => 'Laporan & banding', 'icon' => 'flag', 'route' => 'laporan.index', 'active' => 'laporan.*'],
                ]],
            ];
        }

        // Pelamar yang dokumennya menunggu dicek
        $waitingCheck = Application::where('status', 'submitted')
            ->whereHas('scholarship', fn ($q) => $q->where('penyalur_id', $user->id))
            ->whereHas('documents', fn ($q) => $q->where('status', 'uploaded'))
            ->count();

        return [
            ['label' => null, 'items' => [
                ['label' => 'Dashboard', 'icon' => 'space_dashboard', 'route' => 'penyalur.dashboard', 'active' => 'penyalur.dashboard'],
            ]],
            ['label' => 'Beasiswa', 'items' => [
                ['label' => 'Beasiswa saya', 'icon' => 'school', 'route' => 'penyalur.beasiswa', 'active' => 'penyalur.beasiswa*'],
                [
                    'label' => 'Pelamar',
                    'icon' => 'group',
                    'route' => 'penyalur.pelamar.index',
                    'active' => 'penyalur.pelamar.*',
                    'badge' => $waitingCheck ?: null,
                    'badge_label' => "{$waitingCheck} pelamar menunggu dokumennya dicek",
                ],
                ['label' => 'Penerima & dana', 'icon' => 'volunteer_activism', 'route' => 'penyalur.penerima.overview', 'active' => 'penyalur.penerima.*'],
            ]],
            ['label' => 'Akun', 'items' => [
                ['label' => 'Profil lembaga', 'icon' => 'apartment', 'route' => 'penyalur.profile', 'active' => 'penyalur.profile*'],
                ['label' => 'Laporan & banding', 'icon' => 'flag', 'route' => 'laporan.index', 'active' => 'laporan.*'],
            ]],
        ];
    }

    private function penerima(): array
    {
        // Lamaran yang dokumennya diminta diperbaiki
        $needsFix = Application::where('user_id', auth()->id())
            ->whereIn('status', Application::DISQUALIFIABLE_STATUSES)
            ->whereHas('documents', fn ($q) => $q->where('status', 'rejected'))
            ->count();

        return [
            ['label' => null, 'items' => [
                ['label' => 'Dashboard', 'icon' => 'space_dashboard', 'route' => 'penerima.dashboard', 'active' => 'penerima.dashboard'],
            ]],
            ['label' => 'Beasiswa', 'items' => [
                ['label' => 'Cari beasiswa', 'icon' => 'search', 'route' => 'penerima.beasiswa', 'active' => 'penerima.beasiswa*'],
                ['label' => 'Lamaran saya', 'icon' => 'description', 'route' => 'penerima.lamaran.index', 'active' => 'penerima.lamaran.*'],
                [
                    'label' => 'Dokumen',
                    'icon' => 'folder_open',
                    'route' => 'penerima.persyaratan.index',
                    'active' => 'penerima.persyaratan.*',
                    'badge' => $needsFix ?: null,
                    'badge_label' => "{$needsFix} lamaran punya dokumen yang perlu diperbaiki",
                ],
            ]],
            ['label' => 'Akun', 'items' => [
                ['label' => 'Profil', 'icon' => 'person', 'route' => 'penerima.profile', 'active' => 'penerima.profile*'],
                ['label' => 'Notifikasi', 'icon' => 'notifications', 'route' => 'penerima.notifikasi', 'active' => 'penerima.notifikasi*'],
                ['label' => 'Laporan & bantuan', 'icon' => 'flag', 'route' => 'laporan.index', 'active' => 'laporan.*'],
            ]],
        ];
    }
}
