@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Marketing media')
@section('content')
@unless ($r2)<div class="alert alert-info">Files are stored on Cloudflare R2 only. R2 is not connected yet: add the R2 lines to <code>.env</code> (see the README), then reload. Until then the site shows the built-in placeholders.</div>@endunless
<p class="text-body-secondary">Change any picture or video on the public site. Compress videos before uploading (limit 50 MB). The last 5 versions of each slot are kept so you can go back.</p>

@php
    $totalSlots = $counts->sum('total');
    $totalEmpty = $counts->sum('empty');
@endphp
<div class="card"><div class="card-body">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <div class="h5 mb-1">{{ $totalEmpty }} of {{ $totalSlots }} slots still use the built-in placeholder</div>
            <div class="small text-body-secondary">
                @foreach ($counts as $g => $c)
                    <a class="me-3 text-nowrap" href="{{ route('admin.media.index', ['group' => $g, 'show' => 'empty']) }}">{{ $groupNames[$g] ?? ucfirst($g) }}: {{ $c['empty'] }} empty</a>
                @endforeach
            </div>
        </div>
        <form method="GET" action="{{ route('admin.media.index') }}" class="d-flex flex-wrap gap-2 align-items-end">
            <div>
                <label class="form-label small mb-1" for="mf-group">Page</label>
                <select class="form-select" id="mf-group" name="group" onchange="this.form.submit()">
                    <option value="all">All pages</option>
                    @foreach ($counts as $g => $c)<option value="{{ $g }}" @selected($group === $g)>{{ $groupNames[$g] ?? ucfirst($g) }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="form-label small mb-1" for="mf-show">Show</label>
                <select class="form-select" id="mf-show" name="show" onchange="this.form.submit()">
                    <option value="all" @selected($show === 'all')>Everything</option>
                    <option value="empty" @selected($show === 'empty')>Only empty slots</option>
                    <option value="filled" @selected($show === 'filled')>Only filled slots</option>
                </select>
            </div>
            @if ($group !== 'all' || $show !== 'all')<a class="btn btn-outline-secondary" href="{{ route('admin.media.index') }}">Clear</a>@endif
        </form>
    </div>
</div></div>

@forelse ($groups as $group => $slots)
<div class="card" id="group-{{ $group }}"><div class="card-header d-flex justify-content-between align-items-center"><h2 class="h5 mb-0">{{ $groupNames[$group] ?? ucfirst($group) }}</h2><span class="small text-body-secondary">{{ $counts[$group]['empty'] }} of {{ $counts[$group]['total'] }} empty</span></div><div class="card-body">
 @foreach ($slots as $key => [$label, $type, $size])
  @php
    $versions = $assets[$key] ?? collect();
    $cur = $versions->firstWhere('is_current', true);

    // Must match MarketingMediaController::rule()
    $accept = match ($type) {
        'logo' => 'image/png,image/webp,image/svg+xml',
        'icon' => 'image/png,image/svg+xml',
        'both' => 'image/png,image/jpeg,image/webp,video/mp4,video/webm',
        default => 'image/png,image/jpeg,image/webp',
    };
    $formats = match ($type) {
        'logo' => 'PNG, WebP or SVG.',
        'icon' => 'PNG or SVG.',
        'both' => 'JPG, PNG, WebP, MP4 or WebM.',
        default => 'JPG, PNG or WebP.',
    };
  @endphp
  <div class="row border-bottom pb-3 mb-3" id="slot-{{ \Illuminate\Support\Str::slug($key) }}"><div class="col-lg-5"><strong>{{ $label }}</strong> @if ($cur)<span class="badge bg-success-subtle text-success-emphasis">Filled</span>@else<span class="badge bg-warning-subtle text-warning-emphasis">Empty</span>@endif<div class="small text-body-secondary">{{ $size }}. {{ $formats }}</div><code class="small">{{ $key }}</code></div>
   <div class="col-lg-4">@if ($r2)<x-upload :slot_key="$key" :accept="$accept" :poster="$type === 'both'" :current="$cur" />@endif</div>
   <div class="col-lg-3 small">
    @if ($cur)<form method="POST" action="{{ route('admin.media.reset') }}" class="mb-2">@csrf<input type="hidden" name="slot" value="{{ $key }}"><button class="btn btn-sm btn-outline-secondary" type="submit">Reset to default</button></form>@endif
    @foreach ($versions->where('is_current', false) as $v)
      <form method="POST" action="{{ route('admin.media.restore', $v) }}" class="d-flex justify-content-between mb-1">@csrf<span>Version {{ $v->version }} ({{ $v->created_at->format('j M') }})</span><button class="btn btn-sm btn-link p-0" type="submit">Restore</button></form>
    @endforeach
   </div></div>
 @endforeach
</div></div>
@empty
<div class="card"><div class="card-body"><x-empty title="Nothing matches this filter" text="Every slot you asked about is already filled."><a class="btn btn-outline-secondary" href="{{ route('admin.media.index') }}">Show everything</a></x-empty></div></div>
@endforelse
@endsection
@push('scripts')<script src="{{ asset('js/r2-upload.js') }}"></script>@endpush
