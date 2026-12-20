/* Agent side of platform support: thread rendering, polling, direct-to-R2 attachments. */
(function () {
  'use strict';
  var root = document.getElementById('pz-admin-chat');
  if (!root) { return; }
  var csrf = root.dataset.csrf, list = document.getElementById('adm-msgs');
  var cursor = root.dataset.cursor || null, seen = {}, files = [], timer = null, typing = false;

  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (text != null) { e.textContent = text; } return e; }
  function http(method, url, body) {
    var o = { method: method, headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' };
    if (body) { o.headers['Content-Type'] = 'application/json'; o.body = JSON.stringify(body); }
    return fetch(url, o).then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { if (!r.ok) { throw new Error(d.message || 'Something went wrong. Please try again.'); } return d; }); });
  }
  function fmt(iso) { try { return new Date(iso).toLocaleString([], { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }); } catch (e) { return ''; } }

  function render(m) {
    if (seen[m.id]) { return; } seen[m.id] = true;
    var cls = m.type === 'event' ? 'event' : m.type === 'note' ? 'note' : (m.sender === 'admin' ? 'agent' : '');
    var b = el('div', 'pz-adm-m ' + cls); b.dataset.id = m.id;
    if (m.type === 'event') { b.textContent = m.body; list.appendChild(b); return; }
    b.appendChild(el('div', 'who', m.name + ' - ' + (m.type === 'note' ? 'Internal note' : m.role) + ' - ' + fmt(m.at) + (m.status && m.mine ? ' - ' + m.status : '')));
    if (m.body) { var p = el('pre'); p.textContent = m.body; b.appendChild(p); }
    (m.attachments || []).forEach(function (a) {
      if (a.is_image) { var img = el('img'); img.src = a.url; img.alt = a.name; img.loading = 'lazy'; b.appendChild(img); }
      else { var l = el('a', 'd-block small mt-1', a.name); l.href = a.url; l.target = '_blank'; l.rel = 'noopener'; b.appendChild(l); }
    });
    list.appendChild(b);
  }
  function add(msgs) { var atBottom = list.scrollTop + list.clientHeight >= list.scrollHeight - 40; msgs.forEach(render); if (atBottom) { list.scrollTop = list.scrollHeight; } }
  try { add(JSON.parse(root.dataset.messages || '[]')); } catch (e) {}
  list.scrollTop = list.scrollHeight;

  function tick() {
    if (document.hidden) { return; }
    var u = root.dataset.poll + '?cursor=' + encodeURIComponent(cursor || '') + (typing ? '&typing=1' : '');
    http('GET', u).then(function (d) {
      add(d.messages || []); if (d.cursor) { cursor = d.cursor; }
      var o = document.getElementById('adm-other');
      if (o) { o.hidden = !d.other_agent; var s = o.querySelector('span'); if (s) { s.textContent = d.other_agent || ''; } }
      if ((d.status === 'closed') !== (root.dataset.closed === '1')) { window.location.reload(); }
    }).catch(function () {});
  }
  timer = setInterval(tick, 4000);

  var form = document.getElementById('adm-form');
  if (form) {
    var text = document.getElementById('adm-text'), err = document.getElementById('adm-err'), fl = document.getElementById('adm-files');
    var lastType = 0;
    text.addEventListener('input', function () { typing = true; lastType = Date.now(); setTimeout(function () { if (Date.now() - lastType >= 4900) { typing = false; } }, 5000); });
    document.getElementById('adm-canned').addEventListener('change', function () { if (this.value) { text.value = (text.value ? text.value + '\n' : '') + this.value; this.value = ''; text.focus(); } });
    function showErr(msg) { err.textContent = msg; err.hidden = !msg; }
    function chip(f) { var c = el('span', 'badge bg-secondary-subtle text-secondary-emphasis', f.name + (f.id ? '' : ' (uploading...)')); f.chip = c; fl.appendChild(c); }
    function upload(file) {
      var f = { name: file.name, id: null }; files.push(f); chip(f);
      http('POST', root.dataset.presign, { mime: file.type, size: file.size }).then(function (p) {
        return fetch(p.url, { method: 'PUT', headers: { 'Content-Type': p.contentType }, body: file }).then(function (r) {
          if (!r.ok) { throw new Error('The upload failed. Please try again.'); }
          return http('POST', root.dataset.complete, { key: p.key, name: file.name });
        });
      }).then(function (d) { f.id = d.id; f.chip.textContent = f.name; }).catch(function (e) { showErr(e.message); files.splice(files.indexOf(f), 1); f.chip.remove(); });
    }
    document.getElementById('adm-file').addEventListener('change', function () { showErr(''); Array.prototype.forEach.call(this.files, upload); this.value = ''; });
    text.addEventListener('paste', function (e) { var items = (e.clipboardData || {}).items || []; for (var i = 0; i < items.length; i++) { if (items[i].kind === 'file') { var f = items[i].getAsFile(); if (f) { upload(f); } } } });
    form.addEventListener('submit', function (e) {
      e.preventDefault(); showErr('');
      if (files.some(function (f) { return !f.id; })) { showErr('Wait for the upload to finish.'); return; }
      var btn = document.getElementById('adm-send'); btn.disabled = true;
      http('POST', root.dataset.send, { body: text.value, note: document.getElementById('adm-note').checked, attachment_ids: files.map(function (f) { return f.id; }) })
        .then(function (d) { add([d.message]); text.value = ''; files = []; fl.innerHTML = ''; typing = false; })
        .catch(function (er) { showErr(er.message); }).then(function () { btn.disabled = false; });
    });
  }
  Array.prototype.forEach.call(document.querySelectorAll('[data-adm-post]'), function (b) {
    b.addEventListener('click', function () { http('POST', b.getAttribute('data-adm-post')).then(function () { window.location.reload(); }).catch(function (er) { alert(er.message); }); });
  });
})();
