<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessWebhookEvent;
use App\Models\WebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * POST /webhooks/bachs/platform  (Pagezo's own Bachs account)
 * Verifies X-Bachs-Signature-V2 ("t=...,v1=...") = HMAC-SHA256 of "{t}.{raw body}", stores the event once,
 * answers 200 fast, and does the real work in a queued job.
 */
class BachsWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        $raw = $request->getContent();

        if (! $this->validSignature($request, $raw)) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        $payload = json_decode($raw, true);

        if (! is_array($payload) || empty($payload['id']) || empty($payload['type'])) {
            return response()->json(['error' => 'Bad payload'], 400);
        }

        $event = WebhookEvent::firstOrCreate(
            ['provider' => 'bachs', 'event_id' => $payload['id']],
            [
                'type' => $payload['type'],
                'payload' => $payload,
                'status' => 'received',
                'event_created_at' => ! empty($payload['created_at']) ? Carbon::parse($payload['created_at']) : null,
                'received_at' => now(),
            ]
        );

        if (! $event->wasRecentlyCreated && in_array($event->status, ['processed', 'ignored', 'received', 'processing'], true)) {
            return response()->json(['ok' => true, 'duplicate' => true]);
        }

        ProcessWebhookEvent::dispatch($event->id);

        return response()->json(['ok' => true]);
    }

    private function validSignature(Request $request, string $raw): bool
    {
        $secrets = config('billing.bachs.webhook_secrets');
        $header = (string) $request->header('X-Bachs-Signature-V2');

        if (! $secrets || $header === '') {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, null);
            if ($k === 't') {
                $timestamp = (int) $v;
            } elseif ($k === 'v1' && $v) {
                $signatures[] = $v;
            }
        }

        if (! $timestamp || abs(time() - $timestamp) > config('billing.bachs.webhook_tolerance_seconds')) {
            return false;
        }

        foreach ($secrets as $secret) {
            $expected = hash_hmac('sha256', $timestamp.'.'.$raw, $secret);
            foreach ($signatures as $signature) {
                if (hash_equals($expected, $signature)) {
                    return true;
                }
            }
        }

        return false;
    }
}
