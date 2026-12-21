<?php

namespace App\Services\Sites;

use App\Models\Site;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Sends a site's customer emails through the seller's own provider account. */
class SellerMailer
{
    public const PROVIDERS = [
        'brevo' => 'Brevo',
        'sendbyte' => 'SendByte',
        'mailchimp' => 'Mailchimp Transactional',
    ];

    public static function connected(Site $site): bool
    {
        return isset(self::PROVIDERS[$site->setting('email_provider')])
            && $site->setting('email_from')
            && SellerKeys::get($site, 'email_api_key');
    }

    /** Throws when the provider does not accept the email. */
    public static function send(Site $site, string $to, string $subject, string $html, string $text, array $headers = []): void
    {
        if (! self::connected($site)) {
            throw new RuntimeException('No email provider is connected for this site.');
        }

        $key = SellerKeys::get($site, 'email_api_key');
        $from = $site->setting('email_from');
        $name = trim(str_replace(['<', '>', '"', "\r", "\n"], '', mb_substr($site->name, 0, 80)));
        $reply = $site->user?->email;
        $http = Http::acceptJson()->timeout(20);

        $response = match ($site->setting('email_provider')) {
            'brevo' => $http->withHeaders(['api-key' => $key])->post('https://api.brevo.com/v3/smtp/email', array_filter([
                'sender' => ['email' => $from, 'name' => $name],
                'to' => [['email' => $to]],
                'replyTo' => $reply ? ['email' => $reply] : null,
                'subject' => $subject,
                'htmlContent' => $html,
                'textContent' => $text,
                'headers' => $headers ?: null,
            ])),
            'sendbyte' => $http->withToken($key)->post('https://api.sendbyte.africa/v1/emails', array_filter([
                'from' => $name.' <'.$from.'>',
                'to' => [$to],
                'reply_to' => $reply ? [$reply] : null,
                'subject' => $subject,
                'html' => $html,
                'text' => $text,
            ])),
            'mailchimp' => $http->post('https://mandrillapp.com/api/1.0/messages/send', [
                'key' => $key,
                'message' => [
                    'from_email' => $from,
                    'from_name' => $name,
                    'to' => [['email' => $to, 'type' => 'to']],
                    'subject' => $subject,
                    'html' => $html,
                    'text' => $text,
                    'headers' => (object) array_filter($headers + ['Reply-To' => $reply]),
                ],
            ]),
        };

        if ($response->failed()) {
            throw new RuntimeException(self::PROVIDERS[$site->setting('email_provider')].' did not accept the email (HTTP '.$response->status().'): '.mb_substr($response->body(), 0, 300));
        }

        // Mandrill answers 200 even when it rejects a message.
        if ($site->setting('email_provider') === 'mailchimp' && in_array($response->json('0.status'), ['rejected', 'invalid'], true)) {
            throw new RuntimeException('Mailchimp rejected the email: '.($response->json('0.reject_reason') ?: 'check your verified domain'));
        }
    }

    /** The site's colours and fonts, limited to values that are safe inside an email style attribute. */
    public static function theme(Site $site): array
    {
        $out = SiteRenderer::DEFAULT_THEME;
        foreach ((array) $site->theme as $k => $v) {
            if (! isset($out[$k]) || ! is_string($v)) {
                continue;
            }
            $pattern = match (true) {
                str_starts_with($k, 'color_') => '/^(#[0-9a-f]{3,8}|(rgb|hsl)a?\([\d\s.,%]+\))$/i',
                str_starts_with($k, 'font_') => '/^[a-z0-9\s,\'-]+$/i',
                default => '/^\d{1,4}(px|rem|em|%)?$/',
            };
            if (preg_match($pattern, $v)) {
                $out[$k] = $v;
            }
        }

        return $out;
    }
}
