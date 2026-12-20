<?php

namespace App\Services\Sites;

use App\Models\StoreOrder;
use App\Support\SiteMoney;

/**
 * Branded PDF invoices (seller's colours, their logo text, per-order number).
 * dompdf comes from Phase 1's composer list; when it is missing the caller
 * shows a friendly message instead of crashing.
 */
class InvoiceService
{
    public static function available(): bool
    {
        return class_exists(\Barryvdh\DomPDF\Facade\Pdf::class);
    }

    public static function pdf(StoreOrder $order): \Symfony\Component\HttpFoundation\Response
    {
        if (! self::available()) {
            abort(503, 'PDF support is not installed. Run: composer require barryvdh/laravel-dompdf');
        }

        $site = $order->site;
        $currency = $order->currency;
        $rows = collect((array) $order->items)->map(fn ($i) => [
            'name' => $i['name'].(! empty($i['options']) ? ' ('.collect($i['options'])->map(fn ($o) => $o['name'].': '.$o['choice'])->implode(', ').')' : ''),
            'qty' => (int) ($i['qty'] ?? 1),
            'price' => SiteMoney::format((int) $i['price_minor'], $currency),
            'line' => SiteMoney::format((int) $i['price_minor'] * (int) ($i['qty'] ?? 1), $currency),
        ]);

        $accent = $site->theme['color_accent'] ?? '#ff6b5b';
        $heading = $site->theme['color_heading'] ?? '#0f172a';

        $html = view('pdf.store-invoice', [
            'site' => $site, 'order' => $order, 'rows' => $rows,
            'accent' => $accent, 'heading' => $heading,
            'total' => SiteMoney::format($order->total_minor, $currency),
            'subtotal' => SiteMoney::format($order->subtotal_minor, $currency),
            'discount' => SiteMoney::format($order->discount_minor, $currency),
            'delivery' => SiteMoney::format($order->delivery_minor, $currency),
        ])->render();

        return \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)->download('invoice-'.$order->reference().'.pdf');
    }

    /** Instant payment link for an arbitrary amount (the "smart invoice" flow). */
    public static function paymentLink($site, string $label, int $amountMinor, string $email, string $reference): array
    {
        $order = new StoreOrder([
            'site_id' => $site->id, 'number' => 0, 'customer_name' => $label, 'customer_email' => $email,
            'items' => [], 'subtotal_minor' => $amountMinor, 'discount_minor' => 0, 'delivery_minor' => 0,
            'total_minor' => $amountMinor, 'currency' => SiteMoney::siteCurrency($site),
            'status' => 'pending', 'payment_method' => 'online', 'payment_ref' => $reference,
        ]);

        return app(CheckoutService::class)->start($site, $order);
    }
}
