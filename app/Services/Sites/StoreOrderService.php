<?php

namespace App\Services\Sites;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\DeliveryZone;
use App\Models\DiscountCode;
use App\Models\ProductVariant;
use App\Models\ProtectedDownload;
use App\Models\Site;
use App\Models\SiteCustomer;
use App\Models\StoreOrder;
use App\Models\StoreProduct;
use App\Support\SiteMoney;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Places orders and settles them. One path for every way money arrives
 * (Paystack, Flutterwave, bank transfer, pay on delivery), so stock, protected
 * downloads, course enrolments and emails always behave the same.
 */
class StoreOrderService
{
    /** Validate the browser's basket server-side and create a pending order. */
    public function place(Site $site, array $data): array
    {
        $product = StoreProduct::where('site_id', $site->id)->where('id', $data['product_id'] ?? '')->first();
        if (! $product || ! $product->isAvailable()) {
            throw new \RuntimeException('That product is not available.');
        }

        // Price is always recomputed here; the browser's number is only display.
        $options = [];
        $total = $product->price_minor;
        $declared = collect($data['options'] ?? []);
        foreach ((array) ($product->options ?? []) as $opt) {
            $choice = $declared->firstWhere('name', $opt['name'] ?? '');
            $picked = $choice['choice'] ?? null;
            if ($picked === null) {
                continue;
            }
            $match = collect($opt['choices'] ?? [])->firstWhere('label', $picked);
            if (! $match) {
                continue; // ignore anything that is not a real choice
            }
            $delta = (int) ($match['delta_minor'] ?? 0);
            $total += $delta;
            $options[] = ['name' => $opt['name'], 'choice' => (string) $picked, 'delta_minor' => $delta];
        }

        // Variant: the exact buyable version the buyer picked (size / colour / bundle).
        $variant = null;
        if (! empty($data['variant_id'])) {
            $variant = ProductVariant::where('product_id', $product->id)->where('id', (string) $data['variant_id'])->first();
            if (! $variant || ! $variant->isAvailable()) {
                throw new \RuntimeException('That option is sold out.');
            }
            $total += $variant->price_delta_minor;
        }

        // Delivery: flat zones for everyone; live courier rates when the seller connected Shipbubble.
        $zoneName = null;
        $delivery = 0;
        $carrier = null;
        $shippingAddress = null;
        $addressCode = null;
        $shipCountry = $shipCity = $shipPostcode = null;
        if (! $product->is_digital) {
            $method = (string) ($data['shipping_method'] ?? '');
            $address = trim((string) ($data['address'] ?? ''));
            if (str_starts_with($method, 'zone:')) {
                $zone = DeliveryZone::where('site_id', $site->id)->where('id', substr($method, 5))->where('active', true)->first();
                if ($zone) {
                    $zoneName = $zone->name;
                    $delivery = $zone->fee_minor;
                }
            } elseif (str_starts_with($method, 'sb:') && $address !== '') {
                // Rates are recomputed here; the browser only picks the option id we offered.
                $quote = app(ShippingRates::class)->quote($site, [
                    'name' => $data['name'] ?? '', 'email' => $data['email'] ?? '',
                    'phone' => $data['phone'] ?? '', 'address' => $address,
                ], [
                    'name' => $product->name, 'description' => mb_substr((string) ($product->description ?? ''), 0, 120),
                    'amount_minor' => $total, 'weight_kg' => (float) ($site->setting('package_weight_kg') ?: 0.5),
                ]);
                $option = collect($quote['options'])->firstWhere('id', $method);
                if ($option) {
                    $carrier = $option['name'];
                    $delivery = $option['fee_minor'];
                    $shippingAddress = ($quote['formatted_address'] ?: null) ?? $address;
                    $addressCode = $quote['address_code'];
                }
            } elseif ((str_starts_with($method, 'dhl:') || str_starts_with($method, 'fx:')) && $address !== '') {
                // Re-quoted on the server; the browser only names the option we offered.
                $options = app(\App\Services\Sites\CarrierRates::class)->quote($site, [
                    'country' => (string) ($data['dest_country'] ?? ''), 'city' => (string) ($data['dest_city'] ?? ''), 'postcode' => (string) ($data['dest_postcode'] ?? ''),
                ], ['weight_kg' => (float) ($site->setting('package_weight_kg') ?: 0.5), 'length_cm' => (int) ($site->setting('package_length_cm') ?: 20), 'width_cm' => (int) ($site->setting('package_width_cm') ?: 20), 'height_cm' => (int) ($site->setting('package_height_cm') ?: 15)]);
                $option = collect($options)->firstWhere('id', $method);
                if ($option) {
                    $carrier = $option['name'];
                    $delivery = $option['fee_minor'];
                    $shippingAddress = $address.', '.trim(($data['dest_city'] ?? '').' '.($data['dest_postcode'] ?? '').' '.strtoupper((string) ($data['dest_country'] ?? '')));
                    $shipCountry = strtoupper((string) ($data['dest_country'] ?? ''));
                    $shipCity = (string) ($data['dest_city'] ?? '');
                    $shipPostcode = (string) ($data['dest_postcode'] ?? '');
                }
            } elseif ($method === '' && ($data['zone_id'] ?? '')) {
                // Older storefronts still send zone_id; keep working.
                $zone = DeliveryZone::where('site_id', $site->id)->where('id', $data['zone_id'])->where('active', true)->first();
                if ($zone) {
                    $zoneName = $zone->name;
                    $delivery = $zone->fee_minor;
                }
            }
        }

        $code = null;
        $discount = 0;
        if (trim((string) ($data['code'] ?? '')) !== '') {
            $code = DiscountCode::where('site_id', $site->id)->where('code', strtoupper(trim((string) $data['code'])))->first();
            if ($code && $code->usable()) {
                $discount = $code->apply($total);
            } else {
                $code = null;
            }
        }

        $qty = 1;
        if ($variant && $variant->stock !== null && $variant->stock < $qty) {
            throw new \RuntimeException('Only '.$variant->stock.' left in stock.');
        }
        if (! $variant && $product->stock !== null && $product->stock < $qty) {
            throw new \RuntimeException('Only '.$product->stock.' left in stock.');
        }

        $currency = SiteMoney::siteCurrency($site);

        return DB::transaction(function () use ($site, $product, $options, $total, $discount, $code, $zoneName, $delivery, $currency, $data, $qty, $variant, $carrier, $shippingAddress, $addressCode, $shipCountry, $shipCity, $shipPostcode) {
            $order = StoreOrder::create([
                'site_id' => $site->id,
                'number' => StoreOrder::nextNumber($site),
                'customer_name' => mb_substr(trim((string) $data['name']), 0, 190),
                'customer_email' => mb_substr(trim((string) ($data['email'] ?? '')), 0, 190) ?: null,
                'customer_phone' => mb_substr(trim((string) ($data['phone'] ?? '')), 0, 40) ?: null,
                'items' => [[
                    'product_id' => $product->id, 'name' => $product->name,
                    'price_minor' => $total, // product price plus the variant's delta
                    'qty' => $qty, 'options' => $options, 'digital' => $product->is_digital,
                    'variant_id' => $variant?->id, 'variant' => $variant?->name,
                    'sku' => $variant?->sku ?: $product->sku,
                ]],
                'subtotal_minor' => $total,
                'discount_minor' => $discount,
                'delivery_minor' => $delivery,
                'total_minor' => max(0, $total - $discount + $delivery),
                'currency' => $currency,
                'zone_name' => $zoneName,
                'shipping_carrier' => $carrier,
                'shipping_address' => $shippingAddress,
                'shipping_address_code' => $addressCode,
                'shipping_country' => $shipCountry,
                'shipping_city' => $shipCity,
                'shipping_postcode' => $shipPostcode,
                'discount_code' => $code?->code,
                'status' => 'pending',
                'payment_method' => $data['method'] ?? 'online',
                'review_token' => bin2hex(random_bytes(24)),
            ]);

            if ($code) {
                $code->increment('uses');
            }

            return $order;
        });
    }

