<?php

namespace App\Jobs;

use App\Models\WebhookEvent;
use App\Services\Billing\BachsWebhookProcessor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessWebhookEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    public function __construct(public string $webhookEventId)
    {
    }

    public function backoff(): array
    {
        return [60, 300, 900, 3600];
    }

    public function handle(BachsWebhookProcessor $processor): void
    {
        $event = WebhookEvent::find($this->webhookEventId);
        if (! $event || in_array($event->status, ['processed', 'ignored'], true)) {
            return;
        }

        $event->increment('attempts');

        try {
            $result = $processor->process($event);
            $event->forceFill(['status' => $result, 'processed_at' => now(), 'error' => null])->save();
        } catch (\Throwable $e) {
            $event->forceFill(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 2000)])->save();
            throw $e;
        }
    }
}
