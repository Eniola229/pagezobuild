<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\BookingService;
use App\Services\Sites\BookingSlots;
use App\Support\SiteResolver;
use Illuminate\Http\Request;

/** Buyer booking endpoints called by site-store.js on the published site. */
class BookingController extends Controller
{
    public function services(Request $request)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && $site->supports('bookings') && \App\Support\Feature::enabled('bookings', $site->user), 404);

        return response()->json([
            'services' => $site->bookingServices()->where('active', true)->get()->map(fn (BookingService $s) => [
                'id' => $s->id, 'name' => $s->name, 'description' => (string) ($s->description ?? ''),
                'duration_minutes' => (int) $s->duration_minutes, 'price_minor' => (int) $s->price_minor,
                'deposit_percent' => (int) $s->deposit_percent,
            ])->all(),
        ])->withHeaders(['Cache-Control' => 'no-store']);
    }

    public function slots(Request $request)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site, 404);

        $data = $request->validate([
            'service' => ['required', 'string'],
            'day' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        $service = BookingService::where('site_id', $site->id)->where('id', $data['service'])->where('active', true)->firstOrFail();

        return response()->json(['slots' => BookingSlots::forDay($site, $service, $data['day'])])
            ->withHeaders(['Cache-Control' => 'no-store']);
    }

    public function book(Request $request)
    {
        $site = SiteResolver::fromRequest($request);
        abort_unless($site && $site->supports('bookings') && \App\Support\Feature::enabled('bookings', $site->user), 404);

        $data = $request->validate([
            'service_id' => ['required', 'string'],
            'name' => ['required', 'string', 'max:190'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'day' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $service = BookingService::where('site_id', $site->id)->where('id', $data['service_id'])->where('active', true)->firstOrFail();

        $result = BookingSlots::reserve($site, $service, $data['day'], $data['time'], $data);
        if (! ($result['ok'] ?? false)) {
            return response()->json(['message' => $result['reason']], 409);
        }

        $booking = $result['booking'];

        // Deposit due: hand the buyer to the seller's payment page (or pay at the appointment).
        $depositDue = $booking->deposit_minor > 0 && ! $booking->deposit_paid;
        if ($depositDue && \App\Services\Sites\SellerKeys::provider($site)) {
            $orders = app(\App\Services\Sites\StoreOrderService::class);
            try {
                $order = $orders->placeDepositOrder($site, $booking, $service, [
                    'name' => $booking->customer_name, 'email' => $booking->customer_email, 'phone' => $booking->customer_phone,
                ]);

                $start = app(\App\Services\Sites\CheckoutService::class)->start($site, $order);
                if ($start['ok'] ?? false) {
                    return response()->json(['number' => 'BK-'.substr($booking->id, 0, 8), 'redirect' => $start['redirect'],
                        'message' => 'Pay your deposit to confirm the slot.']);
                }
            } catch (\Throwable) {
                // Fall through to pay-at-appointment.
            }
        }

        // Confirmation emails (queued).
        $when = $booking->start_at->timezone(\App\Services\Sites\BookingSlots::rules($site)['tz'])->format('D d M, H:i');
        \Illuminate\Support\Facades\Mail::to($booking->customer_email)->queue(new \App\Mail\StorefrontMail(
            'Your booking at '.$site->name,
            'You are booked in:',
            $service->name."\n".$when.($booking->deposit_minor > 0 ? "\nDeposit due: ".\App\Support\SiteMoney::format($booking->deposit_minor).' (pay at the appointment)' : ''),
            null, null
        ));
        if ($sellerEmail = $site->user?->email) {
            \Illuminate\Support\Facades\Mail::to($sellerEmail)->queue(new \App\Mail\StorefrontMail(
                'New booking: '.$service->name,
                'New booking on '.$site->name.':',
                $when."\n".$booking->customer_name.' ('.$booking->customer_email.')'.($booking->customer_phone ? ' '.$booking->customer_phone : ''),
                null, null
            ));
        }

        return response()->json(['number' => 'BK-'.substr($booking->id, 0, 8),
            'message' => $depositDue ? 'Your slot is held; pay the deposit at the appointment.' : null]);
    }
}
