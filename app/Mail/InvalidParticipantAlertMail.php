<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvalidParticipantAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $payload) {}

    public function envelope(): Envelope
    {
        $name = $this->payload['name'] ?? 'Sin nombre';
        $ci = $this->payload['ci_number'] ?? '-';

        return new Envelope(
            from: new Address(
                config('mail.from.address', 'noreply@dismac.com.bo'),
                config('mail.from.name', 'Dismac Navidad')
            ),
            subject: "🚫 Participante Inválido bloqueado: {$name} (CI: {$ci})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.invalid_participant_alert',
            with: [
                'payload' => $this->payload,
            ],
        );
    }
}
