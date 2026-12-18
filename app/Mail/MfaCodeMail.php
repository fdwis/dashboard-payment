<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MfaCodeMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $recipientName,
        public readonly string $code,
        public readonly int $ttlMinutes,
    ) {
        $this->onQueue((string) config('dashboard.mail.queue', config('queue.dashboard_mail.queue', 'dashboard-mail')));
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kode OTP Dashboard Payment',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.mfa-code',
            text: 'emails.mfa-code-text',
        );
    }
}
