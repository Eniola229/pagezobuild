<?php

namespace App\Services\Sites;

use App\Models\User;
use App\Services\Ai\AiManager;
use App\Services\Ai\CreditLedger;
use Illuminate\Support\Facades\Log;

/**
 * The AI chat inside the page editor (role: block_editor).
 *
 * The editor sends the current page HTML, the CSS, what the user selected and
 * their instruction in plain words. The model answers with JSON operations
 * (update_text, replace_html, insert_after, insert_before, delete, set_style,
 * page_css). The browser applies them to the GrapesJS canvas immediately, so
 * the customer sees every change live, can undo, and only saves when happy.
 *
 * Locked sections (data-locked="1" / page.locked_blocks) are passed in and the
 * prompt forbids touching them; ops that still try are filtered out here.
 */
class BlockEditorAi
{
    private const ACTIONS = ['update_text', 'replace_html', 'insert_after', 'insert_before', 'delete', 'set_style', 'page_css'];

    /** @return array{ops: array, note: string, tokens_in: int, tokens_out: int} */
    public function edit(User $user, ?string $siteId, array $input): array
    {
        ['model' => $model] = AiManager::resolve('block_editor');

        $html = (string) ($input['html'] ?? '');
        $instruction = trim((string) ($input['instruction'] ?? ''));
        if ($html === '' || $instruction === '') {
            throw new \InvalidArgumentException('Missing page HTML or instruction.');
        }

        $usage = CreditLedger::reserve($user, 'block_editor', max(1, $model->credit_cost),
            $model->estimateMicroUsd((int) (strlen($html) / 4) + 600, 1200),
            'Editor edit: '.mb_substr($instruction, 0, 120), $siteId);

        try {
            $r = AiManager::chat($model, $this->systemPrompt($input), $this->userPrompt($input));
            $result = $this->parse($r['text'], $input['locked'] ?? []);
            CreditLedger::charge($usage, max(1, $model->credit_cost), $r['tokens_in'], $r['tokens_out'],
                $model->estimateMicroUsd($r['tokens_in'], $r['tokens_out']));

            return $result + ['tokens_in' => $r['tokens_in'], 'tokens_out' => $r['tokens_out']];
        } catch (\Throwable $e) {
            CreditLedger::refund($usage, $e->getMessage());
            Log::warning('Editor AI failed', ['error' => $e->getMessage()]);

            throw $e;
        }
    }

    private function systemPrompt(array $input): string
    {
        $siteContext = trim((string) ($input['site_context'] ?? ''));

        return <<<PROMPT
You edit one page of a small-business website inside a visual editor. You receive the page HTML (each section is a <div class="pb" data-block-id="sN" data-block-type="type">), the page CSS, and an instruction in plain words.

Answer with ONLY a JSON object: {"ops": [...], "note": "one short sentence about what you changed"}.

Ops (do as few as possible, do exactly what was asked):
- {"action":"update_text","selector":"...","text":"..."}              replace the text inside the selected element
- {"action":"replace_html","selector":"...","html":"..."}             replace the OUTER html of the element
- {"action":"insert_after","selector":"...","html":"..."}             insert a new element after
- {"action":"insert_before","selector":"...","html":"..."}            insert before
- {"action":"delete","selector":"..."}                                remove the element
- {"action":"set_style","selector":"...","css":"color: #000; ..."}    inline style declarations only
- {"action":"page_css","css":"..."}                                   replace or append page CSS rules

Rules:
- selector: a CSS selector that matches exactly one element (use [data-block-id="sN"] as the base for sections, e.g. '[data-block-id="s2"] h1').
- NEVER touch sections whose root has data-locked="1", and never change data-locked or data-block-id attributes.
- HTML you return must use the site's existing classes (pb-*) and no external resources, scripts or styles: text, inline svg, img tags with empty src are fine.
- No emojis. Keep copy in plain English, specific to the business. Never invent reviews, awards or statistics.
- Keep changes consistent with the site's look. When asked for whole new sections, output a full <div class="pb" data-block-id="sNEW" data-block-type="type">...</div> block.
{$siteContext}
PROMPT;
    }

