<div class="border rounded p-3" data-reply-id="{{ $reply->id }}">
    <div class="d-flex justify-content-between mb-1">
        <strong>{{ $reply->author_name }}</strong>
        <span class="text-body-secondary small">{{ $reply->created_at?->format('d M Y H:i') }}</span>
    </div>
    <div style="white-space:pre-wrap">{{ $reply->body }}</div>

    @if ($reply->attachments->count())
        <div class="d-flex flex-wrap gap-2 mt-2">
            @foreach ($reply->attachments as $att)
                @if ($att->kind() === 'video')
                    <video controls preload="metadata" style="max-width:280px;max-height:200px" class="rounded border">
                        <source src="{{ $att->url() }}" type="{{ $att->mime }}">
                    </video>
                @else
                    <a href="{{ $att->url() }}" target="_blank" rel="noopener">
                        <img src="{{ $att->url() }}" alt="{{ $att->original_name }}" style="max-width:180px;max-height:140px" class="rounded border">
                    </a>
                @endif
            @endforeach
        </div>
    @endif
</div>