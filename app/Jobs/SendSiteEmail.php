<?php

namespace App\Jobs;

use App\Models\Site;
use App\Services\Sites\SellerMailer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * One customer email (order, booking, course, gift) in the site's own design.
 * Goes through the seller's provider; falls back to the platform mailer if none is
 * connected or the provider keeps failing, so a buyer never misses a receipt.
 */
class SendSiteEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 45;

    public function __construct(
        public string $siteId,
        public string $to,
        public string $subject,
        public string $intro,
        public string $bodyText,
        public ?string $ctaUrl = null,
        public ?string $ctaLabel = null,
    ) {
    }

    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(): void
    {
        $site = Site::with('user')->find($this->siteId);
        if (! $site) {
            return;
        }

        if (SellerMailer::connected($site)) {
            SellerMailer::send($site, $this->to, mb_substr($this->subject, 0, 180), $this->html($site), $this->text());
        } else {
            $this->sendFromPlatform($site);
        }
    }

    public function failed(?\Throwable $e): void
    {
        if ($site = Site::with('user')->find($this->siteId)) {
            $this->sendFromPlatform($site);
        }
    }

    private function sendFromPlatform(Site $site): void
    {
        Mail::html($this->html($site), function ($message) use ($site) {
            $message->to($this->to)
                ->subject(mb_substr($this->subject, 0, 180))
                ->from(config('mail.from.address'), mb_substr($site->name, 0, 80));
            if ($site->user?->email) {
                $message->replyTo($site->user->email);
            }
        });
    }

    private function html(Site $site): string
    {
        return view('mail.site.message', [
            'site' => $site, 'subject' => $this->subject, 'intro' => $this->intro,
            'bodyText' => $this->bodyText, 'ctaUrl' => $this->ctaUrl, 'ctaLabel' => $this->ctaLabel,
        ])->render();
    }

    private function text(): string
    {
        return $this->intro."\n\n".$this->bodyText.($this->ctaUrl ? "\n\n".($this->ctaLabel ?: 'Open').': '.$this->ctaUrl : '');
    }
}
