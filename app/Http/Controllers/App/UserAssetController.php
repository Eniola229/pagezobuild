<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\SiteFile;
use App\Models\SiteMedia;
use App\Services\PlanLimits;
use App\Services\R2Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The asset picker's back end. It is not tied to one website: a person's pictures and videos
 * (the same library the editor uses) plus their private files (PDF, zip, ebook...) are available
 * everywhere a form asks for an image, video or file.
 */
class UserAssetController extends Controller
{
    /** Private files people may attach to digital products and lessons. Never html/php/exe. */
    private const FILE_EXT = [
        'pdf' => 'application/pdf', 'zip' => 'application/zip', 'rar' => 'application/vnd.rar', '7z' => 'application/x-7z-compressed',
        'epub' => 'application/epub+zip', 'mobi' => 'application/x-mobipocket-ebook', 'mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'm4a' => 'audio/mp4',
        'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime',
        'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt' => 'application/vnd.ms-powerpoint', 'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'txt' => 'text/plain', 'csv' => 'text/csv',
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif',
    ];

    private const MAX_FILE_MB = 2048;

    public function __construct(private readonly R2Storage $r2)
    {
    }

    /** SiteMediaController only checks that the site belongs to the person, so a throw-away Site carrying their id is enough. */
    private function media(Request $request): array
    {
        return [app(SiteMediaController::class), new Site(['user_id' => $request->user()->id])];
    }

    public function index(Request $request)
    {
        return response()->json(['items' => SiteMedia::where('user_id', $request->user()->id)->latest()->limit(300)->get()
            ->map(fn (SiteMedia $m) => $this->mediaRow($m))->all()]);
    }

    private function mediaRow(SiteMedia $m): array
    {
        return ['id' => $m->id, 'key' => $m->r2_key, 'url' => $m->url(), 'kind' => $m->kind, 'alt' => $m->alt, 'size' => $m->size_bytes];
    }

    public function presign(Request $request)
    {
        [$c, $site] = $this->media($request);

        return $c->presign($request, $site);
    }

    public function complete(Request $request)
    {
        [$c, $site] = $this->media($request);
        $res = $c->complete($request, $site);
        $data = $res->getData(true);
        if (isset($data['item']['id'])) {
            $m = SiteMedia::find($data['item']['id']);
            if ($m) {
                $data['item'] = $this->mediaRow($m);

                return response()->json($data);
            }
        }

        return $res;
    }

    public function files(Request $request)
    {
        return response()->json(['items' => SiteFile::where('user_id', $request->user()->id)->latest()->limit(300)->get()
            ->map(fn (SiteFile $f) => ['id' => $f->id, 'key' => $f->r2_key, 'name' => $f->name, 'size' => $f->size_bytes])->all()]);
    }

    public function filePresign(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mime' => ['nullable', 'string', 'max:100'],
            'size' => ['required', 'integer', 'min:1', 'max:'.(self::MAX_FILE_MB * 1048576)],
        ]);
        $user = $request->user();

        if (! $this->r2->configured()) {
            return response()->json(['message' => 'File storage (Cloudflare R2) is not connected yet. Please contact support.'], 422);
        }

        $ext = strtolower(pathinfo($data['name'], PATHINFO_EXTENSION));
        if (! isset(self::FILE_EXT[$ext])) {
            return response()->json(['message' => 'That file type is not allowed. Use PDF, ZIP, EPUB, MP3, MP4, Word, Excel, PowerPoint, TXT or CSV.'], 422);
        }

        $maxFileMb = max(1, PlanLimits::get($user, 'max_file_mb'));
        if ($data['size'] > $maxFileMb * 1048576) {
            return response()->json(['message' => 'That file is bigger than your plan allows ('.$maxFileMb.' MB per file).'], 422);
        }
        $used = (int) SiteMedia::where('user_id', $user->id)->sum('size_bytes') + (int) SiteFile::where('user_id', $user->id)->sum('size_bytes');
        $storageMb = PlanLimits::get($user, 'storage_mb');
        if ($used + $data['size'] > $storageMb * 1048576) {
            return response()->json(['message' => 'Your storage is full ('.$storageMb.' MB on your plan). Delete some files or upgrade.'], 422);
        }

        $type = self::FILE_EXT[$ext];
        $key = 'sites/'.$user->id.'/files/'.Str::uuid().'.'.$ext;

        return response()->json(['key' => $key, 'url' => $this->r2->presignPut($key, $type), 'contentType' => $type]);
    }

    public function fileComplete(Request $request)
    {
        $data = $request->validate(['key' => ['required', 'string', 'max:500'], 'name' => ['required', 'string', 'max:255']]);
        $user = $request->user();
        abort_unless(str_starts_with($data['key'], 'sites/'.$user->id.'/files/'), 422, 'That file does not belong to you.');

        $ext = strtolower(pathinfo($data['key'], PATHINFO_EXTENSION));
        $head = $this->r2->head($data['key']);
        if (! $head || ! isset(self::FILE_EXT[$ext])) {
            return response()->json(['message' => 'The upload did not arrive. Please try again.'], 422);
        }

        $file = SiteFile::firstOrCreate(['user_id' => $user->id, 'r2_key' => $data['key']], [
            'name' => Str::limit(preg_replace('/[^\p{L}\p{N} ._()-]/u', '', $data['name']) ?: 'file.'.$ext, 240, ''),
            'mime' => $head['type'] ?? self::FILE_EXT[$ext], 'size_bytes' => (int) $head['size'],
        ]);

        return response()->json(['item' => ['id' => $file->id, 'key' => $file->r2_key, 'name' => $file->name, 'size' => $file->size_bytes]]);
    }

    /** Does this key belong to the person? Used by every form that saves a picked asset. */
    public static function owns(string $key, string $userId): bool
    {
        return str_starts_with($key, 'sites/'.$userId.'/') && ! str_contains($key, '..');
    }
}
