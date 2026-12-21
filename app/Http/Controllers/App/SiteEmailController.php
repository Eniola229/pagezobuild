<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Services\Sites\SellerKeys;
use App\Services\Sites\SellerMailer;
use Illuminate\Http\Request;

/** The seller's own email provider: connect, disconnect, send a test. */
class SiteEmailController extends Controller
{
    use OwnsSite;

    public function edit(Request $request, Site $site)
    {
        $this->own($request, $site);

        return view('app.sites.email.edit', ['site' => $site]);
    }

    public function save(Request $request, Site $site)
    {
        $this->own($request, $site);

        if ($request->boolean('disconnect')) {
            SellerKeys::set($site, 'email_api_key', null);
            $settings = $site->settings ?? [];
            unset($settings['email_provider'], $settings['email_from']);
            $site->forceFill(['settings' => $settings])->save();

            return back()->with('status', 'Email provider disconnected.');
        }

        $data = $request->validate([
            'email_provider' => ['required', 'in:'.implode(',', array_keys(SellerMailer::PROVIDERS))],
            'email_from' => ['required', 'email', 'max:190'],
            'email_api_key' => ['nullable', 'string', 'max:300'],
        ]);

        // A saved key belongs to one provider, so switching needs the new key.
        $needsKey = $data['email_provider'] !== $site->setting('email_provider') || ! SellerKeys::get($site, 'email_api_key');
        if ($needsKey && empty($data['email_api_key'])) {
            return back()->withInput()->with('error', 'Paste the API key for '.SellerMailer::PROVIDERS[$data['email_provider']].'.');
        }

        $settings = $site->settings ?? [];
        $settings['email_provider'] = $data['email_provider'];
        $settings['email_from'] = $data['email_from'];
        $site->forceFill(['settings' => $settings])->save();

        if (! empty($data['email_api_key'])) {
            SellerKeys::set($site, 'email_api_key', $data['email_api_key']);
        }

        return back()->with('status', 'Email provider saved. Send yourself a test to check it.');
    }

    public function test(Request $request, Site $site)
    {
        $this->own($request, $site);

        try {
            $html = view('mail.site.message', [
                'site' => $site, 'subject' => 'Your email is connected', 'intro' => 'This is a test from your site.',
                'bodyText' => 'Customers will see emails in these colours.', 'ctaUrl' => $site->publicUrl(), 'ctaLabel' => 'Visit your site',
            ])->render();
            SellerMailer::send($site, $request->user()->email, 'Test email from '.$site->name, $html, 'This is a test from your site.');
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'The test email could not be sent: '.$e->getMessage());
        }

        return back()->with('status', 'Test sent to '.$request->user()->email.'.');
    }
}
