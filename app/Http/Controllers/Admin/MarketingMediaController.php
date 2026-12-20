<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaAsset;
use App\Services\AuditLogger;
use App\Services\R2Storage;
use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Marketing media and logos: upload straight to R2, keep the last 5 versions of each slot. */
class MarketingMediaController extends Controller
{
    private const MIMES = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/svg+xml' => 'svg',
        'video/mp4' => 'mp4', 'video/webm' => 'webm',
    ];

    public function __construct(private readonly R2Storage $r2)
    {
    }

    public function index()
    {
        $this->authorize('branding.manage');

        $assets = MediaAsset::orderByDesc('version')->get()->groupBy('slot');
        $allGroups = collect(config('media_slots'))->except('brand');

        // A slot is "filled" when a file is live in it. Everything else still shows the built-in placeholder.
        $filled = $assets->filter(fn ($versions) => $versions->contains('is_current', true))->keys()->all();
        $counts = $allGroups->map(fn ($slots) => [
            'total' => count($slots),
            'empty' => count(array_diff(array_keys($slots), $filled)),
        ]);

        $group = (string) request('group', 'all');
        $show = in_array(request('show'), ['empty', 'filled'], true) ? request('show') : 'all';

        $groups = $allGroups
            ->when($group !== 'all' && $allGroups->has($group), fn ($c) => $c->only([$group]))
            ->map(fn ($slots) => array_filter($slots, fn ($slot, $key) => match ($show) {
                'empty' => ! in_array($key, $filled, true),
                'filled' => in_array($key, $filled, true),
                default => true,
            }, ARRAY_FILTER_USE_BOTH))
            ->filter(fn ($slots) => $slots !== []);

        return view('admin.media.index', [
            'groups' => $groups, 'assets' => $assets, 'r2' => $this->r2->configured(),
            'filled' => $filled, 'counts' => $counts, 'group' => $group, 'show' => $show,
            'groupNames' => $this->groupNames(),
        ]);
    }

    /** Plain names for the groups in config/media_slots.php. */
    private function groupNames(): array
    {
        return ['home' => 'Home page', 'features' => 'Product pages', 'studio' => 'AI marketing studio demo videos', 'other' => 'Other pages'];
    }

    /** Step 1: the browser asks where it may upload. */
    public function presign(Request $request)
    {
        $this->authorize('branding.manage');
        $data = $request->validate(['slot' => ['required', 'string'], 'mime' => ['required', 'string'], 'size' => ['required', 'integer', 'min:1'], 'poster' => ['boolean']]);

        if (! $this->r2->configured()) {
            return response()->json(['message' => 'Cloudflare R2 is not connected yet. Add the R2 lines to .env first.'], 422);
        }

        [$type, $max] = $this->rule($data['slot'], (bool) ($data['poster'] ?? false));
        if (! $type) {
            return response()->json(['message' => 'Unknown picture slot.'], 422);
        }
        if (! in_array($data['mime'], $type, true)) {
            return response()->json(['message' => 'This file type is not allowed here. Allowed: '.implode(', ', array_map(fn ($m) => self::MIMES[$m], $type)).'.'], 422);
        }
        if ($data['size'] > $max) {
            return response()->json(['message' => 'The file is too big. The limit here is '.round($max / 1048576).' MB.'], 422);
        }

        $key = 'platform/'.Str::slug($data['slot'], '-').'/'.Str::uuid().'.'.self::MIMES[$data['mime']];

        return response()->json(['key' => $key, 'url' => $this->r2->presignPut($key, $data['mime']), 'contentType' => $data['mime']]);
    }

    /** Step 2: the browser says it is done. We check the file really is there and fits. */
    public function complete(Request $request)
    {
        $this->authorize('branding.manage');
        $data = $request->validate([
            'slot' => ['required', 'string'], 'key' => ['required', 'string', 'max:500'], 'alt' => ['nullable', 'string', 'max:255'], 'poster_key' => ['nullable', 'string', 'max:500'],
        ]);

        $prefix = 'platform/'.Str::slug($data['slot'], '-').'/';
        foreach ([$data['key'], $data['poster_key'] ?? null] as $k) {
            abort_if($k && ! str_starts_with($k, $prefix), 422, 'That file does not belong to this slot.');
        }

        $head = $this->r2->head($data['key']);
        if (! $head) {
            return response()->json(['message' => 'The upload did not arrive. Please try again.'], 422);
        }

        [$types, $max, $kind] = $this->rule($data['slot'], false);
        if (! $types || ! in_array($head['type'], $types, true) || $head['size'] > $max) {
            $this->r2->delete($data['key']);

            return response()->json(['message' => 'The file did not pass the checks (type or size). It was removed.'], 422);
        }

        if ($head['type'] === 'image/svg+xml') {
            $clean = $this->sanitizeSvg($this->r2->get($data['key']));
            if (! $clean) {
                $this->r2->delete($data['key']);

                return response()->json(['message' => 'This SVG could not be read safely.'], 422);
            }
            $this->r2->put($data['key'], $clean, 'image/svg+xml');
        }

        $isVideo = str_starts_with($head['type'], 'video/');
        if (! $isVideo && $kind !== 'logo' && $kind !== 'icon' && trim((string) ($data['alt'] ?? '')) === '') {
            $this->r2->delete($data['key']);

            return response()->json(['message' => 'Please describe the picture in the alt text box (for people who cannot see it).'], 422);
        }

        DB::transaction(function () use ($data, $head, $isVideo, $request) {
            MediaAsset::where('slot', $data['slot'])->update(['is_current' => false]);
            $version = (int) MediaAsset::where('slot', $data['slot'])->max('version') + 1;

            MediaAsset::create([
                'slot' => $data['slot'], 'r2_key' => $data['key'], 'mime' => $head['type'], 'size_bytes' => $head['size'], 'alt' => $data['alt'] ?? null,
                'kind' => $isVideo ? 'video' : 'image', 'poster_key' => $data['poster_key'] ?? null, 'is_current' => true, 'version' => $version,
                'uploaded_by' => $request->user('admin')->id,
            ]);

        // Keep the newest 5 versions; delete older files from R2.
        foreach (MediaAsset::where('slot', $data['slot'])->orderByDesc('version')->get()->slice(5) as $old) {
                $this->r2->delete($old->r2_key);
                if ($old->poster_key) {
                    $this->r2->delete($old->poster_key);
                }
                $old->delete();
            }
        });

        Media::flush();
        AuditLogger::log('media.replaced', null, [], ['slot' => $data['slot']]);

        return response()->json(['ok' => true]);
    }

    public function restore(MediaAsset $asset)
    {
        $this->authorize('branding.manage');

        MediaAsset::where('slot', $asset->slot)->update(['is_current' => false]);
        $asset->forceFill(['is_current' => true])->save();
        Media::flush();
        AuditLogger::log('media.restored', null, [], ['slot' => $asset->slot, 'version' => $asset->version]);

        return back()->with('status', 'Version '.$asset->version.' is live again.');
    }

    /** Removing a file shows the built-in default again. The old versions stay available to restore. */
    public function reset(Request $request)
    {
        $this->authorize('branding.manage');
        $slot = $request->validate(['slot' => ['required', 'string']])['slot'];

        MediaAsset::where('slot', $slot)->update(['is_current' => false]);
        Media::flush();
        AuditLogger::log('media.reset', null, [], ['slot' => $slot]);

        return back()->with('status', 'Back to the default picture.');
    }

    /** @return array{0: ?array, 1: int, 2: ?string} allowed mimes, max bytes, slot type */
    private function rule(string $slot, bool $poster): array
    {
        $type = null;
        foreach (config('media_slots') as $group) {
            if (isset($group[$slot])) {
                $type = $group[$slot][1];
            }
        }
        if (! $type) {
            return [null, 0, null];
        }

        $img = ['image/jpeg', 'image/png', 'image/webp'];

        return match (true) {
            $poster => [$img, 10 * 1048576, 'image'],
            $type === 'logo' => [['image/png', 'image/webp', 'image/svg+xml'], 2 * 1048576, 'logo'],
            $type === 'icon' => [['image/png', 'image/svg+xml'], 2 * 1048576, 'icon'],
            $type === 'both' => [array_merge($img, ['video/mp4', 'video/webm']), 50 * 1048576, 'both'],
            default => [$img, 10 * 1048576, 'image'],
        };
    }

    /** Removes scripts, event handlers and external references from an SVG. */
    private function sanitizeSvg(string $svg): ?string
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
 