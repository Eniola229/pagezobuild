<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TemplateController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('templates.manage');

        $search = trim((string) $request->query('q', ''));

        return view('admin.templates.index', [
            'templates' => SiteTemplate::query()
                ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%")
                    ->orWhere('key', 'like', "%{$search}%"))
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create()
    {
        $this->authorize('templates.manage');

        return view('admin.templates.edit', ['template' => null]);
    }

    public function store(Request $request)
    {
        $this->authorize('templates.manage');

        $data = $this->validated($request);
        $data['key'] = $this->uniqueKey($data['name'], SiteTemplate::class);
        $data['is_active'] = (bool) ($data['is_active'] ?? true);

        $template = SiteTemplate::create($data);

        return redirect()->route('admin.templates.edit', $template)->with('status', 'Template created.');
    }

    public function edit(SiteTemplate $template)
    {
        $this->authorize('templates.manage');

        return view('admin.templates.edit', ['template' => $template]);
    }

    public function update(Request $request, SiteTemplate $template)
    {
        $this->authorize('templates.manage');

        $data = $this->validated($request);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        $template->update($data);

        return back()->with('status', 'Template saved.');
    }

    public function destroy(SiteTemplate $template)
    {
        $this->authorize('templates.manage');

        $template->delete();

        return redirect()->route('admin.templates.index')->with('status', 'Template deleted.');
    }

    public function toggle(SiteTemplate $template)
    {
        $this->authorize('templates.manage');

        $template->forceFill(['is_active' => ! $template->is_active])->save();

        return response()->json([
            'is_active' => $template->is_active,
            'label' => $template->is_active ? 'Active' : 'Inactive',
        ]);
    }

    /** Presign — server signs a temporary R2 PUT URL. Browser PUTs directly to R2. */
    public function previewPresign(Request $request)
    {
        $this->authorize('templates.manage');

        $data = $request->validate([
            'mime' => ['required', 'string'],
            'size' => ['required', 'integer', 'max:52428800'], // 50 MB
            'name' => ['required', 'string', 'max:190'],
        ]);

        $isImage = str_starts_with($data['mime'], 'image/');
        $isVideo = str_starts_with($data['mime'], 'video/');
        abort_unless($isImage || $isVideo, 422, 'Only images and videos are allowed.');

        $ext = match (true) {
            $data['mime'] === 'image/jpeg' => 'jpg',
            $data['mime'] === 'image/png' => 'png',
            $data['mime'] === 'image/gif' => 'gif',
            $data['mime'] === 'image/webp' => 'webp',
            $data['mime'] === 'video/mp4' => 'mp4',
            $data['mime'] === 'video/webm' => 'webm',
            default => 'bin',
        };

        $r2Key = 'templates/'.Str::uuid().'.'.$ext;
        $disk = Storage::disk('r2');

        $signed = $disk->temporaryUploadUrl($r2Key, now()->addMinutes(15), [
            'ContentType' => $data['mime'],
        ]);

        return response()->json([
            'url' => $signed['url'],
            'r2_key' => $r2Key,
            'contentType' => $data['mime'],
        ]);
    }

    /** Complete — verify the object exists in R2, return the public URL + key. */
    public function previewComplete(Request $request)
    {
        $this->authorize('templates.manage');

        $data = $request->validate([
            'r2_key' => ['required', 'string', 'max:500'],
            'mime' => ['required', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:190'],
            'size' => ['required', 'integer', 'max:52428800'],
        ]);

        $disk = Storage::disk('r2');
        abort_unless($disk->exists($data['r2_key']), 422, 'Upload not found in storage. Please retry.');

        return response()->json([
            'preview_key' => $data['r2_key'],
            'preview_mime' => $data['mime'],
            'preview_url' => rtrim((string) config('r2.public_url'), '/').'/'.$data['r2_key'],
            'kind' => str_starts_with($data['mime'], 'video/') ? 'video' : 'image',
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'preview_key' => ['nullable', 'string', 'max:500'],
            'preview_mime' => ['nullable', 'string', 'max:100'],
            'theme' => ['nullable', 'string'],
            'pages' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $data['theme'] = $this->decodeJson($data['theme'] ?? null);
        $data['pages'] = $this->decodeJson($data['pages'] ?? null);

        return $data + [
            'description' => $data['description'] ?? null,
            'preview_key' => $data['preview_key'] ?? null,
            'preview_mime' => $data['preview_mime'] ?? null,
        ];
    }

    private function decodeJson(?string $raw): ?array
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function uniqueKey(string $name, string $class): string
    {
        $key = Str::slug($name) ?: 'template';
        $base = $key;
        $i = 2;
        while ($class::where('key', $key)->exists()) {
            $key = $base.'-'.$i++;
        }

        return $key;
    }
}