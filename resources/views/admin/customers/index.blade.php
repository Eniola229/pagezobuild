@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Customers')
@section('content')
<x-stats :items="$stats" />
<div class="card"><div class="card-body">
  <form class="row g-2 mb-3" method="GET">
    <div class="col-12 col-md-4"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Search name or email" aria-label="Search"></div>
    <div class="col-6 col-md-2"><select class="form-select" name="status" aria-label="Status"><option value="">All statuses</option><option value="active" @selected(request('status')==='active')>Active</option><option value="suspended" @selected(request('status')==='suspended')>Suspended</option></select></div>
    <div class="col-6 col-md-2"><input class="form-control" type="date" name="from" value="{{ request('from') }}" aria-label="Joined from"></div>
    <div class="col-6 col-md-2"><input class="form-control" type="date" name="to" value="{{ request('to') }}" aria-label="Joined to"></div>
    <div class="col-6 col-md-2 d-flex gap-2"><button class="btn btn-primary flex-fill" type="submit">Filter</button>
      @can('reports.export')<a class="btn btn-outline-secondary" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">CSV</a>@endcan</div>
  </form>
  @forelse ($customers as $c)
    @if ($loop->first)<div class="table-responsive"><table class="table table-hover"><thead><tr>
      <th><x-sort col="name" label="Name" /></th><th><x-sort col="email" label="Email" /></th><th>Country</th><th><x-sort col="status" label="Status" /></th><th><x-sort col="created_at" label="Joined" /></th><th><x-sort col="last_login_at" label="Last login" /></th></tr></thead><tbody>@endif
    <tr><td><a href="{{ route('admin.customers.show', $c) }}">{{ $c->name }}</a></td><td>{{ $c->email }}@unless($c->email_verified_at) <span class="badge bg-warning-subtle text-warning-emphasis">unconfirmed</span>@endunless</td><td>{{ $c->country ?? '-' }}</td>
      <td><span class="badge {{ $c->status === 'active' ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">{{ $c->status }}</span></td>
      <td>{{ $c->created_at->format('j M Y') }}</td><td>{{ $c->last_login_at?->diffForHumans() ?? 'never' }}</td></tr>
    @if ($loop->last)</tbody></table></div>@endif
  @empty
    <x-empty title="No customers match" text="Try a different search or clear the filters." />
  @endforelse
  {{ $customers->links() }}
</div></div>
@endsection
