<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AgendaMessage extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $headline,
        public string $intro,
        public array $lines = [],
        public ?string $actionUrl = null,
        public string $actionText = 'Abrir',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->headline);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.agenda');
    }
}
