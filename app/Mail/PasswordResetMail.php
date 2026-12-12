<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PasswordResetMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $token,
        public readonly string $email,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Reset Kata Sandi KampusJasa',
        );
    }

    public function content(): Content
    {
        $frontend = rtrim((string) config('kampusjasa.frontend_url'), '/');

        return new Content(
            markdown: 'mail.password-reset',
            with: [
                'url' => $frontend.'/reset-password?token='.urlencode($this->token).'&email='.urlencode($this->email),
                'berlaku' => (int) config('kampusjasa.auth.password_reset_ttl_minutes', 30),
            ],
        );
    }
}
