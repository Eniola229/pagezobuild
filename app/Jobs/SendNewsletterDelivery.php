<?php

namespace App\Jobs;

use App\Mail\NewsletterMail;
use App\Models\NewsletterDelivery;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\Mail;

class SendNewsletterDelivery implements ShouldQueue
{
    use Queueable;

    /** Rate-limit releases must not use up attempts, so limit real errors instead. */
    public int $tries = 0;

    public int $maxExceptions = 3;

    public int $timeout = 45;

    public function __construct(public int $deliveryId)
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
        // Claim the row so two workers can never send it twice.
        $claimed = NewsletterDelivery::whereKey($this->deliveryId)
            ->where('status', 'pending')
            ->update(['status' => 'sending', 'updated_at' => now()]);

        if (! $claimed) {
            return;
        }

        $delivery = NewsletterDelivery::with('campaign.post')->find($this->deliveryId);
        // Checked again now: they may have unsubscribed since the campaign was queued.
        $user = User::newsletterRecipients()->find($delivery->user_id);
        $campaign = $delivery->campaign;
        $post = $campaign->post;

        if (! $user || ! $post || $post->status !== 'published') {
            $delivery->update(['status' => 'skipped']);

            return;
        }

        try {
            Mail::to($user->email)->send(
                new NewsletterMail($post, $campaign->subject, $campaign->intro, $campaign->format, $user)
            );
        } catch (\Throwable $e) {
            $delivery->update(['status' => 'pending', 'error' => mb_substr($e->getMessage(), 0, 500)]);

            throw $e;
        }

        $delivery->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
    }

    public function failed(?\Throwable $e): void
    {
        NewsletterDelivery::whereKey($this->deliveryId)
            ->where('status', '!=', 'sent')
            ->update(['status' => 'failed', 'error' => mb_substr((string) $e?->getMessage(), 0, 500)]);
    }
}
