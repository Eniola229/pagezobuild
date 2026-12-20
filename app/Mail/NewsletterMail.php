<?php

namespace App\Mail;

use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Facades\URL;

/** Not ShouldQueue: it is sent from inside SendNewsletterDelivery, which is already queued. */
class NewsletterMail extends Mailable
{
    public function __construct(
        public BlogPost $post,
        public string $mailSubject,
        public ?string $intro,
        public string $format,
        public User $recipient,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mailSubject);
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.newsletter', with: [
            'paragraphs' => preg_split('/\R{2,}/', trim($this->post->body)),
            'postUrl' => url('/blog/'.$this->post->slug),
            'unsubscribeUrl' => $this->unsubscribeUrl(),
        ]);
    }

    private function unsubscribeUrl(): string
    {
        // Relative signature, so the link stays valid on any of your domains.
        return url(URL::signedRoute('newsletter.unsubscribe', ['user' => $this->recipient->getKey()], absolute: false));
    }
}
