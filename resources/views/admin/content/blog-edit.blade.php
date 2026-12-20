@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Edit post')
@section('heading', 'Edit post')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<div class="card mb-3">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.content.blog.update', $post) }}" class="row g-2">
            @csrf
            @include('admin.content._blog-fields', ['post' => $post])
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary" type="submit">Save post</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.content.blog') }}">Back to blog</a>
                <form method="POST" action="{{ route('admin.content.blog.destroy', $post) }}" class="ms-auto" onsubmit="return confirm('Delete this post?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger" type="submit">Delete</button>
                </form>
            </div>
        </form>
    </div>
</div>

@if ($post->status === 'published')
<div class="card mb-3">
    <div class="card-body">
        <h5 class="card-title">Send newsletter</h5>
        <p class="text-body-secondary mb-3">{{ number_format($subscribers) }} subscribers, {{ number_format($unsent) }} not yet sent this post.</p>

        <form method="POST" action="{{ route('admin.content.blog.newsletter.send', $post) }}" class="row g-2">
            @csrf
            <div class="col-12 col-md-6"><label class="form-label">Subject</label><input class="form-control" name="subject" maxlength="190" value="{{ old('subject', $post->title) }}" required></div>
            <div class="col-12 col-md-3"><label class="form-label">Format</label><select class="form-select" name="format"><option value="full">Full post</option><option value="excerpt">Excerpt only</option></select></div>
            <div class="col-12 col-md-3 d-flex align-items-end"><button class="btn btn-primary w-100" type="submit">Send to subscribers</button></div>
            <div class="col-12"><label class="form-label">Intro (optional)</label><textarea class="form-control" name="intro" rows="2" maxlength="1000">{{ old('intro') }}</textarea></div>
        </form>

        <hr>

        <form method="POST" action="{{ route('admin.content.blog.newsletter.test', $post) }}" class="row g-2" id="nl-test">
            @csrf
            <div class="col-12 col-md-5"><label class="form-label">Subject (for test)</label><input class="form-control" name="subject" maxlength="190" value="{{ $post->title }}" required></div>
            <div class="col-12 col-md-3"><label class="form-label">Format</label><select class="form-select" name="format"><option value="full">Full post</option><option value="excerpt">Excerpt only</option></select></div>
            <div class="col-12 col-md-4 d-flex align-items-end"><button class="btn btn-outline-secondary w-100" type="submit">Send test to me</button></div>
            <div class="col-12"><label class="form-label">Intro (optional)</label><textarea class="form-control" name="intro" rows="2" maxlength="1000"></textarea></div>
        </form>
    </div>
</div>

@if ($campaigns->count())
<div class="card mb-3">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Sent</th><th>Subject</th><th>Status</th><th>Total</th><th>Sent</th><th>Failed</th><th>Skipped</th><th class="text-end"></th></tr></thead>
            <tbody>
            @foreach ($campaigns as $c)
                <tr>
                    <td class="small">{{ $c->created_at->format('d M Y H:i') }}</td>
                    <td>{{ $c->subject }}</td>
                    <td><span class="badge bg-secondary">{{ $c->status }}</span></td>
                    <td>{{ $c->total_count }}</td>
                    <td class="text-success">{{ $c->sent_count }}</td>
                    <td class="text-danger">{{ $c->failed_count }}</td>
                    <td class="text-body-secondary">{{ $c->skipped_count }}</td>
                    <td class="text-end">
                        <form method="POST" action="{{ route('admin.content.newsletter.retry', $c) }}">
                            @csrf
                            <button class="btn btn-sm btn-outline-primary" type="submit">Retry failed</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endif
@endsection