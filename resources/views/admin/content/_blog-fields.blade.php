<div class="col-12 col-md-6"><label class="form-label">Title</label><input class="form-control" name="title" value="{{ old('title', $post?->title) }}" maxlength="190" required></div>
<div class="col-6 col-md-2"><label class="form-label">Status</label><select class="form-select" name="status"><option value="draft" @selected(old('status', $post?->status) !== 'published')>Draft</option><option value="published" @selected(old('status', $post?->status) === 'published')>Published</option></select></div>
<div class="col-6 col-md-4"><label class="form-label">Author</label><input class="form-control" name="author" value="{{ old('author', $post?->author) }}" maxlength="120"></div>
<div class="col-12"><label class="form-label">Excerpt</label><textarea class="form-control" name="excerpt" rows="2" maxlength="500" placeholder="Short text for the list page">{{ old('excerpt', $post?->excerpt) }}</textarea></div>
<div class="col-12">
    <label class="form-label">Body</label>
    <textarea class="form-control" name="body" id="blog-body" rows="14" required>{{ old('body', $post?->body) }}</textarea>
    <div class="form-text">Use the toolbar to format text, and the image/video buttons to upload to R2.</div>
</div>
<div class="col-12 col-md-6"><label class="form-label">SEO title</label><input class="form-control" name="seo_title" value="{{ old('seo_title', $post?->seo_title) }}" maxlength="200"></div>
<div class="col-12 col-md-6"><label class="form-label">SEO description</label><input class="form-control" name="seo_description" value="{{ old('seo_description', $post?->seo_description) }}" maxlength="300"></div>
<input type="hidden" name="cover_key" value="{{ old('cover_key', $post?->cover_key) }}">

@once
@push('scripts')
{{-- 1) API KEY GOES HERE in the CDN URL: /1/YOUR_API_KEY/tinymce/... --}}
<script src="https://cdn.tiny.cloud/1/y1arjz8q18ygqhdt9h6udqly19xaa4hw4yzpoqzrg9do2gbd/tinymce/7/tinymce.min.js" referrerpolicy="origin"></script>
<script>
(function () {
  var csrf = document.querySelector('meta[name=csrf-token]')?.content || '';

  function postJson(url, body) {
    return fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
      body: JSON.stringify(body)
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) {
        if (!r.ok) throw new Error(j.message || 'Upload failed.');
        return j;
      });
    });
  }

  function putFile(url, file, type) {
    return new Promise(function (resolve, reject) {
      var x = new XMLHttpRequest();
      x.open('PUT', url);
      x.setRequestHeader('Content-Type', type);
      x.onload = function () { x.status < 300 ? resolve() : reject(new Error('Storage refused the file (' + x.status + ').')); };
      x.onerror = function () { reject(new Error('Could not reach storage.')); };
      x.send(file);
    });
  }

  function uploadAndInsert(editor, file) {
    return postJson('{{ route('admin.content.blog.presign') }}', { mime: file.type, size: file.size })
      .then(function (p) {
        return putFile(p.url, file, p.contentType).then(function () { return p; });
      })
      .then(function (p) {
        if (p.kind === 'video') {
          editor.insertContent('<video controls preload="metadata" style="max-width:100%"><source src="' + p.publicUrl + '" type="' + p.contentType + '"></video>');
        } else {
          editor.insertContent('<img src="' + p.publicUrl + '" alt="" style="max-width:100%">');
        }
      })
      .catch(function (e) { editor.notificationManager.open({ text: e.message, type: 'error' }); });
  }

  function pickFile(accept, onPick) {
    var input = document.createElement('input');
    input.type = 'file';
    input.accept = accept;
    input.onchange = function () { if (input.files[0]) onPick(input.files[0]); };
    input.click();
  }

  tinymce.init({
    selector: '#blog-body',
    height: 600,
    promotion: false,
    branding: false,

    menubar: 'file edit view insert format tools table help',
    plugins: [
      'accordion', 'advlist', 'anchor', 'autolink', 'autoresize', 'autosave',
      'charmap', 'code', 'codesample', 'directionality', 'emoticons',
      'fullscreen', 'help', 'image', 'importcss', 'insertdatetime',
      'link', 'lists', 'media', 'nonbreaking', 'pagebreak', 'preview',
      'quickbars', 'save', 'searchreplace', 'table', 'visualblocks',
      'visualchars', 'wordcount'
    ],
    toolbar: 'undo redo | accordion accordionremove | blocks fontfamily fontsize | bold italic underline strikethrough | align numlist bullist | link insertImage insertVideo image media table | lineheight outdent indent | forecolor backcolor removeformat | charmap emoticons | code fullscreen preview | save print | pagebreak anchor codesample | ltr rtl',
    toolbar_mode: 'sliding',
    autosave_ask_before_unload: true,
    autosave_interval: '30s',
    autosave_prefix: '{path}{query}-{id}-',
    autosave_restore_when_empty: false,
    autosave_retention: '2m',
    image_advtab: true,
    image_caption: true,
    quickbars_selection_toolbar: 'bold italic | quicklink h2 h3 blockquote quickimage quicktable',
    noneditable_class: 'mceNonEditable',
    contextmenu: 'link image table',
    content_style: 'body { font-family: Helvetica, Arial, sans-serif; font-size: 16px; }',
    setup: function (editor) {
      editor.ui.registry.addButton('insertImage', {
        text: 'Image',
        onAction: function () { pickFile('image/*', function (f) { uploadAndInsert(editor, f); }); }
      });
      editor.ui.registry.addButton('insertVideo', {
        text: 'Video',
        onAction: function () { pickFile('video/*', function (f) { uploadAndInsert(editor, f); }); }
      });
    }
  });
})();
</script>
@endpush
@endonce