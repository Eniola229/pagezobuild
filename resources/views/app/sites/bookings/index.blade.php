@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Bookings: '.$site->name)
@section('heading', 'Bookings')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.show', $site) }}">&larr; Site overview</a>
</div>

<div class="card mb-3">
    <div class="card-body">
        <h2 class="h5">Services</h2>
        <table class="table table-sm align-middle">
            <thead><tr><th>Service</th><th>Duration</th><th>Price</th><th>Deposit</th><th>Bookings</th><th>On?</th><th></th></tr></thead>
            <tbody>
            @forelse ($services as $s)
                <tr>
                    <td><strong>{{ $s->name }}</strong>@if($s->description)<div class="small text-body-secondary">{{ $s->description }}</div>@endif</td>
                    <td>{{ $s->duration_minutes }} min</td>
                    <td>{{ \App\Support\SiteMoney::format($s->price_minor, \App\Support\SiteMoney::siteCurrency($site)) }}</td>
                    <td>
                        <form method="POST" action="{{ route('app.sites.bookings.service', [$site, $s]) }}" class="d-flex gap-1">@csrf
                            <input class="form-control form-control-sm" style="width:70px" type="number" name="deposit_percent" value="{{ $s->deposit_percent }}" min="0" max="100">
                            <button class="btn btn-sm btn-outline-primary" type="submit">Save</button>
                        </form>
                    </td>
                    <td>{{ $s->bookings_count }}</td>
                    <td>
                        <form method="POST" action="{{ route('app.sites.bookings.service', [$site, $s]) }}">@csrf
                            <input type="hidden" name="active" value="{{ $s->active ? '0' : '1' }}">
                            <button class="btn btn-sm {{ $s->active ? 'btn-outline-warning' : 'btn-outline-success' }}" type="submit">{{ $s->active ? 'Turn off' : 'Turn on' }}</button>
                        </form>
                    </td>
                    <td>
                        <form method="POST" action="{{ route('app.sites.bookings.service-destroy', [$site, $s]) }}" onsubmit="return confirm('Remove {{ $s->name }}?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-body-secondary">No services yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        <form method="POST" action="{{ route('app.sites.bookings.store', $site) }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-12 col-md-3"><input class="form-control" name="name" maxlength="190" placeholder="Service name" required></div>
            <div class="col-6 col-md-2"><input class="form-control" type="number" name="duration_minutes" value="60" min="15" max="600" required title="Minutes"></div>
            <div class="col-6 col-md-2"><input class="form-control" type="number" step="0.01" name="price" placeholder="Price" required></div>
            <div class="col-6 col-md-2"><input class="form-control" type="number" name="deposit_percent" value="0" min="0" max="100" title="Deposit % (0 = full payment)"></div>
            <div class="col-6 col-md-2"><input class="form-control" type="number" name="buffer_minutes" value="0" min="0" title="Buffer between bookings"></div>
            <div class="col-6 col-md-1"><button class="btn btn-primary w-100" type="submit">Add</button></div>
        </form>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <h2 class="h5">Availability</h2>
        <form method="POST" action="{{ route('app.sites.bookings.rules', $site) }}">
            @csrf
            <div class="row g-2 align-items-end mb-2">
                @foreach ($days as $day)
                    <div class="col-6 col-md-2">
                        <label class="form-label small text-capitalize mb-1">{{ $day }}</label>
                        <div class="d-flex gap-1">
                            <input class="form-control form-control-sm" type="time" name="hours[{{ $day }}][]" value="{{ $rules['hours'][$day][0] ?? '' }}">
                            <input class="form-control form-control-sm" type="time" name="hours[{{ $day }}][]" value="{{ $rules['hours'][$day][1] ?? '' }}">
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="small text-body-secondary">Leave both times empty for a closed day.</p>
            <div class="row g-2 align-items-end">
                <div class="col-4 col-md-2"><label class="form-label small" for="f-slot">Slot step (min)</label><input id="f-slot" class="form-control" type="number" name="slot" value="{{ $rules['slot'] }}" min="15" max="240"></div>
                <div class="col-4 col-md-2"><label class="form-label small" for="f-lead">Minimum notice (hours)</label><input id="f-lead" class="form-control" type="number" name="lead" value="{{ $rules['lead'] }}" min="0" max="72"></div>
                <div class="col-8 col-md-3"><label class="form-label small" for="f-tz">Time zone</label><input id="f-tz" class="form-control" name="tz" value="{{ $rules['tz'] }}" maxlength="60"></div>
                <div class="col-12 col-md-5"><label class="form-label small" for="f-black">Closed dates (comma-separated, YYYY-MM-DD)</label><input id="f-black" class="form-control" name="blackouts" value="{{ implode(', ', $rules['blackouts']) }}"></div>
            </div>
            <button class="btn btn-primary mt-3" type="submit">Save availability</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h2 class="h5">Bookings</h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>When</th><th>Service</th><th>Customer</th><th>Deposit</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse ($bookings as $b)
                    <tr>
                        <td class="text-nowrap">{{ $b->start_at->timezone($rules['tz'])->format('d M, H:i') }}</td>
                        <td>{{ $b->service?->name }}</td>
                        <td class="small">{{ $b->customer_name }}<br>{{ $b->customer_email }}@if($b->customer_phone) · {{ $b->customer_phone }}@endif</td>
                        <td>@if($b->deposit_minor > 0){{ \App\Support\SiteMoney::format($b->deposit_minor, \App\Support\SiteMoney::siteCurrency($site)) }} {{ $b->deposit_paid ? '(paid)' : '(due)' }}@else - @endif</td>
                        <td><span class="badge {{ $b->status === 'confirmed' ? 'bg-success' : ($b->status === 'cancelled' ? 'bg-secondary' : 'bg-warning text-dark') }}">{{ str_replace('_', ' ', $b->status) }}</span></td>
                        <td class="text-nowrap">
                            <form method="POST" action="{{ route('app.sites.bookings.status', [$site, $b]) }}" class="d-flex gap-1">@csrf
                                <select class="form-select form-select-sm" name="status" style="width:auto">
                                    @foreach (['confirmed', 'completed', 'cancelled', 'no_show'] as $st)
                                        <option value="{{ $st }}" @selected($b->status === $st)>{{ str_replace('_', ' ', $st) }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-sm btn-outline-primary" type="submit">Set</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-body-secondary">No bookings yet. Add the "Booking" section in the editor so clients can book.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
