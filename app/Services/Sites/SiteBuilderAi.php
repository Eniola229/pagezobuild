<?php

namespace App\Services\Sites;

use App\Models\Site;
use App\Models\User;
use App\Services\Ai\AiManager;
use App\Services\Ai\CreditLedger;
use Illuminate\Support\Facades\Log;

/**
 * One-prompt site builder (role: site_builder). The customer describes their
 * business in one line (or a paragraph); the AI returns a strict JSON site
 * plan: name, shared design tokens and pages made of the section blocks the
 * renderer and editor already know. 2-3 starter pages per site, no invented
 * reviews, no fake numbers: prices and phone numbers stay as the customer
 * gave them, or are clearly sample text.
 */
class SiteBuilderAi
{
    public function generate(User $user, ?Site $site, string $prompt, string $siteType, array $answers = []): array
    {
        ['model' => $model] = AiManager::resolve('site_builder');

        $usage = CreditLedger::reserve(
            $user, 'site_builder', max(1, $model->credit_cost),
            $model->estimateMicroUsd(4000, 3000),
            'Site build: '.mb_substr($prompt, 0, 120),
            $site?->id
        );

        try {
            $system = $this->systemPrompt($siteType, $site?->kindLabel());
            $context = $answers !== [] ? "\n\nExtra details from the customer:\n".json_encode($answers, JSON_UNESCAPED_UNICODE) : '';
            $r = AiManager::chat($model, $system, $prompt.$context);
            $plan = $this->parse($r['text']);

            if (empty($plan['pages'])) {
                throw new \RuntimeException('The AI plan had no pages.');
            }

            CreditLedger::charge($usage, max(1, $model->credit_cost), $r['tokens_in'], $r['tokens_out'],
                $model->estimateMicroUsd($r['tokens_in'], $r['tokens_out']));

            return $this->normalize($plan, $siteType);
        } catch (\Throwable $e) {
            CreditLedger::refund($usage, $e->getMessage());
            Log::warning('Site build failed', ['error' => $e->getMessage()]);

            throw $e;
        }
    }

    /** Block types this kind of site may use. Live store and booking blocks only exist on the two types that have a backend. */
    public static function allowedBlocks(string $siteType): array
    {
        $all = array_keys(BlockRenderer::catalog());

        return array_values(array_filter($all, fn ($t) => match ($t) {
            'store' => $siteType === 'store',
            'booking' => $siteType === 'services',
            'donate' => $siteType === 'giving',
            default => true,
        }));
    }

    private function systemPrompt(string $siteType, ?string $kind = null): string
    {
        $catalog = '';
        $labels = BlockRenderer::catalog();
        foreach (self::allowedBlocks($siteType) as $type) {
            $catalog .= '- '.$type.' ('.($labels[$type] ?? $type).')'."\n";
        }
        $kind = $kind ?: $siteType;
        $backend = isset(Site::BACKEND_TYPES[$siteType])
            ? 'This site has a built-in backend (store, bookings or courses), so use the matching live block where it fits.'
            : 'This is a front-end-only website: static pages, a contact form and a newsletter sign-up. It has NO store, NO booking, NO courses, NO login and NO payments. Never add checkout, cart, booking or member features; where the customer wants to sell or take bookings, use a contact button or a WhatsApp link instead.';
        $shapes = <<<'SHAPES'
hero: heading, sub, button_text, button_url, image, layout(center|split)
features: heading, subheading, cards[{title,text,image}]
about: heading, text, image, button_text, button_url
products: heading, subheading, items[{name,price,image,url}]
pricing: heading, subheading, plans[{name,price,features[{text}]}]
testimonials: heading, quotes[{name,role,text}]
gallery: heading, images[{url,alt,caption}]
faq: heading, items[{q,a}]
text: heading, subheading, text
image: image, caption
cta: heading, text, button_text, button_url
contact: heading, email, phone, whatsapp, address, hours
linktiles: heading, image, links[{label,url}]
nav: brand, links[{label,url}]
footer: text, links[{label,url}]
SHAPES;

        return <<<PROMPT
You build websites for Pagezo, a website builder for people and businesses worldwide. The customer can ask for ANY kind of website (shop, restaurant, church, school, clinic, event, agency, personal page, anything). The customer describes what they need; you return a site plan as JSON.

Rules:
- Answer with ONLY a JSON object, no markdown fences, no commentary.
- Site type: {$siteType} ({$kind}).
- {$backend}
- Pages: exactly 3 pages: home, about, contact. Every page: {"slug": "...", "title": "...", "blocks": [...]}.
- Home page: 5-7 blocks starting with nav and ending with footer. About: 3-4 blocks. Contact: 3-4 blocks including contact.
- Allowed block types and their props:
{$catalog}
- Prop shapes:
{$shapes}
- Never invent reviews, star ratings, customer quotes, awards or statistics. The testimonials block must be an empty list (the customer adds real ones later) or omitted.
- Prices, phone numbers, addresses, WhatsApp numbers: only use what the customer wrote; otherwise use obviously-sample values like "4 Sample Street, Austin, TX", "+1 (555) 010-0199" and a price such as "$25".
- Write real, specific marketing copy for THIS business (no lorem ipsum), 1-2 sentences per card. Plain English, warm and direct. No emojis anywhere.
- image and url values must be "" (empty). The customer adds pictures later.
- Suggest design tokens that fit the business: color_bg, color_text, color_heading, color_accent, color_accent_text, color_band (hex), font_heading and font_body (a Google font name in quotes with system fallback), radius, width.

JSON shape:
{"name":"...", "theme":{...}, "pages":[{"slug":"home","title":"...","blocks":[{"id":"s1","type":"nav","props":{...}}, ...]}]}
PROMPT;
    }

