<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EmailChangedNoticeMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $recipientName,
        public readonly string $oldEmail,
        public readonly string $newEmail,
    ) {
        $this->onQueue((string) config('dashboard.mail.queue', config('queue.dashboard_mail.queue', 'dashboard-mail')));
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Email Akun Dashboard Payment Telah Diubah',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.email-changed-notice',
            text: 'emails.email-changed-notice-text',
        );
    }
}
