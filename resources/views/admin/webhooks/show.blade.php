@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', $event->type)
@section('content')
<div class="card"><div class="card-body">
 <p><strong>Status:</strong> {{ $event->status }} &middot; <strong>Tries:</strong> {{ $event->attempts }} &middot; <strong>Received:</strong> {{ $event->received_at?->format('j M Y H:i:s') }}</p>
 @if ($event->error)<div class="alert alert-danger">{{ $event->error }}</div>@endif
 <pre class="small border rounded p-3" style="max-height:480px;overflow:auto">{{ json_encode($event->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
 <a class="btn btn-outline-secondary" href="{{ route('admin.webhooks.index') }}">Back</a>
</div></div>
@endsection