    /** Pull the JSON object out of the answer, however the model wrapped it. */
    private function parse(string $text): array
    {
        $text = trim($text);
        if (str_starts_with($text, '```')) {
            $text = preg_replace('/^```[a-z]*\s*|\s*```$/s', '', $text);
        }

        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start === false || $end === false || $end <= $start) {
            throw new \RuntimeException('The AI answer was not JSON.');
        }

        $j = json_decode(substr($text, $start, $end - $start + 1), true);
        if (! is_array($j)) {
            throw new \RuntimeException('The AI answer was not valid JSON.');
        }

        return $j;
    }

    /** Force the plan into the exact shape we allow; anything unsafe is dropped. */
    private function normalize(array $plan, string $siteType): array
    {
        $name = mb_substr(trim((string) ($plan['name'] ?? 'My site')), 0, 120) ?: 'My site';

        $theme = [];
        foreach ((array) ($plan['theme'] ?? []) as $k => $v) {
            if (is_string($k) && is_string($v) && mb_strlen($v) <= 200) {
                $theme[$k] = $v;
            }
        }

        $pages = [];
        $allowed = self::allowedBlocks($siteType);
        foreach ((array) ($plan['pages'] ?? []) as $page) {
            $slug = \Illuminate\Support\Str::slug((string) ($page['slug'] ?? '')) ?: 'page';
            $blocks = [];
            foreach ((array) ($page['blocks'] ?? []) as $b) {
                $type = (string) ($b['type'] ?? '');
                if (! in_array($type, $allowed, true)) {
                    continue;
                }
                $props = [];
                foreach ((array) ($b['props'] ?? []) as $pk => $pv) {
                    if (is_string($pv) || is_numeric($pv)) {
                        $props[$pk] = mb_substr((string) $pv, 0, 2000);
                    } elseif (is_array($pv)) {
                        $props[$pk] = $this->cleanRows($pv);
                    }
                }
                $blocks[] = ['type' => $type, 'props' => $props];
            }
            if ($blocks !== []) {
                $pages[] = ['slug' => $slug, 'title' => mb_substr((string) ($page['title'] ?? ucfirst($slug)), 0, 160), 'blocks' => BlockRenderer::withIds($blocks)];
            }
        }

        return ['name' => $name, 'site_type' => $siteType, 'theme' => $theme, 'pages' => $pages];
    }

    /** List props (cards, links, items...): keep only string keys and short values, drop junk. */
    private function cleanRows(array $rows): array
    {
        $out = [];
        foreach (array_slice($rows, 0, 12) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $clean = [];
            foreach ($row as $k => $v) {
                if ((is_string($k) && (is_string($v) || is_numeric($v))) && mb_strlen((string) $v) <= 1000) {
                    $clean[$k] = (string) $v;
                } elseif (is_string($k) && is_array($v)) {
                    $clean[$k] = array_values(array_filter($v, fn ($x) => is_string($x) || is_numeric($x) || is_array($x)));
                }
            }
            if ($clean !== []) {
                $out[] = $clean;
            }
        }

        return $out;
    }
}
