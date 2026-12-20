@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Overview')
@section('content')
@php
  $subs = \App\Models\Subscription::where('source', 'bachs');
  $mrr = (clone $subs)->whereIn('status', ['active', 'past_due'])->get()->sum(fn ($s) => $s->interval === 'year' ? intdiv($s->amount_cents, 12) : $s->amount_cents);
  $more = [
    'Active subscribers' => (clone $subs)->where('status', 'active')->count(),
    'Trials' => (clone $subs)->where('status', 'trialing')->count(),
    'MRR (USD)' => intdiv($mrr, 100),
    'Failed payments' => (clone $subs)->where('status', 'past_due')->count(),
  ];
  $items = \App\Support\LaunchChecklist::items();
  $left = collect($items)->where('ok', false)->count();
@endphp
<x-stats :items="$stats" />
<x-stats :items="$more" />
@if ($left)
<div class="card"><div class="card-header"><h2 class="h5 mb-0">Launch checklist: {{ count($items) - $left }} of {{ count($items) }} done</h2></div><div class="card-body">
  @foreach ($items as $i)<div class="d-flex gap-2 mb-2"><x-icon :name="$i['ok'] ? 'circle-check' : 'circle-x'" class="{{ $i['ok'] ? 'text-success' : 'text-danger' }} mt-1" /><div>{{ $i['label'] }}@unless($i['ok'])<div class="small text-body-secondary">{{ $i['hint'] }}@if($i['route']) <a href="{{ route($i['route']) }}">Open</a>@endif</div>@endunless</div></div>@endforeach
</div></div>
@endif
@endsection
