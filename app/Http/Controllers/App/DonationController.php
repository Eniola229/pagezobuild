<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\DonationCampaign;
use App\Models\Site;
use App\Services\AuditLogger;
use App\Services\Sites\StoreOrderService;
use App\Support\SiteMoney;
use Illuminate\Http\Request;

/** The organisation's side of donations: gifts, campaigns, receiving details and thank-you text. */
class DonationController extends Controller
{
    use OwnsSite;

    private function guard(Request $request, Site $site): void
    {
        $this->own($request, $site);
        $this->requires($site, 'donations');
    }

    public function index(Request $request, Site $site)
    {
        $this->guard($request, $site);

        $q = $site->donations()->with('campaign')->latest();
        if (in_array($request->query('status'), ['pending', 'paid', 'cancelled'], true)) {
            $q->where('status', $request->query('status'));
        }

        $paid = $site->donations()->where('status', 'paid');

        return view('app.sites.donations.index', [
            'site' => $site,
            'donations' => $q->paginate(30)->withQueryString(),
            'campaigns' => $site->donationCampaigns()->get(),
            'stats' => [
                'Raised' => SiteMoney::format((int) (clone $paid)->sum('amount_minor'), SiteMoney::siteCurrency($site)),
                'Gifts' => (clone $paid)->count(),
                'Donors' => (clone $paid)->distinct('donor_email')->count('donor_email'),
                'Waiting for you' => $site->donations()->where('status', 'pending')->where('method', 'bank')->count(),
            ],
        ]);
    }

    public function csv(Request $request, Site $site)
    {
        $this->guard($request, $site);
        $rows = $site->donations()->with('campaign')->latest()->get();

        return response()->streamDownload(function () use ($rows) {
            $h = fopen('php://output', 'w');
            fputcsv($h, ['Date', 'Donor', 'Email', 'Amount', 'Currency', 'Campaign', 'Repeat', 'Status', 'Method', 'Anonymous', 'Message']);
            foreach ($rows as $d) {
                fputcsv($h, [$d->created_at?->toDateTimeString(), $d->donor_name, $d->donor_email, number_format($d->amount_minor / 100, 2, '.', ''), $d->currency, $d->campaign?->title, $d->frequency, $d->status, $d->method, $d->anonymous ? 'yes' : 'no', $d->message]);
            }
            fclose($h);
        }, 'donations-'.$site->slug.'.csv', ['Content-Type' => 'text/csv']);
    }

    /** A bank transfer arrived: mark received, which sends the thank-you. */
    public function received(Request $request, Site $site, Donation $donation, StoreOrderService $orders)
    {
        $this->guard($request, $site);
        $this->belongs($site, $donation);
        abort_if($donation->isPaid(), 422, 'Already received.');

        $donation->forceFill(['status' => 'paid', 'paid_at' => now()])->save();
        $orders->donationEmails($donation->fresh(['site', 'campaign']));
        AuditLogger::log('donation.received', $donation);

        return back()->with('status', 'Gift marked as received and a thank-you was sent.');
    }

    public function cancel(Request $request, Site $site, Donation $donation)
    {
        $this->guard($request, $site);
        $this->belongs($site, $donation);
        abort_if($donation->isPaid(), 422, 'A received gift cannot be cancelled here.');
        $donation->forceFill(['status' => 'cancelled'])->save();

        return back()->with('status', 'Gift cancelled.');
    }

    public function settings(Request $request, Site $site)
    {
        $this->guard($request, $site);
        $data = $request->validate([
            'donation_amounts' => ['nullable', 'string', 'max:80', 'regex:/^[0-9.,\s]*$/'],
            'donation_min' => ['nullable', 'numeric', 'min:1', 'max:100000'],
            'donation_thanks' => ['nullable', 'string', 'max:600'],
            'donation_wall' => ['nullable', 'boolean'],
        ]);

        $settings = $site->settings ?? [];
        $settings['donation_amounts'] = trim((string) ($data['donation_amounts'] ?? '')) ?: '10,25,50,100';
        $settings['donation_min'] = $data['donation_min'] ?? 1;
        $settings['donation_thanks'] = $data['donation_thanks'] ?? null;
        $settings['donation_wall'] = $request->boolean('donation_wall');
        $site->forceFill(['settings' => $settings])->save();

        return back()->with('status', 'Donation settings saved.');
    }

    public function campaignStore(Request $request, Site $site)
    {
        $this->guard($request, $site);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'], 'description' => ['nullable', 'string', 'max:2000'], 'goal' => ['nullable', 'numeric', 'min:1', 'max:1000000000'],
        ]);
        $site->donationCampaigns()->create([
            'title' => $data['title'], 'description' => $data['description'] ?? null,
            'goal_minor' => ! empty($data['goal']) ? (int) round($data['goal'] * 100) : null,
            'sort_order' => (int) $site->donationCampaigns()->count(),
        ]);

        return back()->with('status', 'Campaign added.');
    }

    public function campaignUpdate(Request $request, Site $site, DonationCampaign $campaign)
    {
        $this->guard($request, $site);
        $this->belongs($site, $campaign);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'], 'description' => ['nullable', 'string', 'max:2000'], 'goal' => ['nullable', 'numeric', 'min:1', 'max:1000000000'],
        ]);
        $campaign->forceFill([
            'title' => $data['title'], 'description' => $data['description'] ?? null,
            'goal_minor' => ! empty($data['goal']) ? (int) round($data['goal'] * 100) : null,
            'active' => $request->boolean('active'),
        ])->save();

        return back()->with('status', 'Campaign saved.');
    }

    public function campaignDestroy(Request $request, Site $site, DonationCampaign $campaign)
    {
        $this->guard($request, $site);
        $this->belongs($site, $campaign);
        Donation::where('campaign_id', $campaign->id)->update(['campaign_id' => null]);
        $campaign->delete();

        return back()->with('status', 'Campaign removed. Its gifts are kept.');
    }
}
