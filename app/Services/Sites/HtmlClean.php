<?php

namespace App\Services\Sites;

/**
 * DOM-based HTML cleaner for content that arrives as HTML (AI output, pasted
 * sections). Removes scripts, event handlers, javascript: URLs and remote
 * frames while keeping formatting tags. (Same approach as the SVG cleaner in
 * Phase 1; no Composer dependency needed.)
 *
 * The seller's designated custom-code slots (site/page tracking fields) are
 * stored as typed by the site owner and are never passed through here.
 */
class HtmlClean
{
    private const ALLOWED = ['p', 'br', 'hr', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'section', 'nav', 'header', 'footer', 'main', 'figure', 'figcaption', 'img', 'a', 'ul', 'ol', 'li', 'strong', 'b', 'em', 'i', 'u', 's', 'blockquote', 'small', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'details', 'summary', 'button', 'label', 'input', 'form', 'article', 'aside', 'time', 'sup', 'sub', 'svg', 'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'g', 'defs', 'use', 'symbol'];

    private const DROP_ATTR_PREFIXES = ['on'];

    private const KEEP_ATTRS = ['class', 'id', 'style', 'href', 'src', 'alt', 'title', 'target', 'rel', 'name', 'placeholder', 'type', 'value', 'width', 'height', 'loading', 'colspan', 'rowspan', 'data-block-id', 'data-block-type', 'data-locked', 'viewbox', 'd', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'x', 'y', 'cx', 'cy', 'r', 'x1', 'x2', 'y1', 'y2', 'points', 'transform', 'xmlns', 'aria-hidden', 'aria-label', 'role', 'open', 'content'];

    public static function clean(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $doc = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $ok = $doc->loadHTML('<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>'.$html.'</body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $ok) {
            return '';
        }

        foreach (iterator_to_array($doc->getElementsByTagName('*')) as $node) {
            /** @var \DOMElement $node */
            $tag = strtolower($node->tagName);

            // The wrapper document we build around the fragment: never unwrap it, or the body is lost.
            if (in_array($tag, ['html', 'head', 'body'], true)) {
                continue;
            }

            if ($tag === 'script' || $tag === 'style' || $tag === 'iframe' || $tag === 'object' || $tag === 'embed' || $tag === 'link' || $tag === 'meta') {
                $node->parentNode?->removeChild($node);

                continue;
            }

            if (! in_array($tag, self::ALLOWED, true)) {
                // Unwrap instead of delete: keep the text inside unknown tags.
                $parent = $node->parentNode;
                if ($parent) {
                    while ($child = $node->firstChild) {
                        $parent->insertBefore($child, $node);
                    }
                    $parent->removeChild($node);
                }

                continue;
            }

            foreach (iterator_to_array($node->attributes) as $attr) {
                /** @var \DOMAttr $attr */
                $name = strtolower($attr->name);
                $value = strtolower(trim($attr->value));

                if (in_array($name, self::KEEP_ATTRS, true)
                    || str_starts_with($name, 'data-')
                    || str_starts_with($name, 'aria-')) {
                    // javascript: or data: (except images) in URLs is stripped
                    if (in_array($name, ['href', 'src', 'content'], true)) {
                        if (preg_match('/^\s*(javascript|vbscript)\s*:/i', $attr->value) || ($name === 'src' && preg_match('/^\s*data:(?!image\/)/i', $attr->value))) {
                            $node->removeAttribute($attr->name);

                            continue;
                        }
                    }
                    if ($name === 'style' && preg_match('/(expression|javascript|behavior|@import|url\s*\(\s*["\']?\s*https?:)/i', $attr->value)) {
                        $node->removeAttribute($attr->name);

                        continue;
                    }

                    continue;
                }

                foreach (self::DROP_ATTR_PREFIXES as $p) {
                    if (str_starts_with($name, $p)) {
                        $node->removeAttribute($attr->name);

                        break 2;
                    }
                }

                $node->removeAttribute($attr->name);
            }
        }

        $out = '';
        $body = $doc->getElementsByTagName('body')->item(0);
        if ($body) {
            foreach (iterator_to_array($body->childNodes) as $child) {
                $out .= $doc->saveHTML($child);
            }
        }

        return trim($out);
    }

    /** Quick text extraction, used to show what the AI changed in the chat log. */
    public static function textOf(string $html): string
    {
        return mb_substr(trim(preg_replace('/\s+/', ' ', (string) strip_tags($html))), 0, 200);
    }

    /** Removes scripts, event handlers and external references from an SVG. Returns null when unreadable. */
    public static function cleanSvg(string $svg): ?string
    {
        $doc = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $ok = $doc->loadXML($svg, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (! $ok || ! $doc->documentElement || strtolower($doc->documentElement->localName) !== 'svg') {
            return null;
        }

        $xpath = new \DOMXPath($doc);
        foreach ($xpath->query('//*[local-name()="script" or local-name()="foreignObject" or local-name()="iframe" or local-name()="object" or local-name()="embed"]') as $node) {
            $node->parentNode?->removeChild($node);
        }
        foreach ($xpath->query('//@*') as $attr) {
            $name = strtolower($attr->nodeName);
            $value = strtolower(trim($attr->nodeValue));
            if (str_starts_with($name, 'on') || (in_array($name, ['href', 'xlink:href'], true) && ! str_starts_with($value, '#') && ! str_starts_with($value, 'data:image/'))
                || str_contains($value, 'javascript:')) {
                $attr->ownerElement?->removeAttributeNode($attr);
            }
        }

        return $doc->saveXML($doc->documentElement);
    }
}
