<?php

namespace App\Jobs;

use App\Models\AiUsage;
use App\Models\StudioItem;
use App\Services\Ai\StudioService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Promo videos take minutes at the provider, so they run on the queue (the
 * same database queue that already sends emails on shared hosting). The seller
 * sees the item as "working..." in the studio and refreshes when it is done.
 */
class GenerateStudioVideo implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public readonly string $studioItemId, public readonly string $aiUsageId)
    {
    }

    public function handle(StudioService $studio): void
    {
        $item = StudioItem::find($this->studioItemId);
        $usage = AiUsage::find($this->aiUsageId);
        if (! $item || ! $usage || $item->status !== 'pending') {
            return;
        }

        try {
            $studio->runVideoJob($item, $usage);
        } catch (\Throwable $e) {
            Log::warning('Studio video job failed', ['item' => $item->id, 'error' => $e->getMessage()]);
        }
    }
}
