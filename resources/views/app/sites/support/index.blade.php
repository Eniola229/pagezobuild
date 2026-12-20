@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Support: '.$site->name)
@section('heading', 'Support')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.show', $site) }}">&larr; Site overview</a>
</div>

<div class="card mb-3"><div class="card-body py-2">
    <div class="d-flex gap-2 flex-wrap">
        @foreach (['open' => 'Open', 'answered' => 'Answered', 'closed' => 'Closed'] as $k => $label)
            <a class="btn btn-sm {{ $status === $k ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('app.sites.support', array_merge([$site], $k !== 'open' ? ['status' => $k] : ['status' => 'open'])) }}">{{ $label }}</a>
        @endforeach
    </div>
</div></div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>From</th><th>Subject</th><th>Last reply</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($tickets as $ticket)
                <tr>
                    <td class="small">{{ $ticket->name }}<br>{{ $ticket->email }}</td>
                    <td>{{ $ticket->subject }}</td>
                    <td class="small">{{ $ticket->last_reply_at?->format('d M H:i') ?? '-' }}</td>
                    <td><span class="badge {{ $ticket->status === 'open' ? 'bg-warning text-dark' : ($ticket->status === 'closed' ? 'bg-secondary' : 'bg-success') }}">{{ $ticket->status }}</span></td>
                    <td><a class="btn btn-sm btn-outline-primary" href="{{ route('app.sites.support.show', [$site, $ticket]) }}">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-body-secondary">No tickets. Add the contact form to your site (editor: Contact section, switch on "with form").</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $tickets->links() }}</div>
</div>
@endsection
