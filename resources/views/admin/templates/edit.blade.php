@extends('layouts.dashboard', ['area' => 'admin'])
@section('title', $template ? 'Edit template' : 'New template')
@section('heading', $template ? 'Edit template' : 'New template')

@section('content')
<div class="row g-3 mb-3"><div class="col-12"><x-alerts /></div></div>

<div class="card">
    <div class="card-body">
        <form method="POST"
              action="{{ $template ? route('admin.templates.update', $template) : route('admin.templates.store') }}"
              class="row g-3" id="template-form">
            @csrf
            @if ($template) @method('PUT') @endif

            <div class="col-12 col-md-6">
                <label class="form-label">Name</label>
                <input class="form-control" name="name" maxlength="120" required
                       value="{{ old('name', $template?->name) }}">
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label">Status</label>
                <select class="form-select" name="is_active">
                    <option value="1" @selected(old('is_active', $template?->is_active ?? true))>Active</option>
                    <option value="0" @selected(!old('is_active', $template?->is_active ?? true))>Inactive</option>
                </select>
            </div>

            <div class="col-12">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" rows="2" maxlength="500">{{ old('description', $template?->description) }}</textarea>
            </div>

            {{-- Preview media: image or video, uploaded straight to R2 --}}
            <div class="col-12">
                <label class="form-label">Preview image or video</label>
                <div id="preview-box" class="border rounded p-3">
                    <div id="preview-current" class="mb-2">
                        @if ($template?->previewUrl())
                            @if ($template->previewKind() === 'video')
                                <video controls preload="metadata" style="max-width:320px;max-height:200px" class="rounded border">
                                    <source src="{{ $template->previewUrl() }}" type="{{ $template->preview_mime }}">
                                </video>
                            @else
                                <img src="{{ $template->previewUrl() }}" alt="" style="max-width:320px;max-height:200px" class="rounded border">
                            @endif
                        @else
                            <span class="text-body-secondary small">No preview yet.</span>
                        @endif
                    </div>

                    <div class="d-flex gap-2 align-items-center">
                        <input type="file" id="preview-input" accept="image/*,video/*" hidden>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="preview-btn">Choose image/video</button>
                        <span id="preview-msg" class="small text-body-secondary"></span>
                    </div>
                </div>

                <input type="hidden" name="preview_key" id="preview_key" value="{{ old('preview_key', $template?->preview_key) }}">
                <input type="hidden" name="preview_mime" id="preview_mime" value="{{ old('preview_mime', $template?->preview_mime) }}">
            </div>

            <div class="col-12">
                <label class="form-label">Theme (JSON)</label>
                <textarea class="form-control font-monospace" name="theme" rows="6"
                          placeholder='{"colors":{"primary":"#2563eb"},"fonts":{"body":"Inter"}}'>{{ old('theme', $template?->theme ? json_encode($template->theme, JSON_PRETTY_PRINT) : '') }}</textarea>
            </div>

            <div class="col-12">
                <label class="form-label">Pages (JSON)</label>
                <textarea class="form-control font-monospace" name="pages" rows="12"
                          placeholder='[{"slug":"home","title":"Home","blocks":[{"type":"hero","props":{}}]}]'>{{ old('pages', $template?->pages ? json_encode($template->pages, JSON_PRETTY_PRINT) : '') }}</textarea>
                <div class="form-text">Array of pages, each with <code>slug</code>, <code>title</code>, and <code>blocks[]</code>.</div>
            </div>

            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary" type="submit">{{ $template ? 'Save changes' : 'Create template' }}</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.templates.index') }}">Cancel</a>
            </div>
        </form>

        @if ($template)
            <form method="POST" action="{{ route('admin.templates.destroy', $template) }}" class="mt-3" onsubmit="return confirm('Delete this template?')">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger" type="submit">Delete template</button>
            </form>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
  var csrf = document.querySelector('meta[name=csrf-token]')?.content || '';
  var presignUrl = '{{ route('admin.templates.preview.presign') }}';
  var completeUrl = '{{ route('admin.templates.preview.complete') }}';

  var input = document.getElementById('preview-input');
  var btn = document.getElementById('preview-btn');
  var msg = document.getElementById('preview-msg');
  var current = document.getElementById('preview-current');
  var keyField = document.getElementById('preview_key');
  var mimeField = document.getElementById('preview_mime');

  function jsonFetch(url, body) {
    return fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
      body: JSON.stringify(body),
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) {
        if (!r.ok) throw new Error(j.message || 'Request failed.');
        return j;
      });
    });
  }

  btn.addEventListener('click', function () { input.click(); });

  input.addEventListener('change', function (e) {
    var file = e.target.files[0];
    e.target.value = '';
    if (!file) return;

    btn.disabled = true;
    msg.textContent = 'Uploading ' + file.name + '…';

    // 1. Presign
    jsonFetch(presignUrl, { mime: file.type, size: file.size, name: file.name })
      .then(function (p) {
        // 2. PUT the file straight to R2
        return new Promise(function (resolve, reject) {
          var x = new XMLHttpRequest();
          x.open('PUT', p.url);
          x.setRequestHeader('Content-Type', p.contentType);
          x.upload.onprogress = function (ev) {
            if (ev.lengthComputable) msg.textContent = 'Uploading ' + Math.round(ev.loaded / ev.total * 100) + '%';
          };
          x.onload = function () { x.status < 300 ? resolve(p) : reject(new Error('Upload failed (' + x.status + ')')); };
          x.onerror = function () { reject(new Error('Could not reach storage.')); };
          x.send(file);
        });
      })
      .then(function (p) {
        // 3. Complete — server verifies + returns the public URL
        return jsonFetch(completeUrl, { r2_key: p.r2_key, mime: file.type, name: file.name, size: file.size });
      })
      .then(function (data) {
        keyField.value = data.preview_key;
        mimeField.value = data.preview_mime;

        if (data.kind === 'video') {
          current.innerHTML = '<video controls preload="metadata" style="max-width:320px;max-height:200px" class="rounded border"><source src="' + data.preview_url + '" type="' + data.preview_mime + '"></video>';
        } else {
          current.innerHTML = '<img src="' + data.preview_url + '" alt="" style="max-width:320px;max-height:200px" class="rounded border">';
        }
        msg.textContent = 'Uploaded. Save the template to keep it.';
      })
      .catch(function (err) {
        msg.textContent = err.message;
      })
      .finally(function () { btn.disabled = false; });
  });
})();
</script>
@endpush