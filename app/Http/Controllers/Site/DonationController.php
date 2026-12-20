<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\DonationCampaign;
use App\Services\Sites\CheckoutService;
use App\Services\Sites\SellerKeys;
use App\Services\Sites\StoreOrderService;
use App\Support\Feature;
use App\Support\SiteMoney;
use App\Support\SiteResolver;
use Illuminate\Http\Request;

/** Public side of donations (the [data-pz-donate] block): campaigns, suggested amounts, giving. */
class DonationController extends Controller
{
    private function site(Request $request)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && $site->supports('donations') && Feature::enabled('donations', $site->user), 404);

        return $site;
    }

    public function config(Request $request)
    {
        $site = $this->site($request);
        $currency = SiteMoney::siteCurrency($site);

        $campaigns = $site->donationCampaigns()->where('active', true)->get()->map(fn (DonationCampaign $c) => [
            'id' => $c->id, 'title' => $c->title, 'description' => (string) $c->description,
            'goal_minor' => $c->goal_minor ? (int) $c->goal_minor : null, 'raised_minor' => $c->raisedMinor(),
        ])->values()->all();

        $wall = [];
        if ($site->setting('donation_wall', true)) {
            $wall = $site->donations()->where('status', 'paid')->latest('paid_at')->limit(8)->get()->map(fn (Donation $d) => [
                'name' => $d->anonymous ? 'Anonymous' : $d->donor_name, 'amount_minor' => (int) $d->amount_minor, 'message' => (string) $d->message,
            ])->all();
        }

        $amounts = collect(explode(',', (string) $site->setting('donation_amounts', '10,25,50,100')))
            ->map(fn ($a) => (int) round(((float) trim($a)) * 100))->filter(fn ($a) => $a > 0)->take(6)->values()->all();

        return response()->json([
            'currency' => $currency,
            'symbol' => SiteMoney::symbol($currency) ?: $currency,
            'amounts_minor' => $amounts ?: [1000, 2500, 5000, 10000],
            'min_minor' => (int) max(100, (int) round(((float) $site->setting('donation_min', 1)) * 100)),
            'campaigns' => $campaigns,
            'wall' => $wall,
            'online' => SellerKeys::provider($site) !== null,
            'bank' => (string) $site->setting('bank_details', ''),
            'total_minor' => (int) $site->donations()->where('status', 'paid')->sum('amount_minor'),
        ])->withHeaders(['Cache-Control' => 'no-store']);
    }

    public function give(Request $request, StoreOrderService $orders, CheckoutService $checkout)
    {
        $site = $this->site($request);
        $currency = SiteMoney::siteCurrency($site);

        $data = $request->validate([
            'amount_minor' => ['required', 'integer', 'min:100', 'max:100000000'],
            'name' => ['required', 'string', 'max:190'],
            'email' => ['required', 'email', 'max:190'],
            'campaign_id' => ['nullable', 'string'],
            'frequency' => ['nullable', 'in:once,monthly'],
            'anonymous' => ['nullable', 'boolean'],
            'message' => ['nullable', 'string', 'max:500'],
            'method' => ['nullable', 'in:online,bank'],
        ]);

        $min = (int) max(100, (int) round(((float) $site->setting('donation_min', 1)) * 100));
        if ($data['amount_minor'] < $min) {
            return response()->json(['message' => 'The smallest gift is '.SiteMoney::format($min, $currency).'.'], 422);
        }

        $campaign = null;
        if (! empty($data['campaign_id'])) {
            $campaign = $site->donationCampaigns()->where('active', true)->where('id', $data['campaign_id'])->first();
            if (! $campaign) {
                return response()->json(['message' => 'That campaign is no longer open.'], 422);
            }
        }

        $online = ($data['method'] ?? 'online') === 'online' && SellerKeys::provider($site);
        $donation = Donation::create([
            'site_id' => $site->id, 'campaign_id' => $campaign?->id, 'donor_name' => trim($data['name']), 'donor_email' => strtolower(trim($data['email'])),
            'amount_minor' => $data['amount_minor'], 'currency' => $currency, 'frequency' => $data['frequency'] ?? 'once',
            'anonymous' => (bool) ($data['anonymous'] ?? false), 'message' => $data['message'] ?? null,
            'status' => 'pending', 'method' => $online ? 'online' : 'bank',
        ]);

        if ($online) {
            $order = $orders->placeDonationOrder($site, $donation);
            $donation->forceFill(['order_id' => $order->id])->save();
            $start = $checkout->start($site, $order);
            if ($start['ok'] ?? false) {
                return response()->json(['redirect' => $start['redirect']]);
            }
            $donation->forceFill(['status' => 'cancelled'])->save();

            return response()->json(['message' => $start['reason'] ?? 'The payment could not start.'], 502);
        }

        // No online payment connected: the organisation confirms by hand once the bank gift arrives.
        return response()->json([
            'pending' => true,
            'reference' => substr($donation->id, 0, 8),
            'instructions' => (string) $site->setting('bank_details', '') ?: 'We will contact you with the details.',
        ]);
    }
}
