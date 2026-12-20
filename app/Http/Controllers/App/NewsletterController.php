<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Jobs\SendSiteNewsletter;
use App\Jobs\SendSiteNewsletterDelivery;
use App\Mail\SiteNewsletterMail;
use App\Models\NewsletterSubscriber;
use App\Models\Site;
use App\Models\SiteNewsletterCampaign;
use App\Services\R2Storage;
use App\Support\EmailHtml;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** The seller's newsletter: subscribers from their site forms, rich text campaigns sent through the queue. */
class NewsletterController extends Controller
{
    use OwnsSite;

    public function index(Request $request, Site $site)
    {
        $this->access($request, $site);

        return view('app.sites.newsletter.index', [
            'site' => $site,
            'subscribers' => NewsletterSubscriber::where('site_id', $site->id)->latest()->paginate(50),
            'campaigns' => SiteNewsletterCampaign::where('site_id', $site->id)->latest()->paginate(25, ['*'], 'sent'),
            'active' => $this->activeCount($site),
            'limit' => \App\Services\PlanLimits::get($request->user(), 'email_subscribers'),
            'queueDriver' => (string) config('queue.default'),
            'imagesOn' => app(R2Storage::class)->configured(),
        ]);
    }

    /** Import a pasted list (one email per line). */
    public function import(Request $request, Site $site)
    {
        $this->access($request, $site);

        $data = $request->validate(['list' => ['required', 'string', 'max:50000']]);
        $added = 0;
        foreach (preg_split('/\r\n|\r|\n/', $data['list']) as $line) {
            $line = trim($line);
            if ($line === '' || ! filter_var($line, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            if (NewsletterSubscriber::where('site_id', $site->id)->where('email', strtolower($line))->exists()) {
                continue;
            }
            if (! \App\Services\PlanLimits::allows($request->user(), 'email_subscribers', $this->activeCount($site), 1)) {
                return back()->with('error', 'Stopped at the plan limit (email_subscribers). Upgrade for more.');
            }
            NewsletterSubscriber::create(['site_id' => $site->id, 'email' => strtolower($line), 'source' => 'import', 'confirmed' => true]);
            $added++;
        }

        return back()->with('status', $added.' subscribers added.');
    }

    /** Queue one campaign for every active subscriber. Returns straight away; the queue worker sends the emails. */
    public function send(Request $request, Site $site)
    {
        $this->access($request, $site);

        $data = $this->validated($request);
        if ($this->activeCount($site) === 0) {
            return back()->withInput()->with('error', 'No subscribers yet. Add the email sign-up to your site first.');
        }

        $campaign = SiteNewsletterCampaign::create([
            'site_id' => $site->id, 'user_id' => $request->user()->id, 'subject' => $data['subject'],
            'preheader' => $data['preheader'], 'body' => $data['body'], 'recipients' => $this->activeCount($site), 'status' => 'queued',
        ]);

        SendSiteNewsletter::dispatch($campaign->id);

        return redirect()->route('app.sites.newsletter', $site)->with('status', 'Queued. Your newsletter is going out to '.$campaign->recipients.' subscribers; follow the progress below.');
    }

    /** Send the draft to the signed-in owner only, so they can check it in a real inbox. */
    public function test(Request $request, Site $site)
    {
        $this->access($request, $site);

        $data = $this->validated($request);
        try {
            Mail::to($request->user()->email)->send(new SiteNewsletterMail($site, '[Test] '.$data['subject'], $data['preheader'], $data['body'], null));
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'The test email could not be sent: '.$e->getMessage());
        }

        return back()->withInput()->with('status', 'Test sent to '.$request->user()->email.'.');
    }

    /** Live progress for the campaign list. */
    public function status(Request $request, Site $site, SiteNewsletterCampaign $campaign)
    {
        $this->access($request, $site);
        $this->belongs($site, $campaign);

        return response()->json([
            'status' => $campaign->status, 'recipients' => $campaign->recipients, 'sent' => $campaign->sent_count,
            'failed' => $campaign->failed_count, 'percent' => $campaign->percent(),
        ]);
    }

    /** Put failed emails back on the queue. */
    public function retry(Request $request, Site $site, SiteNewsletterCampaign $campaign)
    {
        $this->access($request, $site);
        $this->belongs($site, $campaign);

        $ids = $campaign->deliveries()->where('status', 'failed')->pluck('id');
        $campaign->deliveries()->whereIn('id', $ids)->update(['status' => 'pending', 'error' => null]);
        $campaign->forceFill(['status' => 'sending', 'failed_count' => 0])->save();
        foreach ($ids as $id) {
            SendSiteNewsletterDelivery::dispatch($id);
        }

        return back()->with('status', $ids->count().' emails put back on the queue.');
    }

    /** Pictures inside the editor go to the site's storage; the email links to them. */
    public function image(Request $request, Site $site, R2Storage $r2)
    {
        $this->access($request, $site);
        abort_unless($r2->configured(), 503, 'File storage is not set up yet.');

        $request->validate(['file' => ['required', 'file', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120']]);
        $file = $request->file('file');
        $key = 'sites/'.$site->id.'/newsletter/'.Str::uuid().'.'.strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $r2->put($key, (string) file_get_contents($file->getRealPath()), (string) $file->getMimeType());

        return response()->json(['location' => rtrim((string) config('r2.public_url'), '/').'/'.$key]);
    }

    /** One-click unsubscribe from a campaign footer. */
    public function unsubscribe(string $siteId, string $subscriberId)
    {
        $subscriber = NewsletterSubscriber::where('site_id', $siteId)->where('id', $subscriberId)->firstOrFail();
        $subscriber->forceFill(['unsubscribed_at' => now()])->save();

        return response('<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Unsubscribed</title></head>'
            .'<body style="font-family:sans-serif;text-align:center;padding:80px 20px"><h1>You are unsubscribed</h1><p>You will not get more emails from this shop.</p></body></html>', 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    // ---- helpers -----------------------------------------------------------------

    private function access(Request $request, Site $site): void
    {
        $this->own($request, $site);
        abort_unless(\App\Support\Feature::enabled('forms', $request->user()), 403, 'Forms and newsletters are not on your plan.');
    }

    private function activeCount(Site $site): int
    {
        return NewsletterSubscriber::where('site_id', $site->id)->whereNull('unsubscribed_at')->where('confirmed', true)->count();
    }

    /** @return array{subject: string, preheader: ?string, body: string} */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:190'],
            'preheader' => ['nullable', 'string', 'max:190'],
            'body' => ['required', 'string', 'max:300000'],
        ]);

        $body = EmailHtml::clean($data['body']);
        if (EmailHtml::toText($body) === '' && ! str_contains($body, '<img')) {
            throw \Illuminate\Validation\ValidationException::withMessages(['body' => 'Write something in the email first.']);
        }

        return ['subject' => trim($data['subject']), 'preheader' => ($data['preheader'] ?? '') !== '' ? trim($data['preheader']) : null, 'body' => $body];
    }
}
