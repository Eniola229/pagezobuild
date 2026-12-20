@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'AI Usage')
@section('heading', 'AI Usage')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-2"><div class="card"><div class="card-body py-3"><div class="text-body-secondary small">Calls (filtered)</div><div class="h4 mb-0">{{ number_format($totals->calls) }}</div></div></div></div>
    <div class="col-6 col-lg-2"><div class="card"><div class="card-body py-3"><div class="text-body-secondary small">Credits spent</div><div class="h4 mb-0">{{ number_format($totals->credits) }}</div></div></div></div>
    <div class="col-6 col-lg-2"><div class="card"><div class="card-body py-3"><div class="text-body-secondary small">USD spent</div><div class="h4 mb-0">${{ number_format($totals->micro / 1000000, 4) }}</div></div></div></div>
    <div class="col-6 col-lg-3"><div class="card"><div class="card-body py-3"><div class="text-body-secondary small">Tokens in / out</div><div class="h4 mb-0">{{ number_format($totals->t_in) }} / {{ number_format($totals->t_out) }}</div></div></div></div>
    <div class="col-12 col-lg-3"><div class="card"><div class="card-body py-3"><div class="text-body-secondary small">This month by role</div>
        @foreach ($byRole as $r)<div class="small">{{ ($roles[$r->role]['label'] ?? $r->role) }}: {{ number_format($r->calls) }} calls, {{ number_format($r->credits) }} credits, ${{ number_format($r->micro / 1000000, 3) }}</div>@endforeach
        @if ($byRole->isEmpty())<div class="small text-body-secondary">No calls yet this month.</div>@endif
    </div></div></div>
</div>

<div class="card mb-3"><div class="card-body">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-12 col-md-3"><label class="form-label small" for="f-email">Customer email</label><input id="f-email" class="form-control form-control-sm" type="text" name="email" value="{{ $filters['email'] }}"></div>
        <div class="col-6 col-md-3"><label class="form-label small" for="f-role">Role</label>
            <select id="f-role" class="form-select form-select-sm" name="role"><option value="">All roles</option>@foreach ($roles as $k => $r)<option value="{{ $k }}" @selected($filters['role'] === $k)>{{ $r['label'] }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><label class="form-label small" for="f-status">Status</label>
            <select id="f-status" class="form-select form-select-sm" name="status"><option value="">All</option>@foreach (['reserved', 'success', 'failed'] as $s)<option value="{{ $s }}" @selected($filters['status'] === $s)>{{ $s }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><label class="form-label small" for="f-month">Month</label><input id="f-month" class="form-control form-control-sm" type="month" name="month" value="{{ $filters['month'] }}"></div>
        <div class="col-6 col-md-2"><button class="btn btn-sm btn-primary w-100" type="submit">Filter</button></div>
        <div class="col-6 col-md-2"><a class="btn btn-sm btn-outline-secondary w-100" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">Export CSV</a></div>
    </form>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>When</th><th>Customer</th><th>Role</th><th>Model</th><th>Status</th><th>Credits</th><th>Tokens</th><th>USD</th><th>What</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td class="text-nowrap">{{ $r->created_at?->format('d M H:i') }}</td>
                    <td>{{ $r->user?->email }}</td>
                    <td><span class="badge bg-light text-dark">{{ $r->role }}</span></td>
                    <td class="small">{{ $r->provider }}<br><code class="small">{{ $r->model?->model_id }}</code></td>
                    <td><span class="badge {{ $r->status === 'success' ? 'bg-success' : ($r->status === 'failed' ? 'bg-danger' : 'bg-secondary') }}">{{ $r->status }}</span>
                        @if ($r->error)<div class="small text-danger" title="{{ $r->error }}">{{ \Illuminate\Support\Str::limit($r->error, 80) }}</div>@endif</td>
                    <td>{{ $r->credits_spent }} / {{ $r->credits_reserved }}</td>
                    <td class="small">{{ number_format($r->tokens_in) }} / {{ number_format($r->tokens_out) }}</td>
                    <td class="small">${{ number_format($r->usd_micro_cost / 1000000, 4) }}</td>
                    <td class="small">{{ $r->summary }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-body-secondary">No AI usage yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $rows->links() }}</div>
</div>
@endsection
