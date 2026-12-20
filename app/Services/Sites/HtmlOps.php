<?php

namespace App\Services\Sites;

use Symfony\Component\CssSelector\CssSelectorConverter;

/**
 * Applies the AI's edit operations (the same ones the page editor applies live in the browser) to
 * a saved page on the server. Lets the website details page change real pages without the editor
 * being open. Locked sections are never touched.
 *
 * ops: update_text, replace_html, insert_after, insert_before, delete, set_style, page_css
 */
class HtmlOps
{
    /** @return array{html: string, css: string, applied: int} */
    public static function apply(string $html, string $css, array $ops, array $locked = []): array
    {
        if (! class_exists(CssSelectorConverter::class)) {
            throw new \RuntimeException('The CSS selector component is missing (symfony/css-selector). Run composer require symfony/css-selector.');
        }

        $doc = self::load('<div id="pz-root">'.$html.'</div>');
        $xp = new \DOMXPath($doc);
        $root = $xp->query('//*[@id="pz-root"]')->item(0);
        if (! $root) {
            return ['html' => $html, 'css' => $css, 'applied' => 0];
        }

        $converter = new CssSelectorConverter(true);
        $applied = 0;

        foreach ($ops as $op) {
            $action = (string) ($op['action'] ?? '');

            if ($action === 'page_css') {
                $add = trim((string) ($op['css'] ?? ''));
                if ($add !== '') {
                    $css = rtrim($css)."\n".$add;
                    $applied++;
                }

                continue;
            }

            $node = self::find($xp, $converter, $root, (string) ($op['selector'] ?? ''));
            if (! $node || self::isLocked($node, $root, $locked)) {
                continue;
            }
            $parent = $node->parentNode;

            switch ($action) {
                case 'update_text':
                    while ($node->firstChild) {
                        $node->removeChild($node->firstChild);
                    }
                    $node->appendChild($doc->createTextNode((string) ($op['text'] ?? '')));
                    $applied++;
                    break;

                case 'replace_html':
                    if ($parent && ($frag = self::fragment($doc, (string) ($op['html'] ?? ''))) !== null) {
                        $parent->replaceChild($frag, $node);
                        $applied++;
                    }
                    break;

                case 'insert_after':
                case 'insert_before':
                    if ($parent && ($frag = self::fragment($doc, (string) ($op['html'] ?? ''))) !== null) {
                        $action === 'insert_after'
                            ? $parent->insertBefore($frag, $node->nextSibling)
                            : $parent->insertBefore($frag, $node);
                        $applied++;
                    }
                    break;

                case 'delete':
                    if ($parent && $node !== $root) {
                        $parent->removeChild($node);
                        $applied++;
                    }
                    break;

                case 'set_style':
                    if ($node instanceof \DOMElement) {
                        $node->setAttribute('style', self::mergeStyle((string) $node->getAttribute('style'), (string) ($op['css'] ?? '')));
                        $applied++;
                    }
                    break;
            }
        }

        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }

        return ['html' => trim($out), 'css' => $css, 'applied' => $applied];
    }

    private static function load(string $fragment): \DOMDocument
    {
        $doc = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>'.$fragment.'</body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        return $doc;
    }

    private static function find(\DOMXPath $xp, CssSelectorConverter $converter, \DOMElement $root, string $selector): ?\DOMNode
    {
        $selector = trim($selector);
        if ($selector === '') {
            return null;
        }

        try {
            $xpath = $converter->toXPath($selector, 'descendant::');
            $found = $xp->query($xpath, $root);
        } catch (\Throwable) {
            return null;
        }

        return $found && $found->length > 0 ? $found->item(0) : null;
    }

    private static function isLocked(\DOMNode $node, \DOMElement $root, array $locked): bool
    {
        for ($n = $node; $n && $n !== $root; $n = $n->parentNode) {
            if ($n instanceof \DOMElement) {
                if ($n->getAttribute('data-locked') === '1') {
                    return true;
                }
                $id = $n->getAttribute('data-block-id');
                if ($id !== '' && in_array($id, $locked, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** The AI's html, cleaned like every other piece of html, as nodes owned by $doc. */
    private static function fragment(\DOMDocument $doc, string $html): ?\DOMDocumentFragment
    {
        $clean = HtmlClean::clean($html);
        if ($clean === '') {
            return null;
        }

        $tmp = self::load($clean);
        $frag = $doc->createDocumentFragment();
        $body = $tmp->getElementsByTagName('body')->item(0);
        foreach ($body ? iterator_to_array($body->childNodes) : [] as $child) {
            $frag->appendChild($doc->importNode($child, true));
        }

        return $frag->hasChildNodes() ? $frag : null;
    }

    /** New declarations win over old ones with the same property. */
    private static function mergeStyle(string $old, string $new): string
    {
        $map = [];
        foreach ([$old, $new] as $chunk) {
            foreach (explode(';', $chunk) as $decl) {
                $pos = strpos($decl, ':');
                if ($pos === false) {
                    continue;
                }
                $prop = strtolower(trim(substr($decl, 0, $pos)));
                $val = trim(substr($decl, $pos + 1));
                if ($prop !== '' && $val !== '') {
                    $map[$prop] = $val;
                }
            }
        }

        return implode('; ', array_map(fn ($k, $v) => $k.': '.$v, array_keys($map), $map));
    }
}
