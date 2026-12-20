@props(['slot_key', 'accept' => 'image/png,image/jpeg,image/webp', 'alt' => true, 'poster' => false, 'current' => null, 'hint' => null])
<div data-upload data-slot="{{ $slot_key }}" data-presign="{{ route('admin.media.presign') }}" data-complete="{{ route('admin.media.complete') }}">
    <div class="mb-2">
        @if ($current && str_starts_with($current->mime, 'image/'))<img src="{{ config('r2.public_url').'/'.$current->r2_key }}" alt="" style="max-height:64px;max-width:200px;background:#fff;padding:4px;border-radius:6px">
        @elseif ($current)<span class="badge bg-secondary">Video: version {{ $current->version }}</span>
        @else<span class="text-body-secondary small">Using the built-in default.</span>@endif
    </div>
    @if ($hint)<div class="form-text mb-2">{{ $hint }}</div>@endif
    <input class="form-control mb-2" type="file" name="file" accept="{{ $accept }}" aria-label="File">
    @if ($poster)<input class="form-control mb-2" type="file" name="poster" accept="image/png,image/jpeg,image/webp" aria-label="Poster picture for the video (optional)"><div class="form-text mb-2">Optional poster picture shown before the video plays.</div>@endif
    @if ($alt)<input class="form-control mb-2" type="text" name="alt" maxlength="255" placeholder="Describe the picture (alt text)" value="{{ $current?->alt }}" aria-label="Alt text">@endif
    <button type="button" class="btn btn-primary btn-sm js-go">Upload</button> <span class="js-msg small ms-2"></span>
</div>
