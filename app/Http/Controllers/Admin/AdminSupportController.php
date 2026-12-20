<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Setting;
use App\Models\SupportCannedReply;
use App\Models\SupportChat;
use App\Models\SupportChatMessage;
use App\Services\AuditLogger;
use App\Services\SupportPoller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Platform support inbox: Pagezo customers talking to Pagezo agents. (Sellers' own site inboxes live in App\SupportController.) */
class AdminSupportController extends Controller
{
    public function __construct(private readonly SupportPoller $poller)
    {
    }

    public function index(Request $request)
    {
        $this->authorize('support.view');
        $me = Auth::guard('admin')->user();

        $q = SupportChat::query()->with(['user', 'assignedAdmin']);

        $view = (string) $request->query('view', '');
        match ($view) {
            'mine' => $q->where('assigned_admin_id', $me->id)->where('status', '!=', 'closed'),
            'unassigned' => $q->whereNull('assigned_admin_id')->where('status', '!=', 'closed'),
            default => null,
        };

        $q->when(in_array($request->status, SupportChat::STATUSES, true), fn ($x) => $x->where('status', $request->status))
            ->when(! $request->status && ! $view, fn ($x) => $x->where('status', '!=', 'closed'))
            ->when(in_array($request->priority, SupportChat::PRIORITIES, true), fn ($x) => $x->where('priority', $request->priority))
            ->when(isset(SupportChat::CATEGORIES[$request->category]), fn ($x) => $x->where('category', $request->category))
            ->when($request->filled('agent') && $request->agent !== 'any', fn ($x) => $request->agent === 'none' ? $x->whereNull('assigned_admin_id') : $x->where('assigned_admin_id', $request->agent))
            ->when($request->boolean('unread'), fn ($x) => $x->where('agent_unread', '>', 0))
            ->when($request->filled('rating'), fn ($x) => $x->where('rating', (int) $request->rating))
            ->when($request->filled('tag'), fn ($x) => $x->where('tags', 'like', '%"'.str_replace(['%', '"'], '', $request->tag).'"%'))
            ->when($request->filled('from'), fn ($x) => $x->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($x) => $x->whereDate('created_at', '<=', $request->to))
            ->when($request->boolean('files'), fn ($x) => $x->whereHas('attachments'))
            ->when($request->filled('plan'), fn ($x) => $x->whereHas('user.subscriptions', fn ($s) => $s->where('plan_id', $request->plan)))
            ->when($request->filled('q'), function ($x) use ($request) {
                $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim($request->q)).'%';
                $x->where(fn ($w) => $w->where('subject', 'like', $term)->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term)));
            });

        $chats = $q->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END")
            ->orderByDesc('last_message_at')->paginate(30)->withQueryString();

        $plans = [];
        foreach ($chats as $c) {
            $plans[$c->id] = $c->user?->subscriptions()->with('plan')->latest()->first()?->plan?->name;
        }

        return view('admin.support.index', [
            'chats' => $chats,
            'plans' => $plans,
            'stats' => [
                'Open' => SupportChat::where('status', 'open')->count(),
                'Unassigned' => SupportChat::whereNull('assigned_admin_id')->where('status', '!=', 'closed')->count(),
                'Mine' => SupportChat::where('assigned_admin_id', $me->id)->where('status', '!=', 'closed')->count(),
                'Waiting on user' => SupportChat::where('status', 'waiting_user')->count(),
                'Closed today' => SupportChat::whereDate('closed_at', today())->count(),
            ],
            'avgRating' => SupportChat::whereNotNull('rating')->avg('rating'),
            'agents' => Admin::orderBy('name')->get(['id', 'name']),
            'planOptions' => \App\Models\Plan::orderBy('name')->get(['id', 'name']),
            'view' => $view,
            'reopenDays' => SupportPoller::reopenDays(),
        ]);
    }

    public function show(Request $request, SupportChat $chat)
    {
        $this->authorize('support.view');
        $me = Auth::guard('admin')->user();
        $data = $this->poller->forAgent($chat, $me);
        $chat = $data['chat']->load(['user', 'site', 'assignedAdmin']);

        return view('admin.support.show', [
            'chat' => $chat,
            'messages' => collect($data['messages'])->map(fn ($m) => $this->poller->messagePayload($m, 'admin'))->all(),
            'cursor' => $data['cursor'],
            'admins' => Admin::orderBy('name')->get(['id', 'name']),
            'canned' => SupportCannedReply::orderBy('title')->get(),
            'mergeTargets' => SupportChat::where('user_id', $chat->user_id)->where('id', '!=', $chat->id)->whereNull('merged_into_id')->latest('last_message_at')->limit(20)->get(['id', 'subject', 'status']),
            'plan' => $chat->user?->subscriptions()->with('plan')->latest()->first(),
            'otherAgent' => $this->poller->otherAgentReplying($chat, $me)?->name,
        ]);
    }

    public function poll(Request $request, SupportChat $chat): JsonResponse
    {
        $this->authorize('support.view');
        $me = Auth::guard('admin')->user();
        $data = $this->poller->forAgent($chat, $me, $request->query('cursor'), $request->boolean('typing'));

        return response()->json([
            'messages' => collect($data['messages'])->map(fn ($m) => $this->poller->messagePayload($m, 'admin'))->values(),
            'reads' => $data['reads'],
            'cursor' => $data['cursor'],
            'status' => $data['chat']->status,
            'agent' => $data['chat']->assignedAdmin?->name,
            'other_agent' => $this->poller->otherAgentReplying($data['chat'], $me)?->name,
        ]);
    }

    public function send(Request $request, SupportChat $chat): JsonResponse
    {
        $this->authorize('support.reply');
        $me = Auth::guard('admin')->user();
        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:5000'],
            'note' => ['nullable', 'boolean'],
            'attachment_ids' => ['nullable', 'array', 'max:'.SupportPoller::MAX_PER_MESSAGE],
            'attachment_ids.*' => ['uuid'],
        ]);
        $body = trim((string) ($data['body'] ?? ''));
        abort_if($body === '' && empty($data['attachment_ids']), 422, 'Write a message or attach a file.');

        if (! empty($data['note'])) {
            $m = SupportChatMessage::create(['chat_id' => $chat->id, 'sender_type' => 'admin', 'admin_id' => $me->id, 'kind' => 'note', 'body' => $body, 'delivered_at' => now()]);
            $this->poller->bindAttachments($chat, $m, $data['attachment_ids'] ?? [], 'admin');
        } else {
            abort_if($chat->isClosed(), 422, 'This chat is closed. Reopen it to reply.');
            if (! $chat->assigned_admin_id) {
                $chat->forceFill(['assigned_admin_id' => $me->id])->save();
                $this->poller->addEvent($chat, 'joined', $me->name.' joined the chat', $me);
            }
            $m = $this->poller->post($chat, 'admin', $me, $body, $data['attachment_ids'] ?? []);
            $this->poller->notifyUserIfAway($chat, $m);
        }

        return response()->json(['message' => $this->poller->messagePayload($m->load(['attachments', 'admin']), 'admin')]);
    }

    public function join(Request $request, SupportChat $chat): JsonResponse
    {
        $this->authorize('support.reply');
        $me = Auth::guard('admin')->user();
        $chat->forceFill(['assigned_admin_id' => $me->id])->save();
        $this->poller->addEvent($chat, 'joined', $me->name.' joined the chat', $me);

        return response()->json(['ok' => true]);
    }

    public function leave(Request $request, SupportChat $chat): JsonResponse
    {
        $this->authorize('support.reply');
        $me = Auth::guard('admin')->user();
        abort_unless($chat->assigned_admin_id === $me->id, 403);
        $chat->forceFill(['assigned_admin_id' => null])->save();
        $this->poller->addEvent($chat, 'left', $me->name.' left the chat. Another agent will pick it up.', $me);

        return response()->json(['ok' => true]);
    }

    public function assign(Request $request, SupportChat $chat)
    {
        $this->authorize('support.assign');
        $me = Auth::guard('admin')->user();
        $data = $request->validate(['admin_id' => ['required', 'uuid', 'exists:admins,id'], 'note' => ['nullable', 'string', 'max:1000']]);
        $to = Admin::findOrFail($data['admin_id']);
        $before = $chat->assigned_admin_id;
        $chat->forceFill(['assigned_admin_id' => $to->id])->save();
        $this->poller->addEvent($chat, 'transferred', 'This chat was transferred to '.$to->name.'.', $to);
        if (! empty($data['note'])) {
            SupportChatMessage::create(['chat_id' => $chat->id, 'sender_type' => 'admin', 'admin_id' => $me->id, 'kind' => 'note', 'body' => 'Transfer note: '.$data['note'], 'delivered_at' => now()]);
        }
        AuditLogger::log('support.transferred', $chat, ['assigned_admin_id' => $before], ['assigned_admin_id' => $to->id]);

        return back()->with('status', 'Chat transferred to '.$to->name.'.');
    }

    public function update(Request $request, SupportChat $chat)
    {
        $this->authorize('support.reply');
        $data = $request->validate([
            'priority' => ['required', 'in:'.implode(',', SupportChat::PRIORITIES)],
            'category' => ['required', 'in:'.implode(',', array_keys(SupportChat::CATEGORIES))],
            'tags' => ['nullable', 'string', 'max:200'],
        ]);
        $tags = collect(explode(',', (string) ($data['tags'] ?? '')))->map(fn ($t) => mb_substr(trim($t), 0, 30))->filter()->unique()->take(8)->values()->all();
        $chat->forceFill(['priority' => $data['priority'], 'category' => $data['category'], 'tags' => $tags])->save();

        return back()->with('status', 'Chat details saved.');
    }

    public function close(Request $request, SupportChat $chat)
    {
        $this->authorize('support.close');
        $me = Auth::guard('admin')->user();
        abort_if($chat->isClosed(), 422, 'Already closed.');
        $chat->forceFill(['status' => 'closed', 'closed_at' => now(), 'user_unread' => $chat->user_unread + 1])->save();
        $this->poller->addEvent($chat, 'closed', 'This chat was closed by '.$me->name.'. You can reopen it within '.SupportPoller::reopenDays().' days.', $me);
        AuditLogger::log('support.closed', $chat);

        return back()->with('status', 'Chat closed.');
    }

    /** Merge a duplicate chat into another chat of the same customer: messages move over, this chat closes. */
    public function merge(Request $request, SupportChat $chat)
    {
        $this->authorize('support.close');
        $me = Auth::guard('admin')->user();
        $data = $request->validate(['target_id' => ['required', 'uuid', ]]);
        abort_if($chat->merged_into_id, 422, 'This chat was already merged.');
        $target = SupportChat::findOrFail($data['target_id']);
        abort_if($target->id === $chat->id, 422, 'Pick a different chat.');
        abort_if($target->user_id !== $chat->user_id, 422, 'Chats can only be merged for the same customer.');
        abort_if($target->merged_into_id, 422, 'That chat was itself merged into another.');

        \Illuminate\Support\Facades\DB::transaction(function () use ($chat, $target, $me) {
            \App\Models\SupportChatMessage::where('chat_id', $chat->id)->update(['chat_id' => $target->id]);
            \App\Models\SupportChatAttachment::where('chat_id', $chat->id)->update(['chat_id' => $target->id]);
            $target->forceFill([
                'status' => $target->isClosed() ? 'open' : $target->status,
                'closed_at' => null,
                'user_unread' => $target->user_unread + $chat->user_unread,
                'agent_unread' => $target->agent_unread + $chat->agent_unread,
                'tags' => array_values(array_unique(array_merge((array) $target->tags, (array) $chat->tags))),
            ])->save();
            $chat->forceFill(['status' => 'closed', 'closed_at' => now(), 'merged_into_id' => $target->id, 'user_unread' => 0, 'agent_unread' => 0])->save();
            $this->poller->addEvent($target, 'merged', $me->name.' merged the chat "'.$chat->subject.'" into this one.', $me);
            $this->poller->addEvent($chat, 'merged', 'This chat was merged into "'.$target->subject.'".', $me);
        });
        AuditLogger::log('support.merged', $chat, ['into' => $target->id]);

        return redirect()->route('admin.support.show', $target)->with('status', 'Chats merged.');
    }

    public function reopen(Request $request, SupportChat $chat)
    {
        abort_if($chat->merged_into_id, 422, 'A merged chat cannot be reopened.');
        $this->authorize('support.close');
        $me = Auth::guard('admin')->user();
        $chat->forceFill(['status' => 'open', 'closed_at' => null, 'reopened_at' => now()])->save();
        $this->poller->addEvent($chat, 'reopened', $me->name.' reopened this chat.', $me);

        return back()->with('status', 'Chat reopened.');
    }

    public function presign(Request $request, SupportChat $chat): JsonResponse
    {
        $this->authorize('support.reply');
        $data = $request->validate(['mime' => ['required', 'string', 'max:100'], 'size' => ['required', 'integer', 'min:1']]);
        try {
            return response()->json($this->poller->presign($chat, $data['mime'], (int) $data['size']));
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function complete(Request $request, SupportChat $chat): JsonResponse
    {
        $this->authorize('support.reply');
        $data = $request->validate(['key' => ['required', 'string', 'max:500'], 'name' => ['required', 'string', 'max:190']]);
        try {
            $a = $this->poller->complete($chat, $data['key'], $data['name'], 'admin', (string) Auth::guard('admin')->id());
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['attachment' => $a->toPayload(), 'id' => $a->id]);
    }

    public function cannedStore(Request $request)
    {
        $this->authorize('support.reply');
        $data = $request->validate(['title' => ['required', 'string', 'max:80'], 'body' => ['required', 'string', 'max:3000']]);
        SupportCannedReply::create($data + ['created_by' => Auth::guard('admin')->id()]);

        return back()->with('status', 'Canned reply saved.');
    }

    public function cannedDestroy(SupportCannedReply $reply)
    {
        $this->authorize('support.reply');
        $reply->delete();

        return back()->with('status', 'Canned reply removed.');
    }

    public function settings(Request $request)
    {
        $this->authorize('support.close');
        $data = $request->validate(['reopen_days' => ['required', 'integer', 'min:1', 'max:365']]);
        Setting::set('support.reopen_days', (int) $data['reopen_days']);

        return back()->with('status', 'Support settings saved.');
    }
}
