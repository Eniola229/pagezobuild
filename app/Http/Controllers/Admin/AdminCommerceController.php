<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Site;
use App\Models\StoreOrder;
use Illuminate\Http\Request;

/** Admin oversight of everything customers sell: all orders and bookings across all sites. */
class AdminCommerceController extends Controller
{
    public function orders(Request $request)
    {
        $this->authorize('websites.view');

        $q = trim((string) $request->query('q'));
        $status = (string) $request->query('status', '');

        $orders = StoreOrder::query()->with('site')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x
                ->where('customer_email', 'like', '%'.addcslashes($q, '%_\\').'%')
                ->orWhere('customer_name', 'like', '%'.addcslashes($q, '%_\\').'%')
                ->orWhere('payment_ref', 'like', '%'.addcslashes($q, '%_\\').'%')))
            ->when(in_array($status, ['pending', 'paid', 'fulfilled', 'cancelled'], true), fn ($w) => $w->where('status', $status))
            ->orderByDesc('created_at')->paginate(50)->withQueryString();

        return view('admin.commerce.orders', ['orders' => $orders, 'q' => $q, 'status' => $status]);
    }

    public function ordersCsv(Request $request)
    {
        $this->authorize('reports.export');

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['site', 'order', 'date', 'buyer', 'email', 'total_minor', 'currency', 'status', 'method', 'provider', 'ref']);
            StoreOrder::with('site')->orderByDesc('created_at')->chunk(500, function ($orders) use ($out) {
                foreach ($orders as $o) {
                    fputcsv($out, [$o->site?->slug, $o->reference(), $o->created_at?->toDateTimeString(), $o->customer_name,
                        $o->customer_email, $o->total_minor, $o->currency, $o->status, $o->payment_method, $o->payment_provider, $o->payment_ref]);
                }
            });
            fclose($out);
        }, 'all-orders-'.now()->toDateString().'.csv', ['Content-Type' => 'text/csv']);
    }

    public function bookings(Request $request)
    {
        $this->authorize('websites.view');

        $status = (string) $request->query('status', '');

        return view('admin.commerce.bookings', [
            'bookings' => Booking::query()->with('site', 'service')
                ->when(in_array($status, ['confirmed', 'completed', 'cancelled', 'no_show'], true), fn ($w) => $w->where('status', $status))
                ->orderByDesc('start_at')->paginate(50)->withQueryString(),
            'status' => $status,
        ]);
    }

    /** Platform-wide snapshot for the admin overview. */
    public static function snapshot(): array
    {
        return [
            'orders_paid' => StoreOrder::whereIn('status', ['paid', 'fulfilled'])->count(),
            'orders_pending' => StoreOrder::where('status', 'pending')->count(),
            'bookings_upcoming' => Booking::where('status', 'confirmed')->where('start_at', '>', now())->count(),
            'sites_live' => Site::where('status', 'published')->where('admin_status', 'active')->count(),
        ];
    }
}
