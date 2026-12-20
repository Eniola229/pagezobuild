<?php

namespace App\Support;

use App\Models\Plan;
use App\Models\Setting;
use App\Services\ExchangeRates;
use App\Services\R2Storage;

/** The admin's "is everything connected?" list. Shown on Overview and Settings. */
class LaunchChecklist
{
    /** @return array<int, array{label: string, ok: bool, hint: string, route: ?string}> */
    public static function items(): array
    {
        $r2 = app(R2Storage::class)->configured();
        $beat = Setting::get('cron.heartbeat');
        $cron = $beat && \Illuminate\Support\Carbon::parse($beat)->gt(now()->subMinutes(3));
        $company = Setting::get('legal.company_name') && Setting::get('legal.address');
        $sellable = Plan::where('is_active', true)->where('is_free', false)->get()->contains(fn (Plan $p) => $p->isSellable('month'));

        return [
            ['label' => 'Upload the logo and favicon', 'ok' => (bool) (Brand::logo('light') && Brand::favicon()), 'hint' => 'Admin, Branding.', 'route' => 'admin.branding.edit'],
            ['label' => 'Connect Cloudflare R2', 'ok' => $r2, 'hint' => 'Add the R2_* lines to .env.', 'route' => 'admin.settings.index'],
            ['label' => 'Add the Bachs keys', 'ok' => (bool) (config('billing.bachs.secret_key') && config('billing.bachs.webhook_secrets')), 'hint' => 'BACHS_SECRET_KEY and BACHS_WEBHOOK_SECRET in .env.', 'route' => 'admin.settings.index'],
            ['label' => 'Add the Brevo key', 'ok' => (bool) config('services.brevo.key'), 'hint' => 'BREVO_API_KEY in .env.', 'route' => null],
            ['label' => 'Enter the company details for the legal pages', 'ok' => (bool) $company, 'hint' => 'Admin, Settings.', 'route' => 'admin.settings.index'],
            ['label' => 'Check the cron job is running', 'ok' => (bool) $cron, 'hint' => 'The scheduler writes a heartbeat every minute.', 'route' => null],
            ['label' => 'Create the first paid plan and add its Bachs product ids', 'ok' => $sellable, 'hint' => 'Admin, Plans.', 'route' => 'admin.plans.index'],
            ['label' => 'Fetch exchange rates', 'ok' => ! app(ExchangeRates::class)->isStale(), 'hint' => 'Admin, Settings, Fetch rates now.', 'route' => 'admin.settings.index'],
        ];
    }
}
