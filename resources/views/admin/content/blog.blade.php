@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', 'Blog')
@section('heading', 'Blog')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<p class="text-body-secondary">{{ number_format($subscribers) }} newsletter subscribers</p>

<div class="card mb-3">
    <div class="card-body">
        <details @if ($errors->any()) open @endif>
            <summary class="h5 mb-0">New post</summary>
            <form method="POST" action="{{ route('admin.content.blog.store') }}" class="row g-2 mt-2">
                @csrf
                @include('admin.content._blog-fields', ['post' => null])
                <div class="col-12"><button class="btn btn-primary" type="submit">Create post</button></div>
            </form>
        </details>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Title</th><th>Status</th><th>Published</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse ($posts as $post)
                <tr>
                    <td>{{ $post->title }}<div class="small text-body-secondary">/blog/{{ $post->slug }}</div></td>
                    <td><span class="badge {{ $post->status === 'published' ? 'bg-success' : 'bg-secondary' }}">{{ $post->status }}</span></td>
                    <td class="small">{{ $post->published_at?->format('d M Y') ?? '-' }}</td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.content.blog.edit', $post) }}">Edit and send</a></td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-body-secondary">No posts yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $posts->links() }}</div>
</div>
@endsection
