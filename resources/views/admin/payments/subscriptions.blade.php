@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Subscriptions')
@section('content')
<x-stats :items="$stats" />
<div class="card"><div class="card-body">
 <form class="row g-2 mb-3" method="GET">
  <div class="col-12 col-md-3"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Customer email" aria-label="Search"></div>
  <div class="col-6 col-md-2"><select class="form-select" name="status" aria-label="Status"><option value="">Any status</option>@foreach (['trialing','active','past_due','canceled','expired','unpaid'] as $s)<option @selected(request('status')===$s)>{{ $s }}</option>@endforeach</select></div>
  <div class="col-6 col-md-2"><select class="form-select" name="plan" aria-label="Plan"><option value="">Any plan</option>@foreach ($plans as $p)<option value="{{ $p->id }}" @selected(request('plan')===$p->id)>{{ $p->name }}</option>@endforeach</select></div>
  <div class="col-6 col-md-2"><input class="form-control" type="date" name="from" value="{{ request('from') }}" aria-label="From"></div>
  <div class="col-6 col-md-1"><input class="form-control" type="date" name="to" value="{{ request('to') }}" aria-label="To"></div>
  <div class="col-12 col-md-2 d-flex gap-2"><button class="btn btn-primary flex-fill" type="submit">Filter</button>@can('reports.export')<a class="btn btn-outline-secondary" href="{{ request()->fullUrlWithQuery(['export'=>'csv']) }}">CSV</a>@endcan</div>
 </form>
 @forelse ($subs as $s)
  @if ($loop->first)<div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Customer</th><th>Plan</th><th>Period</th><th>Status</th><th>Price</th><th>Next payment</th><th>Started</th></tr></thead><tbody>@endif
  <tr><td><a href="{{ $s->user ? route('admin.customers.show', $s->user) : '#' }}">{{ $s->user?->name }}</a><div class="small text-body-secondary">{{ $s->user?->email }}</div></td><td>{{ $s->plan?->name }}{{ $s->source === 'admin' ? ' (given)' : '' }}</td><td>{{ $s->interval }}</td><td>{{ $s->label() }}</td><td>{{ \App\Support\Money::usd($s->amount_cents) }}</td><td>{{ $s->next_billed_at?->format('j M Y') ?? '-' }}</td><td>{{ $s->created_at->format('j M Y') }}</td></tr>
  @if ($loop->last)</tbody></table></div>@endif
 @empty<x-empty title="No subscriptions match" text="They appear here after the first checkout is completed." />@endforelse
 {{ $subs->links() }}
</div></div>
@endsection
