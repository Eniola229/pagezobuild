{{-- Store order invoice PDF (dompdf, inline styles only) --}}
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; color: #16213a; font-size: 12px; }
    h1 { font-size: 20px; margin: 0 0 4px; color: {{ $heading }}; }
    .muted { color: #64748b; font-size: 11px; }
    .band { background: {{ $accent }}; color: #fff; padding: 10px 14px; border-radius: 6px; margin-bottom: 18px; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th { text-align: left; background: {{ $heading }}; color: #fff; padding: 7px 9px; font-size: 11px; }
    td { padding: 7px 9px; border-bottom: 1px solid #e2e8f0; }
    .totals td { border: 0; padding: 3px 9px; }
    .totals .grand { font-weight: bold; font-size: 14px; color: {{ $heading }}; }
</style>
</head>
<body>
<div class="band"><strong>{{ $site->name }}</strong> - Invoice {{ $order->reference() }}</div>

<p>
    Date: {{ $order->created_at?->format('d M Y') }}<br>
    Billed to: {{ $order->customer_name }}@if($order->customer_email) ({{ $order->customer_email }})@endif
    @if($order->customer_phone)<br>Phone: {{ $order->customer_phone }}@endif
    @if($order->zone_name)<br>Delivery: {{ $order->zone_name }}@endif
</p>

<table>
    <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Line</th></tr></thead>
    <tbody>
    @foreach ($rows as $row)
        <tr><td>{{ $row['name'] }}</td><td>{{ $row['qty'] }}</td><td>{{ $row['price'] }}</td><td>{{ $row['line'] }}</td></tr>
    @endforeach
    </tbody>
</table>

<table class="totals" style="margin-top:14px; width:60%;">
    <tr><td>Subtotal</td><td style="text-align:right">{{ $subtotal }}</td></tr>
    @if ($order->discount_minor > 0)<tr><td>Discount{{ $order->discount_code ? ' ('.$order->discount_code.')' : '' }}</td><td style="text-align:right">-{{ $discount }}</td></tr>@endif
    @if ($order->delivery_minor > 0)<tr><td>Delivery ({{ $order->zone_name }})</td><td style="text-align:right">{{ $delivery }}</td></tr>@endif
    <tr class="grand"><td>Total</td><td style="text-align:right">{{ $total }}</td></tr>
</table>

<p class="muted" style="margin-top:22px">
    Status: {{ $order->status }}. Payment: {{ $order->payment_method }}{{ $order->payment_ref ? ' (ref '.$order->payment_ref.')' : '' }}.<br>
    Thank you for shopping with {{ $site->name }}.
</p>
</body>
</html>
