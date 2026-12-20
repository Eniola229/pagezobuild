@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Support')
@section('content')
<x-stats :items="$stats" />
<div class="d-flex flex-wrap gap-2 mb-3 align-items-center">
    <a class="btn btn-sm {{ $view === '' ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('admin.support.index') }}">All active</a>
    <a class="btn btn-sm {{ $view === 'mine' ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('admin.support.index', ['view' => 'mine']) }}">My chats</a>
    <a class="btn btn-sm {{ $view === 'unassigned' ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('admin.support.index', ['view' => 'unassigned']) }}">Unassigned</a>
    <span class="ms-auto text-body-secondary small">Average rating: <strong class="text-body">{{ $avgRating ? number_format($avgRating, 1).' / 5' : 'no ratings yet' }}</strong></span>
</div>
<div class="card"><div class="card-body">
  <form class="row g-2 mb-3" method="GET">
    <input type="hidden" name="view" value="{{ $view }}">
    <div class="col-12 col-md-4"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Search subject, name or email" aria-label="Search"></div>
    <div class="col-6 col-md-2"><select class="form-select" name="status" aria-label="Status"><option value="">Active</option>@foreach (['open' => 'Open', 'waiting_user' => 'Waiting on user', 'closed' => 'Closed'] as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-6 col-md-2"><select class="form-select" name="priority" aria-label="Priority"><option value="">Any priority</option>@foreach (\App\Models\SupportChat::PRIORITIES as $p)<option value="{{ $p }}" @selected(request('priority') === $p)>{{ ucfirst($p) }}</option>@endforeach</select></div>
    <div class="col-6 col-md-2"><select class="form-select" name="category" aria-label="Category"><option value="">Any category</option>@foreach (\App\Models\SupportChat::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected(request('category') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-6 col-md-2"><select class="form-select" name="agent" aria-label="Agent"><option value="any">Any agent</option><option value="none" @selected(request('agent') === 'none')>Unassigned</option>@foreach ($agents as $a)<option value="{{ $a->id }}" @selected(request('agent') === $a->id)>{{ $a->name }}</option>@endforeach</select></div>
    <div class="col-6 col-md-2"><select class="form-select" name="plan" aria-label="Plan"><option value="">Any plan</option>@foreach ($planOptions as $p)<option value="{{ $p->id }}" @selected((string) request('plan') === (string) $p->id)>{{ $p->name }}</option>@endforeach</select></div>
    <div class="col-6 col-md-2"><select class="form-select" name="rating" aria-label="Rating"><option value="">Any rating</option>@for ($i = 1; $i <= 5; $i++)<option value="{{ $i }}" @selected((string) request('rating') === (string) $i)>{{ $i }} star</option>@endfor</select></div>
    <div class="col-6 col-md-2"><input class="form-control" name="tag" value="{{ request('tag') }}" placeholder="Tag" aria-label="Tag"></div>
    <div class="col-6 col-md-2"><input class="form-control" type="date" name="from" value="{{ request('from') }}" aria-label="From"></div>
    <div class="col-6 col-md-2"><input class="form-control" type="date" name="to" value="{{ request('to') }}" aria-label="To"></div>
    <div class="col-12 col-md-4 d-flex gap-3 align-items-center">
      <div class="form-check mb-0"><input class="form-check-input" type="checkbox" name="unread" value="1" id="f-unread" @checked(request()->boolean('unread'))><label class="form-check-label" for="f-unread">Unread only</label></div>
      <div class="form-check mb-0"><input class="form-check-input" type="checkbox" name="files" value="1" id="f-files" @checked(request()->boolean('files'))><label class="form-check-label" for="f-files">Has files</label></div>
      <button class="btn btn-primary ms-auto" type="submit">Filter</button>
    </div>
  </form>
  @forelse ($chats as $c)
    @if ($loop->first)<div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Customer and subject</th><th>Agent</th><th>Status</th><th>Priority</th><th>Plan</th><th>Rating</th><th>Last message</th></tr></thead><tbody>@endif
    <tr>
      <td><a class="fw-semibold" href="{{ route('admin.support.show', $c) }}">{{ $c->subject }}</a>@if ($c->agent_unread > 0) <span class="badge bg-primary-subtle text-primary-emphasis">{{ $c->agent_unread }} new</span>@endif
        <div class="small text-body-secondary">{{ $c->user?->name ?? 'Deleted user' }} &middot; {{ $c->categoryLabel() }}@foreach (($c->tags ?? []) as $t) <span class="badge bg-secondary-subtle text-secondary-emphasis">{{ $t }}</span>@endforeach</div></td>
      <td>@if ($c->assignedAdmin)<span class="d-inline-flex align-items-center gap-2"><span class="rounded-circle bg-primary-subtle text-primary-emphasis d-inline-flex justify-content-center align-items-center" style="width:26px;height:26px;font-size:.75rem">{{ mb_strtoupper(mb_substr($c->assignedAdmin->name, 0, 1)) }}</span>{{ $c->assignedAdmin->name }}</span>@else<span class="text-body-secondary">Unassigned</span>@endif</td>
      <td><span class="badge {{ $c->status === 'closed' ? 'bg-secondary-subtle text-secondary-emphasis' : ($c->status === 'waiting_user' ? 'bg-warning-subtle text-warning-emphasis' : 'bg-success-subtle text-success-emphasis') }}">{{ $c->status === 'waiting_user' ? 'Waiting on user' : ucfirst($c->status) }}</span></td>
      <td><span class="badge {{ in_array($c->priority, ['urgent', 'high'], true) ? 'bg-danger-subtle text-danger-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">{{ ucfirst($c->priority) }}</span></td>
      <td>{{ $plans[$c->id] ?? '-' }}</td>
      <td>@if ($c->rating){{ $c->rating }} / 5@else - @endif</td>
      <td class="small">{{ ($c->last_message_at ?? $c->created_at)->diffForHumans() }}</td>
    </tr>
    @if ($loop->last)</tbody></table></div>@endif
  @empty
    <x-empty title="No conversations match" text="Try a different filter, or check back soon." />
  @endforelse
  {{ $chats->links() }}
</div></div>
@can('support.close')
<div class="card"><div class="card-body">
  <h2 class="h5">Support settings</h2>
  <form method="POST" action="{{ route('admin.support.settings') }}" class="row g-2 align-items-end">@csrf
    <div class="col-12 col-md-4"><label class="form-label" for="reopen_days">Customers can reopen a closed chat for (days)</label><input class="form-control" id="reopen_days" type="number" min="1" max="365" name="reopen_days" value="{{ $reopenDays }}"></div>
    <div class="col-auto"><button class="btn btn-primary" type="submit">Save</button></div>
  </form>
</div></div>
@endcan
@endsection