    /** One-off order for a course purchase (same pipeline, digital item). */
    public function placeCourseOrder(Site $site, Course $course, array $data): StoreOrder
    {
        $currency = SiteMoney::siteCurrency($site);

        $code = null;
        $discount = 0;
        if (($typed = strtoupper(trim((string) ($data['code'] ?? '')))) !== '') {
            $code = DiscountCode::where('site_id', $site->id)->where('code', $typed)->first();
            if (! $code || ! $code->usable()) {
                throw new \RuntimeException('That discount code is not valid.');
            }
            $discount = $code->apply($course->price_minor);
        }

        return DB::transaction(function () use ($site, $course, $currency, $data, $code, $discount) {
            $code?->increment('uses');

            return StoreOrder::create([
                'site_id' => $site->id,
                'number' => StoreOrder::nextNumber($site),
                'customer_name' => mb_substr(trim((string) $data['name']), 0, 190),
                'customer_email' => mb_substr(trim((string) $data['email']), 0, 190),
                'customer_phone' => mb_substr(trim((string) ($data['phone'] ?? '')), 0, 40) ?: null,
                'items' => [['course_id' => $course->id, 'name' => $course->title, 'price_minor' => $course->price_minor, 'qty' => 1, 'options' => [], 'digital' => true]],
                'subtotal_minor' => $course->price_minor,
                'discount_minor' => $discount,
                'discount_code' => $code?->code,
                'delivery_minor' => 0,
                'total_minor' => max(0, $course->price_minor - $discount),
                'currency' => $currency,
                'status' => 'pending',
                'payment_method' => 'online',
            ]);
        });
    }

