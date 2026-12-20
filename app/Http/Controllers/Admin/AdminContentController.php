<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Career;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterDelivery;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Admin CRUD for the platform blog and careers pages (public pages already exist). */
class AdminContentController extends Controller
{
    // ---- blog ------------------------------------------------------------------

    public function blogIndex()
    {
        $this->authorize('blog.manage');

        return view('admin.content.blog', [
            'posts' => BlogPost::orderByDesc('created_at')->paginate(20),
            'subscribers' => User::newsletterRecipients()->count(),
        ]);
    }

    public function blogEdit(BlogPost $post)
    {
        $this->authorize('blog.manage');

        return view('admin.content.blog-edit', [
            'post' => $post,
            'subscribers' => User::newsletterRecipients()->count(),
            'unsent' => User::newsletterRecipients()
                ->whereNotIn('id', NewsletterDelivery::where('blog_post_id', $post->getKey())->select('user_id'))
                ->count(),
            'campaigns' => NewsletterCampaign::where('blog_post_id', $post->getKey())
                ->withCount([
                    'deliveries as total_count',
                    'deliveries as sent_count' => fn ($q) => $q->where('status', 'sent'),
                    'deliveries as failed_count' => fn ($q) => $q->where('status', 'failed'),
                    'deliveries as skipped_count' => fn ($q) => $q->where('status', 'skipped'),
                ])
                ->latest()->get(),
        ]);
    }

    public function blogStore(Request $request)
    {
        $this->authorize('blog.manage');

        $data = $this->blogValidated($request);
        $data['slug'] = $this->uniqueSlug($data['title'], BlogPost::class);
        if (($data['status'] ?? 'draft') === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }
        $post = BlogPost::create($data);

        return redirect()->route('admin.content.blog.edit', $post)->with('status', 'Post created.');
    }

    public function blogUpdate(Request $request, BlogPost $post)
    {
        $this->authorize('blog.manage');

        $data = $this->blogValidated($request);
        if (($data['status'] ?? 'draft') === 'published' && ! $post->published_at) {
            $data['published_at'] = now();
        }
        $post->update($data);

        return back()->with('status', 'Post saved.');
    }

    public function blogDestroy(BlogPost $post)
    {
        $this->authorize('blog.manage');
        $post->delete();

        return redirect()->route('admin.content.blog')->with('status', 'Post deleted.');
    }
    // ---- careers -----------------------------------------------------------------

    public function careersIndex()
    {
        $this->authorize('careers.manage');

        return view('admin.content.careers', ['jobs' => Career::orderByDesc('created_at')->paginate(20)]);
    }

    public function careerStore(Request $request)
    {
        $this->authorize('careers.manage');

        $data = $this->careerValidated($request);
        $data['slug'] = $this->uniqueSlug($data['title'], Career::class);
        Career::create($data);

        return back()->with('status', 'Job created.');
    }

    public function careerUpdate(Request $request, Career $career)
    {
        $this->authorize('careers.manage');

        $career->update($this->careerValidated($request));

        return back()->with('status', 'Job saved.');
    }

    public function careerDestroy(Career $career)
    {
        $this->authorize('careers.manage');
        $career->delete();

        return back()->with('status', 'Job deleted.');
    }

    // ---- helpers -------------------------------------------------------------------

    private function blogValidated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'cover_key' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'in:draft,published'],
            'seo_title' => ['nullable', 'string', 'max:200'],
            'seo_description' => ['nullable', 'string', 'max:300'],
            'author' => ['nullable', 'string', 'max:120'],
        ]);

        // Blog bodies are platform copy by trusted admins: plain text in, escaped out.
        return [
            'title' => $data['title'], 'excerpt' => $data['excerpt'] ?? null, 'body' => $data['body'],
            'cover_key' => $data['cover_key'] ?? null, 'status' => $data['status'],
            'seo_title' => $data['seo_title'] ?? null, 'seo_description' => $data['seo_description'] ?? null,
            'author' => $data['author'] ?? null,
        ];
    }

    private function careerValidated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'department' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'employment_type' => ['nullable', 'string', 'max:60'],
            'description' => ['required', 'string'],
            'requirements' => ['nullable', 'string'],
            'how_to_apply' => ['nullable', 'string'],
            'is_open' => ['boolean'],
        ]);

        return $data + ['is_open' => (bool) ($data['is_open'] ?? false)];
    }

    private function uniqueSlug(string $title, string $class): string
    {
        $slug = Str::slug($title) ?: 'item';
        $base = $slug;
        $i = 2;
        while ($class::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function bodyPresign(Request $request)
    {
        $this->authorize('blog.manage');

        $data = $request->validate([
            'mime' => ['required', 'string'],
            'size' => ['required', 'integer', 'max:52428800'], // 50 MB
        ]);

        $isVideo = str_starts_with($data['mime'], 'video/');
        $isImage = str_starts_with($data['mime'], 'image/');
        abort_unless($isImage || $isVideo, 422, 'Only images and videos are allowed.');

        $disk = \Illuminate\Support\Facades\Storage::disk('r2');
        $ext = match (true) {
            $data['mime'] === 'image/jpeg' => 'jpg',
            $data['mime'] === 'image/png' => 'png',
            $data['mime'] === 'image/gif' => 'gif',
            $data['mime'] === 'image/webp' => 'webp',
            $data['mime'] === 'video/mp4' => 'mp4',
            $data['mime'] === 'video/webm' => 'webm',
            default => 'bin',
        };
        $key = 'blog/'.Str::uuid().'.'.$ext;

        $url = $disk->temporaryUploadUrl($key, now()->addMinutes(15), [
            'ContentType' => $data['mime'],
        ]);

        return response()->json([
            'url' => $url['url'],
            'key' => $key,
            'contentType' => $data['mime'],
            'publicUrl' => $disk->url($key),
            'kind' => $isVideo ? 'video' : 'image',
        ]);
    }

    public function bodyComplete(Request $request)
    {
        $this->authorize('blog.manage');

        $data = $request->validate([
            'key' => ['required', 'string', 'max:500'],
        ]);

        // Nothing to persist — the key is already in the post body HTML.
        // We just return the public URL so the editor can insert it.
        return response()->json([
            'url' => \Illuminate\Support\Facades\Storage::disk('r2')->url($data['key']),
        ]);
    }
}
