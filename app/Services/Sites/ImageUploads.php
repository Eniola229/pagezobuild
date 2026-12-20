<?php

namespace App\Services\Sites;

use App\Services\R2Storage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/** Stores pictures a person picked in a normal file field (several at once) and returns their storage keys. */
class ImageUploads
{
    public function __construct(private readonly R2Storage $r2)
    {
    }

    public function configured(): bool
    {
        return $this->r2->configured();
    }

    /**
     * @param  array<int, UploadedFile|null>  $files
     * @return array<int, string> keys, in the order given; files that are not pictures are skipped
     */
    public function store(string $prefix, array $files, int $max = 8): array
    {
        $keys = [];
        foreach (array_slice(array_filter($files), 0, $max) as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid() || $file->getSize() > 8 * 1024 * 1024) {
                continue;
            }
            $ext = match ($file->getMimeType()) {
                'image/png' => 'png', 'image/webp' => 'webp', 'image/jpeg' => 'jpg', default => null,
            };
            if ($ext === null) {
                continue;
            }
            $key = rtrim($prefix, '/').'/'.Str::uuid().'.'.$ext;
            $this->r2->put($key, (string) file_get_contents($file->getRealPath()), (string) $file->getMimeType());
            $keys[] = $key;
        }

        return $keys;
    }

    public static function publicUrl(string $key): string
    {
        return rtrim((string) config('r2.public_url'), '/').'/'.$key;
    }
}
