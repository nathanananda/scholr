<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email kabar penting untuk user, dikirim lewat App\Support\UserNotice.
 * Dikirim lewat queue, jadi butuh `php artisan queue:work` yang berjalan.
 * Isinya teks biasa, bukan model, supaya tetap terkirim walau datanya berubah sebelum job jalan.
 */
class NoticeMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $recipientName,
        public string $title,
        public string $body,
        public ?string $reason = null,
        public ?string $actionUrl = null,
        public ?string $actionLabel = null,
        public string $reasonLabel = 'Catatan dari admin Scholr',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title.' · Scholr');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.notice');
    }
}
