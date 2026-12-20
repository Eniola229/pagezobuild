<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountSuspendedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public string $name, public string $reason)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your '.config('pagezo.name').' account has been suspended');
    }

    public function content(): Content
    {
        return new Content(view: 'mail.account-suspended');
    }
}
