@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Assets')
@section('heading', 'Assets')

@section('content')
@include('partials.studio-nav')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex gap-2">
        @foreach (['image' => 'Pictures', 'video' => 'Videos', 'file' => 'Files'] as $k => $label)
            <a class="btn btn-sm {{ $type === $k ? 'btn-secondary' : 'btn-outline-secondary' }}" href="{{ route('app.assets', ['type' => $k]) }}">{{ $label }}</a>
        @endforeach
    </div>
    <span class="small text-body-secondary">Storage used: {{ $usedMb }} MB of {{ $limitMb }} MB</span>
</div>

<div class="row g-3">
@forelse ($items as $item)
    @php
        $link = $links[$item->id] ?? null;
        $name = $type === 'file' ? $item->name : ($item->alt ?: basename($item->r2_key));
    @endphp
    <div class="col-6 col-md-4 col-xl-3 col-xxl-2">
        <div class="card h-100"><div class="card-body p-2 d-flex flex-column">
            <div class="mb-2 rounded overflow-hidden bg-light d-flex align-items-center justify-content-center" style="aspect-ratio:1/1">
                @if ($type === 'image')
                    <img src="{{ $link }}" alt="" loading="lazy" style="width:100%;height:100%;object-fit:contain">
                @elseif ($type === 'video')
                    <video src="{{ $link }}#t=0.5" preload="metadata" muted playsinline style="width:100%;height:100%;object-fit:contain"></video>
                @else
                    <span class="h5 mb-0 text-uppercase text-body-secondary">{{ pathinfo($item->r2_key, PATHINFO_EXTENSION) }}</span>
                @endif
            </div>
            <div class="small text-truncate mb-2" title="{{ $name }}">{{ $name }}</div>
            <div class="d-flex flex-wrap gap-2 mt-auto">
                @if ($type !== 'file')
                    <button type="button" class="btn btn-sm btn-primary" data-view="{{ $type }}" data-src="{{ $type === 'video' ? json_encode([$link]) : $link }}" data-title="{{ $name }}">{{ $type === 'video' ? 'Play' : 'View' }}</button>
                @endif
                <a class="btn btn-sm btn-outline-secondary" href="{{ route('app.download', ['kind' => $type === 'file' ? 'file' : 'media', 'id' => $item->id]) }}" download>Download</a>
            </div>
        </div></div>
    </div>
@empty
    <div class="col-12"><div class="alert alert-light border">No {{ ['image' => 'pictures', 'video' => 'videos', 'file' => 'files'][$type] }} yet. Anything you upload appears here.</div></div>
@endforelse
</div>
<div class="mt-3">{{ $items->links() }}</div>
@include('partials.library-viewer')
@endsection
