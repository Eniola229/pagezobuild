<?php

namespace App\Services\Sites;

use App\Models\Site;
use App\Models\SitePage;
use App\Support\Feature;

/**
 * Builds the complete HTML document for a published page: design tokens as CSS
 * variables, the section HTML, and the seller's designated custom-code slots.
 * One place, so the editor preview, the live site and the static cache files
 * are always byte-identical.
 */
class SiteRenderer
{
    /** Default tokens; the site theme JSON overrides any of these. */
    public const DEFAULT_THEME = [
        'color_bg' => '#ffffff',
        'color_text' => '#16213a',
        'color_heading' => '#0f172a',
        'color_accent' => '#ff6b5b',
        'color_accent_text' => '#ffffff',
        'color_accent2' => '#f4b942',
        'color_band' => '#f5f6fa',
        'color_card' => '#ffffff',
        'color_cta' => '#0f172a',
        'color_line' => 'rgba(15, 23, 42, .12)',
        'color_footer' => '#0f172a',
        'color_footer_text' => '#cbd5e1',
        'font_heading' => "'Plus Jakarta Sans', system-ui, sans-serif",
        'font_body' => "'Inter', system-ui, sans-serif",
        'radius' => '14px',
        'width' => '1100px',
    ];

    /**
     * Fonts the platform can serve (each needs its woff2 files in public/fonts and
     * an @font-face block in public/vendor/pagezo/site-fonts.css). The editor's
     * font pickers list exactly these, so a user can never pick a font that
     * would silently fall back.
     */
    public const FONTS = [
        'Plus Jakarta Sans' => "'Plus Jakarta Sans', system-ui, sans-serif",
        'Inter' => "'Inter', system-ui, sans-serif",
        'Fraunces' => "'Fraunces', Georgia, serif",
        'DM Sans' => "'DM Sans', system-ui, sans-serif",
        'Lora' => "'Lora', Georgia, serif",
        'Playfair Display' => "'Playfair Display', Georgia, serif",
        'Cormorant Garamond' => "'Cormorant Garamond', Georgia, serif",
        'Space Grotesk' => "'Space Grotesk', system-ui, sans-serif",
    ];

    public static function themeCss(?array $theme): string
    {
        $t = array_merge(self::DEFAULT_THEME, is_array($theme) ? $theme : []);
        $vars = '';
        foreach ($t as $k => $v) {
            if (! preg_match('/^[a-z0-9_]+$/', (string) $k) || ! is_string($v) || strlen($v) > 200) {
                continue;
            }
            // Values may only be colours, fonts, lengths: no braces, semicolons or url().
            if (preg_match('/[{};<>]|url\s*\(|expression|javascript/i', $v)) {
                continue;
            }
            $vars .= '--pb-'.str_replace('_', '-', $k).':'.$v.";\n";
        }

        return ":root{\n".$vars."}\n";
    }

    /** Platform origin, e.g. https://pagezo.com (used for the shared CSS, fonts and script). */
    public static function origin(): string
    {
        return config('pagezo.scheme').'://'.config('pagezo.primary_domain');
    }

    /** A platform asset URL with a version stamp, so a changed file is never served stale from cache. */
    public static function asset(string $relative, ?string $origin = null): string
    {
        $origin = $origin ?? self::origin();
        $file = public_path($relative);
        $v = is_file($file) ? '?v='.filemtime($file) : '';

        return $origin.'/'.$relative.$v;
    }

    /**
     * Stylesheet URLs for every ready-made template found in this HTML
     * (each section carries a "tpl-<slug>" class). Only files that exist are returned.
     * Pass $origin = '' for same-site relative URLs (the editor).
     */
    public static function templateHrefs(string $html, ?string $origin = null): array
    {
        if (! preg_match_all('/\btpl-([a-z0-9-]+)/', $html, $m)) {
            return [];
        }

        $out = [];
        foreach (array_unique($m[1]) as $slug) {
            $relative = 'vendor/pagezo/tpl/'.$slug.'.css';
            if (is_file(public_path($relative))) {
                $out[] = self::asset($relative, $origin);
            }
        }

        return $out;
    }