    /** Deposit for a booking: a mini-order so the same checkout pipeline settles it. */
    public function placeDepositOrder(Site $site, \App\Models\Booking $booking, \App\Models\BookingService $service, array $data): StoreOrder
    {
        $currency = SiteMoney::siteCurrency($site);

        return DB::transaction(function () use ($site, $booking, $service, $currency, $data) {
            $order = StoreOrder::create([
                'site_id' => $site->id,
                'number' => StoreOrder::nextNumber($site),
                'customer_name' => mb_substr(trim((string) $data['name']), 0, 190),
                'customer_email' => mb_substr(trim((string) $data['email']), 0, 190),
                'customer_phone' => mb_substr(trim((string) ($data['phone'] ?? '')), 0, 40) ?: null,
                'items' => [['name' => 'Deposit: '.$service->name.' ('.$booking->start_at->format('d M H:i').')', 'price_minor' => $booking->deposit_minor, 'qty' => 1, 'options' => [], 'digital' => false]],
                'subtotal_minor' => $booking->deposit_minor,
                'discount_minor' => 0,
                'delivery_minor' => 0,
                'total_minor' => $booking->deposit_minor,
                'currency' => $currency,
                'status' => 'pending',
                'payment_method' => 'online',
                'notes' => 'booking_deposit:'.$booking->id,
            ]);

            return $order;
        });
    }

    /** A gift: a mini-order so the seller's own payment provider settles it. */
    public function placeDonationOrder(Site $site, \App\Models\Donation $donation): StoreOrder
    {
        return DB::transaction(function () use ($site, $donation) {
            return StoreOrder::create([
                'site_id' => $site->id,
                'number' => StoreOrder::nextNumber($site),
                'customer_name' => mb_substr($donation->donor_name, 0, 190),
                'customer_email' => $donation->donor_email,
                'items' => [['name' => 'Donation to '.$site->name, 'price_minor' => $donation->amount_minor, 'qty' => 1, 'options' => [], 'digital' => false]],
                'subtotal_minor' => $donation->amount_minor,
                'discount_minor' => 0,
                'delivery_minor' => 0,
                'total_minor' => $donation->amount_minor,
                'currency' => $donation->currency,
                'status' => 'pending',
                'payment_method' => 'online',
                'notes' => 'donation:'.$donation->id,
            ]);
        });
    }

