<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingService;
use App\Models\Site;
use App\Services\Sites\BookingSlots;
use Illuminate\Http\Request;

/** The seller's bookings: services, availability rules, and the bookings list. */
class BookingServiceController extends Controller
{
    use OwnsSite;

    public function index(Request $request, Site $site)
    {
        $this->own($request, $site);
        $this->requires($site, 'bookings');

        return view('app.sites.bookings.index', [
            'site' => $site,
            'services' => $site->bookingServices()->withCount('bookings')->get(),
            'bookings' => $site->bookings()->with('service')->limit(100)->get(),
            'rules' => BookingSlots::rules($site),
            'days' => BookingSlots::DAYS,
        ]);
    }

    public function storeService(Request $request, Site $site)
    {
        $this->own($request, $site);
        $this->requires($site, 'bookings');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:1000'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:600'],
            'buffer_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'deposit_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'active' => ['boolean'],
        ]);

        $site->bookingServices()->create([
            'name' => $data['name'], 'description' => $data['description'] ?? null,
            'duration_minutes' => $data['duration_minutes'], 'buffer_minutes' => $data['buffer_minutes'] ?? 0,
            'price_minor' => (int) round($data['price'] * 100), 'deposit_percent' => $data['deposit_percent'] ?? 0,
            'active' => (bool) ($data['active'] ?? true), 'sort_order' => $site->bookingServices()->count(),
        ]);

        return back()->with('status', 'Service added. Add the "Booking" section in the editor so clients can book.');
    }

    public function updateService(Request $request, Site $site, BookingService $service)
    {
        $this->own($request, $site);
        $this->requires($site, 'bookings');
        $this->belongs($site, $service);

        $data = $request->validate([
            'active' => ['boolean'],
            'deposit_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $service->forceFill([
            'active' => (bool) ($data['active'] ?? $service->active),
            'deposit_percent' => $data['deposit_percent'] ?? $service->deposit_percent,
        ])->save();

        return back()->with('status', 'Service saved.');
    }

    public function destroyService(Request $request, Site $site, BookingService $service)
    {
        $this->own($request, $site);
        $this->requires($site, 'bookings');
        $this->belongs($site, $service);

        if ($service->bookings()->where('start_at', '>', now())->exists()) {
            return back()->with('error', 'This service has upcoming bookings. Cancel them first.');
        }

        $service->delete();

        return back()->with('status', 'Service removed.');
    }

    public function saveRules(Request $request, Site $site)
    {
        $this->own($request, $site);
        $this->requires($site, 'bookings');

        $data = $request->validate([
            'hours' => ['required', 'array'],
            'hours.*' => ['nullable', 'array', 'size:2'],
            'hours.*.*' => ['nullable', 'date_format:H:i'],
            'slot' => ['required', 'integer', 'min:15', 'max:240'],
            'lead' => ['required', 'integer', 'min:0', 'max:72'],
            'blackouts' => ['nullable', 'string', 'max:2000'],
            'tz' => ['required', 'string', 'max:60'],
        ]);

        $hours = [];
        foreach (BookingSlots::DAYS as $day) {
            $w = $data['hours'][$day] ?? null;
            if (is_array($w) && isset($w[0], $w[1]) && $w[0] !== '' && $w[1] !== '') {
                $hours[$day] = [$w[0], $w[1]];
            } else {
                $hours[$day] = null; // closed
            }
        }

        $blackouts = array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', (string) ($data['blackouts'] ?? '')) ?: []), fn ($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)));

        $settings = $site->settings ?? [];
        $settings['booking'] = ['hours' => $hours, 'slot' => $data['slot'], 'lead' => $data['lead'], 'blackouts' => $blackouts, 'tz' => $data['tz']];
        $site->forceFill(['settings' => $settings])->save();

        return back()->with('status', 'Availability saved.');
    }

    public function bookingStatus(Request $request, Site $site, Booking $booking)
    {
        $this->own($request, $site);
        $this->requires($site, 'bookings');
        $this->belongs($site, $booking);

        $data = $request->validate(['status' => ['required', 'in:confirmed,completed,cancelled,no_show']]);
        $booking->forceFill(['status' => $data['status']])->save();

        return back()->with('status', 'Booking updated.');
    }
}
