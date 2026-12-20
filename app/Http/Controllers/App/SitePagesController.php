<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\SitePage;
use App\Services\Sites\BlockRenderer;
use App\Services\Sites\HtmlClean;
use App\Services\Sites\SitePublisher;
use App\Services\Sites\SiteRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Pages and the editor: load the page into GrapesJS, save it back, publish. */
class SitePagesController extends Controller
{
    public function index(Request $request, Site $site)
    {
        abort_unless($site->user_id === $request->user()->id, 404);

        return redirect()->route('app.sites.show', $site);
    }

    public function store(Request $request, Site $site)
    {
        abort_unless($site->user_id === $request->user()->id, 404);

        $data = $request->validate(['title' => ['required', 'string', 'max:160']]);
        $slug = Str::slug($data['title']) ?: 'page';
        $base = $slug;
        $n = 2;
        while ($site->pages()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n++;
        }

        if (\App\Services\PlanLimits::allows($request->user(), 'pages_per_site', $site->pages()->count(), 1) === false) {
            return back()->with('error', 'You have reached the page limit for your plan.');
        }

        $page = $site->pages()->create(['slug' => $slug, 'title' => $data['title'], 'blocks' => [], 'sort_order' => $site->pages()->count(), 'status' => 'draft']);

        return redirect()->route('app.sites.editor', [$site, $page])->with('status', 'Page added. It starts empty: pick sections from the left or ask the AI.');
    }

    /** The full-screen GrapesJS editor for one page (its own layout: no dashboard side menu). */
    public function editor(Request $request, Site $site, SitePage $page)
    {
        abort_unless($site->user_id === $request->user()->id, 404);
        abort_unless($page->site_id === $site->id, 404);

        $page->loadMissing('site');
        $user = $request->user();

        // Why the AI may be unavailable, in words the customer can act on (shown inside the AI panels).
        $aiState = \App\Support\Feature::state('ai_editor', $user);
        $aiReady = $this->aiReady('block_editor');
        $aiNotice = null;
        if (! $aiState['enabled']) {
            $aiNotice = $aiState['message'] ?: 'AI editing is not available on your account right now.';
        } elseif (! $aiReady) {
            $aiNotice = 'The AI is not connected yet. The site owner needs to add an AI model for the page editor in Admin, AI Models.';
        }

        $pages = $site->pages()->orderByDesc('is_home')->orderBy('sort_order')->get();

        $wa = $site->whatsappNumber();

        return view('app.sites.editor', [
            'site' => $site,
            'page' => $page,
            'pages' => $pages,
            'sections' => $this->sectionLibrary($site),
            'blockLabels' => BlockRenderer::catalog(),
            'css' => (string) ($page->content_css ?? ''),
            // Exactly what visitors get as page content, so the editor opens on the real thing.
            'bodyHtml' => SiteRenderer::bodyHtml($page),
            // The site's own theme over the defaults, so the Design tab starts from what the site really uses.
            'tokens' => array_merge(SiteRenderer::DEFAULT_THEME, is_array($site->theme) ? $site->theme : []),
            'fontStacks' => SiteRenderer::FONTS,
            // Stylesheets of any ready-made template used on this page (same-site relative URLs).
            'templateCss' => SiteRenderer::templateHrefs(SiteRenderer::bodyHtml($page), ''),
            'locked' => $page->lockedIds(),
            // The shared AI conversation (the website details page writes to it too).
            'aiHistory' => \App\Models\SiteAiMessage::where('site_id', $site->id)->where('status', 'done')->latest()->limit(14)->get()->reverse()->values()
                ->map(fn ($m) => ['id' => $m->id, 'role' => $m->role, 'source' => $m->source, 'body' => $m->body, 'page_id' => $m->page_id])->all(),
            // Live sections need real items. Tell the person where to add them (opens in a new tab).
            'manage' => array_filter([
                'store' => $site->supports('store') ? ['label' => 'Add your products', 'url' => route('app.sites.products', $site), 'text' => 'This section shows your live products.'] : null,
                'booking' => $site->supports('bookings') ? ['label' => 'Add your services', 'url' => route('app.sites.bookings', $site), 'text' => 'This section lists your bookable services.'] : null,
                'donate' => $site->supports('donations') ? ['label' => 'Set up giving', 'url' => route('app.sites.donations', $site), 'text' => 'This section shows your giving form.'] : null,
                'courses' => $site->supports('courses') ? ['label' => 'Add your courses', 'url' => route('app.sites.courses', $site), 'text' => 'This section shows your live courses.'] : null,
            ]),
            'aiOn' => $aiNotice === null,
            'aiNotice' => $aiNotice,
            'credits' => \App\Services\Ai\CreditLedger::state($user),
            'whatsapp' => $wa ? 'https://wa.me/'.$wa : null,
        ]);
    }