    /** Money arrived (provider verified or seller confirmed). Runs every side effect once. */
    public function markPaid(StoreOrder $order, string $provider, ?string $ref = null): void
    {
        if ($order->isPaid()) {
            return;
        }

        DB::transaction(function () use ($order, $provider, $ref) {
            $order->forceFill([
                'status' => 'paid', 'paid_at' => now(),
                'payment_provider' => $provider,
                'payment_ref' => $ref ?: ($order->payment_ref ?: 'manual'),
            ])->save();

            $site = $order->site;

            // Gift? Mark the donation received.
            if (str_starts_with((string) ($order->notes ?? ''), 'donation:')) {
                \App\Models\Donation::where('id', substr((string) $order->notes, 9))->where('site_id', $order->site_id)
                    ->update(['status' => 'paid', 'paid_at' => now()]);
            }

            // Booking deposit? Flip the booking, skip the store side effects.
            if (str_starts_with((string) ($order->notes ?? ''), 'booking_deposit:')) {
                $bookingId = substr((string) $order->notes, strlen('booking_deposit:'));
                \App\Models\Booking::where('id', $bookingId)->where('site_id', $site->id)->update(['deposit_paid' => true]);
            }

            foreach ((array) $order->items as $item) {
                // Stock: variant stock when the order named a variant, else product stock.
                if (! empty($item['product_id']) && empty($item['digital'])) {
                    if (! empty($item['variant_id'])) {
                        ProductVariant::where('id', $item['variant_id'])->whereNotNull('stock')
                            ->where('stock', '>=', (int) $item['qty'])->decrement('stock', (int) $item['qty']);
                    } else {
                        StoreProduct::where('id', $item['product_id'])->whereNotNull('stock')
                            ->where('stock', '>=', (int) $item['qty'])->decrement('stock', (int) $item['qty']);
                    }
                }

                // Protected download for digital products
                if (! empty($item['product_id']) && ! empty($item['digital'])) {
                    $product = StoreProduct::find($item['product_id']);
                    if ($product && ($mediaKey = $product->download_media_key)) {
                        ProtectedDownload::issue($site, $product->name, $mediaKey, null, $order->id, $product->id);
                    }
                }

                // Course enrolment with a ready-to-use student account
                if (! empty($item['course_id'])) {
                    $course = Course::find($item['course_id']);
                    if ($course && $order->customer_email) {
                        $customer = SiteCustomer::firstOrCreate(
                            ['site_id' => $site->id, 'email' => strtolower($order->customer_email)],
                            ['name' => $order->customer_name, 'password' => Str::random(12)]
                        );
                        CourseEnrollment::firstOrCreate(
                            ['site_customer_id' => $customer->id, 'course_id' => $course->id],
                            ['site_id' => $site->id, 'order_id' => $order->id, 'source' => 'purchase']
                        );
                    }
                }
            }
        });

        // Gifts have their own thank-you and seller emails.
        if (str_starts_with((string) ($order->notes ?? ''), 'donation:')) {
            $this->donationPaid($order);

            return;
        }

        // Emails (queued): buyer confirmation + seller notification.
        $site = $order->site;
        $lines = collect((array) $order->items)->map(fn ($i) => $i['name'].' x'.($i['qty'] ?? 1).' - '.SiteMoney::format((int) $i['price_minor'], $order->currency))->implode("\n");
        $reviewLine = $order->review_token && $order->customer_email
            ? "\n\nHappy with your order? Leave a review (it goes to the shop first):\n"
                .$site->publicUrl().'/r/'.$order->review_token
            : '';
        $summary = 'Order '.$order->reference()."\n".$lines."\nTotal: ".SiteMoney::format($order->total_minor, $order->currency)
            .($order->zone_name ? "\nDelivery: ".$order->zone_name : '')
            .($order->shipping_carrier ? "\nDelivery by: ".$order->shipping_carrier.($order->shipping_address ? ' to '.$order->shipping_address : '') : '')
            .$reviewLine;

        // Issue protected download links for digital items in the same email.
        $downloadLines = '';
        foreach (ProtectedDownload::where('order_id', $order->id)->get() as $d) {
            $downloadLines .= "\nYour download: ".$site->publicUrl().'/d/'.$d->token;
        }
        $summary .= $downloadLines;

        // Courses bought in this order.
        foreach ((array) $order->items as $item) {
            if (! empty($item['course_id']) && ($course = Course::find($item['course_id']))) {
                $summary .= "\nStart learning (".$course->title.'): '.$site->publicUrl().'/learn/'.$course->slug;
            }
        }

        if ($order->customer_email) {
            \App\Jobs\SendSiteEmail::dispatch(
                $site->id, $order->customer_email,
                'Your order '.$order->reference().' at '.$site->name,
                'Thank you for your order. Here is what you bought:',
                $summary,
                $site->setting('whatsapp_number') ? 'https://wa.me/'.$site->whatsappNumber() : null,
                'Questions? Message the shop'
            );
        }
        if ($sellerEmail = $site->user?->email) {
            Mail::to($sellerEmail)->queue(new \App\Mail\StorefrontMail(
                'New order '.$order->reference().' ('.SiteMoney::format($order->total_minor, $order->currency).')',
                'You have a new order on '.$site->name.':',
                $summary."\nBuyer: ".$order->customer_name.($order->customer_phone ? ' - '.$order->customer_phone : ''),
                null, null
            ));
        }
    }

