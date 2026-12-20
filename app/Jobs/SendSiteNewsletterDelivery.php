<?php

namespace App\Jobs;

use App\Mail\SiteNewsletterMail;
use App\Models\NewsletterSubscriber;
use App\Models\SiteNewsletterCampaign;
use App\Models\SiteNewsletterDelivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\Mail;

/** Step 2: send one email. Rate limited ("newsletter" limiter), retried, and never sent twice. */
class SendSiteNewsletterDelivery implements ShouldQueue
{
    use Queueable;

    public int $tries = 0;

    public int $maxExceptions = 3;

    public int $timeout = 45;

    public function __construct(public string $deliveryId)
    {
        $this->onQueue('newsletters');
    }

    public function middleware(): array
    {
        return [new RateLimited('newsletter')];
    }

    public function retryUntil(): \DateTimeInterface
    {
        return now()->addDay();
    }

    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(): void
    {
        $claimed = SiteNewsletterDelivery::whereKey($this->deliveryId)->where('status', 'pending')
            ->update(['status' => 'sending', 'updated_at' => now()]);
        if (! $claimed) {
            return;
        }

        $delivery = SiteNewsletterDelivery::find($this->deliveryId);
        $campaign = $delivery ? SiteNewsletterCampaign::with('site.user')->find($delivery->campaign_id) : null;
        $sub = $delivery ? NewsletterSubscriber::find($delivery->subscriber_id) : null;

        // Checked again now: they may have unsubscribed since the campaign was queued.
        if (! $delivery || ! $campaign || ! $campaign->site || ! $sub || $sub->unsubscribed_at !== null) {
            $delivery?->update(['status' => 'skipped']);
            $campaign && $this->finish($campaign);

            return;
        }

        $origin = config('pagezo.scheme').'://'.config('pagezo.primary_domain');

        try {
            Mail::to($delivery->email)->send(new SiteNewsletterMail(
                $campaign->site, $campaign->subject, $campaign->preheader, $campaign->body,
                $origin.'/s/'.$campaign->site_id.'/unsubscribe/'.$sub->id,
            ));
        } catch (\Throwable $e) {
            $delivery->update(['status' => 'pending', 'error' => mb_substr($e->getMessage(), 0, 500)]);

            throw $e;
        }

        $delivery->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
        $this->finish($campaign);
    }

    public function failed(?\Throwable $e): void
    {
        $delivery = SiteNewsletterDelivery::find($this->deliveryId);
        if ($delivery && $delivery->status !== 'sent') {
            $delivery->update(['status' => 'failed', 'error' => mb_substr((string) $e?->getMessage(), 0, 500)]);
            $campaign = SiteNewsletterCampaign::find($delivery->campaign_id);
            $campaign && $this->finish($campaign);
        }
    }

    /** Recount from the delivery rows (always right, even when jobs retry) and close the campaign when done. */
    private function finish(SiteNewsletterCampaign $campaign): void
    {
        $counts = SiteNewsletterDelivery::where('campaign_id', $campaign->id)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $open = (int) ($counts['pending'] ?? 0) + (int) ($counts['sending'] ?? 0);

        $campaign->forceFill([
            'sent_count' => (int) ($counts['sent'] ?? 0),
            'failed_count' => (int) ($counts['failed'] ?? 0),
            'status' => $open > 0 ? 'sending' : 'sent',
            'sent_at' => $open > 0 ? $campaign->sent_at : ($campaign->sent_at ?? now()),
        ])->save();
    }
}
