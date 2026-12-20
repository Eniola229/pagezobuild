@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Settings')
@section('content')
@php $s = fn ($k) => \App\Models\Setting::get('legal.'.$k); @endphp
<div class="row">
 <div class="col-lg-6">
  <div class="card"><div class="card-header"><h2 class="h5 mb-0">Launch checklist</h2></div><div class="card-body">
   @foreach ($checklist as $i)<div class="d-flex gap-2 mb-2"><x-icon :name="$i['ok'] ? 'circle-check' : 'circle-x'" class="{{ $i['ok'] ? 'text-success' : 'text-danger' }} mt-1" /><div>{{ $i['label'] }}@unless($i['ok'])<div class="small text-body-secondary">{{ $i['hint'] }}@if($i['route']) <a href="{{ route($i['route']) }}">Open</a>@endif</div>@endunless</div></div>@endforeach
  </div></div>
  <div class="card"><div class="card-header"><h2 class="h5 mb-0">Company details (for the legal pages)</h2></div><div class="card-body">
   <form method="POST" action="{{ route('admin.settings.company') }}" novalidate>@csrf @method('PUT')
    <x-field name="company_name" label="Company legal name" :value="$s('company_name')" />
    <x-field name="address" label="Company address" :value="$s('address')" />
    <x-field name="contact_email" label="Contact email for legal matters" type="email" :value="$s('contact_email')" />
    <x-field name="governing_law" label="Governing law (for example: the laws of Nigeria)" :value="$s('governing_law')" />
    @can('settings.edit')<button class="btn btn-primary" type="submit">Save</button>@endcan
   </form></div></div>
 </div>
 <div class="col-lg-6">
  <div class="card"><div class="card-header"><h2 class="h5 mb-0">Bachs (platform billing)</h2></div><div class="card-body">
   <p>Mode: <strong>{{ $bachsEnv }}</strong>. Keys set: <strong>{{ config('billing.bachs.secret_key') ? 'yes' : 'no' }}</strong>. Webhook secret set: <strong>{{ config('billing.bachs.webhook_secrets') ? 'yes' : 'no' }}</strong>.</p>
   <p class="mb-1">In the Bachs developer portal, add this webhook address and subscribe to: <code>checkout.completed</code>, <code>customer.subscription.created</code>, <code>customer.subscription.updated</code>, <code>customer.subscription.deleted</code>, <code>invoice.created</code>, <code>invoice.paid</code>, <code>invoice.payment_failed</code>, <code>refund.paid</code>.</p>
   <div class="input-group mb-2"><input class="form-control" readonly value="{{ $webhookUrl }}" id="wh"><button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('wh').value)">Copy</button></div>
   <p class="mb-0 small text-body-secondary">Last webhook received: {{ $lastWebhook?->received_at?->diffForHumans() ?? 'none yet' }}. Failed renewals keep access for {{ $grace }} days.</p>
  </div></div>
  <div class="card"><div class="card-header"><h2 class="h5 mb-0">Exchange rates</h2></div><div class="card-body">
   <p>Updated: <strong>{{ $rates->lastUpdated()?->diffForHumans() ?? 'never' }}</strong>{{ $rates->isStale() ? ' (out of date)' : '' }}. Fetched every day from the free Exchange Rate API. Used only to show prices in a customer's currency. Checkout is always in USD.</p>
   <p class="small text-body-secondary">Rates by <a href="{{ config('billing.exchange_rates.attribution_url') }}" target="_blank" rel="noopener">Exchange Rate API</a>.</p>
   @can('settings.edit')<form method="POST" action="{{ route('admin.settings.rates') }}">@csrf<button class="btn btn-outline-secondary" type="submit">Fetch rates now</button></form>@endcan
  </div></div>
  <div class="card"><div class="card-header"><h2 class="h5 mb-0">Connections</h2></div><div class="card-body">
   <p class="mb-2">Queue: {{ $queue['waiting'] }} waiting, {{ $queue['failed'] }} failed.</p>
   @can('settings.edit')<form method="POST" action="{{ route('admin.settings.r2') }}">@csrf<button class="btn btn-outline-secondary" type="submit">Test Cloudflare R2</button></form>@endcan
  </div></div> 
 </div>
</div>
@endsection