    /** Download links for a paid digital order, for the thank-you page. */
    public function downloadLinks(StoreOrder $order): array
    {
        return ProtectedDownload::where('order_id', $order->id)->get()
            ->map(fn (ProtectedDownload $d) => ['label' => $d->label, 'url' => '/d/'.$d->token])->all();
    }

    /** Thank-you to the donor and a note to the organisation. Also used when a bank gift is confirmed by hand. */
    public function donationPaid(StoreOrder $order): void
    {
        $donation = \App\Models\Donation::where('id', substr((string) $order->notes, 9))->first();
        if ($donation) {
            $this->donationEmails($donation);
        }
    }

    public function donationEmails(\App\Models\Donation $donation): void
    {
        $site = $donation->site;
        $amount = SiteMoney::format($donation->amount_minor, $donation->currency);
        $thanks = trim((string) $site->setting('donation_thanks')) ?: 'Thank you. Your gift makes a real difference.';

        if ($donation->donor_email) {
            \App\Jobs\SendSiteEmail::dispatch(
                $site->id, $donation->donor_email,
                'Thank you for your gift to '.$site->name,
                $thanks,
                'Gift: '.$amount.($donation->campaign ? "\nFor: ".$donation->campaign->title : '').($donation->frequency === 'monthly' ? "\nWe will send you a friendly reminder each month." : '')."\nReference: ".substr($donation->id, 0, 8),
                $site->publicUrl(), 'Visit '.$site->name
            );
        }
        if ($sellerEmail = $site->user?->email) {
            Mail::to($sellerEmail)->queue(new \App\Mail\StorefrontMail(
                'New gift: '.$amount,
                'A gift just arrived on '.$site->name.':',
                'From: '.($donation->anonymous ? 'Anonymous (name hidden publicly): ' : '').$donation->donor_name.($donation->donor_email ? ' ('.$donation->donor_email.')' : '')."\nAmount: ".$amount.($donation->campaign ? "\nFor: ".$donation->campaign->title : '').($donation->message ? "\nMessage: ".$donation->message : ''),
                null, null
            ));
        }
    }
}
