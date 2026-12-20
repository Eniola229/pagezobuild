@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Orders: '.$site->name)
@section('heading', 'Orders')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts />
@error('label')<div class="alert alert-danger">{{ $message }}</div>@enderror</div></div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.show', $site) }}">&larr; Site overview</a>
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.products', $site) }}">Shop</a>
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.store-setup.edit', $site) }}">Store settings</a>
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.orders.csv', $site) }}">Export CSV</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-3"><div class="text-body-secondary small">Paid + fulfilled</div><div class="h4 mb-0">{{ \App\Support\SiteMoney::symbol(\App\Support\SiteMoney::siteCurrency($site)) }}{{ number_format($totals['paid'] / 100, 2) }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-3"><div class="text-body-secondary small">Awaiting payment</div><div class="h4 mb-0">{{ \App\Support\SiteMoney::symbol(\App\Support\SiteMoney::siteCurrency($site)) }}{{ number_format($totals['pending'] / 100, 2) }}</div></div></div></div>
</div>

<div class="card mb-3"><div class="card-body py-2">
    <div class="d-flex gap-2 flex-wrap">
        @foreach (['' => 'All', 'pending' => 'Pending', 'paid' => 'Paid', 'fulfilled' => 'Fulfilled', 'cancelled' => 'Cancelled'] as $k => $label)
            <a class="btn btn-sm {{ $status === $k ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('app.sites.orders', array_merge([$site], $k !== '' ? ['status' => $k] : [])) }}">{{ $label }}</a>
        @endforeach
    </div>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Order</th><th>Buyer</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($orders as $o)
                <tr>
                    <td class="text-nowrap"><strong>{{ $o->reference() }}</strong><div class="small text-body-secondary">{{ $o->created_at?->format('d M Y H:i') }}</div></td>
                    <td class="small">{{ $o->customer_name }}<br>{{ $o->customer_email }}<br>{{ $o->customer_phone }}</td>
                    <td class="small">{{ collect($o->items)->map(fn ($i) => e($i['name']).' x'.($i['qty'] ?? 1))->implode('<br>') }}@if($o->zone_name)<br><span class="text-body-secondary">Deliver: {{ $o->zone_name }}</span>@endif</td>
                    <td class="text-nowrap">{{ \App\Support\SiteMoney::format($o->total_minor, $o->currency) }}<div class="small text-body-secondary">{{ $o->payment_method }}</div></td>
                    <td><span class="badge {{ $o->status === 'paid' || $o->status === 'fulfilled' ? 'bg-success' : ($o->status === 'cancelled' ? 'bg-secondary' : 'bg-warning text-dark') }}">{{ $o->status }}</span></td>
                    <td class="text-nowrap">
                        <form method="POST" action="{{ route('app.sites.orders.status', [$site, $o]) }}" class="d-inline">@csrf
                            <input type="hidden" name="status" value="{{ $o->status === 'paid' ? 'fulfilled' : 'paid' }}">
                            <button class="btn btn-sm btn-outline-primary" type="submit">{{ $o->status === 'paid' ? 'Mark fulfilled' : 'Mark paid' }}</button>
                        </form>
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('app.sites.orders.invoice', [$site, $o]) }}">Invoice</a>
                    </td>
                </tr>
                @if ($o->status !== 'pending' && $o->status !== 'cancelled' || $o->tracking_number)
                <tr><td colspan="6" class="small bg-body-tertiary">
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <strong>Shipping</strong>
                        @if ($o->shipping_carrier)<span class="text-body-secondary">{{ $o->shipping_carrier }}@if($o->shipping_address) to {{ $o->shipping_address }}@endif</span>@endif
                        @if ($o->tracking_number)
                            <span>Tracking <strong>{{ $o->tracking_number }}</strong>@if($o->tracking_carrier) ({{ strtoupper($o->tracking_carrier) }})@endif @if($o->tracking_status): {{ $o->tracking_status }}@endif</span>
                            @if ($u = \App\Services\Sites\CarrierShipping::trackingUrl($o->tracking_carrier, $o->tracking_number))<a href="{{ $u }}" target="_blank" rel="noopener">Open carrier page</a>@endif
                            @if (in_array($o->tracking_carrier, ['dhl', 'fedex'], true))<form method="POST" action="{{ route('app.sites.orders.tracking.refresh', [$site, $o]) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit">Check status</button></form>@endif
                            @if ($o->label_key)<a class="btn btn-sm btn-outline-secondary" href="{{ route('app.sites.orders.label.download', [$site, $o]) }}">Download label</a>@endif
                        @endif
                        @if (! $o->tracking_number && (str_starts_with((string) $o->shipping_carrier, 'DHL') || str_starts_with((string) $o->shipping_carrier, 'FedEx')))
                            <form method="POST" action="{{ route('app.sites.orders.label', [$site, $o]) }}" class="d-inline">@csrf<button class="btn btn-sm btn-primary" type="submit">Buy {{ str_starts_with((string) $o->shipping_carrier, 'DHL') ? 'DHL' : 'FedEx' }} label</button></form>
                        @endif
                        <form method="POST" action="{{ route('app.sites.orders.tracking', [$site, $o]) }}" class="d-inline-flex gap-1">@csrf
                            <select name="tracking_carrier" class="form-select form-select-sm" aria-label="Carrier"><option value="dhl" @selected($o->tracking_carrier === 'dhl')>DHL</option><option value="fedex" @selected($o->tracking_carrier === 'fedex')>FedEx</option><option value="other" @selected($o->tracking_carrier === 'other')>Other</option></select>
                            <input name="tracking_number" class="form-control form-control-sm" placeholder="Tracking number" value="{{ $o->tracking_number }}" required aria-label="Tracking number">
                            <button class="btn btn-sm btn-outline-secondary" type="submit">Save</button>
                        </form>
                    </div>
                </td></tr>
                @endif
            @empty
                <tr><td colspan="6" class="text-body-secondary">No orders{{ $status !== '' ? ' with this status' : '' }} yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $orders->links() }}</div>
</div>
@endsection
