<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use App\Models\ProductReview;
use App\Models\StoreOrder;
use App\Support\SiteResolver;
use Illuminate\Http\Request;

/**
 * Buyer engagement on the published site:
 *  - /r/{token}   leave a review (real buyers only: the token came with the paid-order email)
 *  - /_pz/reviews read published reviews for a product (the buy modal shows them)
 *  - /_pz/contact the contact form creates a support ticket for the seller
 *  - /_pz/subscribe  email newsletter signup (plan limit email_subscribers applies)
 */
class EngagementController extends Controller
{
    public function showReviewForm(Request $request, string $token)
    {
        $order = StoreOrder::where('review_token', $token)->where('status', 'paid')->firstOrFail();
        $site = $order->site;

        $product = collect((array) $order->items)->firstWhere('product_id');
        $already = ProductReview::where('order_id', $order->id)->exists();
        $body = '<div class="pz-page pz-page-narrow"><h1>Review your order</h1>';
        if ($already) {
            $body .= '<p>Thank you, your review was already received.</p>';
        } else {
            $body .= '<form method="POST" action="/r/'.e($token).'">'
                .'<label>Your name<input class="pz-input" name="name" required maxlength="190" value="'.e($order->customer_name).'"></label>'
                .'<label>Rating<select class="pz-input" name="rating" required><option value="5">5 - great</option><option value="4">4 - good</option><option value="3">3 - okay</option><option value="2">2 - poor</option><option value="1">1 - bad</option></select></label>'
                .'<label>Your review<textarea class="pz-input" name="body" rows="4" maxlength="1000" required placeholder="What did you buy and how was it?"></textarea></label>'
                .'<button class="pb-btn" type="submit">Send review</button></form>'
                .'<p class="pz-small">The shop checks reviews before they show publicly.</p>';
        }
        $body .= '</div>';

        return response(\App\Services\Sites\SiteRenderer::shell($site, 'Review', '', $body), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public function submitReview(Request $request, string $token)
    {
        $order = StoreOrder::where('review_token', $token)->where('status', 'paid')->firstOrFail();
        $site = $order->site;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body' => ['required', 'string', 'max:1000'],
        ]);

        if (! ProductReview::where('order_id', $order->id)->exists()) {
            $firstProduct = collect((array) $order->items)->firstWhere('product_id');
            ProductReview::create([
                'site_id' => $site->id,
                'product_id' => $firstProduct['product_id'] ?? null,
                'order_id' => $order->id,
                'author_name' => $data['name'],
                'rating' => (int) $data['rating'],
                'body' => $data['body'],
                'status' => 'pending',
            ]);
        }

        return redirect()->to('/r/'.$token);
    }

    /** Published reviews for one product (site-store.js buy modal). */
    public function reviews(Request $request)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && $site->supports('store'), 404);

        $data = $request->validate(['product' => ['required', 'string']]);
        $reviews = ProductReview::where('site_id', $site->id)
            ->where('product_id', $data['product'])->where('status', 'published')
            ->latest()->limit(10)->get(['author_name', 'rating', 'body']);

        return response()->json(['items' => $reviews->all()])->withHeaders(['Cache-Control' => 'no-store']);
    }

    /** Contact form -> support ticket for the seller (and admin inbox visibility). */
    public function contact(Request $request)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && \App\Support\Feature::enabled('forms', $site->user), 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'subject' => ['required', 'string', 'max:190'],
            'body' => ['required', 'string', 'max:3000'],
            'subscribe' => ['nullable', 'boolean'],
        ]);

        $ticket = \App\Models\SupportTicket::create([
            'site_id' => $site->id, 'name' => $data['name'], 'email' => $data['email'],
            'phone' => $data['phone'] ?? null, 'subject' => $data['subject'], 'body' => $data['body'],
            'status' => 'open',
        ]);

        if ($data['subscribe'] ?? false) {
            $this->subscribeQuietly($site, $data['email'], $data['name']);
        }

        \Illuminate\Support\Facades\Mail::to($site->user?->email)->queue(new \App\Mail\StorefrontMail(
            'New message from '.$site->name.': '.$data['subject'],
            $data['name'].' ('.$data['email'].') wrote:',
            $data['body'],
            null, null
        ));

        return response()->json(['ok' => true, 'message' => 'Message sent. We will reply by email.']);
    }

    /** Newsletter signup with the seller's plan limit. */
    public function subscribe(Request $request)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && \App\Support\Feature::enabled('forms', $site->user), 404);

        $data = $request->validate(['email' => ['required', 'email', 'max:190'], 'name' => ['nullable', 'string', 'max:190']]);

        $used = NewsletterSubscriber::where('site_id', $site->id)->whereNull('unsubscribed_at')->count();
        if (! \App\Services\PlanLimits::allows($site->user, 'email_subscribers', $used, 1)) {
            return response()->json(['message' => 'The mailing list is full right now. Try again later.'], 422);
        }

        $this->subscribeQuietly($site, $data['email'], $data['name'] ?? null);

        return response()->json(['ok' => true, 'message' => 'You are on the list.']);
    }

    private function subscribeQuietly($site, string $email, ?string $name): void
    {
        NewsletterSubscriber::updateOrCreate(
            ['site_id' => $site->id, 'email' => strtolower($email)],
            ['name' => $name, 'confirmed' => true, 'unsubscribed_at' => null, 'source' => 'site']
        );
    }
}
