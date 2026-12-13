<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/** Email verifikasi alamat email (docs/penerima.md §4.1). Lewat queue, jadi butuh `queue:work`. */
class VerifyEmailNotification extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Verifikasi email kamu · Scholr')
            ->greeting('Halo!')
            ->line('Klik tombol di bawah untuk memastikan email ini benar milikmu. Setelah terverifikasi, kamu bisa mulai melamar beasiswa.')
            ->action('Verifikasi email', $url)
            ->line('Link ini berlaku 60 menit. Kalau kamu tidak merasa mendaftar di Scholr, abaikan email ini.')
            ->salutation('Salam, Tim Scholr');
    }
}
