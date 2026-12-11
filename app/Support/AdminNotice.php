<?php

namespace App\Support;

use App\Mail\AdminActionMail;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * Memberi tahu user yang terkena tindakan admin: notifikasi in-app + email lewat queue.
 * Dipakai bersama oleh verifikasi penyalur, moderasi akun, dan penangguhan beasiswa.
 */
class AdminNotice
{
    /**
     * @param  iterable<User>|User  $users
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
    ): void {
        foreach ($users instanceof User ? [$users] : $users as $user) {
            Notification::create([
                'user_id' => $user->id,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'data' => array_filter($data + ['note' => $reason, 'url' => $actionUrl]),
            ]);

            // Dijalankan setelah transaksi selesai, supaya email tidak terkirim untuk tindakan yang batal.
            Mail::to($user->email)->queue(
                (new AdminActionMail($user->name, $title, $body, $reason, $actionUrl, $actionLabel))->afterCommit()
            );
        }
    }
}
