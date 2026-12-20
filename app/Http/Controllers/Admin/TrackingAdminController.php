<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendTrackingEvent;
use App\Models\Setting;
use App\Models\TrackingEvent;
use App\Services\AuditLogger;
use App\Services\Tracking\TrackingManager;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TrackingAdminController extends Controller
{
    public function index(TrackingManager $tracking)
    {
        $this->authorize('tracking.manage');

        return view('admin.tracking.index', [
            'tracking' => $tracking,
            'services' => config('tracking.services'),
            'events' => config('tracking.events'),
            'log' => TrackingEvent::latest()->limit(40)->get(),
            'stats' => [
                'Sent' => TrackingEvent::where('status', 'sent')->count(),
                'Waiting' => TrackingEvent::where('status', 'pending')->count(),
                'Failed' => TrackingEvent::where('status', 'failed')->count(),
            ],
        ]);
    }

    public function update(Request $request, TrackingManager $tracking)
    {
        $this->authorize('tracking.manage');

        foreach (array_keys(config('tracking.services')) as $platform) {
            if (! $tracking->driver($platform)->configured()) {
                continue; // "Not configured" stays off
            }
            Setting::set("tracking.$platform.enabled", $request->boolean("enabled.$platform"));
            foreach (array_keys(config('tracking.events')) as $event) {
                Setting::set("tracking.$platform.event.$event", $request->boolean("events.$platform.$event"));
            }
        }

        AuditLogger::log('tracking.settings_changed', null, [], $request->only('enabled'));

        return back()->with('status', 'Tracking settings saved.');
    }

    /** Sends one real test event now (not queued) so the result can be shown. */
    public function test(Request $request, TrackingManager $tracking)
    {
        $this->authorize('tracking.manage');
        $platform = $request->validate(['platform' => ['required', 'in:meta,tiktok,x']])['platform'];
        $driver = $tracking->driver($platform);

        if (! $driver->configured()) {
            return back()->with('error', 'This service is not configured in .env.');
        }

        $name = config("tracking.events.lead.$platform");
        $row = new TrackingEvent([
            'platform' => $platform, 'internal_event' => 'lead', 'event_id' => (string) Str::uuid(),
            'payload' => ['name' => $name, 'x_event_id' => $platform === 'x' ? $name : null, 'time' => time(), 'url' => \App\Support\Hosts::primaryUrl('contact'),
                'user' => ['email_hash' => hash('sha256', 'test@example.com'), 'ip' => $request->ip(), 'ua' => substr((string) $request->userAgent(), 0, 255)]],
        ]);

        try {
            $driver->send($row);
        } catch (\Throwable $e) {
            return back()->with('error', 'The test failed. '.$e->getMessage());
        }

        return back()->with('status', 'Test event accepted by '.$platform.'. Check the platform\'s test events screen.');
    }

    public function retryFailed()
    {
        $this->authorize('tracking.manage');

        $rows = TrackingEvent::where('status', 'failed')->where('attempts', '<', 8)->limit(100)->get();
        foreach ($rows as $row) {
            $row->forceFill(['status' => 'pending'])->save();
            SendTrackingEvent::dispatch($row->id);
        }

        return back()->with('status', $rows->count().' event(s) queued again.');
    }
}
