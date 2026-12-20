<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use App\Services\ExchangeRates;
use App\Services\R2Storage;
use App\Support\Hosts;
use App\Support\LaunchChecklist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingsController extends Controller
{
    public function index(ExchangeRates $rates)
    {
        $this->authorize('settings.view');

        return view('admin.settings.index', [
            'checklist' => LaunchChecklist::items(),
            'rates' => $rates,
            'webhookUrl' => Hosts::primaryUrl('webhooks/bachs/platform'),
            'bachsEnv' => config('billing.bachs.env'),
            'queue' => ['waiting' => DB::table('jobs')->count(), 'failed' => DB::table('failed_jobs')->count()],
            'lastWebhook' => \App\Models\WebhookEvent::latest('received_at')->first(),
            'grace' => config('billing.past_due_grace_days'),
        ]);
    }

    public function company(Request $request)
    {
        $this->authorize('settings.edit');

        $data = $request->validate([
            'company_name' => ['nullable', 'string', 'max:160'], 'address' => ['nullable', 'string', 'max:300'],
            'contact_email' => ['nullable', 'email', 'max:190'], 'governing_law' => ['nullable', 'string', 'max:200'],
        ]);

        foreach ($data as $k => $v) {
            Setting::set('legal.'.$k, $v);
        }
        AuditLogger::log('settings.company_changed', null, [], $data);

        return back()->with('status', 'Company details saved. The legal pages use them.');
    }

    public function fetchRates(ExchangeRates $rates)
    {
        $this->authorize('settings.edit');

        try {
            $n = $rates->fetch();
        } catch (\Throwable $e) {
            return back()->with('error', 'Could not fetch rates: '.$e->getMessage());
        }

        return back()->with('status', "Fetched {$n} rates.");
    }

    public function testR2(R2Storage $r2)
    {
        $this->authorize('settings.edit');
        $problem = $r2->test();

        return $problem ? back()->with('error', $problem) : back()->with('status', 'R2 works: a test file was written, read and deleted.');
    }
}
