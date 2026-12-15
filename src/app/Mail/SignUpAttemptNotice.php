<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** SRS-F5-01 item 5: sent to an address that is already registered, instead of telling the visitor. */
class SignUpAttemptNotice extends Mailable
{
    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Someone tried to sign up with your email');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.sign-up-attempt');
    }
}
