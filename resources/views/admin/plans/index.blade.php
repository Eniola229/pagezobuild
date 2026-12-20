@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Plans')
@section('content')
<div class="card"><div class="card-header d-flex justify-content-between align-items-center"><h2 class="h5 mb-0">Plans (prices are in USD)</h2>
  @can('plans.edit')<a class="btn btn-primary" href="{{ route('admin.plans.create') }}"><x-icon name="plus" /> New plan</a>@endcan</div>
<div class="card-body">
@forelse ($plans as $p)
  @if ($loop->first)<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Order</th><th>Plan</th><th>Monthly</th><th>Yearly</th><th>Trial</th><th>Subscribers</th><th>Ready to sell</th><th></th></tr></thead><tbody>@endif
  <tr><td>{{ $p->sort_order }}</td>
    <td>{{ $p->name }} @if($p->badge)<span class="badge bg-primary-subtle text-primary-emphasis">{{ $p->badge }}</span>@endif @unless($p->is_active)<span class="badge bg-secondary">off</span>@endunless @if($p->is_free)<span class="badge bg-info-subtle text-info-emphasis">free</span>@endif</td>
    <td>{{ $p->is_free ? 'Free' : \App\Support\Money::usd($p->monthlyCents()) }}</td>
    <td>{{ $p->is_free ? '-' : \App\Support\Money::usd($p->yearlyCents()) }}@if($p->hasYearlyDiscount()) <span class="small text-body-secondary">(-{{ $p->yearly_discount_percent }}%)</span>@endif</td>
    <td>{{ $p->trial_days ? $p->trial_days.' days' : '-' }}</td><td>{{ $counts[$p->id] ?? 0 }}</td>
    <td>@if($p->is_free)<span class="text-body-secondary">n/a</span>@else<span class="badge {{ $p->isSellable('month') ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis' }}">monthly {{ $p->isSellable('month') ? 'yes' : 'needs Bachs id' }}</span> <span class="badge {{ $p->isSellable('year') ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis' }}">yearly {{ $p->isSellable('year') ? 'yes' : 'needs Bachs id' }}</span>@endif</td>
    <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.plans.edit', $p) }}">{{ auth('admin')->user()->can('plans.edit') ? 'Edit' : 'View' }}</a></td></tr>
  @if ($loop->last)</tbody></table></div>@endif
@empty<x-empty title="No plans yet" text="Create the Free plan first, then the paid ones." />@endforelse
</div></div>
@endsection
