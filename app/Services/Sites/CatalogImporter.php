<?php

namespace App\Services\Sites;

use App\Models\Site;
use App\Models\User;
use App\Services\Ai\AiManager;
use App\Services\Ai\CreditLedger;
use Illuminate\Support\Facades\Log;

/**
 * Catalog importer: paste an Instagram/TikTok caption or upload product photos,
 * and the AI (role catalog_importer, a vision model) returns clean product
 * rows. Nothing is created until the seller reviews the preview and presses
 * Import, so a bad read never reaches the shop.
 */
class CatalogImporter
{
    /** @return array{items: array} rows the seller can edit before importing */
    public function extract(User $user, Site $site, string $text, array $images = []): array
    {
        if (trim($text) === '' && $images === []) {
            throw new \InvalidArgumentException('Paste a product list or add photos first.');
        }

        ['model' => $model] = AiManager::resolve('catalog_importer');

        $usage = CreditLedger::reserve($user, 'catalog_importer', max(1, $model->credit_cost),
            $model->estimateMicroUsd(2500, 1200), 'Catalog import from '.($images !== [] ? count($images).' photo(s)' : 'text'), $site->id);

        try {
            $prompt = $this->prompt($text, count($images));
            $result = AiManager::chat($model, $this->system(), $prompt, $images);
            CreditLedger::charge($usage, max(1, $model->credit_cost), $result['tokens_in'], $result['tokens_out'],
                $model->estimateMicroUsd($result['tokens_in'], $result['tokens_out']));

            return ['items' => $this->parse($result['text'])];
        } catch (\Throwable $e) {
            CreditLedger::refund($usage, $e->getMessage());
            Log::warning('Catalog import failed', ['error' => $e->getMessage()]);

            throw $e;
        }
    }

    /** Turn accepted rows into real products (inactive until the seller edits prices they trust). */
    public function import(Site $site, array $rows): int
    {
        $n = 0;
        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $slug = \Illuminate\Support\Str::slug($name);
            $base = $slug;
            $i = 2;
            while ($site->storeProducts()->where('slug', $slug)->exists()) {
                $slug = $base.'-'.$i++;
            }

            $site->storeProducts()->create([
                'name' => mb_substr($name, 0, 190),
                'slug' => $slug,
                'description' => mb_substr(trim((string) ($row['description'] ?? '')), 0, 2000),
                'price_minor' => $this->priceToMinor((string) ($row['price'] ?? ''), SiteMoney::siteCurrency($site)),
                'active' => false,
                'sort_order' => $site->storeProducts()->count(),
            ]);
            $n++;
        }

        return $n;
    }

    /** "N5,000" / "5000" / "5,000 naira" -> minor units (or 0 when unreadable). */
    private function priceToMinor(string $raw, string $currency): int
    {
        if (preg_match('/(\d[\d,\.]*)/', str_replace(' ', '', $raw), $m)) {
            $num = (float) str_replace(',', '', $m[1]);
            // 5,000 in a caption means naira-level pricing; 50.00 in USD means major units.
            $major = in_array($currency, ['NGN', 'KES', 'GHS'], true) && $num < 1000 && fmod($num, 1.0) === 0.0 ? $num * 100 : $num;

            return (int) round($major * 100);
        }

        return 0;
    }

    private function system(): string
    {
        return <<<'PROMPT'
You extract products for an online shop from a seller's photos or caption text.

Answer with ONLY a JSON object: {"items":[{"name":"...","price":"...","description":"..."}]}
Rules:
- name: short product name (max 60 chars), no emojis, no ALL CAPS shouting.
- price: copy the price exactly as written (e.g. "N5,000" or "#6,500" or "50.00"). Empty string when there is none. Never invent a price.
- description: one honest sentence describing the item from what you can see or read. No invented materials, sizes or claims.
- One item per product photo or list entry, in order. Skip duplicates.
- No emojis anywhere.
PROMPT;
    }

    private function prompt(string $text, int $imageCount): string
    {
        $p = '';
        if ($imageCount > 0) {
            $p .= "The photos attached are product pictures, in order (".$imageCount." photos).\n";
        }
        if (trim($text) !== '') {
            $p .= "The seller's caption/list:\n---\n".mb_substr($text, 0, 6000)."\n---\n";
        }

        return trim($p)."\nExtract the product list as JSON.";
    }

    private function parse(string $text): array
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

        $out = [];
        foreach (array_slice((array) ($j['items'] ?? []), 0, 30) as $item) {
            if (! is_array($item) || empty($item['name'])) {
                continue;
            }
            $out[] = [
                'name' => mb_substr((string) $item['name'], 0, 190),
                'price' => mb_substr((string) ($item['price'] ?? ''), 0, 30),
                'description' => mb_substr((string) ($item['description'] ?? ''), 0, 2000),
            ];
        }

        if ($out === []) {
            throw new \RuntimeException('No products were found. Try clearer photos or a list with one product per line.');
        }

        return $out;
    }
}
