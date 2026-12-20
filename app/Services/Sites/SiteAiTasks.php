<?php

namespace App\Services\Sites;

use App\Jobs\RunSiteAiTask;
use App\Models\Site;
use App\Models\SiteAiMessage;
use App\Models\SitePage;
use App\Models\User;
use App\Support\Feature;

/**
 * Starts and describes the AI work for a website: the first build and every later change.
 * Used by the create-site form and by the chat on the website details page.
 */
class SiteAiTasks
{
    /** Is there anything on this site worth keeping, or is it still an empty shell? */
    public static function isBlank(Site $site): bool
    {
        $pages = $site->pages()->get();
        if ($pages->isEmpty()) {
            return true;
        }

        foreach ($pages as $p) {
            if (trim((string) $p->content_html) !== '' || count($p->sections()) > 1) {
                return false;
            }
        }

        return true;
    }

    public static function busy(Site $site): ?SiteAiMessage
    {
        return SiteAiMessage::where('site_id', $site->id)->where('role', 'ai')->whereIn('status', ['queued', 'working'])
            ->where('updated_at', '>', now()->subMinutes(15))->latest()->first();
    }

    public static function canBuild(User $user): bool
    {
        return (bool) (Feature::state('ai_site_generation', $user)['enabled'] ?? false);
    }

    public static function canEdit(User $user): bool
    {
        return (bool) (Feature::state('ai_editor', $user)['enabled'] ?? false);
    }

    /**
     * Saves the person's message, adds a "working" reply and puts the job on the queue.
     *
     * @return array{0: SiteAiMessage, 1: SiteAiMessage}
     */
    public static function start(User $user, Site $site, string $text, string $mode, ?string $pageId = null): array
    {
        $userMsg = SiteAiMessage::create([
            'site_id' => $site->id, 'user_id' => $user->id, 'page_id' => $pageId, 'role' => 'user',
            'kind' => $mode, 'source' => 'site', 'status' => 'done', 'body' => $text,
        ]);

        $ai = SiteAiMessage::create([
            'site_id' => $site->id, 'user_id' => $user->id, 'page_id' => $pageId, 'role' => 'ai',
            'kind' => $mode, 'source' => 'site', 'status' => 'queued',
            'body' => $mode === 'build' ? 'Starting on your site...' : 'On it...',
            'meta' => ['user_message_id' => $userMsg->id, 'phase' => 'Waiting to start'],
        ]);

        // Without a queue worker (QUEUE_CONNECTION=sync) run it right after the response instead of blocking the page.
        config('queue.default') === 'sync'
            ? RunSiteAiTask::dispatchAfterResponse($ai->id)
            : RunSiteAiTask::dispatch($ai->id);

        return [$userMsg, $ai];
    }

    /** Which pages does this message talk about? Home when it names none. */
    public static function pickPages(Site $site, string $text, ?string $preferred = null): \Illuminate\Support\Collection
    {
        $pages = $site->pages()->orderBy('sort_order')->get();
        $lower = mb_strtolower($text);

        if (preg_match('/\b(every page|all (the )?pages|whole site|entire site|whole website|everywhere|each page|all over)\b/', $lower)) {
            return $pages->take(6)->values();
        }

        $named = $pages->filter(function (SitePage $p) use ($lower) {
            if ($p->is_home) {
                return false;
            }
            $title = mb_strtolower(trim((string) $p->title));
            $slug = str_replace('-', ' ', mb_strtolower($p->slug));

            return ($title !== '' && preg_match('/\b'.preg_quote($title, '/').'\b/u', $lower))
                || ($slug !== '' && preg_match('/\b'.preg_quote($slug, '/').'\b/u', $lower));
        });
        if ($named->isNotEmpty() && ! preg_match('/\b(home ?page|landing page|main page)\b/', $lower)) {
            return $named->take(6)->values();
        }

        if ($preferred && ($p = $pages->firstWhere('id', $preferred))) {
            return collect([$p]);
        }

        $home = $pages->firstWhere('is_home', true) ?? $pages->first();

        return $home ? collect([$home]) : collect();
    }

    /** Next-step ideas that suit the kind of site. Plain suggestions, no extra AI call. */
    public static function suggestions(Site $site): array
    {
        $base = ['Add an FAQ section with 5 common questions', 'Make the main colour a deep green', 'Rewrite the home page intro so it sounds friendlier'];

        return match ($site->site_type) {
            'store' => ['Add a section explaining delivery and returns', 'Add a WhatsApp order button to the hero', $base[1]],
            'services' => ['Add a section that lists my services and prices', 'Add a booking button to the hero', $base[0]],
            'courses' => ['Add a section that explains what students will learn', 'Add a short FAQ about access and certificates', $base[1]],
            'giving' => ['Add a section that tells our story', 'Add a clear Give now button to the hero', $base[2]],
            default => ['Add a section about who we are and what we do', 'Add my contact details and a WhatsApp button', $base[0]],
        };
    }

    /** Every page as it is now, for Undo. */
    public static function snapshot(Site $site): string
    {
        return json_encode([
            'theme' => $site->theme,
            'pages' => $site->pages()->get()->map(fn (SitePage $p) => collect($p->getAttributes())->except(['site_id', 'created_at', 'updated_at'])->all())->all(),
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) ?: '{}';
    }

    /** Put the site back the way the snapshot has it. */
    public static function restore(Site $site, string $snapshot): bool
    {
        $data = json_decode($snapshot, true);
        if (! is_array($data) || ! isset($data['pages'])) {
            return false;
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($site, $data) {
            $keep = [];
            foreach ($data['pages'] as $row) {
                $id = $row['id'] ?? null;
                unset($row['id']);
                foreach (['blocks', 'locked_blocks'] as $json) {
                    if (isset($row[$json]) && is_string($row[$json])) {
                        $row[$json] = json_decode($row[$json], true);
                    }
                }
                $page = $id ? SitePage::where('site_id', $site->id)->find($id) : null;
                if ($page) {
                    $page->forceFill($row)->save();
                } else {
                    $page = new SitePage();
                    $page->forceFill($row + ['site_id' => $site->id]);
                    $id ? $page->id = $id : null;
                    $page->save();
                }
                $keep[] = $page->id;
            }
            $site->pages()->whereNotIn('id', $keep)->delete();
            if (array_key_exists('theme', $data) && $data['theme'] !== null) {
                $site->forceFill(['theme' => $data['theme']])->save();
            }
        });

        return true;
    }
}
