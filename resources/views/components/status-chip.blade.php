{{--
    Chip status dari nilai enum database (pemetaan di design.md §2.4).
    type  : application | document | scholarship | verification | report | disbursement | monitoring
    status: nilai mentah dari database, mis. 'under_review'
    Contoh: <x-status-chip type="application" :status="$application->status" />
--}}
@props(['type', 'status'])

@php
    $map = [
        'application' => [
            'draft' => ['Draft', 'neutral', null],
            'submitted' => ['Terkirim', 'info', null],
            'under_review' => ['Lagi diseleksi', 'warning', null],
            'shortlisted' => ['Tahap lanjutan', 'info', 'groups'],
            'offered' => ['Menunggu konfirmasi', 'sun', 'hourglass_top'],
            'waitlisted' => ['Cadangan', 'info', 'format_list_numbered'],
            'accepted' => ['Diterima', 'success', 'check_circle'],
            'declined' => ['Tawaran ditolak', 'neutral', 'do_not_disturb_on'],
            'rejected' => ['Belum lolos', 'danger', 'cancel'],
            'disqualified' => ['Gugur administrasi', 'danger', 'block'],
            'terminated' => ['Dihentikan', 'danger', 'block'],
            'withdrawn' => ['Ditarik', 'neutral', 'undo'],
        ],
        'disbursement' => [
            'scheduled' => ['Terjadwal', 'neutral', null],
            'disbursed' => ['Sudah dicairkan', 'info', 'payments'],
            'received' => ['Sudah diterima', 'success', 'check_circle'],
            'cancelled' => ['Dibatalkan', 'danger', 'cancel'],
        ],
        'monitoring' => [
            'lanjut' => ['Lanjut', 'success', 'check_circle'],
            'peringatan' => ['Peringatan', 'warning', 'warning'],
            'hentikan' => ['Dihentikan', 'danger', 'block'],
        ],
        'document' => [
            'uploaded' => ['Menunggu dicek', 'info', null],
            'approved' => ['Valid', 'success', 'check_circle'],
            'rejected' => ['Perlu diperbaiki', 'danger', 'error'],
        ],
        'scholarship' => [
            'Draft' => ['Draft', 'neutral', null],
            'Aktif' => ['Buka', 'success', null],
            'Seleksi' => ['Seleksi', 'warning', null],
            'Selesai' => ['Selesai', 'neutral', null],
            'Ditangguhkan' => ['Ditangguhkan', 'danger', 'pause_circle'],
            'Diarsipkan' => ['Diarsipkan', 'neutral', 'inventory_2'],
        ],
        'verification' => [
            'pending' => ['Menunggu verifikasi', 'warning', null],
            'verified' => ['Terverifikasi', 'success', 'check_circle'],
            'rejected' => ['Ditolak', 'danger', 'error'],
        ],
        'report' => [
            'baru' => ['Baru', 'info', null],
            'diproses' => ['Diproses', 'warning', null],
            'selesai' => ['Selesai', 'success', 'check_circle'],
            'ditolak' => ['Ditolak', 'neutral', null],
        ],
    ];

    [$label, $tone, $icon] = $map[$type][$status] ?? [ucfirst(str_replace('_', ' ', (string) $status)), 'neutral', null];
@endphp

<x-chip :tone="$tone" :icon="$icon" {{ $attributes }}>{{ $label }}</x-chip>
