<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessWebhookEvent;
use App\Models\WebhookEvent;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class WebhookLogController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('webhooks.view');

        $events = WebhookEvent::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', 'like', '%'.addcslashes($request->query('type'), '%_\\').'%'))
            ->latest('received_at')->paginate(40)->withQueryString();

        return view('admin.webhooks.index', [
            'events' => $events,
            'stats' => [
                'Received' => WebhookEvent::count(), 'Processed' => WebhookEvent::where('status', 'processed')->count(),
                'Failed' => WebhookEvent::where('status', 'failed')->count(), 'Waiting' => WebhookEvent::whereIn('status', ['received', 'processing'])->count(),
            ],
        ]);
    }

    public function show(WebhookEvent $event)
    {
        $this->authorize('webhooks.view');

        return view('admin.webhooks.show', ['event' => $event]);
    }

    public function retry(WebhookEvent $event)
    {
        $this->authorize('webhooks.retry');

        $event->forceFill(['status' => 'received', 'error' => null])->save();
        ProcessWebhookEvent::dispatch($event->id);
        AuditLogger::log('webhook.retried', $event);

        return back()->with('status', 'Queued to run again.');
    }
}
