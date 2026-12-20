<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\R2Storage;
use App\Support\SiteResolver;
use Illuminate\Http\Request;

/**
 * Protected delivery: /d/{token} hands out the file through a short-lived
 * presigned R2 URL, counts the download, and refuses when the limit or expiry
 * is reached. Tokens are 48 hex chars and single-purpose.
 */
class DownloadController extends Controller
{
    public function __construct(private readonly R2Storage $r2)
    {
    }

    public function show(Request $request, string $token)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && ($site->supports('store') || $site->supports('courses')), 404);

        $download = \App\Models\ProtectedDownload::where('site_id', $site->id)->where('token', $token)->firstOrFail();
        abort_unless($download->usable(), 410, 'This download link has expired. Ask the shop for a fresh one.');

        $download->increment('downloads');

        // Stream straight from R2 with a 10-minute presigned URL (no server bandwidth used).
        try {
            $url = $this->r2->presignGet($download->media_key, 10);
        } catch (\Throwable) {
            abort(503, 'The file storage is not reachable right now. Try again shortly.');
        }

        return redirect()->away($url);
    }
}
