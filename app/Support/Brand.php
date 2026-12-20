<?php

namespace App\Support;

use App\Models\Setting;

/** Name, logos and banner. Edited in Admin > Branding. */
class Brand
{
    public static function name(): string
    {
        return (string) Setting::get('brand.name', config('pagezo.name'));
    }

    public static function tagline(): string
    {
        return (string) Setting::get('brand.tagline', 'Build your website in minutes. No code.');
    }

    public static function supportEmail(): ?string
    {
        return Setting::get('brand.support_email');
    }

    public static function footerText(): ?string
    {
        return Setting::get('brand.footer_text');
    }

    public static function socials(): array
    {
        return array_filter(Setting::json('brand.socials'));
    }

    /** $kind: light (for light backgrounds), dark, mark */
    public static function logo(string $kind = 'light'): ?string
    {
        return Media::url('brand.logo_'.$kind);
    }

    public static function favicon(): ?string
    {
        return Media::url('brand.favicon');
    }

    public static function shareImage(): ?string
    {
        return Media::url('brand.og_default');
    }

    /** @return array{text: string, link: ?string}|null */
    public static function banner(): ?array
    {
        if (! Setting::bool('brand.banner_on') || ! ($text = Setting::get('brand.banner_text'))) {
            return null;
        }

        $end = Setting::get('brand.banner_ends_at');
        if ($end && now()->gt(\Illuminate\Support\Carbon::parse($end)->endOfDay())) {
            return null;
        }

        return ['text' => $text, 'link' => Setting::get('brand.banner_link')];
    }
}
