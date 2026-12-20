@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Orders (all shops)')
@section('heading', 'Orders across all shops')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<div class="card mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-12 col-md-4"><label class="form-label small" for="f-q">Search buyer / reference</label><input id="f-q" class="form-control form-control-sm" name="q" value="{{ $q }}"></div>
        <div class="col-6 col-md-3"><label class="form-label small" for="f-status">Status</label>
            <select id="f-status" class="form-select form-select-sm" name="status"><option value="">All</option>@foreach (['pending', 'paid', 'fulfilled', 'cancelled'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ $s }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><button class="btn btn-sm btn-primary w-100" type="submit">Filter</button></div>
        <div class="col-6 col-md-3"><a class="btn btn-sm btn-outline-secondary w-100" href="{{ route('admin.commerce.orders.csv') }}">Export CSV (all)</a></div>
    </form>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Order</th><th>Site</th><th>Buyer</th><th>Total</th><th>Status</th><th>Payment</th></tr></thead>
            <tbody>
            @forelse ($orders as $o)
                <tr>
                    <td class="text-nowrap"><strong>{{ $o->reference() }}</strong><div class="small text-body-secondary">{{ $o->created_at?->format('d M Y H:i') }}</div></td>
                    <td class="small">{{ $o->site?->slug }}</td>
                    <td class="small">{{ $o->customer_name }}<br>{{ $o->customer_email }}</td>
                    <td class="text-nowrap">{{ \App\Support\SiteMoney::format($o->total_minor, $o->currency) }}</td>
                    <td><span class="badge {{ $o->status === 'paid' || $o->status === 'fulfilled' ? 'bg-success' : ($o->status === 'cancelled' ? 'bg-secondary' : 'bg-warning text-dark') }}">{{ $o->status }}</span></td>
                    <td class="small text-nowrap">{{ $o->payment_method }}{{ $o->payment_provider ? ' / '.$o->payment_provider : '' }}{{ $o->payment_ref ? '<br><code>'.e($o->payment_ref).'</code>' : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-body-secondary">No orders yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $orders->links() }}</div>
</div>
@endsection