    /** Raw HTML for the editor iframe preview. */
    public function preview(Request $request, Site $site, SitePage $page)
    {
        abort_unless($site->user_id === $request->user()->id, 404);
        abort_unless($page->site_id === $site->id, 404);

        return response(SiteRenderer::page($site, $page, 'preview'), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /** Save from the editor: cleaned HTML, CSS, locked sections, SEO, per-page custom code. */
    public function update(Request $request, Site $site, SitePage $page, SitePublisher $publisher)
    {
        abort_unless($site->user_id === $request->user()->id, 404);
        abort_unless($page->site_id === $site->id, 404);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'html' => ['nullable', 'string', 'max:400000'],
            'css' => ['nullable', 'string', 'max:60000'],
            'locked_blocks' => ['nullable', 'array'],
            'locked_blocks.*' => ['string', 'max:40'],
            'seo_title' => ['nullable', 'string', 'max:200'],
            'seo_description' => ['nullable', 'string', 'max:300'],
            'custom_head' => ['nullable', 'string', 'max:10000'],
            'custom_body_end' => ['nullable', 'string', 'max:10000'],
            'theme' => ['nullable', 'array'],
            'theme.*' => ['string', 'max:200'],
        ]);

        $page->title = $data['title'];
        if (array_key_exists('seo_title', $data)) {
            $page->seo_title = $data['seo_title'] ?: null;
        }
        if (array_key_exists('seo_description', $data)) {
            $page->seo_description = $data['seo_description'] ?: null;
        }
        if (array_key_exists('custom_head', $data)) {
            $page->custom_head = $data['custom_head'] ?: null;
        }
        if (array_key_exists('custom_body_end', $data)) {
            $page->custom_body_end = $data['custom_body_end'] ?: null;
        }
        if (array_key_exists('locked_blocks', $data)) {
            $page->locked_blocks = array_values($data['locked_blocks']);
        }

        $cssOk = true;
        if (array_key_exists('html', $data) && trim((string) $data['html']) !== '') {
            $clean = HtmlClean::clean($data['html']);
            if (trim($clean) === '') {
                // Never replace a page with nothing: that is what made edits vanish before.
                return response()->json(['message' => 'The page could not be read, so nothing was changed. Please try Save again.'], 422);
            }
            $page->content_html = $clean;
            $css = (string) ($data['css'] ?? '');
            if (SiteRenderer::cssIsSafe($css)) {
                $page->content_css = mb_substr($css, 0, 60000);
            } else {
                // Never drop the whole save over styling; keep the old styles and tell the editor.
                $cssOk = false;
            }
        }

        $page->save();

        // Shared Design Tokens live on the site so every page inherits them.
        if (array_key_exists('theme', $data) && is_array($data['theme'])) {
            $site->forceFill(['theme' => array_merge($site->theme ?? [], $data['theme'])])->save();
        }

        // A live site picks the change up immediately; drafts wait for publish.
        $publisher->refresh($site);

        return response()->json([
            'ok' => true,
            'saved_at' => now()->toIso8601String(),
            'css_ok' => $cssOk,
            'message' => $cssOk ? 'Saved.' : 'Saved, but some styling was not accepted (it used an address or code that is not allowed), so your earlier styles were kept.',
        ]);
    }

