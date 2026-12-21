<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\SiteFile;
use App\Models\SiteMedia;
use App\Models\StudioItem;
use App\Services\PlanLimits;
use App\Services\R2Storage;
use App\Services\StorageUsage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** "My creations" (everything made in the studio) and "Assets" (everything uploaded). */
class LibraryController extends Controller
{
    private const CREATION_TABS = [
        'all' => 'All', 'ads' => 'Ads videos', 'demo' => 'Demo videos', 'flyers' => 'Flyers', 'pictures' => 'Pictures', 'copy' => 'Ad copy',
    ];

    public function creations(Request $request)
    {
        $type = array_key_exists((string) $request->query('type'), self::CREATION_TABS) ? (string) $request->query('type') : 'all';
        $q = StudioItem::where('user_id', $request->user()->id)->where('status', '!=', 'draft');

        match ($type) {
            'ads' => $q->where('role', 'video_promo'),
            'demo' => $q->whereIn('role', ['screen_demo', 'demo_edit']),
            'flyers' => $q->where('role', 'flyer_generator'),
            'pictures' => $q->where('role', 'image_editor'),
            'copy' => $q->where('output_kind', 'text'),
            default => null,
        };

        return view('app.library.creations', [
            'items' => $q->latest()->paginate(24)->withQueryString(), 'tabs' => self::CREATION_TABS, 'type' => $type,
            'base' => rtrim((string) config('r2.public_url'), '/'),
        ]);
    }

    /** One download address for everything a person owns. */
    public function download(Request $request, string $kind, string $id, R2Storage $r2)
    {
        $model = ['creation' => StudioItem::class, 'media' => SiteMedia::class, 'file' => SiteFile::class][$kind] ?? abort(404);
        $item = $model::where('user_id', $request->user()->id)->findOrFail($id);
        $name = Str::limit(Str::slug((string) match ($kind) {
            'creation' => $item->prompt,
            'media' => $item->alt,
            'file' => pathinfo($item->name, PATHINFO_FILENAME),
        }), 60, '') ?: 'pagezo-download';

        if ($kind === 'creation' && $item->output_kind === 'text') {
            return response()->streamDownload(fn () => print($item->text), $name.'.txt', ['Content-Type' => 'text/plain; charset=UTF-8']);
        }
        abort_unless($item->r2_key && $r2->configured(), 404);

        return redirect()->away($r2->presignDownload($item->r2_key, $name.'.'.pathinfo($item->r2_key, PATHINFO_EXTENSION)));
    }

    public function assets(Request $request)
    {
        $user = $request->user();
        $type = in_array($request->query('type'), ['image', 'video', 'file'], true) ? $request->query('type') : 'image';
        $q = $type === 'file'
            ? SiteFile::where('user_id', $user->id)
            : SiteMedia::where('user_id', $user->id)->where('kind', $type);
        $items = $q->latest()->paginate(24)->withQueryString();

        $links = $type === 'file' ? [] : $items->getCollection()->mapWithKeys(fn ($i) => [$i->id => $i->url()])->all();

        return view('app.library.assets', [
            'items' => $items, 'links' => $links, 'type' => $type,
            'usedMb' => round(StorageUsage::bytes($user->id) / 1048576, 1), 'limitMb' => PlanLimits::get($user, 'storage_mb'),
        ]);
    }
}
