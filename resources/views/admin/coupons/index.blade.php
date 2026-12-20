@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Coupons')
@section('content')
<div class="card"><div class="card-header d-flex justify-content-between align-items-center"><h2 class="h5 mb-0">Coupons</h2><a class="btn btn-primary" href="{{ route('admin.coupons.create') }}"><x-icon name="plus" /> New coupon</a></div><div class="card-body">
@forelse ($coupons as $c)
 @if ($loop->first)<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Code</th><th>Discount</th><th>Used</th><th>Valid</th><th>Status</th><th></th></tr></thead><tbody>@endif
 <tr><td><code>{{ $c->code }}</code><div class="small text-body-secondary">{{ $c->name }}</div></td><td>{{ $c->summary() }}</td><td>{{ $c->times_redeemed }}{{ $c->max_redemptions ? ' / '.$c->max_redemptions : '' }}</td>
  <td>{{ $c->starts_at?->format('j M Y') ?? 'now' }} to {{ $c->ends_at?->format('j M Y') ?? 'no end' }}</td>
  <td><span class="badge {{ $c->is_active ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary' }}">{{ $c->is_active ? 'on' : 'off' }}</span></td>
  <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.coupons.edit', $c) }}">Edit</a></td></tr>
 @if ($loop->last)</tbody></table></div>@endif
@empty<x-empty title="No coupons yet" text="Make one to run a promotion."><a class="btn btn-primary" href="{{ route('admin.coupons.create') }}">New coupon</a></x-empty>@endforelse
</div></div>
@endsection
