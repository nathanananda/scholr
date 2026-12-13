<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/** Email link reset password (docs/penerima.md §4.1). Lewat queue, jadi butuh `queue:work`. */
class ResetPasswordNotification extends ResetPassword implements ShouldQueue
{
    use Queueable;

    protected function buildMailMessage($url): MailMessage
    {
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Atur ulang password · Scholr')
            ->greeting('Halo!')
            ->line('Ada permintaan untuk mengatur ulang password akun Scholr kamu.')
            ->action('Atur ulang password', $url)
            ->line("Link ini berlaku {$minutes} menit. Kalau bukan kamu yang meminta, abaikan email ini. Password lamamu tetap berlaku.")
            ->salutation('Salam, Tim Scholr');
    }
}
