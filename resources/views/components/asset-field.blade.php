@props([
    'name',
    'label' => null,
    'kinds' => 'image',          // image | video | file, comma separated
    'multiple' => false,
    'max' => 1,
    'mode' => 'key',             // key = saves the storage key, url = saves the full link
    'value' => null,             // string, or array of strings (keys or urls)
    'button' => null,
    'hint' => null,
])
@php
    $base = rtrim((string) config('r2.public_url'), '/');
    $vals = collect(is_array($value) ? $value : ($value ? [$value] : []))->filter()->values();
    $initial = $vals->map(function ($v) use ($base) {
        $v = (string) $v;
        $isUrl = preg_match('#^https?://#', $v);
        return ['key' => $isUrl ? $v : $v, 'url' => $isUrl ? $v : ($base.'/'.ltrim($v, '/')), 'name' => basename(parse_url($v, PHP_URL_PATH) ?: $v)];
    })->all();
@endphp
<div class="pzf" data-pz-field data-name="{{ $name }}" data-kinds="{{ $kinds }}" data-multiple="{{ $multiple ? 1 : 0 }}" data-max="{{ $max }}" data-mode="{{ $mode }}" data-base="{{ $base }}"
     data-button="{{ $button ?? 'Choose or upload' }}" data-initial="{{ json_encode($initial) }}"
     data-media-url="{{ route('app.assets.index') }}" data-presign-url="{{ route('app.assets.presign') }}" data-complete-url="{{ route('app.assets.complete') }}"
     data-files-url="{{ route('app.assets.files') }}" data-file-presign-url="{{ route('app.assets.files.presign') }}" data-file-complete-url="{{ route('app.assets.files.complete') }}">
    @if ($label)<label class="form-label">{{ $label }}</label>@endif
    <div class="pzf-items" data-items></div>
    <button type="button" class="btn btn-outline-primary btn-sm" data-pick><x-icon name="image-plus" /> <span data-label>{{ $button ?? 'Choose or upload' }}</span></button>
    @if ($hint)<div class="form-text">{{ $hint }}</div>@endif
</div>
