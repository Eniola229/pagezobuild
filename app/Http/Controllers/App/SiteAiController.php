<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\SiteAiMessage;
use App\Models\SitePage;
use App\Services\Ai\CreditLedger;
use App\Services\Sites\BlockEditorAi;
use App\Services\Sites\SiteBuilderAi;
use App\Services\Ai\AiManager;
use App\Services\Sites\SiteAiTasks;
use App\Services\Sites\SitePublisher;
use Illuminate\Http\Request;

/**
 * The AI endpoints for sites:
 *  - generate(): one-prompt whole-site build (role site_builder)
 *  - chat():     the live editor chat (role block_editor); the browser applies
 *                the returned ops to the GrapesJS canvas immediately.
 */
class SiteAiController extends Controller
{
    public function generate(Request $request, Site $site, SiteBuilderAi $builder, SitePublisher $publisher)
    {
        abort_unless($site->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'prompt' => ['required', 'string', 'max:2000'],
            'answers' => ['nullable', 'array'],
            'answers.*' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $plan = $builder->generate($request->user(), $site, $data['prompt'], $site->site_type, $data['answers'] ?? []);
        } catch (\App\Services\Ai\CreditsUnavailable $e) {
            return response()->json(['message' => $e->getMessage()], 402);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'The AI could not build the site just now. Please try again in a moment.'], 502);
        }

        // Replace all pages with the generated ones and adopt the suggested tokens.
        \Illuminate\Support\Facades\DB::transaction(function () use ($site, $plan) {
            $site->pages()->delete();
            foreach ($plan['pages'] as $i => $p) {
                $site->pages()->create([
                    'slug' => $p['slug'], 'title' => $p['title'], 'blocks' => $p['blocks'],
                    'is_home' => $p['slug'] === 'home', 'sort_order' => $i, 'status' => 'draft',
                ]);
            }
            if ($plan['theme'] !== []) {
                $site->forceFill(['theme' => $plan['theme']])->save();
            }
            $site->forceFill(['name' => $site->name ?: $plan['name']])->save();
        });

        $publisher->refresh($site);

        return response()->json([
            'ok' => true,
            'pages' => $site->pages()->orderBy('sort_order')->get()->map(fn ($p) => ['id' => $p->id, 'slug' => $p->slug, 'title' => $p->title])->all(),
            'home_page_id' => $site->pages()->where('is_home', true)->first()?->id,
            'note' => 'Generated '.count($plan['pages']).' pages. Check the sample text and pictures, then edit anything you like.',
        ]);
    }

    /** One chat turn in the editor. Returns ops the browser applies live. */
    public function chat(Request $request, Site $site, SitePage $page, BlockEditorAi $ai)
    {
        abort_unless($site->user_id === $request->user()->id, 404);
        abort_unless($page->site_id === $site->id, 404);

        $data = $request->validate([
            'instruction' => ['required', 'string', 'max:1000'],
            'html' => ['nullable', 'string', 'max:400000'],
            'css' => ['nullable', 'string', 'max:60000'],
            'selected' => ['nullable', 'string', 'max:6000'],
            'history' => ['nullable', 'array', 'max:8'],
            'history.*' => ['string', 'max:500'],
        ]);

        if (trim((string) ($data['html'] ?? '')) === '') {
            return response()->json(['message' => 'This page is empty, so there is nothing for the AI to change yet. Add a section first, then ask again.'], 422);
        }

        try {
            $result = $ai->edit($request->user(), $site->id, [
                'instruction' => $data['instruction'],
                'html' => $data['html'],
                'css' => $data['css'] ?? '',
                'selected' => $data['selected'] ?? '',
                'locked' => $page->lockedIds(),
                'site_context' => 'Business: '.($site->name).'. Site type: '.$site->site_type.'. Page: '.$page->title
                    .'. Previous turns: '.implode(' | ', array_slice($data['history'] ?? [], -3)),
            ]);
        } catch (\App\Services\Ai\CreditsUnavailable $e) {
            return response()->json(['message' => $e->getMessage()], 402);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'The AI could not make that change just now. Please try again in a moment.'], 502);
        }

        $this->logEditorTurn($request, $site, $page, $data['instruction'], (string) $result['note'], count($result['ops']));

        return response()->json(['ok' => true, 'ops' => $result['ops'], 'note' => $result['note']]);
    }

    /** The editor and the website page share one conversation: record what was asked and answered here. */
    private function logEditorTurn(Request $request, Site $site, SitePage $page, string $instruction, string $note, int $ops): void
    {
        try {
            SiteAiMessage::create(['site_id' => $site->id, 'user_id' => $request->user()->id, 'page_id' => $page->id, 'role' => 'user',
                'kind' => 'edit', 'source' => 'editor', 'status' => 'done', 'body' => $instruction]);
            SiteAiMessage::create(['site_id' => $site->id, 'user_id' => $request->user()->id, 'page_id' => $page->id, 'role' => 'ai',
                'kind' => 'edit', 'source' => 'editor', 'status' => 'done',
                'body' => trim($note) !== '' ? $note : ($ops > 0 ? 'Made '.$ops.' '.($ops === 1 ? 'change' : 'changes').' on the '.$page->title.' page.' : 'I could not find a way to do that.'),
                'meta' => ['pages' => [['id' => $page->id, 'title' => $page->title]], 'in_editor' => true]]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    // ---- the shared chat on the website details page ----------------------------------------

    /** Everything said so far (both places), plus whether the AI is working right now. */
    public function messages(Request $request, Site $site)
    {
        abort_unless($site->user_id === $request->user()->id, 404);

        // A task that never finished (worker stopped, server restarted) must not block the chat forever.
        SiteAiMessage::where('site_id', $site->id)->where('role', 'ai')->whereIn('status', ['queued', 'working'])
            ->where('updated_at', '<', now()->subMinutes(15))
            ->update(['status' => 'failed', 'body' => 'This took too long and was stopped. Nothing was changed. Please try again.']);

        $rows = SiteAiMessage::where('site_id', $site->id)->latest()->limit(80)->get()->reverse()->values();

        return response()->json([
            'messages' => $rows->map->toPayload()->all(),
            'busy' => $rows->contains(fn ($m) => $m->role === 'ai' && $m->isOpen()),
            'queue' => (string) config('queue.default'),
        ]);
    }

    /** Send a message: builds the whole site when it is still empty (or when asked), edits the pages otherwise. */
    public function send(Request $request, Site $site)
    {
        abort_unless($site->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'mode' => ['nullable', 'in:auto,build'],
            'page_id' => ['nullable', 'string', 'max:40'],
        ]);

        if (SiteAiTasks::busy($site)) {
            return response()->json(['message' => 'The AI is still working on your last message. It will be ready in a moment.'], 409);
        }

        $user = $request->user();
        $build = ($data['mode'] ?? 'auto') === 'build' || SiteAiTasks::isBlank($site);

        if ($build && ! SiteAiTasks::canBuild($user)) {
            return response()->json(['message' => 'AI site building is not on your plan. Upgrade, or build in the editor yourself.'], 403);
        }
        if (! $build && ! SiteAiTasks::canEdit($user)) {
            return response()->json(['message' => 'AI editing is not on your plan. Upgrade, or edit in the editor yourself.'], 403);
        }

        try {
            AiManager::resolve($build ? 'site_builder' : 'block_editor');
        } catch (\Throwable) {
            return response()->json(['message' => 'The AI is not set up yet. Please try again later.'], 503);
        }

        $pageId = ($data['page_id'] ?? '') !== '' && $site->pages()->where('id', $data['page_id'])->exists() ? $data['page_id'] : null;
        [$u, $ai] = SiteAiTasks::start($user, $site, trim($data['message']), $build ? 'build' : 'edit', $pageId);

        return response()->json(['ok' => true, 'messages' => [$u->toPayload(), $ai->toPayload()], 'busy' => true, 'queue' => (string) config('queue.default')]);
    }

    /** Put the pages back the way they were before one AI change. */
    public function undo(Request $request, Site $site, SiteAiMessage $message, SitePublisher $publisher)
    {
        abort_unless($site->user_id === $request->user()->id && $message->site_id === $site->id, 404);

        if ($message->role !== 'ai' || $message->snapshot === null || $message->undone_at !== null) {
            return response()->json(['message' => 'There is nothing to undo for that message.'], 422);
        }
        if (SiteAiTasks::busy($site)) {
            return response()->json(['message' => 'Wait for the AI to finish first.'], 409);
        }

        if (! SiteAiTasks::restore($site, $message->snapshot)) {
            return response()->json(['message' => 'That change could not be undone.'], 422);
        }

        $message->forceFill(['undone_at' => now()])->save();
        $publisher->refresh($site);
        SiteAiMessage::create(['site_id' => $site->id, 'user_id' => $request->user()->id, 'role' => 'ai', 'kind' => 'edit', 'source' => 'site',
            'status' => 'done', 'body' => 'Done. I put your pages back the way they were before that change.']);

        return $this->messages($request, $site);
    }

    /** How many credits this customer has left (editor meter). */
    public function credits(Request $request)
    {
        return response()->json(['credits' => CreditLedger::summary($request->user())]);
    }
}
