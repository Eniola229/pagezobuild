<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Buyer confirmations and seller notifications for store orders and bookings. */
class StorefrontMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $subjectLine,
        public readonly string $intro,
        public readonly string $bodyText,
        public readonly ?string $ctaUrl = null,
        public readonly ?string $ctaLabel = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: mb_substr($this->subjectLine, 0, 180));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.storefront', with: [
            'intro' => $this->intro, 'bodyText' => $this->bodyText, 'ctaUrl' => $this->ctaUrl, 'ctaLabel' => $this->ctaLabel,
        ]);
    }
}
