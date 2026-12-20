<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Career;
use App\Models\HelpArticle;
use App\Models\LegalDocument;
use App\Models\Plan;
use App\Services\ExchangeRates;
use App\Services\Legal;
use App\Services\Tracking\TrackingManager;
use App\Support\Brand;
use App\Support\Hosts;
use App\Support\VisitorCountry;
use Illuminate\Http\Request;

/** The public marketing site. Words come from resources/content/marketing.php. */
class PageController extends Controller
{
    private array $c;

    public function __construct(private readonly TrackingManager $tracking)
    {
        $this->c = require resource_path('content/marketing.php');
    }

    private function view(string $view, array $data)
    {
        return view($view, $data + ['c' => $this->c]);
    }

    public function home()
    {
        return $this->view('site.home', [
            'title' => Brand::name().': '.Brand::tagline(),
            'description' => $this->c['hero']['sub'],
            'posts' => BlogPost::where('status', 'published')->where('published_at', '<=', now())->latest('published_at')->limit(4)->get(),
            'plans' => Plan::where('is_active', true)->orderBy('sort_order')->get(),
            'templates' => \App\Models\SiteTemplate::where('is_active', true)->orderBy('sort_order')->limit(8)->get(),
            'jsonld' => [$this->faqLd()],
        ]);
    }

    public function features()
    {
        return $this->view('site.features', ['title' => 'Features', 'description' => 'Everything you need to sell courses, take bookings or run a store.']);
    }

    public function feature(string $slug)
    {
        abort_unless(isset($this->c['features'][$slug]), 404);
        $f = $this->c['features'][$slug];
        $this->tracking->track('view_content', null, ['browser' => true]);

        return $this->view('site.feature', ['slug' => $slug, 'f' => $f, 'title' => $f['title'], 'description' => $f['intro']]);
    }

