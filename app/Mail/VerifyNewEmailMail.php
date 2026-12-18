<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerifyNewEmailMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $recipientName,
        public readonly string $newEmail,
        public readonly string $verificationUrl,
        public readonly int $expiresMinutes,
    ) {
        $this->onQueue((string) config('dashboard.mail.queue', config('queue.dashboard_mail.queue', 'dashboard-mail')));
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Verifikasi Email Baru Dashboard Payment',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.verify-new-email',
            text: 'emails.verify-new-email-text',
        );
    }
}
