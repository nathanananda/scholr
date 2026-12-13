<?php

namespace App\Support;

use App\Mail\NoticeMail;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * Kabar penting untuk user: notifikasi in-app + email lewat queue (docs/penyalur.md §4.5).
 * Dipakai tindakan admin (verifikasi, moderasi akun, penangguhan beasiswa) dan kabar seleksi dari penyalur
 * (dokumen ditolak, hasil seleksi, tawaran, pencairan dana, monitoring). Kabar kecil cukup in-app:
 * isi $mail = false.
 */
class UserNotice
{
    /**
     * @param  iterable<User>|User  $users
     * @param  string  $reasonLabel  judul panel catatan di email, mis. "Catatan dari penyalur"
     */
    public static function send(
        iterable|User $users,
        string $type,
        string $title,
        string $body,
        ?string $reason = null,
        ?string $actionUrl = null,
        ?string $actionLabel = null,
        array $data = [],
        string $reasonLabel = 'Catatan dari admin Scholr',
        bool $mail = true,
    ): void {
        foreach ($users instanceof User ? [$users] : $users as $user) {
            Notification::create([
                'user_id' => $user->id,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'data' => array_filter($data + ['note' => $reason, 'url' => $actionUrl]),
            ]);

            if (! $mail || ! $user->email) {
                continue;
            }

            // Dijalankan setelah transaksi selesai, supaya email tidak terkirim untuk tindakan yang batal.
            Mail::to($user->email)->queue(
                (new NoticeMail($user->name, $title, $body, $reason, $actionUrl, $actionLabel, $reasonLabel))->afterCommit()
            );
        }
    }
}
