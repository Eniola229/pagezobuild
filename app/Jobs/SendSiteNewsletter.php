<?php

namespace App\Jobs;

use App\Models\NewsletterSubscriber;
use App\Models\SiteNewsletterCampaign;
use App\Models\SiteNewsletterDelivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

/** Step 1: one delivery row per active subscriber, then one small queued job per row (same queue as the platform newsletter). */
class SendSiteNewsletter implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(public string $campaignId)
    {
        $this->onQueue('newsletters');
    }

    public function handle(): void
    {
        $campaign = SiteNewsletterCampaign::find($this->campaignId);
        if (! $campaign || in_array($campaign->status, ['sent', 'failed'], true)) {
            return;
        }

        NewsletterSubscriber::where('site_id', $campaign->site_id)->whereNull('unsubscribed_at')->where('confirmed', true)
            ->select(['id', 'email'])->chunkById(500, function ($subs) use ($campaign) {
                SiteNewsletterDelivery::insertOrIgnore($subs->map(fn ($s) => [
                    'id' => (string) Str::uuid(), 'campaign_id' => $campaign->id, 'subscriber_id' => $s->id,
                    'email' => $s->email, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
                ])->all());
            }, 'id');

        $total = $campaign->deliveries()->count();
        $campaign->forceFill(['recipients' => $total, 'status' => $total > 0 ? 'sending' : 'sent', 'sent_at' => $total > 0 ? null : now()])->save();

        $campaign->deliveries()->where('status', 'pending')->select('id')
            ->chunkById(500, fn ($rows) => $rows->each(fn ($row) => SendSiteNewsletterDelivery::dispatch($row->id)));
    }

    public function failed(?\Throwable $e): void
    {
        SiteNewsletterCampaign::whereKey($this->campaignId)->update(['status' => 'failed', 'error' => mb_substr((string) $e?->getMessage(), 0, 1000)]);
    }
}