    public function destroy(Request $request, Site $site, SitePage $page, SitePublisher $publisher)
    {
        abort_unless($site->user_id === $request->user()->id, 404);
        abort_unless($page->site_id === $site->id, 404);

        if ($page->is_home && $site->pages()->count() > 1) {
            $next = $site->pages()->where('id', '!=', $page->id)->first();
            $next?->forceFill(['is_home' => true])->save();
        }

        $page->delete();
        $publisher->refresh($site);

        return redirect()->route('app.sites.pages', $site)->with('status', 'Page deleted.');
    }

    // ---- helpers -----------------------------------------------------------------

    /** Section starters for the editor's left panel, with ready-rendered HTML (same shapes the renderer eats). */
    private function sectionLibrary(Site $site): array
    {
        $wa = 'https://wa.me/15550100199';
        // Sections that draw nothing without a picture get a neutral placeholder the customer replaces.
        $ph = 'data:image/svg+xml,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="800" height="600" viewBox="0 0 800 600"><rect width="800" height="600" fill="#e2e8f0"/><text x="400" y="310" text-anchor="middle" font-family="Arial, sans-serif" font-size="28" fill="#64748b">Double-click to choose a picture</text></svg>');
        $links = [['label' => 'Home', 'url' => '/'], ['label' => 'About', 'url' => '/about'], ['label' => 'Contact', 'url' => '/contact']];

