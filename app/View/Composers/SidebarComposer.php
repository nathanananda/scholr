<?php

namespace App\View\Composers;

use App\Models\PenyalurProfile;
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
        $pendingVerification = PenyalurProfile::where('verification_status', 'pending')->count();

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
                ],
            ],
        ];
    }
}
