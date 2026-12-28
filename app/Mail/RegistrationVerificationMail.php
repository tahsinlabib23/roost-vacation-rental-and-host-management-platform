<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class RegistrationVerificationMail extends Mailable
{
    public function __construct(public string $verificationCode, public int $expiresInMinutes)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Verify your email to join Roost');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.registration-verification');
    }
}
