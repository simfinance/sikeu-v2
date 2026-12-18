<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ApiClientCredentialsMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $clientName,
        public string $clientId,
        public string $clientKey,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kredensial API Client - ' . $this->clientName,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.api-client-credentials',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
