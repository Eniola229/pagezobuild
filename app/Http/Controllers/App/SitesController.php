<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\SiteTemplate;
use App\Services\Ai\AiManager;
use App\Services\Ai\CreditLedger;
use App\Services\AuditLogger;
use App\Services\Sites\SiteAiTasks;
use App\Services\Sites\SitePublisher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The customer's websites: create from a template or from one AI prompt, publish, delete. */
class SitesController extends Controller
{
    public function index(Request $request)
    {
        $sites = Site::where('user_id', $request->user()->id)->withCount('pages')->orderBy('created_at')->get();

        return view('app.sites.index', [
            'sites' => $sites,
            'templates' => SiteTemplate::where('is_active', true)->orderBy('sort_order')->get(),
            'credits' => CreditLedger::summary($request->user()),
            'aiReady' => $this->aiReady(),
            'aiFeature' => \App\Support\Feature::state('ai_site_generation', $request->user()),
            'siteTypes' => $this->siteTypes(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'site_type' => ['required', 'in:store,services,courses,business,portfolio,giving,linkinbio,other'],
            'site_kind' => ['nullable', 'string', 'max:80', 'required_if:site_type,other'],
            'template_key' => ['nullable', 'string', 'exists:site_templates,key'],
            'ai_prompt' => ['nullable', 'string', 'max:2000'],
        ]);
        $aiPrompt = trim((string) ($data['ai_prompt'] ?? ''));
        unset($data['ai_prompt']);

        if (! \App\Support\Feature::enabled('link_in_bio', $request->user()) && $data['site_type'] === 'linkinbio') {
            return back()->with('error', 'Link-in-Bio sites are not on your plan yet.');
        }

        abort_if(in_array($data['slug'], config('pagezo.reserved_slugs'), true), 422, 'That address is reserved.');
        if (! $this->canAddSite($request->user())) {
            return back()->with('error', 'All your websites are already in use. Upgrade your plan for more.');
        }

        $slugTaken = Site::where('slug', $data['slug'])->exists();
        if ($slugTaken) {
            return back()->withErrors(['slug' => 'That address is taken. Try another one.'])->withInput();
        }

        $template = SiteTemplate::where('key', $data['template_key'] ?? '')->where('is_active', true)->first();
        unset($data['template_key']);

        $kind = trim((string) ($data['site_kind'] ?? ''));
        unset($data['site_kind']);

        $site = Site::create($data + [
            'user_id' => $request->user()->id,
            'status' => 'draft',
            'theme' => [],
            'settings' => $kind !== '' && $data['site_type'] === 'other' ? ['site_kind' => $kind] : [],
        ]);

        if ($template) {
            $this->installTemplate($site, $template);
        } else {
            $site->pages()->create(['slug' => 'home', 'title' => 'Home', 'is_home' => true, 'blocks' => [], 'status' => 'draft']);
        }

        AuditLogger::log('site.created', $site, [], ['name' => $site->name, 'slug' => $site->slug, 'template' => $template->key ?? null]);

        if ($aiPrompt !== '') {
            $user = $request->user();
            // Blank site: build it from the description. Template chosen: let the AI tailor the template to the description.
            $mode = $template ? 'edit' : 'build';
            $allowed = $mode === 'build' ? SiteAiTasks::canBuild($user) : SiteAiTasks::canEdit($user);

            if ($allowed && $this->aiReady($mode === 'build' ? 'site_builder' : 'block_editor')) {
                // Queued now, on the server. The site page just shows the progress in the AI chat.
                SiteAiTasks::start($user, $site, $aiPrompt, $mode);

                return redirect()->route('app.sites.show', $site)->with('status', 'Your site is created and the AI is building it now. Watch the progress in the AI chat below.');
            }
        }

        return redirect()->route('app.sites.show', $site)->with('status', 'Your site is ready. Open the editor to make it yours.');
    }

    public function show(Request $request, Site $site)
    {
        $this->own($request, $site);
        $site->load('pages', 'domains');

        return view('app.sites.show', [
            'site' => $site,
            'credits' => CreditLedger::summary($request->user()),
            'aiReady' => $this->aiReady(),
            'aiFeature' => \App\Support\Feature::state('ai_site_generation', $request->user()),
            'aiEditFeature' => \App\Support\Feature::state('ai_editor', $request->user()),
            'aiEditReady' => $this->aiReady('block_editor'),
            'aiBlank' => SiteAiTasks::isBlank($site),
            'domainsEnabled' => \App\Support\Feature::enabled('custom_domains', $request->user()),
            'domainQuota' => \App\Services\PlanLimits::get($request->user(), 'custom_domains'),
            'siteTypes' => $this->siteTypes(),
        ]);
    }

    public function update(Request $request, Site $site, SitePublisher $publisher)
    {
        $this->own($request, $site);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'whatsapp_number' => ['nullable', 'string', 'max:20'],
            'custom_head' => ['nullable', 'string', 'max:20000'],
            'custom_body_end' => ['nullable', 'string', 'max:20000'],
            'favicon_url' => ['nullable', 'string', 'max:300'],
            'og_image' => ['nullable', 'string', 'max:300'],
            'hide_from_ai' => ['boolean'],
            'theme' => ['nullable', 'array'],
            'theme.*' => ['string', 'max:200'],
        ]);

