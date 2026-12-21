<?php

namespace App\Mail;

use App\Models\Site;
use App\Services\Sites\SellerMailer;
use App\Support\EmailHtml;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Facades\Mail;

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

    /** Through the seller's provider when connected, otherwise the platform mailer. */
    public function deliver(string $to): void
    {
        if (! SellerMailer::connected($this->site)) {
            Mail::to($to)->send($this);

            return;
        }

        $text = EmailHtml::toText($this->bodyHtml).($this->unsubscribeUrl ? "\n\nUnsubscribe: ".$this->unsubscribeUrl : '');
        $headers = $this->unsubscribeUrl
            ? ['List-Unsubscribe' => '<'.$this->unsubscribeUrl.'>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click']
            : [];

        SellerMailer::send($this->site, $to, mb_substr($this->mailSubject, 0, 180), $this->render(), $text, $headers);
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
