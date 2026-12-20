<?php

namespace App\Jobs;

use App\Models\NewsletterCampaign;
use App\Models\NewsletterDelivery;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Builds the recipient list, then queues one small job per person. */
class SendNewsletterCampaign implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 50;

    public function __construct(public NewsletterCampaign $campaign)
    {
        $this->onQueue('newsletters');
    }

    public function handle(): void
    {
        User::newsletterRecipients()->select('id')->chunkById(500, function ($users) {
            // insertOrIgnore + unique(blog_post_id, user_id): nobody gets the same post twice.
            NewsletterDelivery::insertOrIgnore($users->map(fn ($user) => [
                'newsletter_campaign_id' => $this->campaign->id,
                'blog_post_id' => $this->campaign->blog_post_id,
                'user_id' => $user->id,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ])->all());
        });

        $this->campaign->deliveries()->where('status', 'pending')->select('id')
            ->chunkById(500, fn ($rows) => $rows->each(fn ($row) => SendNewsletterDelivery::dispatch($row->id)));

        $this->campaign->update(['status' => 'ready']);
    }
}