    private function userPrompt(array $input): string
    {
        $selected = trim((string) ($input['selected'] ?? ''));
        $selectionNote = $selected !== '' ? "\n\nThe user has selected this element (its outer HTML):\n```html\n".mb_substr($selected, 0, 3000)."\n```" : '';

        return "Instruction: {$input['instruction']}\n\nPage HTML:\n```html\n".mb_substr((string) $input['html'], 0, 24000)."\n```\n\nPage CSS:\n```css\n".mb_substr((string) ($input['css'] ?? ''), 0, 8000)."\n```".$selectionNote;
    }

    private function parse(string $text, array $locked): array
    {
        $text = trim($text);
        if (str_starts_with($text, '```')) {
            $text = preg_replace('/^```[a-z]*\s*|\s*```$/s', '', $text);
        }
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start === false || $end === false) {
            throw new \RuntimeException('The AI answer was not JSON.');
        }

        $j = json_decode(substr($text, $start, $end - $start + 1), true);
        if (! is_array($j)) {
            throw new \RuntimeException('The AI answer was not valid JSON.');
        }

        $ops = [];
        foreach ((array) ($j['ops'] ?? []) as $op) {
            if (! is_array($op) || ! in_array($op['action'] ?? '', self::ACTIONS, true)) {
                continue;
            }
            $selector = (string) ($op['selector'] ?? '');
            $html = isset($op['html']) ? HtmlClean::clean((string) $op['html']) : null;
            if (in_array($op['action'], ['replace_html', 'insert_after', 'insert_before'], true) && ($html === '' || $html === null)) {
                continue;
            }
            if (in_array($op['action'], ['update_text', 'delete', 'set_style'], true) && $selector === '') {
                continue;
            }
            if ($op['action'] === 'page_css') {
                $css = (string) ($op['css'] ?? '');
                if (! $this->cssSafe($css)) {
                    continue;
                }
                $ops[] = ['action' => 'page_css', 'css' => mb_substr($css, 0, 20000)];

                continue;
            }
            // Locked sections must not be targeted (their own root or anything inside them).
            if ($selector !== '' && $this->touchesLocked($selector, $locked)) {
                continue;
            }
            $op['selector'] = mb_substr($selector, 0, 300);
            if ($html !== null) {
                $op['html'] = $html;
            }
            if (isset($op['text'])) {
                $op['text'] = mb_substr((string) $op['text'], 0, 4000);
            }
            if (isset($op['css']) && ! $this->cssSafe((string) $op['css'])) {
                continue;
            }
            if (isset($op['css'])) {
                $op['css'] = mb_substr((string) $op['css'], 0, 4000);
            }
            $ops[] = $op;
        }

        if ($ops === []) {
            throw new \RuntimeException('The AI did not produce any safe changes. Try rephrasing your request.');
        }

        return ['ops' => $ops, 'note' => mb_substr(trim((string) ($j['note'] ?? 'Done.')), 0, 300)];
    }

    /** True when the selector targets a locked section or something inside one. */
    private function touchesLocked(string $selector, array $locked): bool
    {
        if ($selector === '' || $locked === []) {
            return false;
        }
        $selector = strtolower($selector);

        foreach ($locked as $id) {
            $id = strtolower((string) $id);
            if ($id === '') {
                continue;
            }
            if (str_contains($selector, 'data-block-id="'.$id.'"')) {
                return true;
            }
        }

        return false;
    }

    /** CSS may not import, load urls or contain braces inside strings. */
    private function cssSafe(string $css): bool
    {
        return ! preg_match('/@import|url\s*\(|expression|javascript|<|behavior/i', $css);
    }
}