    public static function templateLinks(string $html, ?string $origin = null): string
    {
        return implode("\n", array_map(fn ($href) => '<link rel="stylesheet" href="'.e($href).'">', self::templateHrefs($html, $origin)));
    }

    /** Full document. $mode: live (cache headers off), preview (editor iframe), static (file write). */
    public static function page(Site $site, SitePage $page, string $mode = 'live'): string
    {
        $body = self::bodyHtml($page);
        $description = (string) ($page->seo_description ?: mb_substr(strip_tags($body), 0, 160));

        // Dynamic sections (live store, booking, contact form, assistant) need the client script.
        $needsStoreJs = str_contains($body, 'data-pz-store') || str_contains($body, 'data-pz-booking') || str_contains($body, 'data-pz-donate')
            || str_contains($body, 'data-pz-contact') || str_contains($body, 'data-pz-subscribe')
            || $site->setting('assistant_enabled');

        $html = self::shell($site, (string) ($page->seo_title ?: $page->title), $description, $body, self::pageCssTag($page), $needsStoreJs ? self::storeScript($site) : '');

        // Designated per-page custom code slots.
        $headCode = (string) ($page->custom_head ?? '');
        $bodyCode = (string) ($page->custom_body_end ?? '');
        if ($headCode !== '') {
            $html = str_replace('</head>', $headCode."\n</head>", $html);
        }
        if ($bodyCode !== '') {
            $html = str_replace('</body>', $bodyCode."\n</body>", $html);
        }

        if ($mode !== 'live' || Feature::enabled('remove_branding', $site->user)) {
            $html = str_replace('<!--PZ-BADGE-->', '', $html);
        } else {
            $html = str_replace('<!--PZ-BADGE-->', self::badge($site), $html);
        }

        return $html;
    }

    /**
     * True when editor CSS is safe to store and to print inside a <style> tag:
     * no imports, scripts, IE expressions or markup, and url() may only point at
     * an https address, a same-site path or an inline image.
     */
    public static function cssIsSafe(string $css): bool
    {
        if (preg_match('/@import|expression\s*\(|javascript\s*:|vbscript\s*:|behavior\s*:|-moz-binding|<|\\\\/i', $css)) {
            return false;
        }

        if (preg_match_all('/url\s*\(\s*([\'"]?)(.*?)\1\s*\)/is', $css, $m)) {
            foreach ($m[2] as $target) {
                $target = trim($target);
                if (! preg_match('#^(https://|/(?!/)|data:image/)#i', $target)) {
                    return false;
                }
            }
        }

        return true;
    }

    /** The page's own editor CSS (what the style panel produced) as a <style> tag for the head. */
    public static function pageCssTag(SitePage $page): string
    {
        $css = trim((string) ($page->content_css ?? ''));
        if ($css === '' || ! self::cssIsSafe($css)) {
            return '';
        }

        return '<style id="pb-page-css">'."\n".$css."\n".'</style>';
    }

    /** No favicon set: draw one from the site's first letter in its own accent colour. */
    public static function defaultFavicon(Site $site): string
    {
        $theme = array_merge(self::DEFAULT_THEME, is_array($site->theme) ? $site->theme : []);
        $safe = fn ($v, $fallback) => is_string($v) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $v) ? $v : $fallback;
        $bg = $safe($theme['color_accent'] ?? null, '#ff6b5b');
        $fg = $safe($theme['color_accent_text'] ?? null, '#ffffff');
        $letter = mb_strtoupper(mb_substr(trim((string) $site->name) !== '' ? trim((string) $site->name) : 'P', 0, 1));
        $letter = htmlspecialchars($letter, ENT_QUOTES | ENT_XML1, 'UTF-8');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="'.$bg.'"/>'
            .'<text x="32" y="44" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="36" font-weight="700" fill="'.$fg.'">'.$letter.'</text></svg>';

