<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\SiteMedia;
use App\Services\R2Storage;
use App\Services\Sites\HtmlClean;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The seller's own media library: pictures and videos uploaded straight to R2
 * with a presigned URL (same flow as the marketing media), then used anywhere
 * in the editor. Files belong to the customer and count against their
 * storage_mb and max_file_mb plan limits.
 */
class SiteMediaController extends Controller
{
    private const MIMES = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'image/svg+xml' => 'svg',
        'video/mp4' => 'mp4', 'video/webm' => 'webm',
    ];

    private const MAX_MB = 200;

    public function __construct(private readonly R2Storage $r2)
    {
    }

    public function index(Request $request, Site $site)
    {
        abort_unless($site->user_id === $request->user()->id, 404);

        return response()->json(['items' => SiteMedia::where('user_id', $request->user()->id)->latest()->limit(200)->get()
            ->map(fn (SiteMedia $m) => ['id' => $m->id, 'url' => $m->url(), 'kind' => $m->kind, 'alt' => $m->alt, 'size' => $m->size_bytes])->all()]);
    }

    public function presign(Request $request, Site $site)
    {
        abort_unless($site->user_id === $request->user()->id, 404);

        $data = $request->validate(['mime' => ['required', 'string'], 'size' => ['required', 'integer', 'min:1', 'max:'.(self::MAX_MB * 1048576)]]);

        if (! $this->r2->configured()) {
            return response()->json(['message' => 'Media storage (Cloudflare R2) is not connected yet. Ask the site owner to connect it.'], 422);
        }

        if (! isset(self::MIMES[$data['mime']])) {
            return response()->json(['message' => 'That file type is not allowed. Use JPG, PNG, WebP, GIF, SVG, MP4 or WebM.'], 422);
        }

        // Plan checks: single-file size and total storage used.
        $maxFileMb = max(1, \App\Services\PlanLimits::get($request->user(), 'max_file_mb'));
        if ($data['size'] > $maxFileMb * 1048576) {
            return response()->json(['message' => 'That file is bigger than your plan allows ('.$maxFileMb.' MB per file).'], 422);
        }
        $usedBytes = (int) SiteMedia::where('user_id', $request->user()->id)->sum('size_bytes');
        $storageMb = \App\Services\PlanLimits::get($request->user(), 'storage_mb');
        if ($usedBytes + $data['size'] > $storageMb * 1048576) {
            return response()->json(['message' => 'Your media storage is full ('.$storageMb.' MB on your plan). Delete some files or upgrade.'], 422);
        }

        $ext = self::MIMES[$data['mime']];
        $key = 'sites/'.$request->user()->id.'/media/'.Str::uuid().'.'.$ext;

        return response()->json(['key' => $key, 'url' => $this->r2->presignPut($key, $data['mime']), 'contentType' => $data['mime']]);
    }

    public function complete(Request $request, Site $site)
    {
        abort_unless($site->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'key' => ['required', 'string', 'max:500'],
            'alt' => ['nullable', 'string', 'max:255'],
            'width' => ['nullable', 'integer', 'min:1', 'max:20000'],
            'height' => ['nullable', 'integer', 'min:1', 'max:20000'],
        ]);

        $prefix = 'sites/'.$request->user()->id.'/media/';
        abort_unless(str_starts_with($data['key'], $prefix), 422, 'That file does not belong to your library.');

        $head = $this->r2->head($data['key']);
        if (! $head) {
            return response()->json(['message' => 'The upload did not arrive. Please try again.'], 422);
        }

        if (! isset(self::MIMES[$head['type']]) || $head['size'] > self::MAX_MB * 1048576) {
            $this->r2->delete($data['key']);

            return response()->json(['message' => 'That file type or size is not allowed. It was removed.'], 422);
        }

        if ($head['type'] === 'image/svg+xml') {
            $clean = HtmlClean::cleanSvg($this->r2->get($data['key']));
            if (! $clean) {
                $this->r2->delete($data['key']);

                return response()->json(['message' => 'This SVG could not be read safely.'], 422);
            }
            $this->r2->put($data['key'], $clean, 'image/svg+xml');
        }

        $media = SiteMedia::create([
            'user_id' => $request->user()->id, 'r2_key' => $data['key'], 'mime' => $head['type'], 'size_bytes' => $head['size'],
            'width' => $data['width'] ?? null, 'height' => $data['height'] ?? null, 'alt' => $data['alt'] ?? null,
            'kind' => str_starts_with($head['type'], 'video/') ? 'video' : 'image',
        ]);

        return response()->json(['item' => ['id' => $media->id, 'url' => $media->url(), 'kind' => $media->kind, 'alt' => $media->alt, 'size' => $media->size_bytes]]);
    }

    public function destroy(Request $request, Site $site, SiteMedia $media)
    {
        abort_unless($site->user_id === $request->user()->id, 404);
        abort_unless($media->user_id === $request->user()->id, 404);

        $this->r2->delete($media->r2_key);
        $media->delete();

        return response()->json(['ok' => true]);
    }
}
