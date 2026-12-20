@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Webhooks')
@section('content')
<x-stats :items="$stats" />
<div class="card"><div class="card-body">
 <form class="row g-2 mb-3" method="GET"><div class="col-md-4"><input class="form-control" name="type" value="{{ request('type') }}" placeholder="Event type, e.g. invoice" aria-label="Type"></div>
  <div class="col-md-3"><select class="form-select" name="status" aria-label="Status"><option value="">Any status</option>@foreach (['received','processing','processed','ignored','failed'] as $s)<option @selected(request('status')===$s)>{{ $s }}</option>@endforeach</select></div>
  <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Filter</button></div></form>
 @forelse ($events as $e)
  @if ($loop->first)<div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Received</th><th>Event</th><th>Status</th><th>Tries</th><th>Error</th><th></th></tr></thead><tbody>@endif
  <tr><td class="text-nowrap">{{ $e->received_at?->format('j M H:i:s') }}</td><td><a href="{{ route('admin.webhooks.show', $e) }}">{{ $e->type }}</a><div class="small text-body-secondary">{{ $e->event_id }}</div></td>
   <td><span class="badge {{ $e->status === 'failed' ? 'bg-danger-subtle text-danger-emphasis' : ($e->status === 'processed' ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis') }}">{{ $e->status }}</span></td><td>{{ $e->attempts }}</td><td class="small">{{ \Illuminate\Support\Str::limit($e->error, 90) }}</td>
   <td class="text-end">@can('webhooks.retry')<form class="d-inline" method="POST" action="{{ route('admin.webhooks.retry', $e) }}">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit">Retry</button></form>@endcan</td></tr>
  @if ($loop->last)</tbody></table></div>@endif
 @empty<x-empty title="No webhooks yet" text="Add the webhook address from Admin, Settings to your Bachs developer portal." />@endforelse
 {{ $events->links() }}
</div></div>
@endsection
