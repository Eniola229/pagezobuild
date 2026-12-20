<?php

namespace App\Jobs;

use App\Models\Site;
use App\Models\SiteAiMessage;
use App\Models\SitePage;
use App\Models\User;
use App\Services\Ai\CreditsUnavailable;
use App\Services\Sites\BlockEditorAi;
use App\Services\Sites\HtmlClean;
use App\Services\Sites\HtmlOps;
use App\Services\Sites\SiteAiTasks;
use App\Services\Sites\SiteBuilderAi;
use App\Services\Sites\SitePublisher;
use App\Services\Sites\SiteRenderer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * The AI work behind the chat on the website details page: builds a whole site or edits saved pages.
 * Progress is written to the chat message so the person watches it happen, on the details page or in the editor.
 */
class RunSiteAiTask implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public string $messageId)
    {
    }

    public function handle(SiteBuilderAi $builder, BlockEditorAi $editor, SitePublisher $publisher): void
    {
        @set_time_limit(0);

        $ai = SiteAiMessage::find($this->messageId);
        if (! $ai || $ai->status !== 'queued') {
            return;
        }

        $site = Site::find($ai->site_id);
        $user = User::find($ai->user_id);
        $ask = SiteAiMessage::find((string) ($ai->meta['user_message_id'] ?? ''));
        if (! $site || ! $user || ! $ask) {
            $this->finish($ai, 'failed', 'That site or message is gone, so there was nothing to do.');

            return;
        }

        $this->phase($ai, 'working', $ai->kind === 'build' ? 'Planning your pages' : 'Reading your page');

        try {
            $ai->kind === 'build'
                ? $this->build($ai, $ask, $site, $user, $builder, $publisher)
                : $this->edit($ai, $ask, $site, $user, $editor, $publisher);
        } catch (CreditsUnavailable $e) {
            $this->finish($ai, 'failed', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            $this->finish($ai, 'failed', $ai->kind === 'build'
                ? 'The AI could not build the site just now, and nothing was changed. Please send it again in a moment.'
                : 'The AI could not make that change just now, and nothing was changed. Please send it again in a moment.');
        }
    }

    public function failed(?\Throwable $e): void
    {
        $ai = SiteAiMessage::find($this->messageId);
        if ($ai && $ai->isOpen()) {
            $this->finish($ai, 'failed', 'This took too long and was stopped. Nothing was changed. Please try again.');
        }
    }

    private function build(SiteAiMessage $ai, SiteAiMessage $ask, Site $site, User $user, SiteBuilderAi $builder, SitePublisher $publisher): void
    {
        $before = SiteAiTasks::snapshot($site);

        $prompt = 'Business name: '.$site->name."\n".$ask->body;
        $this->phase($ai, 'working', 'Writing the pages and choosing colours');
        $plan = $builder->generate($user, $site, $prompt, $site->site_type, []);

        $this->phase($ai, 'working', 'Saving the pages');
        DB::transaction(function () use ($site, $plan) {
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
        });
        $publisher->refresh($site);

        $pages = $site->pages()->orderBy('sort_order')->get();
        $titles = $pages->pluck('title')->implode(', ');
        $ai->forceFill(['snapshot' => $before])->save();

        $this->finish($ai, 'done', 'Your site is built. I made '.$pages->count().' '.($pages->count() === 1 ? 'page' : 'pages').': '.$titles.'. '
            .'Open the editor to check the wording, swap in your own pictures and prices, or tell me what to change right here.', [
            'pages' => $pages->map(fn (SitePage $p) => ['id' => $p->id, 'title' => $p->title])->all(),
            'suggestions' => SiteAiTasks::suggestions($site),
        ]);
    }

    private function edit(SiteAiMessage $ai, SiteAiMessage $ask, Site $site, User $user, BlockEditorAi $editor, SitePublisher $publisher): void
    {
        $targets = SiteAiTasks::pickPages($site, $ask->body, $ask->page_id);
        if ($targets->isEmpty()) {
            $this->finish($ai, 'failed', 'This site has no pages yet. Ask me to build the site first.');

            return;
        }

        $history = SiteAiMessage::where('site_id', $site->id)->where('role', 'user')->where('created_at', '<', $ask->created_at)
            ->latest()->limit(3)->pluck('body')->reverse()->map(fn ($b) => mb_substr($b, 0, 200))->implode(' | ');

        $before = SiteAiTasks::snapshot($site);
        $notes = [];
        $touched = [];
        $total = 0;

        foreach ($targets as $page) {
            /** @var SitePage $page */
            $this->phase($ai, 'working', 'Editing the '.$page->title.' page');

            $html = SiteRenderer::bodyHtml($page);
            if (trim($html) === '') {
                $notes[] = 'The '.$page->title.' page is empty, so I skipped it.';

                continue;
            }

            $result = $editor->edit($user, $site->id, [
                'instruction' => $ask->body,
                'html' => mb_substr($html, 0, 400000),
                'css' => (string) ($page->content_css ?? ''),
                'selected' => '',
                'locked' => $page->lockedIds(),
                'site_context' => 'Business: '.$site->name.'. Site type: '.$site->site_type.'. Page: '.$page->title.'. Previous turns: '.$history,
            ]);

            $applied = HtmlOps::apply($html, (string) ($page->content_css ?? ''), $result['ops'], $page->lockedIds());
            $clean = HtmlClean::clean($applied['html']);

            if ($applied['applied'] < 1 || $clean === '') {
                $notes[] = trim((string) $result['note']) !== '' ? trim($result['note']) : 'I could not find where to make that change on the '.$page->title.' page.';

                continue;
            }

            $page->content_html = $clean;
            $css = trim($applied['css']);
            if ($css !== trim((string) $page->content_css) && SiteRenderer::cssIsSafe($css)) {
                $page->content_css = mb_substr($css, 0, 60000);
            }
            $page->save();

            $total += $applied['applied'];
            $touched[] = ['id' => $page->id, 'title' => $page->title];
            $notes[] = trim((string) $result['note']) !== '' ? trim($result['note']) : 'Done on the '.$page->title.' page.';
        }

        if ($touched === []) {
            $this->finish($ai, 'done', implode(' ', array_unique($notes)).' Nothing was changed. Tell me which section it is in, or describe it a different way.', ['suggestions' => []]);

            return;
        }

        $publisher->refresh($site);
        $ai->forceFill(['snapshot' => $before])->save();

        $where = implode(', ', array_map(fn ($t) => $t['title'], $touched));
        $this->finish($ai, 'done', implode(' ', array_unique($notes)).' ('.$total.' '.($total === 1 ? 'change' : 'changes').' on '.$where.'.)', [
            'pages' => $touched, 'suggestions' => [],
        ]);
    }

    private function phase(SiteAiMessage $ai, string $status, string $phase): void
    {
        $meta = (array) ($ai->meta ?? []);
        $meta['phase'] = $phase;
        $ai->forceFill(['status' => $status, 'meta' => $meta])->save();
    }

    private function finish(SiteAiMessage $ai, string $status, string $body, array $extra = []): void
    {
        $meta = (array) ($ai->meta ?? []);
        unset($meta['phase']);
        $ai->forceFill(['status' => $status, 'body' => $body, 'meta' => $meta + $extra])->save();
    }
}
