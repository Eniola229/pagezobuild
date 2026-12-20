<?php

namespace App\Support;

use App\Models\Site;

/** Finds the seller site for the current host (free subdomain slug or verified custom domain). */
class SiteResolver
{
    public static function fromRequest(\Illuminate\Http\Request $request, bool $allowDraftOwner = false): ?Site
    {
        $host = Hosts::clean((string) $request->getHost());

        $site = Site::where('slug', Hosts::siteSlug($host) ?? '___')
            ->orWhereHas('domains', fn ($d) => $d->where('host', $host)->where('status', 'active'))
            ->with('user')
            ->first();

        if (! $site || $site->admin_status !== 'active') {
            return null;
        }

        if ($site->status !== 'published' && ! $allowDraftOwner) {
            return null;
        }

        return $site;
    }
}
