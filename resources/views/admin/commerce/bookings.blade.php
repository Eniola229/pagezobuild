@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Bookings (all sites)')
@section('heading', 'Bookings across all sites')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<div class="card mb-3"><div class="card-body py-2">
    <div class="d-flex gap-2 flex-wrap">
        @foreach (['' => 'All', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'no_show' => 'No-show'] as $k => $label)
            <a class="btn btn-sm {{ $status === $k ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('admin.commerce.bookings', $k !== '' ? ['status' => $k] : []) }}">{{ $label }}</a>
        @endforeach
    </div>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>When</th><th>Site</th><th>Service</th><th>Customer</th><th>Deposit</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($bookings as $b)
                <tr>
                    <td class="text-nowrap">{{ $b->start_at->format('d M Y H:i') }}</td>
                    <td class="small">{{ $b->site?->slug }}</td>
                    <td>{{ $b->service?->name }}</td>
                    <td class="small">{{ $b->customer_name }}<br>{{ $b->customer_email }}</td>
                    <td>@if($b->deposit_minor > 0){{ \App\Support\SiteMoney::format($b->deposit_minor) }} {{ $b->deposit_paid ? '(paid)' : '(due)' }}@else - @endif</td>
                    <td><span class="badge {{ $b->status === 'confirmed' ? 'bg-success' : ($b->status === 'cancelled' ? 'bg-secondary' : 'bg-warning text-dark') }}">{{ str_replace('_', ' ', $b->status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-body-secondary">No bookings yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $bookings->links() }}</div>
</div>
@endsection
