/*
 * Asset picker: every "image / video / file" input in the app side uses this instead of asking for a link.
 * A field is <div data-pz-field ...> (see resources/views/components/asset-field.blade.php). Clicking it opens one shared
 * pop-up where the person chooses from their assets or uploads new files straight to storage.
 */
(function () {
    var modal = document.getElementById('pz-picker');
    if (!modal) { return; }
    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var grid = modal.querySelector('[data-grid]');
    var msg = modal.querySelector('[data-msg]');
    var okBtn = modal.querySelector('[data-ok]');
    var countEl = modal.querySelector('[data-count]');
    var dropzone = modal.querySelector('[data-drop]');
    var fileInput = modal.querySelector('[data-file]');
    var progress = modal.querySelector('[data-progress]');
    var tabs = modal.querySelectorAll('[data-pane-tab]');
    var panes = modal.querySelectorAll('[data-pane]');
    var cur = null;          // the field being edited
    var picked = [];         // selected items while the pop-up is open
    var library = [];        // my images and videos
    var docs = [];           // my files

    var IMG = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'ico'];
    var VID = ['mp4', 'webm', 'mov', 'm4v'];
    function ext(s) { return String(s || '').split('?')[0].split('.').pop().toLowerCase(); }
    function kindOf(key) { var e = ext(key); return IMG.indexOf(e) > -1 ? 'image' : VID.indexOf(e) > -1 ? 'video' : 'file'; }
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function say(t, bad) { msg.textContent = t || ''; msg.className = 'pzp-msg' + (bad ? ' is-bad' : ''); }
    function api(url, opt) {
        opt = opt || {};
        var h = { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf };
        if (opt.body) { h['Content-Type'] = 'application/json'; }
        return fetch(url, { method: opt.method || 'GET', headers: h, body: opt.body ? JSON.stringify(opt.body) : undefined, credentials: 'same-origin' })
            .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) { throw new Error(j.message || 'Something went wrong. Please try again.'); } return j; }); });
    }

    // ------------------------------------------------------------- field (the thing on the page)
    function cfg(f) {
        return {
            name: f.dataset.name, kinds: (f.dataset.kinds || 'image').split(','), multiple: f.dataset.multiple === '1',
            max: parseInt(f.dataset.max || '1', 10), mode: f.dataset.mode || 'key', base: f.dataset.base || '',
        };
    }
    function valueOf(f, it) { return cfg(f).mode === 'url' ? it.url : it.key; }
    function initField(f) {
        var c = cfg(f);
        var initial = [];
        try { initial = JSON.parse(f.dataset.initial || '[]'); } catch (e) {}
        f._items = initial.map(function (i) { return normalise(f, i); });
        paintField(f);
        f.querySelectorAll('[data-pick]').forEach(function (b) { b.addEventListener('click', function () { open(f); }); });
        f.addEventListener('click', function (e) {
            var rm = e.target.closest('[data-remove]');
            if (rm) { f._items.splice(parseInt(rm.dataset.remove, 10), 1); paintField(f); }
            var main = e.target.closest('[data-main]');
            if (main) { var i = parseInt(main.dataset.main, 10); var it = f._items.splice(i, 1)[0]; f._items.unshift(it); paintField(f); }
        });
        return c;
    }
    function normalise(f, i) {
        var c = cfg(f);
        var key = i.key || '';
        var url = i.url || (key && /^https?:/.test(key) ? key : (c.base && key ? c.base.replace(/\/$/, '') + '/' + key : ''));
        return { key: key, url: url, kind: i.kind || kindOf(key || url), name: i.name || (key || url).split('/').pop() };
    }
    function thumb(it) {
        if (it.kind === 'image') { return '<img src="' + esc(it.url) + '" alt="">'; }
        if (it.kind === 'video') { return '<video src="' + esc(it.url) + '#t=0.5" muted preload="metadata"></video><span class="pzf-tag">Video</span>'; }
        return '<span class="pzf-file"><svg class="pz-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg><b>' + esc(ext(it.name).toUpperCase()) + '</b></span>';
    }
    function paintField(f) {
        var c = cfg(f);
        var box = f.querySelector('[data-items]');
        var html = f._items.map(function (it, i) {
            return '<div class="pzf-item" title="' + esc(it.name) + '">' + thumb(it) +
                (c.multiple && i === 0 && f._items.length > 1 ? '<span class="pzf-main">Main</span>' : '') +
                (c.multiple && i > 0 && it.kind === 'image' ? '<button type="button" class="pzf-star" data-main="' + i + '" title="Make main picture">Set main</button>' : '') +
                '<button type="button" class="pzf-x" data-remove="' + i + '" aria-label="Remove">&times;</button>' +
                (it.kind === 'file' ? '<span class="pzf-name">' + esc(it.name) + '</span>' : '') + '</div>';
        }).join('');
        box.innerHTML = html;
        // hidden inputs, always present so clearing a field is saved too
        f.querySelectorAll('input[data-managed]').forEach(function (n) { n.remove(); });
        var make = function (name, val) { var h = document.createElement('input'); h.type = 'hidden'; h.name = name; h.value = val; h.setAttribute('data-managed', '1'); f.appendChild(h); };
        if (c.multiple) { make(c.name + '[]', ''); f._items.forEach(function (it) { make(c.name + '[]', valueOf(f, it)); }); }
        else { make(c.name, f._items.length ? valueOf(f, f._items[0]) : ''); }
        var pick = f.querySelector('[data-pick]');
        if (pick) {
            var full = c.multiple && f._items.length >= c.max;
            pick.disabled = full;
            pick.querySelector('[data-label]').textContent = f._items.length ? (c.multiple ? (full ? 'Limit reached' : 'Add more') : 'Change') : (f.dataset.button || 'Choose or upload');
        }
        f.dispatchEvent(new CustomEvent('pz:change', { bubbles: true }));
    }

    // ------------------------------------------------------------------------- pop-up
    function allowed(it) { return cur && cfg(cur).kinds.indexOf(it.kind) > -1; }
    function open(f) {
        cur = f; picked = [];
        var c = cfg(f);
        var urls = f.dataset;
        modal.dataset.cap = c.multiple ? String(Math.max(0, c.max - f._items.length)) : '1';
        modal.querySelector('[data-title]').textContent = f.dataset.title || (c.kinds.indexOf('file') > -1 && c.kinds.length === 1 ? 'Choose or upload a file' : 'Choose or upload');
        modal.querySelector('[data-accept]').textContent = acceptText(c.kinds);
        fileInput.accept = acceptAttr(c.kinds);
        fileInput.multiple = c.multiple;
        var filesTab = modal.querySelector('[data-pane-tab="files"]');
        filesTab.hidden = c.kinds.indexOf('file') === -1;
        showPane('assets');
        progress.innerHTML = ''; say('');
        modal.hidden = false; document.body.classList.add('pzp-open');
        grid.innerHTML = '<p class="pzp-hint">Loading your assets...</p>';
        api(urls.mediaUrl).then(function (j) {
            library = (j.items || []).map(function (m) { return { key: m.key, url: m.url, kind: m.kind, name: m.alt || (m.key || '').split('/').pop(), id: m.id }; });
            drawGrid();
        }).catch(function (e) { grid.innerHTML = ''; say(e.message, true); });
        if (c.kinds.indexOf('file') > -1) {
            api(urls.filesUrl).then(function (j) { docs = (j.items || []).map(function (m) { return { key: m.key, url: '', kind: 'file', name: m.name, size: m.size }; }); drawFiles(); }).catch(function () {});
        }
        refresh();
    }
    function acceptText(k) {
        var t = [];
        if (k.indexOf('image') > -1) { t.push('pictures (JPG, PNG, WebP, GIF, SVG)'); }
        if (k.indexOf('video') > -1) { t.push('videos (MP4, WebM)'); }
        if (k.indexOf('file') > -1) { t.push('files (PDF, ZIP, EPUB, MP3, Word, Excel, PowerPoint)'); }
        return 'You can add ' + t.join(', ') + '.';
    }
    function acceptAttr(k) {
        var a = [];
        if (k.indexOf('image') > -1) { a.push('image/jpeg,image/png,image/webp,image/gif,image/svg+xml'); }
        if (k.indexOf('video') > -1) { a.push('video/mp4,video/webm'); }
        if (k.indexOf('file') > -1) { a.push('.pdf,.zip,.rar,.7z,.epub,.mobi,.mp3,.wav,.m4a,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.mov'); }
        return a.join(',');
    }
    function showPane(name) {
        tabs.forEach(function (t) { t.classList.toggle('active', t.dataset.paneTab === name); });
        panes.forEach(function (p) { p.hidden = p.dataset.pane !== name; });
    }
    function isPicked(it) { return picked.some(function (p) { return p.key === it.key; }); }
    function tile(it) {
        return '<button type="button" class="pzp-tile' + (isPicked(it) ? ' is-on' : '') + '" data-key="' + esc(it.key) + '" title="' + esc(it.name) + '">' + thumb(it) + '<span class="pzp-check">&#10003;</span></button>';
    }
    function drawGrid() {
        var list = library.filter(allowed);
        grid.innerHTML = list.length ? list.map(tile).join('') : '<p class="pzp-hint">Nothing here yet. Open the Upload tab and add your first file.</p>';
    }
    function drawFiles() {
        var box = modal.querySelector('[data-files]');
        box.innerHTML = docs.length ? docs.map(function (d) {
            return '<button type="button" class="pzp-row' + (isPicked(d) ? ' is-on' : '') + '" data-key="' + esc(d.key) + '"><span>' + esc(d.name) + '</span><small>' + (d.size ? Math.round(d.size / 1024) + ' KB' : '') + '</small></button>';
        }).join('') : '<p class="pzp-hint">No files yet. Upload one in the Upload tab.</p>';
    }
    function find(key) { return library.concat(docs).filter(function (x) { return x.key === key; })[0]; }
    function toggle(key) {
        var it = find(key); if (!it) { return; }
        var cap = parseInt(modal.dataset.cap, 10);
        if (isPicked(it)) { picked = picked.filter(function (p) { return p.key !== key; }); }
        else if (cap === 1) { picked = [it]; }
        else if (picked.length < cap) { picked.push(it); }
        else { say('You can pick up to ' + cap + ' here.', true); return; }
        say(''); drawGrid(); drawFiles(); refresh();
        if (cap === 1 && picked.length) { confirm(); }
    }
    function refresh() { countEl.textContent = picked.length ? picked.length + ' selected' : 'Nothing selected'; okBtn.disabled = picked.length === 0; }
    function confirm() {
        if (!cur || !picked.length) { return; }
        var c = cfg(cur);
        var add = picked.map(function (p) { return normalise(cur, p); });
        if (c.multiple) {
            add.forEach(function (a) { if (!cur._items.some(function (x) { return x.key === a.key; })) { cur._items.push(a); } });
            cur._items = cur._items.slice(0, c.max);
        } else { cur._items = [add[0]]; }
        paintField(cur); close();
    }
    function close() { modal.hidden = true; document.body.classList.remove('pzp-open'); cur = null; picked = []; }

    modal.addEventListener('click', function (e) {
        if (e.target === modal || e.target.closest('[data-close]')) { close(); return; }
        var t = e.target.closest('[data-key]'); if (t) { toggle(t.dataset.key); return; }
        var p = e.target.closest('[data-pane-tab]'); if (p) { showPane(p.dataset.paneTab); }
    });
    okBtn.addEventListener('click', confirm);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) { close(); } });

    // ---------------------------------------------------------------------- uploads
    dropzone.addEventListener('click', function () { fileInput.click(); });
    ['dragover', 'dragenter'].forEach(function (n) { dropzone.addEventListener(n, function (e) { e.preventDefault(); dropzone.classList.add('is-over'); }); });
    ['dragleave', 'drop'].forEach(function (n) { dropzone.addEventListener(n, function (e) { e.preventDefault(); dropzone.classList.remove('is-over'); }); });
    dropzone.addEventListener('drop', function (e) { upload(e.dataTransfer.files); });
    fileInput.addEventListener('change', function () { upload(fileInput.files); fileInput.value = ''; });

    function put(url, file, type, bar) {
        return new Promise(function (resolve, reject) {
            var x = new XMLHttpRequest();
            x.open('PUT', url);
            x.setRequestHeader('Content-Type', type);
            x.upload.onprogress = function (e) { if (e.lengthComputable) { bar.style.width = Math.round(e.loaded / e.total * 100) + '%'; } };
            x.onload = function () { x.status >= 200 && x.status < 300 ? resolve() : reject(new Error('Upload failed (' + x.status + '). Please try again.')); };
            x.onerror = function () { reject(new Error('Upload failed. Check your connection and try again.')); };
            x.send(file);
        });
    }
    function upload(files) {
        if (!cur || !files || !files.length) { return; }
        var f = cur, c = cfg(f);
        var cap = parseInt(modal.dataset.cap, 10);
        var list = Array.prototype.slice.call(files, 0, c.multiple ? Math.max(cap - picked.length, 1) : 1);
        list.forEach(function (file) {
            var row = document.createElement('div');
            row.className = 'pzp-up';
            row.innerHTML = '<span>' + esc(file.name) + '</span><div class="pzp-bar"><i></i></div><small></small>';
            progress.appendChild(row);
            var bar = row.querySelector('i'), note = row.querySelector('small');
            var isImg = file.type.indexOf('image/') === 0, isVid = file.type.indexOf('video/') === 0;
            var asMedia = (isImg && c.kinds.indexOf('image') > -1) || (isVid && c.kinds.indexOf('video') > -1);
            var asFile = !asMedia && c.kinds.indexOf('file') > -1;
            if (!asMedia && !asFile) { note.textContent = 'Not allowed here'; row.classList.add('is-bad'); return; }
            var pre = asMedia
                ? api(f.dataset.presignUrl, { method: 'POST', body: { mime: file.type, size: file.size } })
                : api(f.dataset.filePresignUrl, { method: 'POST', body: { name: file.name, mime: file.type, size: file.size } });
            pre.then(function (p) {
                return put(p.url, file, p.contentType || file.type, bar).then(function () {
                    return asMedia ? api(f.dataset.completeUrl, { method: 'POST', body: { key: p.key } })
                                   : api(f.dataset.fileCompleteUrl, { method: 'POST', body: { key: p.key, name: file.name } });
                });
            }).then(function (done) {
                note.textContent = 'Done'; bar.style.width = '100%'; row.classList.add('is-done');
                var it = asMedia
                    ? { key: done.item.key, url: done.item.url, kind: done.item.kind, name: done.item.alt || file.name, id: done.item.id }
                    : { key: done.item.key, url: '', kind: 'file', name: done.item.name, size: done.item.size };
                if (asMedia) { library.unshift(it); } else { docs.unshift(it); }
                if (!picked.some(function (p) { return p.key === it.key; })) {
                    if (cap === 1) { picked = [it]; } else if (picked.length < cap) { picked.push(it); }
                }
                refresh(); drawGrid(); drawFiles();
                if (cap === 1) { confirm(); }
            }).catch(function (e) { note.textContent = e.message; row.classList.add('is-bad'); });
        });
    }

    document.querySelectorAll('[data-pz-field]').forEach(initField);
    window.PzAssets = { init: initField, open: open };
})();
