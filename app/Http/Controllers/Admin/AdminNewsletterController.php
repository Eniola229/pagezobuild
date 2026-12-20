<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendNewsletterCampaign;
use App\Jobs\SendNewsletterDelivery;
use App\Mail\NewsletterMail;
use App\Models\BlogPost;
use App\Models\NewsletterCampaign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class AdminNewsletterController extends Controller
{
    public function preview(Request $request, BlogPost $post)
    {
        $this->authorize('blog.manage');

        return $this->mailable($post, $this->validated($request), $request);
    }

    public function test(Request $request, BlogPost $post)
    {
        $this->authorize('blog.manage');
        $mail = $this->mailable($post, $this->validated($request), $request);

        try {
            Mail::to($request->user()->email)->send($mail);
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['subject' => 'Test email failed: '.$e->getMessage()]);
        }

        return back()->withInput()->with('status', 'Test sent to '.$request->user()->email.'.');
    }

    public function send(Request $request, BlogPost $post)
    {
        $this->authorize('blog.manage');

        if ($post->status !== 'published') {
            return back()->withErrors(['subject' => 'Publish the post before sending it.']);
        }

        $campaign = NewsletterCampaign::create($this->validated($request) + [
            'blog_post_id' => $post->getKey(),
            'created_by' => $request->user()->getKey(),
        ]);

        SendNewsletterCampaign::dispatch($campaign);

        return back()->with('status', 'Newsletter queued. Refresh to follow progress.');
    }

    public function retry(NewsletterCampaign $campaign)
    {
        $this->authorize('blog.manage');

        // Failed ones, plus any stuck because a worker died.
        $campaign->deliveries()
            ->where(fn ($q) => $q->where('status', 'failed')
                ->orWhere(fn ($q) => $q->whereIn('status', ['pending', 'sending'])
                    ->where('updated_at', '<', now()->subHour())))
            ->eachById(function ($delivery) {
                $delivery->update(['status' => 'pending', 'error' => null]);
                SendNewsletterDelivery::dispatch($delivery->id);
            });

        return back()->with('status', 'Retry queued.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'subject' => ['required', 'string', 'max:190'],
            'intro' => ['nullable', 'string', 'max:1000'],
            'format' => ['required', 'in:full,excerpt'],
        ]);
    }

    private function mailable(BlogPost $post, array $data, Request $request): NewsletterMail
    {
        return new NewsletterMail($post, $data['subject'], $data['intro'] ?? null, $data['format'], $request->user());
    }
}
