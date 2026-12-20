@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', $customer->name)
@section('content')
<div class="row">
  <div class="col-lg-6"><div class="card"><div class="card-header"><h2 class="h5 mb-0">Details</h2></div><div class="card-body">
    <dl class="row mb-0">
      <dt class="col-5">Email</dt><dd class="col-7">{{ $customer->email }}</dd>
      <dt class="col-5">Email confirmed</dt><dd class="col-7">{{ $customer->email_verified_at ? $customer->email_verified_at->format('j M Y H:i') : 'No' }}</dd>
      <dt class="col-5">Country</dt><dd class="col-7">{{ $customer->country ?? '-' }}</dd>
      <dt class="col-5">Currency</dt><dd class="col-7">{{ $customer->display_currency }}</dd>
      <dt class="col-5">Time zone</dt><dd class="col-7">{{ $customer->timezone }}</dd>
      <dt class="col-5">Joined</dt><dd class="col-7">{{ $customer->created_at->format('j M Y H:i') }}</dd>
      <dt class="col-5">Last login</dt><dd class="col-7">{{ $customer->last_login_at?->format('j M Y H:i') ?? 'never' }} {{ $customer->last_login_ip }}</dd>
      <dt class="col-5">Sign-in method</dt><dd class="col-7">{{ $customer->google_id ? 'Google' : 'Password' }}</dd>
      <dt class="col-5">Status</dt><dd class="col-7"><span class="badge {{ $customer->status === 'active' ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">{{ $customer->status }}</span></dd>
      @if ($customer->isSuspended())<dt class="col-5">Reason</dt><dd class="col-7">{{ $customer->suspension_reason }}</dd>@endif
      @if ($customer->sites_offline_at)<dt class="col-5">Websites</dt><dd class="col-7"><span class="badge bg-warning-subtle text-warning-emphasis">offline since {{ $customer->sites_offline_at->format('j M Y') }}</span></dd>@endif
    </dl>
    @can('customers.impersonate')@unless($customer->isSuspended())
      <form class="mt-3" method="POST" action="{{ route('admin.customers.impersonate', $customer) }}" target="_blank">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit">Sign in as this customer</button><span class="small text-body-secondary ms-2">Logged in the audit log.</span></form>
    @endunless @endcan
  </div></div></div>
  <div class="col-lg-6">
  <div class="card"><div class="card-header"><h2 class="h5 mb-0">Subscription</h2></div><div class="card-body">
    @if ($subscription)
      <dl class="row mb-3">
        <dt class="col-5">Plan</dt><dd class="col-7">{{ $subscription->plan?->name }}{{ $subscription->source === 'admin' ? ' (given by an admin)' : '' }}</dd>
        <dt class="col-5">State</dt><dd class="col-7">{{ $subscription->label() }}</dd>
        <dt class="col-5">Price</dt><dd class="col-7">{{ \App\Support\Money::usd($subscription->amount_cents) }} / {{ $subscription->interval }}</dd>
        @if ($subscription->trial_ends_at)<dt class="col-5">Trial ends</dt><dd class="col-7">{{ $subscription->trial_ends_at->format('j M Y') }}</dd>@endif
        @if ($subscription->next_billed_at)<dt class="col-5">Next payment</dt><dd class="col-7">{{ $subscription->next_billed_at->format('j M Y') }}</dd>@endif
      </dl>
    @else<p class="text-body-secondary">No subscription. This customer is on the Free plan.</p>@endif
    @can('customers.edit_plan')
      <form class="row g-2 mb-2" method="POST" action="{{ route('admin.customers.plan', $customer) }}">@csrf
        <div class="col-md-5"><select class="form-select" name="plan_id" aria-label="Plan">@foreach ($plans->where('is_free', false) as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
        <div class="col-md-4"><input class="form-control" type="date" name="until" aria-label="Until (optional)"></div>
        <div class="col-md-3"><button class="btn btn-outline-primary w-100" type="submit" onclick="return confirm('Give this plan without payment?')">Give plan</button></div>
      </form>
      @if ($subscription && $subscription->status === 'trialing')
      <form class="row g-2" method="POST" action="{{ route('admin.customers.trial', $customer) }}">@csrf
        <div class="col-md-5"><input class="form-control" type="number" name="days" min="1" max="90" value="7" aria-label="Days"></div>
        <div class="col-md-7"><button class="btn btn-outline-secondary w-100" type="submit">Extend the trial (days)</button></div>
      </form>@endif
    @endcan
  </div></div>
  @can('customers.suspend')
  <div class="card"><div class="card-header"><h2 class="h5 mb-0">{{ $customer->isSuspended() ? 'Reactivate' : 'Suspend' }}</h2></div><div class="card-body">
    @if ($customer->isSuspended())
      <p>Reactivating lets them log in again and emails them.</p>
      <form method="POST" action="{{ route('admin.customers.reactivate', $customer) }}">@csrf<button class="btn btn-primary" type="submit">Reactivate customer</button></form>
    @else
      <p>They will be signed out, cannot log in, and their websites go offline. Nothing is deleted. They get an email with your reason.</p>
      <form method="POST" action="{{ route('admin.customers.suspend', $customer) }}" onsubmit="return confirm('Suspend {{ e($customer->name) }}? They will be signed out and their websites go offline.')">@csrf
        <div class="mb-3"><label class="form-label" for="reason">Reason (they will see this)</label><textarea class="form-control @error('reason') is-invalid @enderror" id="reason" name="reason" rows="3" maxlength="500" required>{{ old('reason') }}</textarea>@error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <button class="btn btn-danger" type="submit">Suspend customer</button>
      </form>
    @endif
  </div></div>
  @endcan
  </div>
</div>
@can('features.manage')
<div class="card"><div class="card-header"><h2 class="h5 mb-0">Overrides (grant, revoke or change a limit for this customer)</h2></div><div class="card-body">
 @foreach ($overrides as $o)
  @if ($loop->first)<div class="table-responsive"><table class="table table-sm"><thead><tr><th>What</th><th>Setting</th><th>Reason</th><th>Expires</th><th></th></tr></thead><tbody>@endif
  <tr><td>{{ $o->kind }}: {{ $o->key }}</td><td>{{ $o->kind === 'feature' ? ($o->enabled ? 'granted' : 'revoked') : $o->limit_value }}</td><td>{{ $o->reason }}</td><td>{{ $o->expires_at?->format('j M Y') ?? 'never' }}</td>
   <td class="text-end"><form method="POST" action="{{ route('admin.customers.overrides.destroy', [$customer, $o]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Remove</button></form></td></tr>
  @if ($loop->last)</tbody></table></div>@endif
 @endforeach
 <form class="row g-2" method="POST" action="{{ route('admin.customers.overrides.store', $customer) }}">@csrf
  <div class="col-md-2"><select class="form-select" name="kind" aria-label="Kind"><option value="feature">Feature</option><option value="limit">Limit</option></select></div>
  <div class="col-md-3"><select class="form-select" name="feature_key" aria-label="Feature"><option value="">Feature...</option>@foreach (config('billing.features') as $k => $f)<option value="{{ $k }}">{{ $f[0] }}</option>@endforeach</select></div>
  <div class="col-md-2"><select class="form-select" name="action" aria-label="Grant or revoke"><option value="grant">Grant</option><option value="revoke">Revoke</option></select></div>
  <div class="col-md-3"><select class="form-select" name="limit_key" aria-label="Limit"><option value="">Limit...</option>@foreach (config('billing.limits') as $k => $f)<option value="{{ $k }}">{{ $f[0] }}</option>@endforeach</select></div>
  <div class="col-md-2"><input class="form-control" type="number" min="0" name="limit_value" placeholder="Value" aria-label="Limit value"></div>
  <div class="col-md-6"><input class="form-control" name="reason" placeholder="Reason (required)" required aria-label="Reason"></div>
  <div class="col-md-3"><input class="form-control" type="date" name="expires_at" aria-label="Expires (optional)"></div>
  <div class="col-md-3"><button class="btn btn-primary w-100" type="submit">Add override</button></div>
 </form>
 <p class="small text-body-secondary mt-2 mb-0">For a feature, pick Feature and Grant or Revoke. For a limit, pick Limit, the limit and a value.</p>
</div></div>
@endcan
<div class="card"><div class="card-header"><h2 class="h5 mb-0">Recent payments</h2></div><div class="card-body">
 @forelse ($invoices as $i)
  @if ($loop->first)<table class="table table-sm"><tbody>@endif
  <tr><td>{{ $i->number ?? '-' }}</td><td>{{ $i->status }}</td><td>{{ \App\Support\Money::usd($i->total_cents) }}</td><td>{{ $i->paid_at?->format('j M Y') }}</td></tr>
  @if ($loop->last)</tbody></table>@endif
 @empty<x-empty title="No payments yet" />@endforelse
</div></div>
<div class="card"><div class="card-header"><h2 class="h5 mb-0">Recent activity</h2></div><div class="card-body">
  @forelse ($activity as $l)
    @if ($loop->first)<div class="table-responsive"><table class="table"><tbody>@endif
    <tr><td class="text-nowrap">{{ $l->created_at->format('j M Y H:i') }}</td><td>{{ $l->action }}</td><td>{{ $l->actor_label }}</td><td>{{ $l->note }}</td></tr>
    @if ($loop->last)</tbody></table></div>@endif
  @empty<x-empty title="No activity yet" />@endforelse
</div></div>
@endsection
