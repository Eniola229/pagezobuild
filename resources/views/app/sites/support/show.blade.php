@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Ticket: '.$ticket->subject)
@section('heading', 'Ticket')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <div>
                <h2 class="h5 mb-1">{{ $ticket->subject }}</h2>
                <div class="small text-body-secondary">{{ $ticket->name }} &lt;{{ $ticket->email }}&gt;@if($ticket->phone) · {{ $ticket->phone }}@endif · {{ $ticket->created_at?->format('d M Y H:i') }}</div>
            </div>
            <span class="badge {{ $ticket->status === 'open' ? 'bg-warning text-dark' : ($ticket->status === 'closed' ? 'bg-secondary' : 'bg-success') }}">{{ $ticket->status }}</span>
        </div>
        <p class="mt-3 mb-0" style="white-space:pre-wrap">{{ $ticket->body }}</p>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        @forelse ($ticket->replies as $reply)
            <div class="border rounded p-2 mb-2 {{ $reply->by_seller ? '' : 'bg-light' }}">
                <div class="small text-body-secondary">{{ $reply->author_name }} · {{ $reply->created_at?->format('d M H:i') }}</div>
                <div style="white-space:pre-wrap">{{ $reply->body }}</div>
            </div>
        @empty
            <p class="text-body-secondary small mb-0">No replies yet.</p>
        @endforelse
    </div>
</div>

<form method="POST" action="{{ route('app.sites.support.reply', [$site, $ticket]) }}" class="card mb-3">
    @csrf
    <div class="card-body">
        <label class="form-label d-block">Reply (sent to {{ $ticket->email }})</label>
        <textarea class="form-control" name="body" rows="4" maxlength="5000" required></textarea>
        <div class="d-flex gap-2 mt-2">
            <button class="btn btn-primary" type="submit">Send reply</button>
        </div>
    </div>
</form>

<form method="POST" action="{{ route('app.sites.support.close', [$site, $ticket]) }}">
    @csrf
    <button class="btn btn-outline-secondary" type="submit">{{ $ticket->status === 'closed' ? 'Reopen ticket' : 'Close ticket' }}</button>
    <a class="btn btn-outline-secondary" href="{{ route('app.sites.support', $site) }}">Back to inbox</a>
</form>
@endsection
