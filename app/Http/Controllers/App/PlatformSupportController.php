<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\HelpArticle;
use App\Models\Site;
use App\Models\SupportChat;
use App\Models\SupportChatMessage;
use App\Services\SupportPoller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Customer side of platform support: the floating panel and the "My support" pages.
 * Every query is scoped to the signed-in customer, so one customer can never read
 * another customer's chat.
 */
class PlatformSupportController extends Controller
{
    private const MAX_OPEN_CHATS = 10;

    public function __construct(private readonly SupportPoller $poller)
    {
    }

    // ---- Pages -----------------------------------------------------------

    public function index(Request $request)
    {
        $chats = SupportChat::where('user_id', $request->user()->id)
            ->with('assignedAdmin')
            ->orderByDesc('last_message_at')->orderByDesc('created_at')
            ->paginate(20);

        $last = [];
        foreach ($chats as $chat) {
            $last[$chat->id] = SupportChatMessage::where('chat_id', $chat->id)->where('kind', 'message')->latest('created_at')->first();
        }

        return view('app.support.index', [
            'chats' => $chats,
            'last' => $last,
            'unread' => $this->poller->totalUnread($request->user()->id),
        ]);
    }

    public function show(Request $request, SupportChat $chat)
    {
        $this->mine($request, $chat);

        return view('app.support.show', ['chat' => $chat->load('assignedAdmin')]);
    }

    // ---- Panel data ------------------------------------------------------

