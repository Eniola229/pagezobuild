<?php

namespace App\Services\Notifications;

use App\Mail\NotificationMail;
use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\BlogPost;
use App\Models\BookingService;
use App\Models\Course;
use App\Models\HelpArticle;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use App\Models\ProductReview;
use App\Models\Site;
use App\Models\SiteNewsletterCampaign;
use App\Models\StoreOrder;
use App\Models\StoreProduct;
use App\Models\StudioItem;
use App\Models\User;
use App\Services\Ai\CreditLedger;
use App\Support\SiteMoney;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Looks at one person's real data (sites, sales, orders, bookings, payments, plan, newsletters, studio, activity) and the
 * platform's own content (help articles, blog, newsletters), picks the single most worth-clicking thing that was not just
 * sent, and delivers it three ways at once: the bell, an email and a browser push. Every click lands back in the app.
 */
class NotificationEngine
{
    public function __construct(private readonly PushSender $push)
    {
    }

    /** @return array{checked:int, sent:int, skipped:int} */
    public function runAll(bool $force = false, ?string $onlyUserId = null): array
    {
        $out = ['checked' => 0, 'sent' => 0, 'skipped' => 0];

        User::query()
            ->whereNotNull('email_verified_at')
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'suspended'))
            ->when($onlyUserId, fn ($q) => $q->whereKey($onlyUserId))
            ->chunkById(200, function ($users) use (&$out, $force) {
                foreach ($users as $user) {
                    $out['checked']++;
                    try {
                        $sent = $this->runFor($user, $force);
                    } catch (\Throwable $e) {
                        report($e);
                        $sent = null;
                    }
                    $sent ? $out['sent']++ : $out['skipped']++;
                }
            }, 'id');

        return $out;
    }

    /** One run for one person. Returns the notification sent, or null when it is not their time yet. */
    public function runFor(User $user, bool $force = false): ?AppNotification
    {
        if (! $force && ! $this->mayNotify($user)) {
            return null;
        }

        $candidates = $this->candidates($user);
        $pick = $this->choose($user, $candidates);

        return $pick ? $this->deliver($user, $pick) : null;
    }

    // ---------------------------------------------------------------- timing

    private function mayNotify(User $user): bool
    {
        $cfg = config('notifications');

        try {
            $local = now($user->timezone ?: 'UTC');
        } catch (\Throwable) {
            $local = now();
        }
        $h = (int) $local->format('G');
        $from = (int) $cfg['quiet_from'];
        $to = (int) $cfg['quiet_to'];
        $quiet = $from > $to ? ($h >= $from || $h < $to) : ($h >= $from && $h < $to);
        if ($quiet && $from !== $to) {
            return false;
        }

        if ($user->notify_last_at && $user->notify_last_at->gt(now()->subMinutes((int) $cfg['min_gap_minutes']))) {
            return false;
        }

        return AppNotification::where('user_id', $user->id)->where('created_at', '>', now()->subDay())->count() < (int) $cfg['max_per_day'];
    }

    // ------------------------------------------------------------ choosing

    /** Highest score wins; types shown in the last few notifications sit out unless truly urgent. */
    private function choose(User $user, array $candidates): ?array
    {
        $recent = AppNotification::where('user_id', $user->id)->latest()->limit(40)->get(['type', 'ref', 'created_at']);
        $lastTypes = $recent->take((int) config('notifications.rotation'))->pluck('type')->all();
        $repeatCut = now()->subDays((int) config('notifications.repeat_days'));

        $best = null;
        $bestScore = -1;
        foreach ($candidates as $c) {
            $dupe = $recent->first(fn ($r) => $r->type === $c['type'] && (string) $r->ref === (string) $c['ref'] && $r->created_at->gt($repeatCut));
            if ($dupe) {
                continue;
            }
            $score = $c['priority'];
            if (in_array($c['type'], $lastTypes, true)) {
                if ($c['priority'] < 95) {
                    continue;
                }
                $score -= 30;
            }
            $score += random_int(0, 14);
            if ($score > $bestScore) {
                $best = $c;
                $bestScore = $score;
            }
        }

        return $best;
    }

    // ------------------------------------------------------------ delivery

    public function deliver(User $user, array $c): AppNotification
    {
        $n = AppNotification::create([
            'user_id' => $user->id, 'site_id' => $c['site_id'] ?? null, 'type' => $c['type'], 'source' => $c['source'] ?? 'system',
            'ref' => $c['ref'] ?? null, 'title' => Str::limit($c['title'], 185, ''), 'body' => Str::limit($c['body'], 500, ''),
            'url' => $c['url'], 'icon' => $c['icon'] ?? 'bell',
        ]);

        $user->forceFill(['notify_last_at' => now()])->save();

        // Browser push (instant, all subscribed browsers).
        if ($user->notify_browser) {
            try {
                if ($this->push->send($user, $n->title, $n->body, $n->goUrl(), $n->id) > 0) {
                    $n->forceFill(['pushed_at' => now()])->save();
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // Email, with its own slower rhythm so inboxes are not flooded.
        $emailGap = now()->subHours((int) config('notifications.email_gap_hours'));
        if ($user->notify_email && $user->email && (! $user->notify_last_email_at || $user->notify_last_email_at->lt($emailGap))) {
            try {
                Mail::to($user->email)->queue(new NotificationMail($user, $n, (string) ($c['cta'] ?? 'Open now')));
                $n->forceFill(['emailed_at' => now()])->save();
                $user->forceFill(['notify_last_email_at' => now()])->save();
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $n;
    }

    // ---------------------------------------------------------- candidates

    /** Everything worth saying to this person right now. */
    public function candidates(User $user): array
    {
        $out = [];
        $add = function (?array $c) use (&$out) {
            if ($c) {
                $out[] = $c;
            }
        };
        $safe = function (callable $fn) {
            try {
                $fn();
            } catch (\Throwable $e) {
                report($e);
            }
        };

        $first = Str::of((string) $user->name)->before(' ')->toString() ?: 'there';
        $sites = Site::where('user_id', $user->id)->where('admin_status', 'active')->orderBy('created_at')->limit(5)->get();

        $base = ['name' => $first, 'site' => '', 'count' => '', 'amount' => '', 'days' => ''];

        if ($sites->isEmpty()) {
            $add($this->topic('no_site', null, $base, 'none'));
        }

        foreach ($sites as $site) {
            $safe(function () use ($site, $user, $base, $add) {
                $v = $base + [];
                $v['site'] = $site->name;
                $this->siteCandidates($user, $site, $v, $add);
            });
        }

        $safe(fn () => $this->billingCandidates($user, $sites->first(), $base, $add));
        $safe(fn () => $this->studioCandidates($user, $sites->first(), $base, $add));
        $safe(fn () => $this->activityCandidates($user, $sites->first(), $base, $add));
        $safe(fn () => $this->contentCandidates($user, $add));

        // Always something to say.
        $add($this->topic('tip', $sites->first(), $base, 'tip:'.now()->format('Y-m-d-H')));

        return $out;
    }

    private function siteCandidates(User $user, Site $site, array $v, callable $add): void
    {
        $since = fn (string $type) => AppNotification::where('user_id', $user->id)->where('type', $type)->where('site_id', $site->id)->latest()->value('created_at') ?? now()->subDays(2);

        if (! $site->isPublished()) {
            $add($this->topic($site->published_at ? 'site_offline' : 'site_unpublished', $site, $v, 'site:'.$site->id));
        } elseif ($site->updated_at && $site->created_at && $site->created_at->lt(now()->subDays(2)) && $site->updated_at->diffInMinutes($site->created_at) < 2) {
            $add($this->topic('site_never_edited', $site, $v, 'site:'.$site->id));
        }

        if ($site->supports('store')) {
            $products = StoreProduct::where('site_id', $site->id)->count();
            if ($products === 0) {
                $add($this->topic('add_product', $site, $v, 'site:'.$site->id));
            }
            if (! $site->setting('pay_provider') && ! $site->setting('payment_ready')) {
                $add($this->topic('connect_payments', $site, $v, 'site:'.$site->id));
            }
            $paid = StoreOrder::where('site_id', $site->id)->whereIn('status', ['paid', 'fulfilled'])->where('paid_at', '>', $since('new_sale'));
            if (($n = (clone $paid)->count()) > 0) {
                $sum = (int) (clone $paid)->sum('total_minor');
                $add($this->topic('new_sale', $site, $v, 'sale:'.$site->id.':'.now()->format('Y-m-d'), ['count' => $n, 'amount' => SiteMoney::format($sum, SiteMoney::siteCurrency($site))]));
            }
            $waiting = StoreOrder::where('site_id', $site->id)->where('status', 'paid')->where('paid_at', '<', now()->subHours(6))->count();
            if ($waiting > 0) {
                $add($this->topic('orders_waiting', $site, $v, 'waiting:'.$site->id.':'.now()->format('Y-m-d'), ['count' => $waiting]));
            }
            if ($products > 0 && $site->isPublished() && ! StoreOrder::where('site_id', $site->id)->whereIn('status', ['paid', 'fulfilled'])->where('paid_at', '>', now()->subDays(7))->exists()) {
                $add($this->topic('no_sales', $site, $v, 'nosales:'.$site->id.':'.now()->format('o-W')));
            }
            $pending = ProductReview::where('site_id', $site->id)->where('status', 'pending')->count();
            if ($pending > 0) {
                $add($this->topic('unread_reviews', $site, $v, 'reviews:'.$site->id.':'.$pending, ['count' => $pending]));
            }
        }

        if ($site->supports('courses') && Course::where('site_id', $site->id)->count() === 0) {
            $add($this->topic('add_course', $site, $v, 'site:'.$site->id));
        }

        if ($site->supports('bookings')) {
            if (BookingService::where('site_id', $site->id)->count() === 0) {
                $add($this->topic('add_service', $site, $v, 'site:'.$site->id));
            }
            $new = Booking::where('site_id', $site->id)->where('created_at', '>', $since('new_booking'))->count();
            if ($new > 0) {
                $add($this->topic('new_booking', $site, $v, 'booking:'.$site->id.':'.now()->format('Y-m-d-H'), ['count' => $new]));
            }
            $soon = Booking::where('site_id', $site->id)->where('status', 'confirmed')->whereBetween('start_at', [now(), now()->addDays(2)])->count();
            if ($soon > 0) {
                $add($this->topic('upcoming_bookings', $site, $v, 'soon:'.$site->id.':'.now()->format('Y-m-d'), ['count' => $soon]));
            }
        }

        // Newsletter for this site's own subscribers.
        $subs = NewsletterSubscriber::where('site_id', $site->id)->whereNull('unsubscribed_at')->count();
        if ($subs > 0) {
            $campaigns = SiteNewsletterCampaign::where('site_id', $site->id);
            $lastSent = (clone $campaigns)->latest()->value('created_at');
            if (! $lastSent) {
                $add($this->topic('newsletter_first', $site, $v, 'site:'.$site->id, ['count' => $subs]));
            } elseif ($lastSent->lt(now()->subDays(14))) {
                $add($this->topic('newsletter_nudge', $site, $v, 'site:'.$site->id.':'.now()->format('o-W'), ['count' => $subs]));
            }
            $fresh = NewsletterSubscriber::where('site_id', $site->id)->where('created_at', '>', $since('new_subscribers'))->count();
            if ($fresh > 0) {
                $add($this->topic('new_subscribers', $site, $v, 'subs:'.$site->id.':'.now()->format('Y-m-d'), ['count' => $fresh]));
            }
        }
    }

    private function billingCandidates(User $user, ?Site $site, array $v, callable $add): void
    {
        $sub = $user->subscriptions()->latest()->first();
        if (! $sub) {
            if ($site) {
                $add($this->topic('upgrade', $site, $v, 'free:'.now()->format('o-W')));
            }

            return;
        }
        if ($sub->status === 'trialing' && $sub->trial_ends_at && $sub->trial_ends_at->between(now(), now()->addDays(3))) {
            $add($this->topic('trial_ending', $site, $v, 'trial:'.$sub->id, ['days' => max(1, (int) ceil(now()->diffInHours($sub->trial_ends_at) / 24))]));
        }
        if (in_array($sub->status, ['past_due', 'unpaid'], true)) {
            $add($this->topic('payment_problem', $site, $v, 'due:'.$sub->id.':'.now()->format('Y-m-d')));
        }
        if ($sub->status === 'active' && ! $sub->cancel_at_period_end && $sub->current_period_end && $sub->current_period_end->between(now(), now()->addDays(3))) {
            $add($this->topic('renewal_soon', $site, $v, 'renew:'.$sub->id.':'.$sub->current_period_end->format('Y-m-d'), ['days' => max(1, (int) ceil(now()->diffInHours($sub->current_period_end) / 24))]));
        }
    }

    private function studioCandidates(User $user, ?Site $site, array $v, callable $add): void
    {
        if (! StudioItem::where('user_id', $user->id)->exists()) {
            $add($this->topic('try_studio', $site, $v, 'never'));

            return;
        }
        $state = CreditLedger::state($user);
        if ($state['remaining'] > 0 && (int) now()->format('j') >= 20) {
            $add($this->topic('credits_unused', $site, $v, 'credits:'.now()->format('Y-m'), ['count' => $state['remaining']]));
        }
    }

    private function activityCandidates(User $user, ?Site $site, array $v, callable $add): void
    {
        $last = $user->last_login_at ?? $user->created_at;
        if ($last && $last->lt(now()->subDays(2))) {
            $add($this->topic('come_back', $site, $v, 'away:'.now()->format('Y-m-d'), ['days' => max(2, (int) $last->diffInDays(now()))]));
        }
    }

    /** Platform content brings its own headline: help articles, blog posts and our newsletters. */
    private function contentCandidates(User $user, callable $add): void
    {
        $sentRefs = AppNotification::where('user_id', $user->id)->whereIn('source', ['help', 'blog', 'newsletter'])->pluck('ref')->all();

        $article = HelpArticle::where('is_published', true)->inRandomOrder()->limit(25)->get()->first(fn ($a) => ! in_array('help:'.$a->id, $sentRefs, true));
        if ($article) {
            $add([
                'type' => 'help_article', 'source' => 'help', 'ref' => 'help:'.$article->id, 'priority' => 40, 'icon' => 'book-open',
                'title' => $article->title, 'body' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $article->body))), 160),
                'url' => url('/help/'.$article->slug), 'cta' => 'Read the article',
            ]);
        }

        $post = BlogPost::where('status', 'published')->where('published_at', '>', now()->subDays(30))->orderByDesc('published_at')->limit(10)->get()
            ->first(fn ($p) => ! in_array('blog:'.$p->id, $sentRefs, true) && ! in_array('news:'.$p->id, $sentRefs, true));
        if ($post) {
            $add([
                'type' => 'blog_post', 'source' => 'blog', 'ref' => 'blog:'.$post->id, 'priority' => 44, 'icon' => 'scroll-text',
                'title' => $post->title, 'body' => Str::limit((string) ($post->excerpt ?: trim(preg_replace('/\s+/', ' ', strip_tags((string) $post->body)))), 160),
                'url' => url('/blog/'.$post->slug), 'cta' => 'Read it now',
            ]);
        }

        $campaign = NewsletterCampaign::where('status', 'ready')->where('created_at', '>', now()->subDays(21))->latest()->first();
        if ($campaign && ! in_array('news:'.$campaign->blog_post_id, $sentRefs, true) && ! in_array('blog:'.$campaign->blog_post_id, $sentRefs, true)) {
            $p = BlogPost::find($campaign->blog_post_id);
            if ($p) {
                $add([
                    'type' => 'newsletter', 'source' => 'newsletter', 'ref' => 'news:'.$p->id, 'priority' => 46, 'icon' => 'mail',
                    'title' => $campaign->subject, 'body' => Str::limit((string) ($campaign->intro ?: $p->excerpt ?: trim(strip_tags((string) $p->body))), 160),
                    'url' => url('/blog/'.$p->slug), 'cta' => 'Read the newsletter',
                ]);
            }
        }
    }

    // -------------------------------------------------------------- topics

    /** Fill one of the pre-written hooks for a topic. */
    private function topic(string $type, ?Site $site, array $vars, string $ref, array $extra = []): ?array
    {
        $def = config('notification_topics.'.$type);
        if (! $def) {
            return null;
        }
        $vars = array_merge($vars, $extra);
        $items = $def['items'];
        // Same person + same day + same type always picks the same line, a new day picks another.
        $i = crc32($type.($vars['name'] ?? '').now()->format('Y-m-d-H')) % count($items);
        [$title, $body] = $items[$i];
        $replace = [];
        foreach ($vars as $k => $val) {
            $replace['{'.$k.'}'] = (string) $val;
        }

        return [
            'type' => $type, 'source' => 'system', 'ref' => $ref, 'priority' => $def['priority'], 'icon' => $def['icon'],
            'title' => strtr($title, $replace), 'body' => strtr($body, $replace),
            'url' => $this->urlFor($def['url'], $site), 'cta' => $def['cta'] ?? 'Open now',
            'site_id' => $site?->id,
        ];
    }

    private function urlFor(string $routeName, ?Site $site): string
    {
        if (str_starts_with($routeName, 'app.sites.') && $routeName !== 'app.sites.index') {
            return $site ? route($routeName, $site) : route('app.sites.index');
        }

        return route($routeName);
    }
}
