@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', $doc->title)
@section('content')
<div class="row"><div class="col-lg-8"><div class="card"><div class="card-header"><h2 class="h5 mb-0">Write a new version</h2></div><div class="card-body">
 <p class="text-body-secondary">Simple HTML only: h2, h3, p, ul, ol, li, strong, em, a, br, table. Placeholders: <code>@{{company_name}}</code> <code>@{{company_address}}</code> <code>@{{contact_email}}</code> <code>@{{governing_law}}</code> <code>@{{site_name}}</code> <code>@{{effective_date}}</code>.</p>
 @can('legal.edit')
 <form method="POST" action="{{ route('admin.legal.store', $doc) }}" novalidate>@csrf
  <div class="mb-3"><label class="form-label" for="body">Text</label><textarea class="form-control @error('body') is-invalid @enderror" id="body" name="body" rows="22" style="font-family:ui-monospace,Menlo,Consolas,monospace;font-size:13px">{{ old('body', $latest?->body) }}</textarea>@error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  <x-field name="note" label="What changed? (optional)" />
  <button class="btn btn-primary" type="submit">Save as a draft</button> <a class="btn btn-outline-secondary" href="{{ route('admin.legal.index') }}">Back</a>
 </form>
 @else<pre class="small" style="white-space:pre-wrap">{{ $latest?->body }}</pre>@endcan
</div></div></div>
<div class="col-lg-4"><div class="card"><div class="card-header"><h2 class="h5 mb-0">Versions</h2></div><div class="card-body">
 @foreach ($versions as $v)
  <div class="d-flex justify-content-between align-items-center mb-2"><div>Version {{ $v->version }} <span class="badge {{ $v->id === $doc->current_version_id ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">{{ $v->id === $doc->current_version_id ? 'live' : $v->status }}</span><div class="small text-body-secondary">{{ $v->created_at->format('j M Y') }} {{ $v->note }}</div></div>
   @can('legal.publish')@if ($v->id !== $doc->current_version_id)<form method="POST" action="{{ route('admin.legal.publish', [$doc, $v]) }}" onsubmit="return confirm('Make version {{ $v->version }} live?')">@csrf<button class="btn btn-sm btn-outline-primary" type="submit">Publish</button></form>@endif @endcan</div>
 @endforeach
</div></div></div></div>
@endsection
