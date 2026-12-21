@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Demo video recorder')
@section('heading', 'Demo video recorder')

@section('content')
<p class="text-body-secondary">Record your screen or upload a video, up to <strong>{{ $maxSeconds }} seconds</strong>. Save it, then press <strong>Edit with AI</strong> to trim dead time, zoom in on the important parts and add captions. <a href="{{ route('app.studio', $site ? ['site' => $site->id] : []) }}">Back to Marketing Studio</a></p>

@if (! $allowed)
<div class="alert alert-warning">The demo video recorder is not included in your plan. Upgrade to use it.</div>
@else
@if (! $r2)<div class="alert alert-warning">File storage is not set up yet, so videos cannot be saved.</div>@endif
<div class="small text-body-secondary mb-2">Left this month: {{ $videos['remaining'] }} of {{ $videos['limit'] }} demo videos, {{ $edits['remaining'] }} of {{ $edits['limit'] }} AI edits.</div>

<div class="row g-3">
  <div class="col-12 col-xl-8"><div class="card"><div class="card-body">
    <canvas id="rec-canvas" width="1280" height="720" style="width:100%;border-radius:10px;background:#111;aspect-ratio:16/9" aria-label="Recording preview"></canvas>
    <div class="small text-body-secondary mt-2">While recording, click the preview to zoom to that spot. Keep this tab open while recording or editing.</div>
    <video id="rec-result" class="d-none mt-3" controls playsinline crossorigin="anonymous" style="width:100%;border-radius:10px"></video>
  </div></div></div>

  <div class="col-12 col-xl-4">
    <div class="card mb-3"><div class="card-body">
      <h2 class="h6">Record</h2>
      <label class="form-label small mb-1" for="rec-len">Length in seconds (5 to {{ $maxSeconds }})</label>
      <input id="rec-len" class="form-control form-control-sm mb-2" type="number" min="5" max="{{ $maxSeconds }}" value="{{ $maxSeconds }}">
      <label class="form-label small mb-1" for="rec-bg">Background</label>
      <select id="rec-bg" class="form-select form-select-sm mb-2"><option value="coral">Coral and navy</option><option value="ocean">Ocean blue</option><option value="forest">Forest green</option><option value="plain">Plain dark</option><option value="light">Soft light</option></select>
      <label class="form-label small mb-1" for="rec-zoom">Zoom</label>
      <input id="rec-zoom" class="form-range" type="range" min="10" max="30" value="10">
      <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="rec-mic"><label class="form-check-label small" for="rec-mic">Add my microphone</label></div>
      <button class="btn btn-primary btn-sm" type="button" id="rec-start">Start recording</button>
      <button class="btn btn-danger btn-sm d-none" type="button" id="rec-stop">Stop</button>
      <hr>
      <label class="form-label small mb-1" for="rec-file">Or upload a video (MP4 or WebM, max {{ $maxSeconds }} seconds)</label>
      <input id="rec-file" class="form-control form-control-sm" type="file" accept="video/mp4,video/webm">
    </div></div>

    <div class="card d-none" id="rec-after"><div class="card-body">
      <label class="form-label small mb-1" for="rec-title">Name</label>
      <input id="rec-title" class="form-control form-control-sm mb-2" maxlength="120" value="{{ $item?->prompt }}" placeholder="e.g. How to order">
      <div class="d-flex gap-2 flex-wrap mb-3">
        @if ($r2)<button class="btn btn-primary btn-sm" type="button" id="rec-save">Save</button>@endif
        <a class="btn btn-outline-secondary btn-sm" id="rec-dl" download="demo.webm" href="#">Download</a>
      </div>
      @if ($aiAllowed)
        <h2 class="h6">Edit with AI</h2>
        <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="ai-captions" checked><label class="form-check-label small" for="ai-captions">Add captions</label></div>
        <textarea id="ai-note" class="form-control form-control-sm mb-2" rows="2" maxlength="500" placeholder="Optional: e.g. keep it under 45 seconds"></textarea>
        <button class="btn btn-success btn-sm" type="button" id="ai-edit">Edit with AI</button>
      @else
        <div class="small text-body-secondary">AI editing is not included in your plan.</div>
      @endif
    </div></div>
    <div class="small mt-2" id="rec-time"></div>
    <div class="small text-danger mt-2" id="rec-err"></div>
  </div>
</div>
@endif
@endsection

@if ($allowed)
@push('scripts')
@php $cfg = [
    'max' => $maxSeconds, 'siteId' => $site?->id, 'itemId' => $item?->id, 'itemUrl' => $item?->url(),
    'presign' => route('app.studio.recording.presign'), 'complete' => route('app.studio.recording.complete'),
    'ai' => route('app.studio.recording.ai', ['item' => 'ITEMID']), 'csrf' => csrf_token(),
]; @endphp
<script>window.PZ_REC = {!! json_encode($cfg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};</script>
<script src="{{ asset('js/pz-recorder.js') }}?v={{ @filemtime(public_path('js/pz-recorder.js')) }}"></script>
@endpush
@endif
