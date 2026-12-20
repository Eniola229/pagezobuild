<?php

namespace App\Services\Notifications;

use App\Models\PushSubscription;
use App\Models\User;

/**
 * Browser push through the Web Push protocol. Needs `composer require minishlink/web-push` and the VAPID keys from
 * `php artisan pagezo:vapid`. Without them this quietly does nothing, and the bell and email still work.
 */
class PushSender
{
    public function ready(): bool
    {
        return class_exists(\Minishlink\WebPush\WebPush::class)
            && config('notifications.vapid_public') && config('notifications.vapid_private');
    }

    /** @return int how many browsers it was handed to */
    public function send(User $user, string $title, string $body, string $url, ?string $tag = null): int
    {
        if (! $this->ready()) {
            return 0;
        }
        $subs = PushSubscription::where('user_id', $user->id)->get();
        if ($subs->isEmpty()) {
            return 0;
        }

        $webPush = new \Minishlink\WebPush\WebPush(['VAPID' => [
            'subject' => config('notifications.vapid_subject'),
            'publicKey' => config('notifications.vapid_public'),
            'privateKey' => config('notifications.vapid_private'),
        ]]);

        $payload = json_encode(['title' => $title, 'body' => $body, 'url' => $url, 'tag' => $tag, 'icon' => asset('push-icon.png')]);
        foreach ($subs as $s) {
            $webPush->queueNotification(\Minishlink\WebPush\Subscription::create([
                'endpoint' => $s->endpoint, 'publicKey' => $s->p256dh, 'authToken' => $s->auth, 'contentEncoding' => 'aes128gcm',
            ]), $payload);
        }

        $sent = 0;
        foreach ($webPush->flush() as $report) {
            $hash = hash('sha256', $report->getEndpoint());
            if ($report->isSuccess()) {
                $sent++;
                PushSubscription::where('endpoint_hash', $hash)->update(['last_used_at' => now()]);
            } elseif ($report->isSubscriptionExpired()) {
                PushSubscription::where('endpoint_hash', $hash)->delete();
            }
        }

        return $sent;
    }
}