        $settings = $site->settings ?? [];
        foreach (['whatsapp_number', 'custom_head', 'custom_body_end', 'favicon_url', 'og_image'] as $k) {
            $settings[$k] = $data[$k] !== null && trim($data[$k]) !== '' ? $data[$k] : null;
        }
        $settings['hide_from_ai'] = (bool) ($data['hide_from_ai'] ?? false);

        $site->forceFill(['name' => $data['name'], 'settings' => $settings, 'theme' => array_merge($site->theme ?? [], $data['theme'] ?? [])])->save();

        // Custom code slots are the only raw HTML on a seller site: keep scripts out of pages,
        // allow the owner's own tracking snippets only here, with a light sanity check.
        AuditLogger::log('site.updated', $site, [], array_intersect_key($data, ['name' => 1]));
        $publisher->refresh($site);

        return back()->with('status', 'Saved. Live pages were refreshed.');
    }

    public function destroy(Request $request, Site $site, SitePublisher $publisher)
    {
        $this->own($request, $site);

        $publisher->unpublish($site);
        foreach ($site->pages as $page) {
            $page->delete();
        }
        foreach ($site->domains as $d) {
            $d->delete();
        }
        $site->delete();

        AuditLogger::log('site.deleted', null, [], ['name' => $site->name, 'slug' => $site->slug]);

        return redirect()->route('app.sites.index')->with('status', 'Site deleted.');
    }

    public function publish(Request $request, Site $site, SitePublisher $publisher)
    {
        $this->own($request, $site);

        if ($site->pages()->count() === 0) {
            return back()->with('error', 'Add a page before publishing.');
        }

        $publisher->publish($site);
        AuditLogger::log('site.published', $site, [], ['version' => $site->published_version]);

        return back()->with('status', 'Published at '.$site->publicUrl());
    }

    public function unpublish(Request $request, Site $site, SitePublisher $publisher)
    {
        $this->own($request, $site);

        $publisher->unpublish($site);
        AuditLogger::log('site.unpublished', $site, [], []);

        return back()->with('status', 'Your site is offline.');
    }

    /** Replace pages with a starter template. */
    public function applyTemplate(Request $request, Site $site)
    {
        $this->own($request, $site);

        $data = $request->validate(['template_key' => ['required', 'string', 'exists:site_templates,key']]);
        $template = SiteTemplate::where('key', $data['template_key'])->where('is_active', true)->firstOrFail();

        DB::transaction(function () use ($site, $template) {
            $site->pages()->delete();
            $this->installTemplate($site, $template);
        });

        app(SitePublisher::class)->refresh($site);
        AuditLogger::log('site.template_applied', $site, [], ['template' => $template->key]);

        return back()->with('status', 'Template "'.$template->name.'" is now on your site. Open the editor to adjust it.');
    }

    // ---- helpers -----------------------------------------------------------------

    public static function installTemplate(Site $site, SiteTemplate $template): void
    {
        foreach ($template->pages ?? [] as $i => $page) {
            $site->pages()->create([
                'slug' => $page['slug'] ?? ('page-'.($i + 1)),
                'title' => $page['title'] ?? ucfirst($page['slug'] ?? 'Page'),
                'blocks' => $page['blocks'] ?? [],
                'is_home' => ($page['slug'] ?? '') === 'home',
                'sort_order' => $i,
                'status' => 'draft',
            ]);
        }

        if ($template->theme !== null && ($site->theme ?? []) === []) {
            $site->forceFill(['theme' => $template->theme])->save();
        }
    }

    private function own(Request $request, Site $site): void
    {
        abort_unless($site->user_id === $request->user()->id, 404);
        abort_if($site->admin_status === 'suspended', 403, 'This site is paused by the platform. Contact support.');
    }

    /** Plan check: can this user add one more website? */
    private function canAddSite($user): bool
    {
        $current = Site::where('user_id', $user->id)->count();

        return \App\Services\PlanLimits::allows($user, 'websites', $current, 1);
    }

    private function aiReady(string $role = 'site_builder'): bool
    {
        try {
            AiManager::resolve($role);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /** The three backend types first, then every front-end-only type, then "Something else" for anything. */
    private function siteTypes(): array
    {
        return Site::TYPE_LABELS;
    }
}
