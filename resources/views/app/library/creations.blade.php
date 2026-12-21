@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'My creations')
@section('heading', 'My creations')

@section('content')
@include('partials.studio-nav')
<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach ($tabs as $k => $label)
        <a class="btn btn-sm {{ $type === $k ? 'btn-secondary' : 'btn-outline-secondary' }}" href="{{ route('app.creations', ['type' => $k]) }}">{{ $label }}</a>
    @endforeach
</div>

<div class="row g-3">
@forelse ($items as $item)
    @php
        $url = $item->url();
        $clips = collect($item->segments)->pluck('key')->filter()->map(fn ($k) => $base.'/'.$k)->values()->all();
        $sources = $clips ?: array_filter([$url]);
        $title = $item->prompt ?: 'Creation';
    @endphp
    <div class="col-12 col-sm-6 col-lg-4 col-xxl-3">
        <div class="card h-100"><div class="card-body d-flex flex-column">
            <div class="mb-2 rounded overflow-hidden bg-light d-flex align-items-center justify-content-center" style="aspect-ratio:4/3">
                @if ($item->status !== 'done')
                    <span class="small text-body-secondary">{{ $item->status === 'failed' ? 'This one failed' : 'Still being made' }}</span>
                @elseif ($item->output_kind === 'image')
                    <img src="{{ $url }}" alt="" loading="lazy" style="width:100%;height:100%;object-fit:contain">
                @elseif ($item->output_kind === 'video')
                    <video src="{{ $url }}#t=0.5" preload="metadata" muted playsinline style="width:100%;height:100%;object-fit:contain"></video>
                @else
                    <div class="small p-2" style="overflow:hidden;max-height:100%">{{ \Illuminate\Support\Str::limit($item->text, 180) }}</div>
                @endif
            </div>
            <div class="small fw-semibold text-truncate" title="{{ $title }}">{{ $title }}</div>
            <div class="small text-body-secondary mb-2">{{ $item->created_at?->format('j M Y') }}</div>
            <div class="d-flex flex-wrap gap-2 mt-auto">
                @if ($item->status === 'done' && $item->output_kind === 'video')
                    <button type="button" class="btn btn-sm btn-primary" data-view="video" data-src="{{ json_encode(array_values($sources)) }}" data-seconds="{{ $item->duration_seconds }}" data-trim="{{ $clips ? 1 : '' }}" data-title="{{ $title }}">Play</button>
                @elseif ($item->status === 'done' && $item->output_kind === 'image')
                    <button type="button" class="btn btn-sm btn-primary" data-view="image" data-src="{{ $url }}" data-title="{{ $title }}">View</button>
                @elseif ($item->status === 'done')
                    <button type="button" class="btn btn-sm btn-primary" data-view="text" data-src="{{ $item->text }}" data-title="{{ $title }}">View</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-copy="{{ $item->text }}">Copy</button>
                @endif
                @if ($item->status === 'done' && count($clips) > 1)
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-join="{{ json_encode(['clips' => $clips, 'seconds' => $item->duration_seconds]) }}">Download</button>
                @elseif ($item->status === 'done')
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('app.download', ['kind' => 'creation', 'id' => $item->id]) }}" download>Download</a>
                @endif
                @if ($item->status === 'done' && $item->role === 'screen_demo')
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('app.studio.recorder', ['item' => $item->id]) }}">Edit with AI</a>
                @endif
                <form method="POST" action="{{ route('app.studio.items.destroy', $item) }}" onsubmit="return confirm('Delete this for good?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                </form>
            </div>
        </div></div>
    </div>
@empty
    <div class="col-12"><div class="alert alert-light border">Nothing here yet. <a href="{{ route('app.studio') }}">Make something in the studio.</a></div></div>
@endforelse
</div>
<div class="mt-3">{{ $items->links() }}</div>
@include('partials.library-viewer')
@push('scripts')
<script src="{{ asset('js/pz-join.js') }}?v={{ @filemtime(public_path('js/pz-join.js')) }}"></script>
<script>
document.querySelectorAll('[data-join]').forEach(function (b) {
    b.addEventListener('click', function () { if (b.textContent.indexOf('Join') !== 0) { window.pzJoinClips(JSON.parse(b.dataset.join), b); } });
});
</script>
@endpush
@endsection