        $starter = [
            ['type' => 'hero', 'label' => 'Hero banner', 'props' => ['heading' => 'Welcome to my store', 'sub' => 'Write one line about what you sell.', 'button_text' => 'Shop now', 'button_url' => '#', 'button2_text' => '', 'button2_url' => '#', 'image' => '', 'layout' => 'split']],
            ['type' => 'features', 'label' => 'Feature cards', 'props' => ['heading' => 'Why buy from us', 'subheading' => '', 'cards' => [['title' => 'Fast delivery', 'text' => 'We ship within 48 hours.', 'image' => ''], ['title' => 'Real support', 'text' => 'Call or WhatsApp us any time.', 'image' => ''], ['title' => 'Easy returns', 'text' => 'Seven days, no stress.', 'image' => '']]]],
            ['type' => 'store', 'label' => 'Store (live products)', 'props' => ['limit' => 12, 'layout' => 'grid', 'buy_label' => 'Buy now']],
            ['type' => 'products', 'label' => 'Product cards (manual)', 'props' => ['heading' => 'Popular right now', 'subheading' => '', 'button_text' => 'View', 'items' => [['name' => 'Product one', 'text' => 'One line about this product.', 'price' => '$25', 'image' => '', 'url' => '#'], ['name' => 'Product two', 'text' => 'One line about this product.', 'price' => '$35', 'image' => '', 'url' => '#'], ['name' => 'Product three', 'text' => 'One line about this product.', 'price' => '$45', 'image' => '', 'url' => '#']]]],
            ['type' => 'donate', 'label' => 'Donate (live giving form)', 'props' => ['heading' => 'Make a gift', 'intro' => 'Every gift helps. Choose an amount or type your own.']],
            ['type' => 'booking', 'label' => 'Booking (live services)', 'props' => ['intro' => 'Pick a service, a day and a time.', 'note' => '']],
            ['type' => 'about', 'label' => 'About with image', 'props' => ['heading' => 'About us', 'text' => 'Tell your story here. Two or three honest sentences work best.', 'points' => [], 'image' => $ph, 'button_text' => '', 'button_url' => '']],
            ['type' => 'pricing', 'label' => 'Pricing table', 'props' => ['heading' => 'Simple prices', 'subheading' => '', 'plans' => [['name' => 'Basic', 'price' => '$25', 'features' => [['text' => 'Item one'], ['text' => 'Item two']], 'button_text' => 'Choose', 'button_url' => '#'], ['name' => 'Standard', 'price' => '$50', 'featured' => true, 'badge' => 'Popular', 'features' => [['text' => 'Item one'], ['text' => 'Item two'], ['text' => 'Item three']], 'button_text' => 'Choose', 'button_url' => '#']]]],
            ['type' => 'steps', 'label' => 'Steps / how it works', 'props' => ['heading' => 'How it works', 'subheading' => '', 'items' => [['title' => 'Choose', 'text' => 'Say what you need.'], ['title' => 'Confirm', 'text' => 'We agree the details and the price.'], ['title' => 'Enjoy', 'text' => 'We deliver and you are done.']]]],
            ['type' => 'menu', 'label' => 'Menu / price list', 'props' => ['heading' => 'Price list', 'subheading' => '', 'groups' => [['title' => 'Group one', 'items' => [['name' => 'Item one', 'text' => 'A short description.', 'price' => '$12'], ['name' => 'Item two', 'text' => '', 'price' => '$18']]], ['title' => 'Group two', 'items' => [['name' => 'Item three', 'text' => '', 'price' => '$8'], ['name' => 'Item four', 'text' => '', 'price' => '$24']]]]]],
            ['type' => 'hours', 'label' => 'Opening hours / timetable', 'props' => ['heading' => 'Opening hours', 'subheading' => '', 'rows' => [['day' => 'Monday to Friday', 'time' => '9am to 6pm'], ['day' => 'Saturday', 'time' => '10am to 4pm'], ['day' => 'Sunday', 'time' => 'Closed']], 'note' => '']],
            ['type' => 'gallery', 'label' => 'Image gallery', 'props' => ['heading' => 'Our work', 'subheading' => '', 'images' => [['url' => $ph, 'alt' => '', 'caption' => ''], ['url' => $ph, 'alt' => '', 'caption' => ''], ['url' => $ph, 'alt' => '', 'caption' => '']]]],
            ['type' => 'testimonials', 'label' => 'Testimonials', 'props' => ['heading' => 'What customers say', 'quotes' => [['name' => 'Customer name', 'role' => 'City', 'text' => 'Only add real reviews you were given.']]]],
            ['type' => 'faq', 'label' => 'Questions', 'props' => ['heading' => 'Questions people ask', 'items' => [['q' => 'How fast is delivery?', 'a' => 'Answer here.'], ['q' => 'Can I pay on delivery?', 'a' => 'Answer here.']]]],
            ['type' => 'text', 'label' => 'Plain text', 'props' => ['heading' => 'A heading', 'subheading' => '', 'text' => 'Write anything here.']],
            ['type' => 'image', 'label' => 'Single image', 'props' => ['image' => $ph, 'caption' => '']],
            ['type' => 'cta', 'label' => 'Call to action', 'props' => ['heading' => 'Ready to start?', 'text' => 'One line that makes someone act.', 'button_text' => 'Contact us', 'button_url' => '#', 'button2_text' => '', 'button2_url' => '#']],
            ['type' => 'contact', 'label' => 'Contact details', 'props' => ['heading' => 'Talk to us', 'subheading' => '', 'email' => '', 'phone' => '', 'whatsapp' => $wa, 'address' => '', 'hours' => '', 'form' => true]],
            ['type' => 'linktiles', 'label' => 'Link tiles', 'props' => ['heading' => '@yourname', 'image' => '', 'links' => [['label' => 'My shop', 'url' => '#'], ['label' => 'WhatsApp me', 'url' => $wa], ['label' => 'Latest video', 'url' => '#']]]],
            ['type' => 'nav', 'label' => 'Top menu', 'props' => ['brand' => 'My site', 'links' => $links, 'cta_text' => '', 'cta_url' => '/contact']],
            ['type' => 'footer', 'label' => 'Footer', 'props' => ['brand' => 'My site', 'about' => 'One or two lines about your business.', 'links' => $links, 'address' => 'Your address', 'phone' => '+1 (555) 010-0199', 'email' => 'hello@example.com', 'hours' => 'Mon to Fri, 9am to 6pm', 'text' => '© {year} My site. All rights reserved.']],
        ];

        // Live store and booking sections exist only on the site types that have that backend.
        $allowed = \App\Services\Sites\SiteBuilderAi::allowedBlocks((string) $site->site_type);

        return collect($starter)->filter(fn ($s) => in_array($s['type'], $allowed, true))->values()->map(function ($s) {
            // Ready HTML straight from the one true renderer, so library and AI output match the site.
            $s['html'] = BlockRenderer::render([['type' => $s['type'], 'props' => $s['props']]]);

            return $s;
        })->all();
    }

    private function aiReady(string $role): bool
    {
        try {
            \App\Services\Ai\AiManager::resolve($role);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
