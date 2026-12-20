<?php

namespace App\Support;

use App\Models\MediaAsset;
use Illuminate\Support\Facades\Cache;

/** Marketing pictures and videos. Every file lives on Cloudflare R2; nothing is stored on this server. */
class Media
{
    public static function flush(): void
    {
        Cache::forget('media.current');
    }

    /** @return array<string, array> slot => info */
    private static function all(): array
    {
        return Cache::rememberForever('media.current', function () {
            $base = config('r2.public_url');

            return MediaAsset::where('is_current', true)->get()->mapWithKeys(fn (MediaAsset $m) => [$m->slot => [
                'url' => $base.'/'.$m->r2_key.'?v='.$m->updated_at->timestamp,
                'kind' => $m->kind,
                'mime' => $m->mime,
                'alt' => $m->alt,
                'poster' => $m->poster_key ? $base.'/'.$m->poster_key.'?v='.$m->updated_at->timestamp : null,
            ]])->all();
        });
    }

    public static function get(string $slot): ?array
    {
        return config('r2.public_url') ? (self::all()[$slot] ?? null) : null;
    }

    public static function url(string $slot): ?string
    {
        return self::get($slot)['url'] ?? null;
    }
}
