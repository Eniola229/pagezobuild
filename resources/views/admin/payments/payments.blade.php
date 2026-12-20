@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Payments')
@section('content')
<x-stats :items="$stats" />
<div class="card"><div class="card-body">
 <form class="row g-2 mb-3" method="GET">
  <div class="col-12 col-md-4"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Receipt number or customer email" aria-label="Search"></div>
  <div class="col-6 col-md-2"><select class="form-select" name="status" aria-label="Status"><option value="">Any status</option>@foreach (['paid','open','void'] as $s)<option @selected(request('status')===$s)>{{ $s }}</option>@endforeach</select></div>
  <div class="col-6 col-md-2"><input class="form-control" type="date" name="from" value="{{ request('from') }}" aria-label="From"></div>
  <div class="col-6 col-md-2"><input class="form-control" type="date" name="to" value="{{ request('to') }}" aria-label="To"></div>
  <div class="col-6 col-md-2 d-flex gap-2"><button class="btn btn-primary flex-fill" type="submit">Filter</button>@can('reports.export')<a class="btn btn-outline-secondary" href="{{ request()->fullUrlWithQuery(['export'=>'csv']) }}">CSV</a>@endcan</div>
 </form>
 @forelse ($invoices as $i)
  @if ($loop->first)<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Receipt</th><th>Customer</th><th>Status</th><th>Total</th><th>Refunded</th><th>Paid</th><th></th></tr></thead><tbody>@endif
  <tr><td>{{ $i->number ?? '-' }}</td><td>{{ $i->user?->name }}<div class="small text-body-secondary">{{ $i->user?->email }}</div></td><td>{{ $i->status }}</td><td>{{ \App\Support\Money::usd($i->total_cents) }}</td><td>{{ $i->refunded_cents ? \App\Support\Money::usd($i->refunded_cents) : '-' }}</td><td>{{ $i->paid_at?->format('j M Y H:i') ?? '-' }}</td>
   <td class="text-end">@can('payments.refund')@if ($i->status === 'paid' && $i->amount_paid_cents > $i->refunded_cents)
     <form class="d-inline" method="POST" action="{{ route('admin.payments.refund', $i) }}" onsubmit="var r=prompt('Reason for the refund?');if(!r){return false}this.reason.value=r;return confirm('Refund {{ \App\Support\Money::usd($i->amount_paid_cents - $i->refunded_cents) }} to the customer?')">@csrf<input type="hidden" name="reason"><button class="btn btn-sm btn-outline-danger" type="submit">Refund</button></form>@endif @endcan</td></tr>
  @if ($loop->last)</tbody></table></div>@endif
 @empty<x-empty title="No payments yet" text="Paid invoices appear here after Bachs confirms them." />@endforelse
 {{ $invoices->links() }}
</div></div>
@endsection
