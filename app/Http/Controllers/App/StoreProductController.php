<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\StoreCategory;
use App\Models\StoreProduct;
use App\Services\Sites\CatalogImporter;
use App\Support\SiteMoney;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** The seller's shop: products, categories, and the AI catalog importer. */
class StoreProductController extends Controller
{
    use OwnsSite;

    public function index(Request $request, Site $site)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');

        return view('app.sites.store.products', [
            'site' => $site,
            'products' => $site->storeProducts()->with(['category', 'variants'])->orderBy('sort_order')->get(),
            'categories' => $site->storeCategories()->orderBy('sort_order')->get(),
            'currency' => SiteMoney::siteCurrency($site),
            'symbol' => SiteMoney::symbol(SiteMoney::siteCurrency($site)),
            'aiReady' => $this->aiReady('catalog_importer'),
            'importerOn' => \App\Support\Feature::enabled('catalog_importer', $request->user()),
        ]);
    }

    public function store(Request $request, Site $site)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');

        $data = $this->validated($request);
        $data['site_id'] = $site->id;
        $data['slug'] = $this->uniqueSlug($site, $data['name']);
        $data['sort_order'] = $site->storeProducts()->count();

        $product = StoreProduct::create($data);
        $this->syncVariants($product, $request->input('variants'));

        return back()->with('status', 'Product added.'.($data['active'] ? '' : ' It is hidden until you switch it on.'));
    }

    public function update(Request $request, Site $site, StoreProduct $product)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');
        $this->belongs($site, $product);

        $product->update($this->validated($request, $product));
        $this->syncVariants($product, $request->input('variants'));

        return back()->with('status', 'Product saved.');
    }

    public function destroy(Request $request, Site $site, StoreProduct $product)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');
        $this->belongs($site, $product);

        $product->delete();

        return back()->with('status', 'Product deleted.');
    }

    public function storeCategory(Request $request, Site $site)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');

        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $slug = Str::slug($data['name']);
        $base = $slug;
        $i = 2;
        while ($site->storeCategories()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        $site->storeCategories()->create(['name' => $data['name'], 'slug' => $slug, 'sort_order' => $site->storeCategories()->count()]);

        return back()->with('status', 'Category added.');
    }

    /** AI importer: extract rows from text / photos, nothing saved yet. */
    public function importPreview(Request $request, Site $site, CatalogImporter $importer)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');
        abort_unless(\App\Support\Feature::enabled('catalog_importer', $request->user()), 403, 'The catalog importer is not on your plan.');

        $data = $request->validate([
            'text' => ['nullable', 'string', 'max:8000'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['string'], // data URIs from the browser, kept small (<=1.5MB each)
        ]);

        $images = [];
        foreach (array_slice($data['images'] ?? [], 0, 8) as $uri) {
            if (preg_match('#^data:image/(jpeg|png|webp);base64,#', $uri, $m) && strlen($uri) <= 2_000_000) {
                $images[] = ['mime' => 'image/'.$m[1], 'data' => (string) base64_decode(substr($uri, strlen($m[0])), true)];
            }
        }

        try {
            $result = $importer->extract($request->user(), $site, (string) ($data['text'] ?? ''), $images);
        } catch (\App\Services\Ai\CreditsUnavailable $e) {
            return response()->json(['message' => $e->getMessage()], 402);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'The AI could not read that just now. Please try again, or add the product by hand.'], 502);
        }

        return response()->json(['items' => $result['items']]);
    }

    /** Confirm the previewed rows and create the products (inactive for review). */
    public function importConfirm(Request $request, Site $site, CatalogImporter $importer)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');
        abort_unless(\App\Support\Feature::enabled('catalog_importer', $request->user()), 403, 'The catalog importer is not on your plan.');

        $data = $request->validate([
            'items' => ['required', 'array', 'max:30'],
            'items.*.name' => ['required', 'string', 'max:190'],
            'items.*.price' => ['nullable', 'string', 'max:30'],
            'items.*.description' => ['nullable', 'string', 'max:2000'],
        ]);

        $n = $importer->import($site, $data['items']);

        return back()->with('status', $n.' products added (hidden). Set real prices and switch them on when ready.');
    }

    // ---- helpers -----------------------------------------------------------------

    private function validated(Request $request, ?StoreProduct $existing = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'sku' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:4000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'compare_at' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'category_id' => ['nullable', 'string'],
            'image_key' => ['nullable', 'string', 'max:500'],
            'download_media_key' => ['nullable', 'string', 'max:500'],
            'gallery' => ['nullable', 'array', 'max:16'],
            'gallery.*' => ['nullable', 'string', 'max:500'],
            'gallery_sent' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['string', 'max:500'],
            'is_digital' => ['boolean'],
            'active' => ['boolean'],
            'options' => ['nullable', 'array', 'max:5'],
            'variants' => ['nullable', 'array', 'max:20'],
            'variants.*.id' => ['nullable', 'string'],
            'variants.*.name' => ['nullable', 'string', 'max:190'],
            'variants.*.sku' => ['nullable', 'string', 'max:60'],
            'variants.*.delta' => ['nullable', 'numeric', 'min:-99999999', 'max:99999999'],
            'variants.*.stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variants.*.active' => ['nullable', 'boolean'],
        ]);

        $row = [
            'name' => $data['name'],
            'sku' => trim((string) ($data['sku'] ?? '')) ?: null,
            'description' => $data['description'] ?? null,
            'price_minor' => (int) round($data['price'] * 100),
            'compare_at_minor' => isset($data['compare_at']) && $data['compare_at'] !== null ? (int) round($data['compare_at'] * 100) : null,
            'stock' => $data['stock'] ?? null,
            'category_id' => $data['category_id'] ?: null,
            'is_digital' => (bool) ($data['is_digital'] ?? false),
            'active' => (bool) ($data['active'] ?? false),
            'options' => $this->cleanOptions($data['options'] ?? null),
        ];

        $uid = (string) $request->user()->id;

        // Pictures and videos picked from the asset library (or uploaded in the picker). The picker sends the whole list every time.
        if ($request->boolean('gallery_sent')) {
            $picked = collect((array) ($data['gallery'] ?? []))->filter(fn ($k) => is_string($k) && $k !== '' && UserAssetController::owns($k, $uid))->unique()->values();
            $isVideo = fn ($k) => in_array(strtolower(pathinfo($k, PATHINFO_EXTENSION)), ['mp4', 'webm', 'mov', 'm4v'], true);
            $imgs = $picked->reject($isVideo)->take(8)->values()->all();
            $vids = $picked->filter($isVideo)->take(4)->values()->all();
            $row['images'] = $imgs ?: null;
            $row['videos'] = $vids ?: null;
            $row['image_key'] = $imgs[0] ?? null;
        } else {
            // Older form: keep the ones not ticked for removal, add the newly picked files (8 at most).
            if ($request->has('image_key')) {
                $row['image_key'] = ($data['image_key'] ?? null) ?: null;
            }
            $keep = $existing ? array_values(array_diff((array) ($existing->images ?? []), (array) ($data['remove_images'] ?? []))) : [];
            $files = (array) $request->file('images');
            if ($files !== []) {
                $uploads = app(\App\Services\Sites\ImageUploads::class);
                abort_unless($uploads->configured(), 503, 'File storage is not set up yet, so pictures cannot be uploaded.');
                $keep = array_slice(array_merge($keep, $uploads->store('sites/'.$request->route('site')->id.'/media', $files, max(0, 8 - count($keep)))), 0, 8);
            }
            if ($files !== [] || $existing) {
                $row['images'] = $keep !== [] ? $keep : null;
            }
            if (empty($row['image_key']) && ! ($existing?->image_key) && $keep !== []) {
                $row['image_key'] = $keep[0];
            }
        }

        // The file buyers download after paying: must be one the seller uploaded or picked, never a typed path.
        if ($request->has('download_media_key')) {
            $dl = trim((string) ($data['download_media_key'] ?? ''));
            $row['download_media_key'] = ($dl !== '' && UserAssetController::owns($dl, $uid)) ? $dl : null;
        }

        if ($existing) {
            unset($row['slug']);
        }

        return $row;
    }

    /** Options JSON: [{name, choices:[{label, delta}]}] with prices typed in major units. */
    private function cleanOptions(?array $options): ?array
    {
        $out = [];
        foreach (array_slice($options ?? [], 0, 5) as $opt) {
            if (! is_array($opt) || empty($opt['name'])) {
                continue;
            }
            $choices = [];
            foreach (array_slice((array) ($opt['choices'] ?? []), 0, 10) as $c) {
                if (! is_array($c) || empty($c['label'])) {
                    continue;
                }
                $choices[] = ['label' => mb_substr((string) $c['label'], 0, 60), 'delta_minor' => (int) round(((float) ($c['delta'] ?? 0)) * 100)];
            }
            if ($choices !== []) {
                $out[] = ['name' => mb_substr((string) $opt['name'], 0, 60), 'choices' => $choices];
            }
        }

        return $out ?: null;
    }

    /** Replace the product's variant rows when the form sent a variants list (null leaves them alone). */
    private function syncVariants(StoreProduct $product, ?array $variants): void
    {
        if ($variants === null) {
            return;
        }

        $keep = [];
        foreach (array_values($variants) as $i => $v) {
            if (! is_array($v) || trim((string) ($v['name'] ?? '')) === '') {
                continue;
            }
            $row = [
                'name' => mb_substr(trim((string) $v['name']), 0, 190),
                'sku' => trim((string) ($v['sku'] ?? '')) ?: null,
                'price_delta_minor' => (int) round(((float) ($v['delta'] ?? 0)) * 100),
                'stock' => isset($v['stock']) && $v['stock'] !== '' ? (int) $v['stock'] : null,
                'active' => (bool) ($v['active'] ?? false),
                'sort_order' => $i,
            ];
            $existing = ! empty($v['id']) ? $product->variants()->where('id', (string) $v['id'])->first() : null;
            if ($existing) {
                $existing->update($row);
                $keep[] = $existing->id;
                continue;
            }
            $keep[] = $product->variants()->create($row)->id;
        }
        $product->variants()->whereNotIn('id', $keep)->delete();
    }

    private function uniqueSlug(Site $site, string $name): string
    {
        $slug = Str::slug($name) ?: 'product';
        $base = $slug;
        $i = 2;
        while ($site->storeProducts()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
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
