<?php

namespace App\Services;

use App\Mail\BillingNotice;
use App\Models\Admin;
use App\Models\SupportChat;
use App\Models\SupportChatAttachment;
use App\Models\SupportChatMessage;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Everything the platform support chat needs to move messages between a customer
 * and the agents. Today it is driven by short polling (the browser asks every few
 * seconds while the chat is open). The controllers only call forUser(), forAgent(),
 * post() and addEvent(), so a realtime driver (websockets, SSE) can replace the
 * polling methods without touching the screens.
 */
class SupportPoller
{
    /** Allowed uploads: mime type => file extension. */
    public const MIMES = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif',
        'application/pdf' => 'pdf', 'application/zip' => 'zip', 'application/x-zip-compressed' => 'zip',
        'text/plain' => 'txt', 'video/mp4' => 'mp4', 'video/webm' => 'webm',
    ];

    public const MAX_BYTES = 26214400; // 25 MB

    public const MAX_PER_MESSAGE = 5;

    private const THREAD_LIMIT = 200;

    public function __construct(private readonly R2Storage $r2)
    {
    }

    public function uploadsEnabled(): bool
    {
        return $this->r2->configured();
    }

    // ------------------------------------------------------------------
    // Polling
    // ------------------------------------------------------------------

    /**
     * What the customer's browser needs: new messages after the cursor, read receipts,
     * chat status and the unread total. Customers never see internal notes.
     *
     * @return array<string, mixed>
     */
    public function forUser(SupportChat $chat, ?string $cursor = null, bool $markRead = true): array
    {
        SupportChat::whereKey($chat->id)->update(['user_polled_at' => now()]);

        if ($markRead) {
            SupportChatMessage::where('chat_id', $chat->id)->where('sender_type', '!=', 'user')
                ->where('kind', '!=', 'note')->whereNull('read_at')->update(['read_at' => now()]);
            SupportChat::whereKey($chat->id)->update(['user_unread' => 0]);
        }

        $chat->refresh()->load('assignedAdmin');
        $messages = $this->messagesAfter($chat, $cursor, false);

        return [
            'chat' => $this->chatMeta($chat),
            'messages' => $messages->map(fn (SupportChatMessage $m) => $this->messagePayload($m, 'user'))->values()->all(),
            'reads' => $this->readIds($chat, 'user'),
            'cursor' => $this->cursorFor($messages, $cursor),
            'total_unread' => $this->totalUnread($chat->user_id),
        ];
    }

    /**
     * What an agent's screen needs. Marks the customer's messages as read, and, when the
     * agent is typing, records presence so other agents see "X is replying".
     *
     * @return array{messages: Collection, reads: array, cursor: ?string, chat: SupportChat}
     */
    public function forAgent(SupportChat $chat, Admin $admin, ?string $cursor = null, bool $typing = false): array
    {
        SupportChatMessage::where('chat_id', $chat->id)->where('sender_type', 'user')->whereNull('read_at')->update(['read_at' => now()]);
        $updates = ['agent_unread' => 0];
        if ($typing) {
            $updates += ['agent_present_id' => $admin->id, 'agent_present_at' => now()];
        }
        SupportChat::whereKey($chat->id)->update($updates);

        $chat->refresh()->load(['assignedAdmin', 'presentAdmin']);
        $messages = $this->messagesAfter($chat, $cursor, true);

        return [
            'messages' => $messages,
            'reads' => $this->readIds($chat, 'admin'),
            'cursor' => $this->cursorFor($messages, $cursor),
            'chat' => $chat,
        ];
    }

    /** The agent currently typing in this chat, if it is someone other than $me. */
    public function otherAgentReplying(SupportChat $chat, Admin $me): ?Admin
    {
        if ($chat->agent_present_id && $chat->agent_present_id !== $me->id
            && $chat->agent_present_at && $chat->agent_present_at->gt(now()->subSeconds(15))) {
            return $chat->presentAdmin;
        }

        return null;
    }

    public function totalUnread(string $userId): int
    {
        return (int) SupportChat::where('user_id', $userId)->sum('user_unread');
    }

    // ------------------------------------------------------------------
    // Writing
    // ------------------------------------------------------------------

    /** Add a real message from the customer or an agent and update counters and status. */
    public function post(SupportChat $chat, string $by, User|Admin $actor, string $body, array $attachmentIds = []): SupportChatMessage
    {
        $message = SupportChatMessage::create([
            'chat_id' => $chat->id,
            'sender_type' => $by,
            'user_id' => $by === 'user' ? $actor->id : null,
            'admin_id' => $by === 'admin' ? $actor->id : null,
            'kind' => 'message',
            'body' => $body,
            'delivered_at' => now(),
        ]);

        $this->bindAttachments($chat, $message, $attachmentIds, $by);

        if ($by === 'user') {
            $chat->increment('agent_unread', 1, ['status' => 'open', 'last_message_at' => now(), 'last_sender_type' => 'user']);
        } else {
            $chat->increment('user_unread', 1, ['status' => 'waiting_user', 'agent_unread' => 0, 'last_message_at' => now(), 'last_sender_type' => 'admin']);
        }

        return $message;
    }

    /** A line in the thread such as "Tunde joined the chat". Both sides see it. */
    public function addEvent(SupportChat $chat, string $event, string $body, ?Admin $admin = null): SupportChatMessage
    {
        $message = SupportChatMessage::create([
            'chat_id' => $chat->id, 'sender_type' => 'system', 'admin_id' => $admin?->id,
            'kind' => 'event', 'event' => $event, 'body' => $body, 'delivered_at' => now(),
        ]);
        SupportChat::whereKey($chat->id)->update(['last_message_at' => now()]);

        return $message;
    }

    /** Attach already-uploaded files to a message. Only files from this chat and this side can be bound. */
    public function bindAttachments(SupportChat $chat, SupportChatMessage $message, array $ids, string $by): void
    {
        if (! $ids) {
            return;
        }

        SupportChatAttachment::whereIn('id', array_slice($ids, 0, self::MAX_PER_MESSAGE))
            ->where('chat_id', $chat->id)->where('uploaded_by_type', $by)->whereNull('message_id')
            ->update(['message_id' => $message->id]);
    }

    // ------------------------------------------------------------------
    // Direct-to-R2 uploads
    // ------------------------------------------------------------------

    /**
     * @return array{key: string, url: string, contentType: string}
     *
     * @throws \DomainException with a plain-language message
     */
    public function presign(SupportChat $chat, string $mime, int $size): array
    {
        if (! $this->r2->configured()) {
            throw new \DomainException('File uploads are not available right now. You can still describe the problem in words.');
        }
        if (! isset(self::MIMES[$mime])) {
            throw new \DomainException('That file type is not allowed. You can send images, PDF, ZIP, text files, and MP4 or WebM video.');
        }
        if ($size < 1 || $size > self::MAX_BYTES) {
            throw new \DomainException('That file is too big. The limit is 25 MB per file.');
        }

        $key = 'support/'.$chat->id.'/'.Str::uuid().'.'.self::MIMES[$mime];

        return ['key' => $key, 'url' => $this->r2->presignPut($key, $mime), 'contentType' => $mime];
    }

    /** Check the file really arrived in R2, then record it. Unbound until it is sent with a message. */
    public function complete(SupportChat $chat, string $key, string $name, string $byType, string $byId, ?SupportChatMessage $message = null): SupportChatAttachment
    {
        if (! str_starts_with($key, 'support/'.$chat->id.'/')) {
            throw new \DomainException('That file does not belong to this chat.');
        }

        if ($existing = SupportChatAttachment::where('r2_key', $key)->where('chat_id', $chat->id)->first()) {
            return $existing;
        }

        $head = $this->r2->head($key);
        if (! $head) {
            throw new \DomainException('The upload did not arrive. Please try again.');
        }

        $type = strtolower(trim(explode(';', $head['type'])[0]));
        if (! isset(self::MIMES[$type]) || $head['size'] > self::MAX_BYTES) {
            $this->r2->delete($key);

            throw new \DomainException('That file type or size is not allowed, so it was removed.');
        }

        return SupportChatAttachment::create([
            'chat_id' => $chat->id,
            'message_id' => $message?->id,
            'uploaded_by_type' => $byType,
            'uploaded_by_id' => $byId,
            'r2_key' => $key,
            'mime' => $type,
            'original_name' => mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?: 'file', 0, 190),
            'size' => $head['size'],
        ]);
    }

    // ------------------------------------------------------------------
    // Away email
    // ------------------------------------------------------------------

    /** Email the customer about an agent reply when they have not polled for two minutes (at most one email per 10 minutes). */
    public function notifyUserIfAway(SupportChat $chat, SupportChatMessage $message): bool
    {
        $chat->refresh();
        if (! $chat->userIsAway()) {
            return false;
        }
        if ($chat->last_emailed_at && $chat->last_emailed_at->gt(now()->subMinutes(10))) {
            return false;
        }

        $user = $chat->user;
        if (! $user || ! $user->email) {
            return false;
        }

        try {
            Mail::to($user->email)->queue(new BillingNotice(
                'New reply from support: '.Str::limit($chat->subject, 80),
                'You have a new reply from support',
                [
                    ($message->admin?->name ?? 'A support agent').' replied to your chat "'.$chat->subject.'".',
                    Str::limit(trim($message->body) !== '' ? $message->body : 'They sent you a file.', 300),
                ],
                'Open the chat',
                route('app.support.show', $chat),
            ));
            SupportChat::whereKey($chat->id)->update(['last_emailed_at' => now()]);

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    // ------------------------------------------------------------------
    // Payloads
    // ------------------------------------------------------------------

    /** @return array<string, mixed> */
    public function chatMeta(SupportChat $chat): array
    {
        $days = self::reopenDays();
        $canReopen = $chat->isClosed() && $chat->closed_at && $chat->closed_at->gt(now()->subDays($days));

        return [
            'id' => $chat->id,
            'subject' => $chat->subject,
            'status' => $chat->status,
            'status_label' => match ($chat->status) {
                'closed' => 'Closed', 'waiting_user' => 'Waiting for you', default => 'Open',
            },
            'agent' => $chat->assignedAdmin?->name,
            'user_unread' => $chat->user_unread,
            'closed' => $chat->isClosed(),
            'can_reopen' => $canReopen,
            'reopen_days' => $days,
            'rating' => $chat->rating,
            'needs_rating' => $chat->isClosed() && $chat->rating === null,
            'url' => route('app.support.show', $chat),
        ];
    }

    /** @return array<string, mixed> */
    public function messagePayload(SupportChatMessage $m, string $viewer): array
    {
        $mine = $m->sender_type === $viewer;
        $name = $m->senderName();

        return [
            'id' => $m->id,
            'type' => $m->isEvent() ? 'event' : ($m->kind === 'note' ? 'note' : 'message'),
            'event' => $m->event,
            'sender' => $m->sender_type,
            'mine' => $mine,
            'name' => $mine && $viewer === 'user' ? 'You' : $name,
            'initial' => mb_strtoupper(mb_substr($name, 0, 1)),
            'role' => match ($m->sender_type) {
                'user' => $viewer === 'user' ? 'You' : 'Customer',
                'admin' => 'Support agent',
                default => 'System',
            },
            'body' => $m->body,
            'at' => $m->created_at?->toIso8601String(),
            'status' => $mine ? ($m->read_at ? 'read' : ($m->delivered_at ? 'delivered' : 'sent')) : null,
            'attachments' => $m->attachments->map(fn (SupportChatAttachment $a) => $a->toPayload())->all(),
        ];
    }

    public static function reopenDays(): int
    {
        return max(1, min(365, (int) \App\Models\Setting::get('support.reopen_days', 7)));
    }

    // ------------------------------------------------------------------

    private function messagesAfter(SupportChat $chat, ?string $cursor, bool $includeNotes): Collection
    {
        $query = SupportChatMessage::with(['attachments', 'user', 'admin'])->where('chat_id', $chat->id)
            ->when(! $includeNotes, fn ($q) => $q->where('kind', '!=', 'note'));

        $after = null;
        if ($cursor) {
            try {
                $after = Carbon::parse($cursor);
            } catch (\Throwable $e) {
                $after = null;
            }
        }

        if ($after) {
            // ">=" because timestamps have one-second precision; the browser skips ids it already has.
            return $query->where('created_at', '>=', $after)->orderBy('created_at')->orderBy('id')->limit(100)->get();
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')->limit(self::THREAD_LIMIT)->get()->reverse()->values();
    }

    private function cursorFor(Collection $messages, ?string $previous): ?string
    {
        $last = $messages->last();

        return $last?->created_at?->format('Y-m-d H:i:s') ?? $previous;
    }

    /** Ids of recent messages sent by this viewer that the other side has read. */
    private function readIds(SupportChat $chat, string $viewer): array
    {
        return SupportChatMessage::where('chat_id', $chat->id)->where('sender_type', $viewer)
            ->whereNotNull('read_at')->orderByDesc('created_at')->limit(60)->pluck('id')->all();
    }
}
