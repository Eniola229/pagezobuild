<?php

namespace App\Services\Sites;

use App\Models\Site;
use Illuminate\Support\Facades\Crypt;

/**
 * Seller payment secrets (Paystack / Flutterwave), encrypted inside the site's
 * settings JSON. Money always goes straight to the seller's own account; we
 * only store the key that creates the payment and verifies it.
 */
class SellerKeys
{
    private const PREFIX = 'enc:';

    public static function get(Site $site, string $key): ?string
    {
        $stored = $site->setting($key);
        if (! is_string($stored) || ! str_starts_with($stored, self::PREFIX)) {
            return null;
        }

        try {
            return Crypt::decryptString(substr($stored, strlen(self::PREFIX)));
        } catch (\Throwable) {
            return null;
        }
    }

    public static function set(Site $site, string $key, ?string $value): void
    {
        $settings = $site->settings ?? [];
        if ($value === null || trim($value) === '') {
            unset($settings[$key]);
        } else {
            $settings[$key] = self::PREFIX.Crypt::encryptString(trim($value));
        }
        $site->forceFill(['settings' => $settings])->save();
    }

    public static function mask(Site $site, string $key): ?string
    {
        $value = self::get($site, $key);
        if (! $value) {
            return null;
        }

        return strlen($value) > 12 ? substr($value, 0, 7).'...'.substr($value, -4) : 'saved';
    }

    /** Providers a seller can connect, with the secret keys each needs to count as connected. */
    public const PROVIDERS = [
        'paystack' => ['paystack_secret'],
        'flutterwave' => ['flutterwave_secret'],
        'stripe' => ['stripe_secret'],
        'bachs' => ['bachs_secret'],
        'paypal' => ['paypal_client_id', 'paypal_secret'],
        'moniepoint' => ['monnify_api_key', 'monnify_secret', 'monnify_contract'],
    ];

    /** Every provider whose keys are saved. */
    public static function connected(Site $site): array
    {
        $out = [];
        foreach (self::PROVIDERS as $name => $keys) {
            if (collect($keys)->every(fn ($k) => self::get($site, $k))) {
                $out[] = $name;
            }
        }

        return $out;
    }

    /** The provider used at checkout: the seller's preferred one if connected, else the first connected. */
    public static function provider(Site $site): ?string
    {
        $connected = self::connected($site);
        $preferred = $site->setting('pay_provider');

        return in_array($preferred, $connected, true) ? $preferred : ($connected[0] ?? null);
    }
}
