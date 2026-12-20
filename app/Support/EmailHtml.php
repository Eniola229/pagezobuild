<?php

namespace App\Support;

/**
 * Cleans the rich text a seller writes for a newsletter before it is stored and emailed.
 * Allow-list only: formatting, links, images and simple inline styling. No scripts, forms,
 * event handlers, iframes or odd URL schemes ever reach a subscriber's inbox.
 */
class EmailHtml
{
    private const TAGS = ['p', 'br', 'hr', 'h1', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i', 'u', 's', 'a', 'ul', 'ol', 'li', 'blockquote',
        'img', 'span', 'div', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'pre', 'code', 'sub', 'sup', 'small'];

    private const ATTRS = ['href', 'src', 'alt', 'title', 'style', 'width', 'height', 'target', 'colspan', 'rowspan', 'align', 'border', 'cellpadding', 'cellspacing'];

    private const STYLE_PROPS = ['color', 'background-color', 'font-size', 'font-weight', 'font-style', 'font-family', 'text-align', 'text-decoration',
        'line-height', 'padding', 'padding-top', 'padding-bottom', 'padding-left', 'padding-right', 'margin', 'margin-top', 'margin-bottom',
        'width', 'max-width', 'height', 'border', 'border-radius', 'border-collapse', 'display'];

    public static function clean(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

        $doc = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>'.$html.'</body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        foreach (iterator_to_array($doc->getElementsByTagName('*')) as $node) {
            /** @var \DOMElement $node */
            $tag = strtolower($node->tagName);
            if (in_array($tag, ['html', 'head', 'body'], true)) {
                continue;
            }
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'link', 'meta', 'svg', 'video', 'audio'], true)) {
                $node->parentNode?->removeChild($node);

                continue;
            }
            if (! in_array($tag, self::TAGS, true)) {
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
                $name = strtolower($attr->name);
                $value = trim($attr->value);

                if (! in_array($name, self::ATTRS, true)) {
                    $node->removeAttribute($attr->name);

                    continue;
                }
                if ($name === 'href' && ! preg_match('#^(https?://|mailto:|tel:|/)#i', $value)) {
                    $node->removeAttribute($attr->name);
                } elseif ($name === 'src' && ! preg_match('#^https?://#i', $value)) {
                    $node->removeAttribute($attr->name);
                } elseif ($name === 'style') {
                    $style = self::cleanStyle($value);
                    $style === '' ? $node->removeAttribute('style') : $node->setAttribute('style', $style);
                }
            }

            if ($tag === 'a') {
                $node->setAttribute('target', '_blank');
                $node->setAttribute('rel', 'noopener noreferrer');
            }
            if ($tag === 'img' && ! $node->hasAttribute('src')) {
                $node->parentNode?->removeChild($node);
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

    private static function cleanStyle(string $style): string
    {
        $keep = [];
        foreach (explode(';', $style) as $decl) {
            $pos = strpos($decl, ':');
            if ($pos === false) {
                continue;
            }
            $prop = strtolower(trim(substr($decl, 0, $pos)));
            $val = trim(substr($decl, $pos + 1));
            if (! in_array($prop, self::STYLE_PROPS, true) || $val === '' || preg_match('/(url\s*\(|expression|javascript|@import|behavior)/i', $val)) {
                continue;
            }
            $keep[] = $prop.': '.$val;
        }

        return implode('; ', $keep);
    }

    /** Plain-text version of the body for the multipart alternative and the inbox preview. */
    public static function toText(string $html): string
    {
        $text = preg_replace('#<(br|/p|/div|/h[1-6]|/li|/tr)\s*/?>#i', "\n", $html);
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace("/\n{3,}/", "\n\n", (string) $text));
    }
}