    public function pricing(Request $request, ExchangeRates $rates)
    {
        $interval = $request->query('interval') === 'year' ? 'year' : 'month';
        $currency = $this->currency($request);
        $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();
        $this->tracking->track('view_content', null, ['browser' => true]);

        $offers = $plans->map(fn (Plan $p) => ['@type' => 'Offer', 'name' => $p->name, 'price' => number_format($p->monthlyCents() / 100, 2, '.', ''), 'priceCurrency' => 'USD', 'url' => Hosts::primaryUrl('pricing')])->all();

        return $this->view('site.pricing', [
            'title' => 'Pricing', 'description' => 'Simple plans billed in US dollars. Start free.',
            'plans' => $plans, 'interval' => $interval, 'currency' => $currency, 'rates' => $rates,
            'jsonld' => [['@context' => 'https://schema.org', '@type' => 'SoftwareApplication', 'name' => Brand::name(), 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web', 'offers' => $offers]],
        ]);
    }

    public function templates()
    {
        $this->tracking->track('view_content', null, ['browser' => true]);

        return $this->view('site.templates', [
            'title' => 'Templates', 'description' => 'Start from a design made for courses, bookings, stores and more.',
            'templates' => \App\Models\SiteTemplate::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    /**
     * Live HTML preview of a template's home page. The templates gallery and
     * the dashboard picker embed it in a scaled iframe, so what people see is
     * the real rendered template, not a placeholder image.
     */

    public function templatePreview(string $key)
    {
        $template = \App\Models\SiteTemplate::where('key', $key)->where('is_active', true)->firstOrFail();
        $pages = collect((array) ($template->pages ?? []));
        $home = $pages->firstWhere('slug', 'home') ?: $pages->first();

        $body = \App\Services\Sites\BlockRenderer::render((array) ($home['blocks'] ?? []));
        $origin = request()->getSchemeAndHttpHost();

        $html = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            .'<title>'.e($template->name).' template preview</title><meta name="robots" content="noindex,nofollow">'
            .'<style>'.\App\Services\Sites\SiteRenderer::themeCss($template->theme).'</style>'
            .'<link rel="stylesheet" href="'.e(\App\Services\Sites\SiteRenderer::asset('vendor/pagezo/site-base.css', $origin)).'">'
            .'<link rel="stylesheet" href="'.e(\App\Services\Sites\SiteRenderer::asset('vendor/pagezo/site-fonts.css', $origin)).'">'
            .\App\Services\Sites\SiteRenderer::templateLinks($body, $origin)
            .'</head><body><main id="pb-main">'.$body.'</main></body></html>';

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8', 'X-Robots-Tag' => 'noindex'])
            ->withHeaders(['Cache-Control' => 'public, max-age=300']);
    }


    public function blog()
    {
        return $this->view('site.blog', [
            'title' => 'Blog', 'description' => 'News and tips from '.Brand::name().'.',
            'posts' => BlogPost::where('status', 'published')->where('published_at', '<=', now())->latest('published_at')->paginate(12),
        ]);
    }

    public function post(string $slug)
    {
        $post = BlogPost::where('slug', $slug)->where('status', 'published')->where('published_at', '<=', now())->firstOrFail();

        return $this->view('site.post', [
            'post' => $post, 'title' => $post->seo_title ?: $post->title, 'description' => $post->seo_description ?: $post->excerpt,
            'jsonld' => [['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $post->title, 'datePublished' => $post->published_at->toIso8601String(),
                'dateModified' => $post->updated_at->toIso8601String(), 'author' => ['@type' => 'Person', 'name' => $post->author ?: Brand::name()],
                'publisher' => ['@type' => 'Organization', 'name' => Brand::name()]]],
        ]);
    }

    public function careers()
    {
        return $this->view('site.careers', ['title' => 'Careers', 'description' => 'Open roles at '.Brand::name().'.', 'jobs' => Career::where('is_open', true)->latest()->get()]);
    }

    public function career(string $slug)
    {
        $job = Career::where('slug', $slug)->firstOrFail();

        return $this->view('site.career', [
            'job' => $job, 'title' => $job->title, 'description' => strip_tags(\Illuminate\Support\Str::limit($job->description, 200)),
            'jsonld' => [array_filter(['@context' => 'https://schema.org', '@type' => 'JobPosting', 'title' => $job->title, 'description' => $job->description,
                'datePosted' => $job->created_at->toDateString(), 'employmentType' => $job->employment_type,
                'hiringOrganization' => ['@type' => 'Organization', 'name' => Brand::name()],
                'jobLocation' => $job->location ? ['@type' => 'Place', 'address' => $job->location] : null])],
        ]);
    }

    public function help(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $articles = HelpArticle::where('is_published', true)
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('title', 'like', '%'.addcslashes($q, '%_\\').'%')->orWhere('body', 'like', '%'.addcslashes($q, '%_\\').'%')))
            ->orderBy('category')->orderBy('sort_order')->get();

        return $this->view('site.help', ['title' => 'Help centre', 'description' => 'Step-by-step guides for building and running your website.', 'articles' => $articles->groupBy('category'), 'q' => $q]);
    }

    public function helpArticle(string $slug)
    {
        $a = HelpArticle::where('slug', $slug)->where('is_published', true)->firstOrFail();

        return $this->view('site.help-article', [
            'a' => $a, 'title' => $a->title, 'description' => \Illuminate\Support\Str::limit(strip_tags($a->body), 160),
            'html' => str_replace('{{site_name}}', e(Brand::name()), $a->body),
        ]);
    }

    public function legal(string $slug)
    {
        $doc = Legal::current($slug);
        abort_unless($doc, 404);

        return $this->view('site.legal', ['doc' => $doc['doc'], 'html' => $doc['html'], 'title' => $doc['doc']->title, 'description' => $doc['doc']->title.' for '.Brand::name().'.',
            'updated' => $doc['version']->published_at]);
    }

    // ---- machine-readable files ----------------------------------------------------

    public function robots()
    {
        $bots = ['GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'Amazonbot', 'Meta-ExternalAgent', 'DuckAssistBot'];
        $disallow = ['/app', '/login', '/register', '/forgot-password', '/reset-password', '/verify-email', '/webhooks', '/impersonate', '/auth', '/consent'];

        $out = ["User-agent: *"];
        foreach ($disallow as $d) {
            $out[] = "Disallow: $d";
        }
        $out[] = 'Allow: /';
        $out[] = '';
        $out[] = '# AI search and assistant crawlers are welcome on the public pages.';
        foreach ($bots as $bot) {
            $out[] = "User-agent: $bot";
            foreach ($disallow as $d) {
                $out[] = "Disallow: $d";
            }
            $out[] = 'Allow: /';
            $out[] = '';
        }
        $out[] = 'Sitemap: '.Hosts::primaryUrl('sitemap.xml');
        $out[] = '# Plain-language summary for AI agents: '.Hosts::primaryUrl('llms.txt');

        return response(implode("\n", $out)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap()
    {
        $urls = [];
        $add = fn (string $path, $mod = null, string $freq = 'monthly', string $prio = '0.6') => $urls[] = compact('path', 'mod', 'freq', 'prio');

        $add('', null, 'weekly', '1.0');
        $add('features', null, 'monthly', '0.8');
        foreach (array_keys($this->c['features']) as $s) {
            $add('features/'.$s, null, 'monthly', '0.8');
        }
        $add('pricing', null, 'weekly', '0.9');
        $add('templates', null, 'monthly', '0.7');
        $add('blog', null, 'daily', '0.6');
        foreach (BlogPost::where('status', 'published')->where('published_at', '<=', now())->get() as $p) {
            $add('blog/'.$p->slug, $p->updated_at, 'monthly', '0.6');
        }
        $add('careers', null, 'weekly', '0.4');
        foreach (Career::where('is_open', true)->get() as $j) {
            $add('careers/'.$j->slug, $j->updated_at, 'weekly', '0.4');
        }
        $add('help', null, 'weekly', '0.6');
        foreach (HelpArticle::where('is_published', true)->get() as $a) {
            $add('help/'.$a->slug, $a->updated_at, 'monthly', '0.5');
        }
        $add('contact', null, 'yearly', '0.4');
        foreach (LegalDocument::whereNotNull('current_version_id')->get() as $d) {
            $add('legal/'.$d->slug, $d->updated_at, 'yearly', '0.3');
        }

        return response()->view('site.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function llms()
    {
        $name = Brand::name();
        $lines = ["# $name", '', '> '.$this->c['hero']['title'].' '.$this->c['hero']['sub'], '',
            "$name is a website builder. People pick a template, edit it by hand or with an AI chat (Pro plan), and sell courses, take bookings or run a store. Customers pay the seller's own payment account. Prices are in US dollars.", '', '## Main pages'];

        $page = fn ($t, $p, $d) => $lines[] = "- [$t](".Hosts::primaryUrl($p)."): $d";
        $page('Home', '', 'What it is and who it is for');
        $page('Pricing', 'pricing', 'Plans, limits and prices in USD');
        $page('Templates', 'templates', 'Template categories');
        foreach ($this->c['features'] as $slug => $f) {
            $page($f['chip'], 'features/'.$slug, $f['intro']);
        }
        $page('Help centre', 'help', 'Step-by-step guides');
        $page('Blog', 'blog', 'News and tips');
        $page('Contact', 'contact', 'Write to the team');
        $lines[] = '';
        $lines[] = '## Policies';
        foreach (LegalDocument::whereNotNull('current_version_id')->orderBy('sort_order')->get() as $d) {
            $page($d->title, 'legal/'.$d->slug, 'Legal document');
        }
        $lines[] = '';
        $lines[] = '## Optional';
        $lines[] = '- ['.'Full text for AI agents'.']('.Hosts::primaryUrl('llms-full.txt').'): All page text, plans and help articles in one file';

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function llmsFull()
    {
        $name = Brand::name();
        $o = ["# $name: full text", '', Brand::tagline(), '', $this->c['hero']['sub'], ''];

        $o[] = '## Features';
        foreach ($this->c['features'] as $slug => $f) {
            $o[] = "### {$f['title']} (".Hosts::primaryUrl('features/'.$slug).')';
            $o[] = $f['intro'];
            foreach ($f['benefits'] as [$t, $d]) {
                $o[] = "- $t: $d";
            }
            foreach ($f['bullets'] as $b) {
                $o[] = "- $b";
            }
            $o[] = '';
        }

        $o[] = '## Plans (prices in USD, billed monthly or yearly)';
        foreach (Plan::where('is_active', true)->orderBy('sort_order')->get() as $p) {
            $o[] = "### {$p->name}".($p->description ? ': '.$p->description : '');
            $o[] = $p->is_free ? 'Price: free.' : 'Price: $'.number_format($p->monthlyCents() / 100, 2).' per month, or $'.number_format($p->yearlyCents() / 100, 2).' per year.'.($p->trial_days ? " Free trial: {$p->trial_days} days." : '');
            foreach (config('billing.limits') as $key => [$label, $unit]) {
                $v = $p->limit($key);
                $o[] = "- $label: ".($key === 'storage_mb' || $key === 'max_file_mb' ? ($v >= 1024 ? ($v / 1024).' GB' : $v.' MB') : $v);
            }
            $o[] = '';
        }

        $o[] = '## Frequently asked questions';
        foreach ($this->c['faq'] as [$q, $a]) {
            $o[] = "Q: $q";
            $o[] = "A: $a";
            $o[] = '';
        }

        $o[] = '## Help articles';
        foreach (HelpArticle::where('is_published', true)->orderBy('category')->orderBy('sort_order')->get() as $a) {
            $o[] = "### {$a->title}";
            $o[] = trim(html_entity_decode(strip_tags(str_replace(['</p>', '</li>', '<br>'], "\n", str_replace('{{site_name}}', $name, $a->body)))));
            $o[] = '';
        }

        return response(implode("\n", $o)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    // ---- helpers ------------------------------------------------------------------

    /** Customer's own currency: their profile, then ?currency=, then the visitor's country. */
    private function currency(Request $request): string
    {
        $allowed = config('pagezo.currencies');
        $pick = strtoupper((string) $request->query('currency'));

        if (in_array($pick, $allowed, true)) {
            return $pick;
        }

        return $request->user('web')?->display_currency ?: VisitorCountry::currency(VisitorCountry::fromRequest($request));
    }

    private function faqLd(): array
    {
        return ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($qa) => [
            '@type' => 'Question', 'name' => $qa[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
        ], $this->c['faq'])];
    }
}
