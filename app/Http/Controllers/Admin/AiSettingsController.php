<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Ai\AiCredentials;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

/** Admin > AI Settings: provider keys (encrypted at rest), spend caps, kill switch. */
class AiSettingsController extends Controller
{
    public function index()
    {
        $this->authorize('ai.manage');

        $providers = collect(config('ai.providers'))->map(fn ($p, $id) => $p + ['id' => $id, 'masked' => AiCredentials::mask($id), 'has_key' => AiCredentials::has($id)]);

        return view('admin.ai.settings', [
            'providers' => $providers,
            'killSwitch' => \App\Models\Setting::bool('ai.kill_switch', (bool) config('ai.defaults.kill_switch')),
            'dailyCap' => \App\Models\Setting::get('ai.daily_usd_cap', config('ai.defaults.daily_usd_cap')),
            'monthlyCap' => \App\Models\Setting::get('ai.monthly_usd_cap', config('ai.defaults.monthly_usd_cap')),
        ]);
    }

    public function update(Request $request)
    {
        $this->authorize('ai.manage');

        $data = $request->validate([
            'keys' => ['nullable', 'array'],
            'keys.*' => ['nullable', 'string', 'max:400'],
            'clear' => ['nullable', 'array'],
            'clear.*' => ['string'],
            'kill_switch' => ['boolean'],
            'daily_usd_cap' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'monthly_usd_cap' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ]);

        foreach (($data['clear'] ?? []) as $provider) {
            if (isset(config('ai.providers')[$provider])) {
                AiCredentials::set($provider, null);
                AuditLogger::log('ai.key_removed', null, [], ['provider' => $provider]);
            }
        }

        foreach (($data['keys'] ?? []) as $provider => $key) {
            if (isset(config('ai.providers')[$provider]) && trim((string) $key) !== '') {
                AiCredentials::set($provider, $key);
                AuditLogger::log('ai.key_saved', null, [], ['provider' => $provider]);
            }
        }

        \App\Models\Setting::set('ai.kill_switch', (bool) ($data['kill_switch'] ?? false));
        \App\Models\Setting::set('ai.daily_usd_cap', (string) ($data['daily_usd_cap'] ?? config('ai.defaults.daily_usd_cap')));
        \App\Models\Setting::set('ai.monthly_usd_cap', (string) ($data['monthly_usd_cap'] ?? config('ai.defaults.monthly_usd_cap')));

        return back()->with('status', 'AI settings saved. Keys are stored encrypted.');
    }
}
