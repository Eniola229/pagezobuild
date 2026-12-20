@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Reviews: '.$site->name)
@section('heading', 'Reviews')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.show', $site) }}">&larr; Site overview</a>
    <a class="btn btn-outline-secondary btn-sm" href="{{ route('app.sites.products', $site) }}">Shop</a>
</div>

<p class="text-body-secondary small">Buyers get a private review link in their paid-order email. Nothing shows on your site until you publish it. Reviews are real-buyer only: the link is tied to one paid order.</p>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Product</th><th>Review</th><th>Rating</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($reviews as $review)
                <tr>
                    <td>{{ $review->product?->name ?? '-' }}</td>
                    <td class="small" style="max-width:420px">&ldquo;{{ $review->body }}&rdquo;<div class="text-body-secondary">- {{ $review->author_name }}, {{ $review->created_at?->format('d M Y') }}</div></td>
                    <td><strong class="text-warning">{{ str_repeat('*', $review->rating) }}</strong></td>
                    <td><span class="badge {{ $review->status === 'published' ? 'bg-success' : ($review->status === 'rejected' ? 'bg-secondary' : 'bg-warning text-dark') }}">{{ $review->status }}</span></td>
                    <td class="text-nowrap">
                        @if ($review->status !== 'published')
                            <form method="POST" action="{{ route('app.sites.reviews.status', [$site, $review]) }}" class="d-inline">@csrf<input type="hidden" name="status" value="published"><button class="btn btn-sm btn-outline-success" type="submit">Publish</button></form>
                        @endif
                        @if ($review->status !== 'rejected')
                            <form method="POST" action="{{ route('app.sites.reviews.status', [$site, $review]) }}" class="d-inline">@csrf<input type="hidden" name="status" value="rejected"><button class="btn btn-sm btn-outline-warning" type="submit">Reject</button></form>
                        @endif
                        <form method="POST" action="{{ route('app.sites.reviews.destroy', [$site, $review]) }}" class="d-inline" onsubmit="return confirm('Delete this review?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-body-secondary">No reviews yet. They arrive after paid orders.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $reviews->links() }}</div>
</div>
@endsection