        return '<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,'.rawurlencode($svg).'">';
    }

    /** The shared document shell for every page of a seller site (static and dynamic). */
    public static function shell(Site $site, string $title, string $description, string $body, string $extraHead = '', string $extraBody = ''): string
    {
        $name = htmlspecialchars((string) $site->name, ENT_QUOTES, 'UTF-8');
        $tokens = self::themeCss($site->theme);

        $headCode = (string) $site->setting('custom_head', '');
        $bodyCode = (string) $site->setting('custom_body_end', '');
        $favicon = $site->setting('favicon_url');
        $share = $site->setting('og_image');

        $noAi = $site->setting('hide_from_ai') ? "\n".implode("\n", array_map(fn ($b) => 'User-agent: '.$b."\nDisallow: /", ['GPTBot', 'CCBot', 'ClaudeBot', 'Google-Extended', 'PerplexityBot'])) : '';

        $html = <<<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{TITLE}}</title>
<meta name="description" content="{{DESC}}">
<meta property="og:title" content="{{TITLE}}">
<meta property="og:description" content="{{DESC}}">
<meta property="og:type" content="website">
{{FAVICON}}{{SHARE}}
<style>{{TOKENS}}</style>
<link rel="stylesheet" href="{{PAGEZO_CSS}}">
<link rel="stylesheet" href="{{PAGEZO_FONTS}}">
{{TPL_CSS}}
{{HEAD_CODE}}
{{EXTRA_HEAD}}
</head>
<body>
<main id="pb-main">
{{BODY}}
</main>
<!--PZ-BADGE-->
{{EXTRA_BODY}}
{{BODY_CODE}}
</body>
</html>
HTML;

        // strtr replaces everything in ONE pass: nothing a seller types (or a
        // placeholder that is a prefix of another) can be replaced twice.
        $html = strtr($html, [
            '{{TITLE}}' => e($title !== '' ? $title.' | '.$name : $name),
            '{{DESC}}' => e(mb_substr($description, 0, 300)),
            '{{FAVICON}}' => is_string($favicon) && str_starts_with($favicon, 'http') ? '<link rel="icon" href="'.e($favicon).'">' : self::defaultFavicon($site),
            '{{SHARE}}' => is_string($share) && str_starts_with($share, 'http') ? '<meta property="og:image" content="'.e($share).'">' : '',
            '{{TOKENS}}' => $tokens,
            // The published site's base stylesheet ships with the app, no build step.
            '{{PAGEZO_CSS}}' => self::asset('vendor/pagezo/site-base.css'),
            '{{PAGEZO_FONTS}}' => self::asset('vendor/pagezo/site-fonts.css'),
            '{{TPL_CSS}}' => self::templateLinks($body),
            '{{HEAD_CODE}}' => $headCode,
            '{{EXTRA_HEAD}}' => $extraHead,
            '{{BODY}}' => $body,
            '{{EXTRA_BODY}}' => $extraBody,
            '{{BODY_CODE}}' => $bodyCode,
        ]);

        if ($noAi !== "\n") {
            $html = str_replace('</head>', $noAi."\n</head>", $html);
        }

        return $html;
    }

    /** Client script for the live store, booking, contact form and assistant widgets. */
    public static function storeScript(Site $site): string
    {
        $origin = self::origin();
        $wa = $site->whatsappNumber() ?: '';
        $assistant = $site->setting('assistant_enabled') ? '1' : '0';

        return '<script src="'.$origin.'/vendor/pagezo/site-store.js" defer data-origin="'.$origin.'" data-wa="'.e($wa).'" data-assistant="'.$assistant.'"></script>';
    }

    /** The body: editor HTML when present, otherwise blocks JSON rendered fresh. */
    public static function bodyHtml(SitePage $page): string
    {
        $html = (string) ($page->content_html ?? '');
        if (trim($html) !== '') {
            return $html;
        }

        return BlockRenderer::render($page->sections());
    }

    /** Small "Made with Pagezo" badge (a plan feature can hide it). */
    private static function badge(Site $site): string
    {
        $url = self::origin();
        $name = htmlspecialchars(config('pagezo.name'), ENT_QUOTES, 'UTF-8');

        return '<div class="pb-badge"><a href="'.$url.'" rel="noopener">Made with '.$name.'</a></div>';
    }
}
