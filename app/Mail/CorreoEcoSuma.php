<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class CorreoEcoSuma extends Mailable
{
    public function __construct(
        public readonly string $asunto,
        public readonly string $nombre,
        public readonly array $parrafos,
        public readonly ?string $accion = null,
        public readonly ?string $enlace = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->asunto);
    }

    public function content(): Content
    {
        return new Content(view: 'correos.ecosuma', text: 'correos.texto');
    }
}
