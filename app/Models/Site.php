<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Site extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['theme' => 'array', 'settings' => 'array', 'published_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pages(): HasMany
    {
        return $this->hasMany(SitePage::class)->orderBy('sort_order');
    }

    public function domains(): HasMany
    {
        return $this->hasMany(SiteDomain::class);
    }

    public function storeProducts(): HasMany
    {
        return $this->hasMany(StoreProduct::class)->orderBy('sort_order');
    }

    public function storeCategories(): HasMany
    {
        return $this->hasMany(StoreCategory::class)->orderBy('sort_order');
    }

    public function newsletterSubscribers(): HasMany
    {
        return $this->hasMany(NewsletterSubscriber::class);
    }

    public function newsletterCampaigns(): HasMany
    {
        return $this->hasMany(SiteNewsletterCampaign::class)->orderByDesc('created_at');
    }

    public function aiMessages(): HasMany
    {
        return $this->hasMany(SiteAiMessage::class)->orderBy('created_at');
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function donationCampaigns(): HasMany
    {
        return $this->hasMany(DonationCampaign::class)->orderBy('sort_order');
    }

    public function deliveryZones(): HasMany
    {
        return $this->hasMany(DeliveryZone::class)->orderBy('sort_order');
    }

    public function bookingServices(): HasMany
    {
        return $this->hasMany(BookingService::class)->orderBy('sort_order');
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class)->orderBy('sort_order');
    }

    public function storeOrders(): HasMany
    {
        return $this->hasMany(StoreOrder::class)->orderByDesc('created_at');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class)->orderByDesc('start_at');
    }

    public function studioItems(): HasMany
    {
        return $this->hasMany(StudioItem::class)->orderByDesc('created_at');
    }

    public function discountCodes(): HasMany
    {
        return $this->hasMany(DiscountCode::class)->orderByDesc('created_at');
    }

    public function activeDomain(): ?SiteDomain
    {
        return $this->domains->firstWhere('status', 'active');
    }

    /** The public address of this site: custom domain if active, else {slug}.{primary domain}. */
    public function publicUrl(): string
    {
        $domain = $this->activeDomain();

        if ($domain) {
            return config('pagezo.scheme').'://'.$domain->host;
        }

        return config('pagezo.scheme').'://'.$this->slug.'.'.config('pagezo.primary_domain');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && $this->admin_status === 'active';
    }

    /** Merged settings with safe defaults. */
    public function setting(string $key, mixed $default = null): mixed
    {
        return ($this->settings ?? [])[$key] ?? $default;
    }

    /**
     * Only three site types have a backend (and seller integrations): store, services (bookings) and courses.
     * Every other type is front-end only: pages, contact form, newsletter sign-up, embeds.
     */
    public const BACKEND_TYPES = ['store' => 'store', 'services' => 'bookings', 'courses' => 'courses', 'giving' => 'donations'];

    /** Does this site have the given backend capability: store, bookings or courses? */
    public function supports(string $capability): bool
    {
        return (self::BACKEND_TYPES[$this->site_type] ?? null) === $capability;
    }

    public function hasBackend(): bool
    {
        return isset(self::BACKEND_TYPES[$this->site_type]);
    }

    /** Plain-words label: what the owner typed for "Something else", otherwise the type name. */
    public function kindLabel(): string
    {
        $kind = trim((string) $this->setting('site_kind', ''));
        if ($this->site_type === 'other' && $kind !== '') {
            return $kind;
        }

        return self::TYPE_LABELS[$this->site_type] ?? ucfirst((string) $this->site_type);
    }

    public const TYPE_LABELS = [
        'store' => 'Online store',
        'services' => 'Services and bookings',
        'courses' => 'Courses and digital products',
        'business' => 'Business website',
        'portfolio' => 'Portfolio or personal site',
        'giving' => 'NGO, charity or community',
        'linkinbio' => 'Link-in-Bio',
        'other' => 'Something else',
    ];

    public function whatsappNumber(): ?string
    {
        $n = preg_replace('/\D+/', '', (string) $this->setting('whatsapp_number'));

        return $n !== '' ? $n : null;
    }
}
