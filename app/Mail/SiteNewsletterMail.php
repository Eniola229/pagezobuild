<?php

namespace App\Mail;

use App\Models\Site;
use App\Support\EmailHtml;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/** A seller's newsletter to one subscriber. Not ShouldQueue: it is sent from inside a queued delivery job. */
class SiteNewsletterMail extends Mailable
{
    public function __construct(
        public Site $site,
        public string $mailSubject,
        public ?string $preheader,
        public string $bodyHtml,
        public ?string $unsubscribeUrl,
    ) {
    }

    public function envelope(): Envelope
    {
        $reply = $this->site->user?->email;

        return new Envelope(
            from: new Address((string) config('mail.from.address'), mb_substr($this->site->name, 0, 80)),
            replyTo: $reply ? [new Address($reply, $this->site->name)] : [],
            subject: mb_substr($this->mailSubject, 0, 180),
        );
    }

    public function headers(): Headers
    {
        if (! $this->unsubscribeUrl) {
            return new Headers();
        }

        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->unsubscribeUrl.'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.site-newsletter',
            text: 'mail.site-newsletter-text',
            with: [
                'site' => $this->site, 'preheader' => $this->preheader, 'bodyHtml' => $this->bodyHtml,
                'bodyText' => EmailHtml::toText($this->bodyHtml), 'unsubscribeUrl' => $this->unsubscribeUrl,
            ],
        );
    }
}
