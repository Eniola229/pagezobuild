<?php

namespace App\Services\Ai;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;

/**
 * Provider API keys, edited in Admin > AI Settings and encrypted at rest
 * (settings table, Laravel Crypt). Keys never leave the server except to call
 * the provider, and the admin UI only ever sees a masked copy.
 */
class AiCredentials
{
    private const PREFIX = 'settings_key.';

    public static function get(string $provider): ?string
    {
        $stored = Setting::get(self::PREFIX.$provider);
        if ($stored) {
            try {
                return Crypt::decryptString($stored);
            } catch (\Throwable) {
                return null;
            }
        }

        // One local-testing fallback only, so nothing blocks a first try on XAMPP.
        return match ($provider) {
            'openai' => env('AI_OPENAI_KEY') ?: null,
            default => null,
        };
    }

    public static function set(string $provider, ?string $key): void
    {
        if ($key === null || trim($key) === '') {
            Setting::forget(self::PREFIX.$provider);

            return;
        }

        Setting::set(self::PREFIX.$provider, Crypt::encryptString(trim($key)));
    }

    public static function has(string $provider): bool
    {
        return self::get($provider) !== null && self::get($provider) !== '';
    }

    /** abc...wxyz style mask for the admin screen. */
    public static function mask(string $provider): ?string
    {
        $key = self::get($provider);

        if (! $key) {
            return null;
        }

        if (strlen($key) <= 10) {
            return str_repeat('*', max(4, strlen($key) - 4));
        }

        return substr($key, 0, 5).'...'.substr($key, -4);
    }
}
