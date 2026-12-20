<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\PushSubscription;
use Illuminate\Http\Request;

/** The bell, the notifications page, browser-push sign-up and the on/off switches. */
class NotificationController extends Controller
{
    /** Latest messages for the bell. */
    public function feed(Request $request)
    {
        $uid = $request->user()->id;
        $items = AppNotification::where('user_id', $uid)->latest()->limit(20)->get()->map(fn (AppNotification $n) => $this->row($n))->all();

        return response()->json([
            'unread' => AppNotification::where('user_id', $uid)->whereNull('read_at')->count(),
            'items' => $items,
        ])->header('Cache-Control', 'no-store');
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $unreadOnly = $request->query('tab') === 'unread';
        $q = AppNotification::where('user_id', $user->id)->when($unreadOnly, fn ($q) => $q->whereNull('read_at'))->latest();

        return view('app.notifications.index', [
            'items' => $q->paginate(30)->withQueryString(),
            'unread' => AppNotification::where('user_id', $user->id)->whereNull('read_at')->count(),
            'tab' => $unreadOnly ? 'unread' : 'all',
            'pushReady' => app(\App\Services\Notifications\PushSender::class)->ready(),
            'pushCount' => PushSubscription::where('user_id', $user->id)->count(),
        ]);
    }

    public function readAll(Request $request)
    {
        AppNotification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return $request->expectsJson() ? response()->json(['ok' => true]) : back();
    }

    public function read(Request $request, string $id)
    {
        AppNotification::where('user_id', $request->user()->id)->whereKey($id)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['ok' => true]);
    }

    /** Opening a notification (from the bell, an email or a push) marks it read and goes to the page it is about. */
    public function go(Request $request, string $id)
    {
        $n = AppNotification::where('user_id', $request->user()->id)->whereKey($id)->firstOrFail();
        $n->read_at ??= now();
        $n->save();

        $target = (string) ($n->url ?: route('app.dashboard'));

        return redirect()->to($target);
    }

    /** Remember this browser so push messages can reach it. */
    public function subscribe(Request $request)
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:2000'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
        ]);

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => hash('sha256', $data['endpoint'])],
            ['user_id' => $request->user()->id, 'endpoint' => $data['endpoint'], 'p256dh' => $data['keys']['p256dh'], 'auth' => $data['keys']['auth'],
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255), 'last_used_at' => now()]
        );
        $request->user()->forceFill(['notify_browser' => true])->save();

        return response()->json(['ok' => true]);
    }

    public function unsubscribe(Request $request)
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2000']]);
        PushSubscription::where('user_id', $request->user()->id)->where('endpoint_hash', hash('sha256', $data['endpoint']))->delete();

        return response()->json(['ok' => true]);
    }

    public function settings(Request $request)
    {
        $data = $request->validate(['notify_email' => ['nullable', 'boolean'], 'notify_browser' => ['nullable', 'boolean']]);
        $request->user()->forceFill([
            'notify_email' => (bool) ($data['notify_email'] ?? false),
            'notify_browser' => (bool) ($data['notify_browser'] ?? false),
        ])->save();

        return back()->with('status', 'Notification settings saved.');
    }

    /** One-click unsubscribe from the email footer (signed link, no login needed). */
    public function emailOff(string $user)
    {
        \App\Models\User::whereKey($user)->update(['notify_email' => false]);

        return view('notifications.email-off');
    }

    private function row(AppNotification $n): array
    {
        return [
            'id' => $n->id, 'title' => $n->title, 'body' => $n->body, 'icon' => $n->icon ?: 'bell', 'unread' => $n->read_at === null,
            'when' => $n->created_at?->diffForHumans(null, true, true), 'go' => $n->goUrl(),
        ];
    }
}
