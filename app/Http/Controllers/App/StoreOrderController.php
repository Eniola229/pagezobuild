<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\StoreOrder;
use App\Services\Sites\InvoiceService;
use App\Services\Sites\StoreOrderService;
use Illuminate\Http\Request;

/** The seller's orders: list, confirm bank/on-delivery payments, invoice PDFs, CSV. */
class StoreOrderController extends Controller
{
    use OwnsSite;

    public function index(Request $request, Site $site)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');

        $status = (string) $request->query('status', '');

        return view('app.sites.store.orders', [
            'site' => $site,
            'orders' => $site->storeOrders()
                ->when(in_array($status, ['pending', 'paid', 'fulfilled', 'cancelled'], true), fn ($q) => $q->where('status', $status))
                ->orderByDesc('created_at')->paginate(30)->withQueryString(),
            'status' => $status,
            'totals' => [
                'paid' => $site->storeOrders()->where('status', 'paid')->sum('total_minor') + $site->storeOrders()->where('status', 'fulfilled')->sum('total_minor'),
                'pending' => $site->storeOrders()->where('status', 'pending')->sum('total_minor'),
            ],
        ]);
    }

    /** Bank transfer / pay-on-delivery: the seller confirms the money themselves. */
    public function markPaid(Request $request, Site $site, StoreOrder $order, StoreOrderService $orders)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');
        $this->belongs($site, $order);

        $orders->markPaid($order, 'manual', 'seller-confirmed');

        return back()->with('status', 'Order '.$order->reference().' marked as paid. The buyer was emailed.');
    }

    public function status(Request $request, Site $site, StoreOrder $order)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');
        $this->belongs($site, $order);

        $data = $request->validate(['status' => ['required', 'in:pending,paid,fulfilled,cancelled']]);

        if ($data['status'] === 'paid' && ! $order->isPaid()) {
            app(StoreOrderService::class)->markPaid($order, 'manual', 'seller-confirmed');

            return back()->with('status', 'Marked paid (stock, downloads and emails handled).');
        }

        $order->forceFill(['status' => $data['status']])->save();

        return back()->with('status', 'Order updated.');
    }

    public function invoice(Site $order_site, StoreOrder $order)
    {
        // Invoice PDFs are downloaded from the dashboard by the owner.
        $site = $order_site;
        $request = request();
        $this->own($request, $site);
        $this->requires($site, 'store');
        $this->belongs($site, $order);

        return InvoiceService::pdf($order);
    }

    public function csv(Request $request, Site $site)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');

        return response()->streamDownload(function () use ($site) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['number', 'date', 'customer', 'email', 'phone', 'items', 'zone', 'total', 'currency', 'status', 'method']);
            $site->storeOrders()->orderByDesc('created_at')->chunk(200, function ($orders) use ($out) {
                foreach ($orders as $o) {
                    fputcsv($out, [
                        $o->reference(), $o->created_at?->toDateTimeString(), $o->customer_name, $o->customer_email, $o->customer_phone,
                        collect($o->items)->map(fn ($i) => $i['name'].' x'.($i['qty'] ?? 1))->implode('; '),
                        $o->zone_name, $o->total_minor / 100, $o->currency, $o->status, $o->payment_method,
                    ]);
                }
            });
            fclose($out);
        }, 'orders-'.$site->slug.'-'.now()->toDateString().'.csv', ['Content-Type' => 'text/csv']);
    }

    /** Buy a DHL or FedEx label for a paid order placed with that carrier. */
    public function label(Request $request, Site $site, StoreOrder $order)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');
        $this->belongs($site, $order);

        $r = app(\App\Services\Sites\CarrierShipping::class)->createLabel($site, $order);
        if (! $r['ok']) {
            return back()->withErrors(['label' => $r['reason']]);
        }
        $this->notifyTracking($site, $order->fresh());

        return back()->with('status', 'Label created. Tracking number '.$r['tracking'].'. The buyer was emailed.');
    }

    /** Add or change a tracking number by hand (any carrier). */
    public function tracking(Request $request, Site $site, StoreOrder $order)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');
        $this->belongs($site, $order);

        $data = $request->validate(['tracking_number' => ['required', 'string', 'max:80'], 'tracking_carrier' => ['required', 'in:dhl,fedex,other']]);
        $order->forceFill(['tracking_number' => trim($data['tracking_number']), 'tracking_carrier' => $data['tracking_carrier'], 'tracking_status' => null])->save();
        $this->notifyTracking($site, $order);

        return back()->with('status', 'Tracking saved and the buyer was emailed.');
    }

    public function refreshTracking(Request $request, Site $site, StoreOrder $order)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');
        $this->belongs($site, $order);

        $status = app(\App\Services\Sites\CarrierShipping::class)->refreshTracking($site, $order);

        return back()->with('status', $status ? 'Latest: '.$status : 'No update from the carrier yet.');
    }

    public function downloadLabel(Request $request, Site $site, StoreOrder $order)
    {
        $this->own($request, $site);
        $this->requires($site, 'store');
        $this->belongs($site, $order);
        abort_unless($order->label_key, 404);

        return redirect()->away(app(\App\Services\R2Storage::class)->presignGet($order->label_key, 5));
    }

    private function notifyTracking(Site $site, StoreOrder $order): void
    {
        if (! $order->customer_email || ! $order->tracking_number) {
            return;
        }
        $url = \App\Services\Sites\CarrierShipping::trackingUrl($order->tracking_carrier, $order->tracking_number);
        \Illuminate\Support\Facades\Mail::to($order->customer_email)->queue(new \App\Mail\StorefrontMail(
            'Your order '.$order->reference().' is on its way',
            'Good news from '.$site->name.': your order has shipped.',
            'Tracking number: '.$order->tracking_number.($order->tracking_carrier && $order->tracking_carrier !== 'other' ? ' ('.strtoupper($order->tracking_carrier).')' : ''),
            $url, $url ? 'Track your parcel' : null
        ));
    }
}
