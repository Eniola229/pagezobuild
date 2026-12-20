@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Tracking and ad platforms')
@section('content')
<x-stats :items="$stats" />
<p class="text-body-secondary">This is for {{ config('pagezo.name') }}'s own website only, not for sellers' sites. Each important event goes from the browser and from the server with the same id, so the platform removes the duplicate. Visitors only get pixels after they accept marketing cookies. Credentials live in <code>.env</code>.</p>
<form method="POST" action="{{ route('admin.tracking.update') }}">@csrf @method('PUT')
@foreach ($services as $platform => $svc)
 @php $configured = $tracking->driver($platform)->configured(); @endphp
 <div class="card"><div class="card-header d-flex justify-content-between align-items-center"><h2 class="h5 mb-0">{{ $svc['label'] }}</h2>
  @if ($configured)<span class="form-check form-switch m-0"><input class="form-check-input" type="checkbox" id="en-{{ $platform }}" name="enabled[{{ $platform }}]" value="1" @checked(\App\Models\Setting::bool("tracking.$platform.enabled"))><label class="form-check-label" for="en-{{ $platform }}">On</label></span>@else<span class="badge bg-secondary">Not configured</span>@endif</div>
 @if ($configured)<div class="card-body"><div class="row">
  @foreach ($events as $event => $def)
   @php $name = $tracking->eventName($platform, $event); @endphp
   <div class="col-md-6"><div class="form-check mb-1"><input class="form-check-input" type="checkbox" id="ev-{{ $platform }}-{{ $event }}" name="events[{{ $platform }}][{{ $event }}]" value="1" @checked($name && $tracking->eventOn($platform, $event)) @disabled(! $name)>
    <label class="form-check-label" for="ev-{{ $platform }}-{{ $event }}">{{ $def['label'] }} <span class="small text-body-secondary">{{ $name ? ($platform === 'x' ? '(X event id set)' : $name) : '(no event id set)' }}{{ $def['server'] ? '' : ', browser only' }}</span></label></div></div>
  @endforeach</div>
  <button class="btn btn-sm btn-outline-secondary mt-2" type="submit" form="test-{{ $platform }}">Send a test event</button></div>@endif
 </div>
@endforeach
<button class="btn btn-primary" type="submit">Save</button>
</form>
@foreach (array_keys($services) as $platform)<form id="test-{{ $platform }}" method="POST" action="{{ route('admin.tracking.test') }}">@csrf<input type="hidden" name="platform" value="{{ $platform }}"></form>@endforeach
<div class="card mt-3"><div class="card-header d-flex justify-content-between"><h2 class="h5 mb-0">Delivery log</h2><form method="POST" action="{{ route('admin.tracking.retry') }}">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit">Retry failed</button></form></div><div class="card-body">
 @forelse ($log as $l)
  @if ($loop->first)<div class="table-responsive"><table class="table table-sm"><thead><tr><th>When</th><th>Event</th><th>Platform</th><th>Status</th><th>Tries</th><th>Error</th></tr></thead><tbody>@endif
  <tr><td class="text-nowrap">{{ $l->created_at->format('j M H:i') }}</td><td>{{ $l->internal_event }}</td><td>{{ $l->platform }}</td><td>{{ $l->status }}</td><td>{{ $l->attempts }}</td><td class="small">{{ \Illuminate\Support\Str::limit($l->error, 80) }}</td></tr>
  @if ($loop->last)</tbody></table></div>@endif
 @empty<x-empty title="Nothing sent yet" />@endforelse
</div></div>
@endsection
