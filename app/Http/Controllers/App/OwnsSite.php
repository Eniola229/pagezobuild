<?php

namespace App\Http\Controllers\App;

/** Shared ownership guard for every seller-site screen in the dashboard. */
trait OwnsSite
{
    protected function own(\Illuminate\Http\Request $request, \App\Models\Site $site): void
    {
        abort_unless($site->user_id === $request->user()->id, 404);
        abort_if($site->admin_status === 'suspended', 403, 'This site is paused by the platform. Contact support.');
    }

    /**
     * The tool needs a site type with a backend (store, bookings or courses) and the matching plan feature.
     * Front-end-only sites (business, portfolio, anything else) never reach these screens.
     */
    protected function requires(\App\Models\Site $site, string $capability): void
    {
        abort_unless($site->supports($capability), 404);

        $state = \App\Support\Feature::state($capability, $site->user);
        abort_unless($state['enabled'], 403, $state['message'] ?: 'This tool is not on your plan. Upgrade in Billing to use it.');
    }

    /** 404 when the child row does not belong to this site. */
    protected function belongs(\App\Models\Site $site, $model, string $column = 'site_id'): void
    {
        abort_unless($model->{$column} === $site->id, 404);
    }
}
