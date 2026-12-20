<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\SiteDomain;
use App\Services\AuditLogger;
use App\Services\Domains\DomainManager;
use App\Services\Sites\SitePublisher;
use Illuminate\Http\Request;

/** Custom domains for a site. Domains are added to cPanel automatically through the cPanel API. */
class SiteDomainsController extends Controller
{
    public function __construct(private readonly DomainManager $domains)
    {
    }

    public function store(Request $request, Site $site, SitePublisher $publisher)
    {
        abort_unless($site->user_id === $request->user()->id, 404);

        if (! \App\Support\Feature::enabled('custom_domains', $request->user())) {
            return back()->with('error', 'Custom domains are not on your plan.');
        }

        $used = $site->domains()->count();
        if (! \App\Services\PlanLimits::allows($request->user(), 'custom_domains', $used, 1)) {
            return back()->with('error', 'You have reached the custom domain limit on your plan.');
        }

        $data = $request->validate(['host' => ['required', 'string', 'max:190']]);

        try {
            $domain = $this->domains->attach($site, $data['host']);
        } catch (\App\Services\Domains\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        AuditLogger::log('site.domain_added', $site, [], ['host' => $domain->host, 'driver' => $domain->driver]);

        return back()->with('status', 'Domain added. Add the DNS records below, then press Check.');
    }

    public function check(Request $request, Site $site, SiteDomain $domain, SitePublisher $publisher)
    {
        abort_unless($site->user_id === $request->user()->id, 404);
        abort_unless($domain->site_id === $site->id, 404);

        // Verifies ownership, runs AutoSSL once verified, and updates ssl_state.
        $domain = $this->domains->check($domain);

        if ($domain->status === 'active') {
            $publisher->refresh($site);

            return back()->with('status', $domain->host.' is verified and live'.($domain->ssl_state === 'active' ? ' with SSL' : '. SSL is still being issued; give it a few minutes.').'.');
        }

        return back()->with('error', 'Not verified yet. Make sure the DNS records are added and the TXT record or the token URL is reachable, then check again.');
    }

    public function destroy(Request $request, Site $site, SiteDomain $domain, SitePublisher $publisher)
    {
        abort_unless($site->user_id === $request->user()->id, 404);
        abort_unless($domain->site_id === $site->id, 404);

        $this->domains->detach($domain);
        $publisher->refresh($site);
        AuditLogger::log('site.domain_removed', $site, [], ['host' => $domain->host]);

        return back()->with('status', 'Domain removed.');
    }
}