    /** Live search of published help articles for the first screen of the panel. */
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['articles' => []]);
        }

        $like = '%'.addcslashes(mb_substr($q, 0, 80), '%_\\').'%';

        $articles = HelpArticle::where('is_published', true)
            ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('body', 'like', $like)->orWhere('category', 'like', $like))
            ->orderByRaw('CASE WHEN title LIKE ? THEN 0 ELSE 1 END', [$like])
            ->orderBy('sort_order')
            ->limit(5)
            ->get(['id', 'slug', 'title', 'category', 'body']);

        return response()->json(['articles' => $articles->map(fn (HelpArticle $a) => [
            'title' => $a->title,
            'category' => $a->category,
            'excerpt' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $a->body))), 130),
            'url' => route('help.article', $a->slug),
        ])->all()]);
    }

    /** Used once when a page loads, to show the unread badge on the floating button. */
    public function summary(Request $request): JsonResponse
    {
        $uid = $request->user()->id;

        return response()->json([
            'unread' => $this->poller->totalUnread($uid),
            'open' => SupportChat::where('user_id', $uid)->where('status', '!=', 'closed')->count(),
        ]);
    }

    public function chats(Request $request): JsonResponse
    {
        $chats = SupportChat::where('user_id', $request->user()->id)->whereNull('merged_into_id')->with('assignedAdmin')
            ->orderByDesc('last_message_at')->orderByDesc('created_at')->limit(30)->get();

        return response()->json([
            'chats' => $chats->map(function (SupportChat $c) {
                $line = SupportChatMessage::where('chat_id', $c->id)->where('kind', 'message')->latest('created_at')->first();
                $meta = $this->poller->chatMeta($c);

                return [
                    'id' => $c->id,
                    'subject' => $c->subject,
                    'status' => $c->status,
                    'status_label' => $meta['status_label'],
                    'agent' => $c->assignedAdmin?->name,
                    'unread' => $c->user_unread,
                    'last' => $line ? Str::limit($line->body !== '' ? $line->body : 'Sent a file', 70) : '',
                    'at' => ($c->last_message_at ?? $c->created_at)?->toIso8601String(),
                ];
            })->all(),
            'unread' => $this->poller->totalUnread($request->user()->id),
        ]);
    }

    /** Full thread (no cursor) or new messages only (with ?after=). Marks agent messages as read. */
    public function poll(Request $request, SupportChat $chat): JsonResponse
    {
        $this->mine($request, $chat);

        return response()->json($this->poller->forUser(
            $chat,
            $request->query('after') ? (string) $request->query('after') : null,
            $request->query('read', '1') !== '0',
        ));
    }

    // ---- Writing ---------------------------------------------------------

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'subject' => ['nullable', 'string', 'max:190'],
            'message' => ['required', 'string', 'max:5000'],
            'category' => ['nullable', 'string', 'in:'.implode(',', array_keys(SupportChat::CATEGORIES))],
            'site_id' => ['nullable', 'uuid'],
        ], [
            'subject.required' => 'Add a short subject so we know what this is about.',
            'subject.max' => 'Keep the subject under 190 characters.',
            'message.required' => 'Tell us what you need help with.',
            'message.max' => 'Your message is too long. Keep it under 5,000 characters.',
        ]);

        if (SupportChat::where('user_id', $user->id)->where('status', '!=', 'closed')->count() >= self::MAX_OPEN_CHATS) {
            return response()->json(['message' => 'You already have '.self::MAX_OPEN_CHATS.' open chats. Please add to one of them, or close one you no longer need.'], 422);
        }

        $siteId = null;
        if (! empty($data['site_id'])) {
            $siteId = Site::where('user_id', $user->id)->whereKey($data['site_id'])->value('id');
            if (! $siteId) {
                return response()->json(['message' => 'We could not find that website on your account.'], 422);
            }
        }

        $chat = SupportChat::create([
            'user_id' => $user->id,
            'site_id' => $siteId,
            // No form any more: the subject is just the first line of what they wrote.
            'subject' => trim((string) ($data['subject'] ?? '')) !== ''
                ? trim($data['subject'])
                : Str::limit(trim((string) preg_replace('/\s+/', ' ', $data['message'])), 60, '...'),
            'category' => $data['category'] ?? 'other',
            'priority' => 'normal',
            'status' => 'open',
            'last_message_at' => now(),
            'last_sender_type' => 'user',
            'user_polled_at' => now(),
        ]);

        $message = $this->poller->post($chat, 'user', $user, trim($data['message']));

        return response()->json([
            'chat' => $this->poller->chatMeta($chat->refresh()->load('assignedAdmin')),
            'message' => $this->poller->messagePayload($message->load(['attachments', 'user', 'admin']), 'user'),
        ], 201);
    }

    public function send(Request $request, SupportChat $chat): JsonResponse
    {
        $this->mine($request, $chat);

        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:5000'],
            'attachment_ids' => ['nullable', 'array', 'max:'.SupportPoller::MAX_PER_MESSAGE],
            'attachment_ids.*' => ['uuid'],
        ], [
            'body.max' => 'Your message is too long. Keep it under 5,000 characters.',
            'attachment_ids.max' => 'You can send up to '.SupportPoller::MAX_PER_MESSAGE.' files at a time.',
        ]);

        $body = trim((string) ($data['body'] ?? ''));
        $ids = $data['attachment_ids'] ?? [];
        if ($body === '' && ! $ids) {
            return response()->json(['message' => 'Write a message or add a file before sending.'], 422);
        }
        if ($chat->isClosed()) {
            return response()->json(['message' => 'This chat is closed. Reopen it to write again.'], 422);
        }

        $message = $this->poller->post($chat, 'user', $request->user(), $body, $ids);

        return response()->json([
            'message' => $this->poller->messagePayload($message->load(['attachments', 'user', 'admin']), 'user'),
            'chat' => $this->poller->chatMeta($chat->refresh()->load('assignedAdmin')),
        ]);
    }

    public function presign(Request $request, SupportChat $chat): JsonResponse
    {
        $this->mine($request, $chat);

        $data = $request->validate([
            'mime' => ['required', 'string', 'max:100'],
            'size' => ['required', 'integer', 'min:1'],
            'name' => ['nullable', 'string', 'max:190'],
        ]);

        if ($chat->isClosed()) {
            return response()->json(['message' => 'This chat is closed. Reopen it to send files.'], 422);
        }

        try {
            return response()->json($this->poller->presign($chat, $data['mime'], (int) $data['size']));
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function complete(Request $request, SupportChat $chat): JsonResponse
    {
        $this->mine($request, $chat);

        $data = $request->validate([
            'key' => ['required', 'string', 'max:500'],
            'name' => ['required', 'string', 'max:190'],
            'message_id' => ['nullable', 'uuid'],
        ]);

        $message = null;
        if (! empty($data['message_id'])) {
            $message = SupportChatMessage::where('chat_id', $chat->id)->where('sender_type', 'user')
                ->where('user_id', $request->user()->id)->find($data['message_id']);
            if (! $message) {
                return response()->json(['message' => 'We could not find the message for that file.'], 422);
            }
            if ($message->attachments()->count() >= SupportPoller::MAX_PER_MESSAGE) {
                return response()->json(['message' => 'You can send up to '.SupportPoller::MAX_PER_MESSAGE.' files with one message.'], 422);
            }
        }

        try {
            $attachment = $this->poller->complete($chat, $data['key'], $data['name'], 'user', $request->user()->id, $message);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['attachment' => $attachment->toPayload()]);
    }

    public function rate(Request $request, SupportChat $chat): JsonResponse
    {
        $this->mine($request, $chat);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Choose a rating from 1 to 5 stars.',
            'rating.between' => 'Choose a rating from 1 to 5 stars.',
            'comment.max' => 'Keep your comment under 1,000 characters.',
        ]);

        if (! $chat->isClosed()) {
            return response()->json(['message' => 'You can rate this chat after it is closed.'], 422);
        }
        if ($chat->rating !== null) {
            return response()->json(['message' => 'You already rated this chat. Thank you.'], 422);
        }

        $chat->forceFill(['rating' => (int) $data['rating'], 'rating_comment' => trim((string) ($data['comment'] ?? '')) ?: null])->save();

        return response()->json(['chat' => $this->poller->chatMeta($chat->refresh()->load('assignedAdmin'))]);
    }

    public function reopen(Request $request, SupportChat $chat): JsonResponse
    {
        $this->mine($request, $chat);

        if (! $chat->isClosed()) {
            return response()->json(['message' => 'This chat is already open.'], 422);
        }

        $days = SupportPoller::reopenDays();
        if (! $chat->closed_at || $chat->closed_at->lte(now()->subDays($days))) {
            return response()->json(['message' => 'This chat was closed more than '.$days.' days ago. Please start a new chat and mention this one.'], 422);
        }

        $chat->forceFill(['status' => 'open', 'closed_at' => null, 'reopened_at' => now(), 'last_sender_type' => 'user'])->save();
        $chat->increment('agent_unread');
        $this->poller->addEvent($chat, 'reopened', $request->user()->name.' reopened this chat.');

        return response()->json(['chat' => $this->poller->chatMeta($chat->refresh()->load('assignedAdmin'))]);
    }

    // ---- Helpers ---------------------------------------------------------

    /** Chats belong to one customer. Anything else is "not found", never "forbidden". */
    private function mine(Request $request, SupportChat $chat): void
    {
        abort_unless($chat->user_id === $request->user()->id, 404, 'We could not find that chat.');
    }

    /** Sites the customer can link a chat to, for the new-chat form. */
    public static function sitesFor(Request $request): array
    {
        return Site::where('user_id', $request->user()->id)->orderBy('name')->get(['id', 'name'])
            ->map(fn (Site $s) => ['id' => $s->id, 'name' => $s->name])->all();
    }
}
