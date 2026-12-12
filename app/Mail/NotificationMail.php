<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $judul,
        public readonly string $isi,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->judul.' - KampusJasa');
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.notification',
            with: ['judul' => $this->judul, 'isi' => $this->isi],
        );
    }
}
