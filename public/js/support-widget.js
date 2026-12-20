/* Pagezo support widget: help search, new chat, conversations, rating, uploads straight to R2.
   Short polling every few seconds, only while a conversation is on screen and the tab is visible.
   Plain JS, no build step. Any element with [data-open-support] opens the panel. */
(function () {
  'use strict';
  if (window.PzSupport) { return; }

  var root, cfg, panel, fab, badge, titleEl, backBtn, listCount;
  var views = {};
  var current = { view: 'home', thread: null, form: null };
  var panelOpen = false;
  var searchSeq = 0;

  // ---------- helpers ----------
  function $(sel, ctx) { return (ctx || document).querySelector(sel); }
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) { n.className = cls; }
    if (text !== undefined && text !== null) { n.textContent = text; }
    return n;
  }
  function icon(name) {
    var t = root.querySelector('template[data-icon="' + name + '"]');
    return t ? t.innerHTML : '';
  }
  function withIcon(node, name, label) {
    node.innerHTML = icon(name);
    if (label) { node.appendChild(document.createTextNode(' ' + label)); }
    return node;
  }
  function url(key, id) { return cfg.urls[key].replace('__ID__', encodeURIComponent(id || '')); }
  function csrf() {
    var m = document.querySelector('meta[name=csrf-token]');
    return (m && m.content) || cfg.csrf || '';
  }

  function http(method, u, body) {
    var opts = { method: method, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } };
    if (method !== 'GET') {
      opts.headers['Content-Type'] = 'application/json';
      opts.headers['X-CSRF-TOKEN'] = csrf();
      opts.body = JSON.stringify(body || {});
    }
    return fetch(u, opts).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) {
        if (!r.ok) {
          var msg = j.message;
          if (j.errors) { var k = Object.keys(j.errors)[0]; if (k) { msg = j.errors[k][0]; } }
          if (r.status === 419) { msg = 'Your session timed out. Please reload the page and try again.'; }
          if (r.status === 429) { msg = 'You are doing that too fast. Please wait a moment and try again.'; }
          if (r.status === 404 && !msg) { msg = 'We could not find that chat.'; }
          throw new Error(msg || 'Something went wrong. Please try again.');
        }
        return j;
      });
    });
  }

  function put(u, file, type, progress) {
    return new Promise(function (resolve, reject) {
      var x = new XMLHttpRequest();
      x.open('PUT', u);
      x.setRequestHeader('Content-Type', type);
      x.upload.onprogress = function (e) { if (e.lengthComputable && progress) { progress(Math.round(e.loaded / e.total * 100)); } };
      x.onload = function () { x.status < 300 ? resolve() : reject(new Error('The file could not be uploaded (' + x.status + '). Please try again.')); };
      x.onerror = function () { reject(new Error('We could not reach file storage. Check your connection and try again.')); };
      x.send(file);
    });
  }

  function uploadOne(chatId, file, messageId, progress) {
    return http('POST', url('presign', chatId), { mime: file.type, size: file.size, name: file.name })
      .then(function (p) { return put(p.url, file, p.contentType, progress).then(function () { return p; }); })
      .then(function (p) { return http('POST', url('complete', chatId), { key: p.key, name: file.name, message_id: messageId || null }); })
      .then(function (r) { return r.attachment; });
  }

  function fmtTime(iso) {
    if (!iso) { return ''; }
    var d = new Date(iso), now = new Date();
    var t = d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    if (d.toDateString() === now.toDateString()) { return t; }
    return d.toLocaleDateString([], { day: 'numeric', month: 'short' }) + ', ' + t;
  }
  function fmtSize(n) {
    if (n >= 1048576) { return (n / 1048576).toFixed(1) + ' MB'; }
    return Math.max(1, Math.round(n / 1024)) + ' KB';
  }

  function setBadge(n) {
    n = parseInt(n, 10) || 0;
    badge.textContent = n > 9 ? '9+' : String(n);
    badge.hidden = n < 1;
    fab.setAttribute('aria-label', n > 0 ? 'Open support chat, ' + n + ' unread' : 'Open support chat');
    if (listCount) { listCount.textContent = String(n); listCount.hidden = n < 1; }
  }

  // ---------- attachments (queue, paste, previews) ----------
  function Attach(container, textarea) {
    var self = this;
    this.files = [];
    this.enabled = !!cfg.uploads;
    this.root = el('div', 'pz-sup-attach');
    this.chips = el('div', 'pz-sup-chips');
    this.btn = el('button', 'btn btn-outline-secondary btn-sm');
    this.btn.type = 'button';
    withIcon(this.btn, 'paperclip', 'Attach');
    this.input = el('input');
    this.input.type = 'file';
    this.input.multiple = true;
    this.input.hidden = true;
    this.input.accept = cfg.mimes.join(',');
    this.note = el('div', 'pz-sup-note', 'File uploads are switched off right now. Describe the problem in words and we will ask for a screenshot if we need one.');
    this.err = el('div', 'pz-sup-err');
    this.err.hidden = true;

    if (this.enabled) {
      this.btn.addEventListener('click', function () { self.input.click(); });
      this.input.addEventListener('change', function () { Array.prototype.forEach.call(self.input.files, function (f) { self.add(f); }); self.input.value = ''; });
      if (textarea) {
        textarea.addEventListener('paste', function (e) {
          var items = (e.clipboardData && e.clipboardData.items) || [];
          var got = false;
          Array.prototype.forEach.call(items, function (it) {
            if (it.kind === 'file' && it.type.indexOf('image/') === 0) {
              var f = it.getAsFile();
              if (f) {
                var ext = (f.type.split('/')[1] || 'png').replace('jpeg', 'jpg');
                self.add(new File([f], 'screenshot-' + Date.now() + '.' + ext, { type: f.type }));
                got = true;
              }
            }
          });
          if (got) { e.preventDefault(); }
        });
      }
    } else {
      this.btn.hidden = true;
    }
    container.appendChild(this.chips);
    this.root.appendChild(this.btn);
    this.root.appendChild(this.input);
    this.container = container;
  }
  Attach.prototype.add = function (file) {
    var self = this;
    this.err.hidden = true;
    if (cfg.mimes.indexOf(file.type) === -1) { return this.fail('"' + file.name + '" is not an allowed type. Use images, PDF, ZIP, text, MP4 or WebM.'); }
    if (file.size > cfg.maxMb * 1048576) { return this.fail('"' + file.name + '" is bigger than ' + cfg.maxMb + ' MB.'); }
    if (this.files.length >= 5) { return this.fail('You can send up to 5 files at a time.'); }
    var item = { file: file, chip: el('span', 'pz-sup-chip'), label: el('span', null, file.name) };
    if (file.type.indexOf('image/') === 0) {
      var im = el('img'); im.alt = ''; im.src = URL.createObjectURL(file); item.chip.appendChild(im); item.preview = im.src;
    }
    var rm = el('button'); rm.type = 'button'; rm.setAttribute('aria-label', 'Remove ' + file.name); rm.innerHTML = icon('x');
    rm.addEventListener('click', function () { self.remove(item); });
    item.chip.appendChild(item.label); item.chip.appendChild(rm);
    this.chips.appendChild(item.chip);
    this.files.push(item);
  };
  Attach.prototype.remove = function (item) {
    this.files = this.files.filter(function (i) { return i !== item; });
    if (item.preview) { URL.revokeObjectURL(item.preview); }
    item.chip.remove();
  };
  Attach.prototype.clear = function () { var all = this.files.slice(); var s = this; all.forEach(function (i) { s.remove(i); }); };
  Attach.prototype.fail = function (msg) { this.err.textContent = msg; this.err.hidden = false; };

  // ---------- message rendering ----------
  function renderAttachments(list) {
    if (!list || !list.length) { return null; }
    var wrap = el('div', 'pz-sup-atts');
    list.forEach(function (a) {
      var node;
      if (a.url && a.is_image) {
        node = el('a'); node.href = a.url; node.target = '_blank'; node.rel = 'noopener';
        var im = el('img'); im.loading = 'lazy'; im.src = a.url; im.alt = a.name; node.appendChild(im);
      } else if (a.url && a.is_video) {
        node = el('video'); node.controls = true; node.preload = 'metadata'; node.src = a.url;
      } else {
        node = a.url ? el('a', 'pz-sup-file') : el('span', 'pz-sup-file');
        if (a.url) { node.href = a.url; node.target = '_blank'; node.rel = 'noopener'; }
        node.innerHTML = icon('file-text');
        node.appendChild(el('span', null, a.name + ' (' + fmtSize(a.size) + ')'));
      }
      wrap.appendChild(node);
    });
    return wrap;
  }

  function ticks(status) {
    var t = el('span', 'pz-sup-ticks' + (status === 'read' ? ' is-read' : ''));
    t.innerHTML = icon(status === 'read' ? 'circle-check' : 'check');
    t.appendChild(document.createTextNode(status === 'read' ? 'Seen' : status === 'delivered' ? 'Delivered' : 'Sent'));
    return t;
  }

  function renderMessage(m) {
    if (m.type === 'event') {
      var ev = el('div', 'pz-sup-event');
      ev.innerHTML = icon(m.event === 'joined' ? 'user-check' : m.event === 'reopened' ? 'rotate-ccw' : 'info');
      ev.appendChild(document.createTextNode(m.body + ' '));
      ev.appendChild(el('time', null, fmtTime(m.at)));
      ev.dataset.id = m.id;
      return ev;
    }
    var row = el('div', 'pz-sup-msg is-' + m.sender + (m.mine ? ' is-mine' : ''));
    row.dataset.id = m.id;
    row.appendChild(el('span', 'pz-sup-avatar', m.initial));
    var wrap = el('div', 'pz-sup-wrap');
    var head = el('div', 'pz-sup-msghead');
    head.appendChild(el('strong', null, m.name));
    head.appendChild(el('span', 'pz-sup-role', m.role));
    head.appendChild(el('time', null, fmtTime(m.at)));
    wrap.appendChild(head);
    if (m.body) { wrap.appendChild(el('div', 'pz-sup-bubble', m.body)); }
    var atts = renderAttachments(m.attachments);
    if (atts) { wrap.appendChild(atts); }
    if (m.mine && m.status) { var s = ticks(m.status); s.dataset.ticks = '1'; wrap.appendChild(s); }
    row.appendChild(wrap);
    return row;
  }

  // ---------- Thread: one conversation ----------
  function Thread(container, chatId, opts) {
    this.container = container;
    this.chatId = chatId;
    this.opts = opts || {};
    this.cursor = null;
    this.seen = {};
    this.timer = null;
    this.running = false;
    this.busy = false;
    this.meta = null;
    this.skipRating = false;
    this.build();
  }

  Thread.prototype.build = function () {
    var self = this;
    var c = this.container;
    c.innerHTML = '';
    var box = el('div', 'pz-sup-thread');
    this.metaBar = el('div', 'pz-sup-chatmeta');
    this.list = el('div', 'pz-sup-msgs');
    this.list.setAttribute('role', 'log');
    this.list.setAttribute('aria-live', 'polite');
    this.list.appendChild(el('div', 'pz-sup-hint', 'Loading the conversation...'));
    this.closedBox = el('div', 'pz-sup-closed');
    this.closedBox.hidden = true;

    this.form = el('form', 'pz-sup-composer');
    this.text = el('textarea', 'form-control');
    this.text.rows = 2;
    this.text.maxLength = 5000;
    this.text.placeholder = 'Write a message...';
    this.text.setAttribute('aria-label', 'Message');
    this.formErr = el('div', 'pz-sup-err');
    this.formErr.hidden = true;
    this.form.appendChild(this.text);
    this.attach = new Attach(this.form, this.text);
    this.form.appendChild(this.attach.err);
    this.form.appendChild(this.formErr);
    var row = el('div', 'pz-sup-row');
    row.appendChild(this.attach.root);
    var grow = el('div', 'pz-sup-grow');
    if (!this.attach.enabled) { grow.appendChild(this.attach.note); }
    row.appendChild(grow);
    this.sendBtn = el('button', 'btn btn-primary btn-sm');
    this.sendBtn.type = 'submit';
    withIcon(this.sendBtn, 'send', 'Send');
    row.appendChild(this.sendBtn);
    this.form.appendChild(row);

    box.appendChild(this.metaBar);
    box.appendChild(this.list);
    box.appendChild(this.closedBox);
    box.appendChild(this.form);
    c.appendChild(box);

    this.form.addEventListener('submit', function (e) { e.preventDefault(); self.send(); });
    this.text.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); self.send(); }
    });
  };

  Thread.prototype.start = function () {
    if (this.running) { return; }
    this.running = true;
    this.tick(true);
  };
  Thread.prototype.stop = function () {
    this.running = false;
    clearTimeout(this.timer);
  };
  Thread.prototype.schedule = function () {
    var self = this;
    clearTimeout(this.timer);
    if (this.running) { this.timer = setTimeout(function () { self.tick(false); }, cfg.poll_ms || 4000); }
  };
  Thread.prototype.tick = function (first) {
    var self = this;
    if (!this.running) { return; }
    if (document.hidden && !first) { this.schedule(); return; }
    var u = url('poll', this.chatId) + (this.cursor ? '?after=' + encodeURIComponent(this.cursor) : '');
    http('GET', u).then(function (d) { self.apply(d); }).catch(function (e) {
      if (!self.loaded) { self.list.innerHTML = ''; self.list.appendChild(el('div', 'pz-sup-err', e.message)); }
    }).then(function () { self.schedule(); });
  };

  Thread.prototype.nearBottom = function () {
    var l = this.list;
    return l.scrollHeight - l.scrollTop - l.clientHeight < 80;
  };

  Thread.prototype.apply = function (d) {
    var self = this;
    var first = !this.loaded;
    this.loaded = true;
    var stick = first || this.nearBottom();
    if (first) { this.list.innerHTML = ''; }
    (d.messages || []).forEach(function (m) { self.add(m); });
    if (d.cursor) { this.cursor = d.cursor; }
    (d.reads || []).forEach(function (id) {
      var n = self.list.querySelector('[data-id="' + id + '"] [data-ticks]');
      if (n && !n.classList.contains('is-read')) { var s = ticks('read'); s.dataset.ticks = '1'; n.replaceWith(s); }
    });
    this.setMeta(d.chat);
    if (typeof d.total_unread !== 'undefined') { setBadge(d.total_unread); }
    if (first && !this.list.children.length) { this.list.appendChild(el('div', 'pz-sup-hint', 'No messages yet.')); }
    if (stick) { this.list.scrollTop = this.list.scrollHeight; }
  };

  Thread.prototype.add = function (m) {
    if (this.seen[m.id]) { return; }
    this.seen[m.id] = true;
    this.list.appendChild(renderMessage(m));
  };

  Thread.prototype.setMeta = function (m) {
    if (!m) { return; }
    var self = this;
    var sig = [m.closed, m.needs_rating, m.rating, m.can_reopen, this.skipRating].join('|');
    this.meta = m;
    this.metaBar.innerHTML = '';
    var left = el('span', null, m.agent ? 'Handled by ' + m.agent : 'Waiting for a support agent');
    var st = el('span', 'pz-sup-status is-' + m.status, m.status_label);
    this.metaBar.appendChild(left);
    this.metaBar.appendChild(st);
    if (this.opts.onMeta) { this.opts.onMeta(m); }

    this.form.hidden = !!m.closed;
    this.closedBox.hidden = !m.closed;
    if (m.closed && sig !== this.closedSig) { this.renderClosed(m); }
    this.closedSig = sig;
  };

  Thread.prototype.renderClosed = function (m) {
    var self = this;
    var b = this.closedBox;
    b.innerHTML = '';
    var wasRated = m.rating !== null && m.rating !== undefined;
    if (m.needs_rating && !this.skipRating) {
      b.appendChild(el('strong', null, 'How was this chat?'));
      var stars = el('div', 'pz-sup-stars');
      stars.setAttribute('role', 'radiogroup');
      stars.setAttribute('aria-label', 'Rating from 1 to 5 stars');
      var value = 0, btns = [];
      for (var i = 1; i <= 5; i++) {
        (function (n) {
          var s = el('button', 'pz-sup-star'); s.type = 'button'; s.innerHTML = icon('star');
          s.setAttribute('role', 'radio'); s.setAttribute('aria-checked', 'false'); s.setAttribute('aria-label', n + (n === 1 ? ' star' : ' stars'));
          s.addEventListener('click', function () {
            value = n;
            btns.forEach(function (x, idx) { var on = idx < n; x.classList.toggle('is-on', on); x.setAttribute('aria-checked', idx === n - 1 ? 'true' : 'false'); });
          });
          btns.push(s); stars.appendChild(s);
        })(i);
      }
      var comment = el('textarea', 'form-control form-control-sm'); comment.rows = 2; comment.maxLength = 1000; comment.placeholder = 'Anything you want to add? (optional)'; comment.setAttribute('aria-label', 'Comment');
      var err = el('div', 'pz-sup-err'); err.hidden = true;
      var row = el('div', 'pz-sup-row');
      var go = el('button', 'btn btn-primary btn-sm', 'Send rating'); go.type = 'button';
      var skip = el('button', 'btn btn-outline-secondary btn-sm', 'Skip'); skip.type = 'button';
      row.appendChild(go); row.appendChild(skip);
      b.appendChild(stars); b.appendChild(comment); b.appendChild(err); b.appendChild(row);
      go.addEventListener('click', function () {
        if (!value) { err.textContent = 'Choose a star rating first, or skip.'; err.hidden = false; return; }
        go.disabled = true;
        http('POST', url('rate', self.chatId), { rating: value, comment: comment.value }).then(function (r) { self.setMeta(r.chat); })
          .catch(function (e) { err.textContent = e.message; err.hidden = false; go.disabled = false; });
      });
      skip.addEventListener('click', function () { self.skipRating = true; self.closedSig = null; self.renderClosed(m); });
      return;
    }
    if (wasRated) { b.appendChild(el('div', 'mb-2', 'Thanks for your feedback. You rated this chat ' + m.rating + ' out of 5.')); }
    b.appendChild(el('div', 'mb-2', 'This chat is closed.'));
    if (m.can_reopen) {
      var re = el('button', 'btn btn-outline-secondary btn-sm'); re.type = 'button';
      withIcon(re, 'rotate-ccw', 'Reopen this chat');
      var rerr = el('div', 'pz-sup-err'); rerr.hidden = true;
      re.addEventListener('click', function () {
        re.disabled = true;
        http('POST', url('reopen', self.chatId)).then(function (r) { self.setMeta(r.chat); self.tick(false); })
          .catch(function (e) { rerr.textContent = e.message; rerr.hidden = false; re.disabled = false; });
      });
      b.appendChild(re); b.appendChild(rerr);
      b.appendChild(el('div', 'pz-sup-note mt-2', 'You can reopen a closed chat for ' + m.reopen_days + ' days.'));
    } else {
      b.appendChild(el('div', 'pz-sup-note', 'Need more help? Start a new chat and mention this one.'));
    }
    if (m.needs_rating && this.skipRating) {
      var again = el('button', 'btn btn-link btn-sm p-0 mt-2', 'Rate this chat'); again.type = 'button';
      again.addEventListener('click', function () { self.skipRating = false; self.closedSig = null; self.renderClosed(m); });
      b.appendChild(again);
    }
  };

  Thread.prototype.showError = function (msg) { this.formErr.textContent = msg; this.formErr.hidden = false; };

  Thread.prototype.send = function () {
    var self = this;
    if (this.busy) { return; }
    var body = this.text.value.trim();
    var items = this.attach.files.slice();
    this.formErr.hidden = true;
    if (!body && !items.length) { this.showError('Write a message or add a file before sending.'); return; }
    this.busy = true;
    this.sendBtn.disabled = true;

    var ids = [];
    var chain = Promise.resolve();
    items.forEach(function (it) {
      chain = chain.then(function () {
        it.label.textContent = it.file.name + ' (0%)';
        return uploadOne(self.chatId, it.file, null, function (p) { it.label.textContent = it.file.name + ' (' + p + '%)'; })
          .then(function (a) { ids.push(a.id); });
      });
    });
    chain.then(function () {
      return http('POST', url('send', self.chatId), { body: body, attachment_ids: ids });
    }).then(function (r) {
      self.text.value = '';
      self.attach.clear();
      self.add(r.message);
      self.setMeta(r.chat);
      self.list.scrollTop = self.list.scrollHeight;
    }).catch(function (e) {
      items.forEach(function (it) { it.label.textContent = it.file.name; });
      self.showError(e.message);
    }).then(function () {
      self.busy = false;
      self.sendBtn.disabled = false;
    });
  };

  // ---------- New conversation: the chat itself, no form ----------
  // Nothing is created on the server until the first message is sent. That message starts the chat.
  function buildNewForm(container, done) {
    container.innerHTML = '';
    var box = el('div', 'pz-sup-thread');
    var list = el('div', 'pz-sup-msgs');
    list.setAttribute('role', 'log');
    list.setAttribute('aria-live', 'polite');
    list.appendChild(renderMessage({
      id: 'welcome', type: 'message', sender: 'admin', mine: false, name: 'Support', initial: 'S', role: 'Support agent',
      body: 'Hi! Tell us what you need help with and we will reply here. You can paste a screenshot too.', at: new Date().toISOString(), attachments: []
    }));

    var form = el('form', 'pz-sup-composer');
    var text = el('textarea', 'form-control');
    text.rows = 2; text.maxLength = 5000; text.placeholder = 'Write a message...';
    text.setAttribute('aria-label', 'Message');
    var err = el('div', 'pz-sup-err'); err.hidden = true;
    form.appendChild(text);
    var attach = new Attach(form, text);
    form.appendChild(attach.err);
    form.appendChild(err);
    var row = el('div', 'pz-sup-row');
    row.appendChild(attach.root);
    var grow = el('div', 'pz-sup-grow');
    if (!attach.enabled) { grow.appendChild(attach.note); }
    row.appendChild(grow);
    var go = el('button', 'btn btn-primary btn-sm'); go.type = 'submit';
    withIcon(go, 'send', 'Send');
    row.appendChild(go);
    form.appendChild(row);

    box.appendChild(list);
    box.appendChild(form);
    container.appendChild(box);

    var busy = false;
    function submit() {
      if (busy) { return; }
      var body = text.value.trim();
      var items = attach.files.slice();
      err.hidden = true;
      if (!body && !items.length) { err.textContent = 'Write a message or add a file before sending.'; err.hidden = false; return; }
      // A chat needs some words to open with; files alone get a short line.
      var message = body || 'Sent a file';
      busy = true; go.disabled = true;

      var mine = renderMessage({
        id: 'pending', type: 'message', sender: 'user', mine: true, name: 'You', initial: 'Y', role: 'You',
        body: message, at: new Date().toISOString(), attachments: [], status: 'sent'
      });
      list.appendChild(mine);
      list.scrollTop = list.scrollHeight;

      var created;
      http('POST', cfg.urls.store, { message: message })
        .then(function (r) {
          created = r;
          var failed = null;
          var chain = Promise.resolve();
          items.forEach(function (it) {
            chain = chain.then(function () {
              it.label.textContent = it.file.name + ' (0%)';
              return uploadOne(r.chat.id, it.file, r.message.id, function (p) { it.label.textContent = it.file.name + ' (' + p + '%)'; })
                .catch(function (ex) { failed = failed || ex.message; });
            });
          });
          return chain.then(function () { return failed; });
        })
        .then(function (failed) {
          text.value = '';
          attach.clear();
          done(created.chat.id, failed ? 'Your chat was started, but a file could not be sent: ' + failed + ' You can attach it again below.' : null);
        })
        .catch(function (ex) {
          mine.remove();
          text.value = message === 'Sent a file' && !body ? '' : message;
          err.textContent = ex.message; err.hidden = false;
          busy = false; go.disabled = false;
        });
    }
    form.addEventListener('submit', function (e) { e.preventDefault(); submit(); });
    text.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey && !e.ctrlKey && !e.metaKey && !e.altKey) { e.preventDefault(); submit(); }
      else if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); submit(); }
    });
    return { focus: function () { text.focus(); } };
  }

  // ---------- Panel navigation ----------
  var TITLES = { home: 'How can we help?', new: 'New conversation', list: 'My chats', chat: 'Conversation' };

  function stopThread() {
    if (current.thread) { current.thread.stop(); }
  }

  function show(name) {
    if (name !== 'chat') { stopThread(); }
    Object.keys(views).forEach(function (k) { views[k].classList.toggle('is-active', k === name); });
    current.view = name;
    titleEl.textContent = TITLES[name] || 'Support';
    backBtn.hidden = name === 'home';
  }

  function openHome() {
    show('home');
    var s = $('[data-sup-search]', views.home);
    if (s && panelOpen) { s.focus(); }
    http('GET', cfg.urls.summary).then(function (d) { setBadge(d.unread); }).catch(function () {});
  }

  function openNew() {
    show('new');
    current.form = buildNewForm(views.new, function (chatId, warning) { openChat(chatId, warning); });
    current.form.focus();
  }

  function openList() {
    show('list');
    var v = views.list;
    v.innerHTML = '';
    v.appendChild(el('div', 'pz-sup-hint', 'Loading your chats...'));
    http('GET', cfg.urls.chats).then(function (d) {
      setBadge(d.unread);
      v.innerHTML = '';
      var top = el('button', 'btn btn-primary btn-sm mb-2', 'Start a new chat'); top.type = 'button';
      top.addEventListener('click', openNew);
      v.appendChild(top);
      if (!d.chats.length) { v.appendChild(el('div', 'pz-sup-hint', 'You have not started a chat yet.')); return; }
      var ul = el('ul', 'pz-sup-list');
      d.chats.forEach(function (c) {
        var li = el('li');
        var b = el('button', 'pz-sup-item'); b.type = 'button';
        var t = el('div', 'pz-sup-item-top');
        t.appendChild(el('strong', null, c.subject));
        var right = el('span');
        if (c.unread > 0) { right.appendChild(el('span', 'pz-sup-count', String(c.unread))); }
        right.appendChild(el('span', 'pz-sup-status is-' + c.status, c.status_label));
        t.appendChild(right);
        b.appendChild(t);
        b.appendChild(el('div', 'pz-sup-item-sub', (c.agent ? c.agent + ': ' : '') + (c.last || 'No messages yet')));
        b.addEventListener('click', function () { openChat(c.id); });
        li.appendChild(b); ul.appendChild(li);
      });
      v.appendChild(ul);
    }).catch(function (e) { v.innerHTML = ''; v.appendChild(el('div', 'pz-sup-err', e.message)); });
  }

  function openChat(id, warning) {
    stopThread();
    show('chat');
    var t = new Thread(views.chat, id, { onMeta: function (m) { titleEl.textContent = m.subject; } });
    current.thread = t;
    if (warning) { var w = el('div', 'pz-sup-err', warning); t.list.parentNode.insertBefore(w, t.list); }
    if (panelOpen) { t.start(); }
  }

  function openPanel(view, chatId) {
    panelOpen = true;
    panel.hidden = false;
    fab.setAttribute('aria-expanded', 'true');
    if (view === 'new') { openNew(); }
    else if (view === 'list') { openList(); }
    else if (view === 'chat' && chatId) { openChat(chatId); }
    else if (current.view === 'chat' && current.thread) { show('chat'); current.thread.start(); }
    else if (current.view === 'new' || current.view === 'list') { show(current.view); }
    else { openHome(); }
  }

  function closePanel() {
    panelOpen = false;
    panel.hidden = true;
    stopThread();
    fab.setAttribute('aria-expanded', 'false');
    fab.focus();
    http('GET', cfg.urls.summary).then(function (d) { setBadge(d.unread); }).catch(function () {});
  }

  function goBack() {
    if (current.view === 'chat') { stopThread(); current.thread = null; openList(); }
    else { openHome(); }
  }

  // ---------- Help search ----------
  function setupSearch() {
    var input = $('[data-sup-search]', views.home);
    var out = $('[data-sup-results]', views.home);
    var timer = null;
    input.addEventListener('input', function () {
      clearTimeout(timer);
      var q = input.value.trim();
      if (q.length < 2) { out.innerHTML = ''; return; }
      timer = setTimeout(function () {
        var seq = ++searchSeq;
        http('GET', cfg.urls.search + '?q=' + encodeURIComponent(q)).then(function (d) {
          if (seq !== searchSeq) { return; }
          out.innerHTML = '';
          if (!d.articles.length) {
            var li = el('li', 'pz-sup-hint', 'No matching articles. Tap "Chat with support" and we will help.');
            out.appendChild(li); return;
          }
          d.articles.forEach(function (a) {
            var li = el('li');
            var link = el('a', 'pz-sup-result'); link.href = a.url; link.target = '_blank'; link.rel = 'noopener';
            link.appendChild(el('strong', null, a.title));
            link.appendChild(el('small', null, a.excerpt || a.category));
            li.appendChild(link); out.appendChild(li);
          });
        }).catch(function () {});
      }, 250);
    });
  }

  // ---------- Boot ----------
  function init() {
    root = document.getElementById('pz-support');
    if (!root) { return; }
    try { cfg = JSON.parse(root.getAttribute('data-config')); } catch (e) { return; }
    panel = $('#pz-sup-panel', root);
    fab = $('#pz-sup-fab', root);
    badge = $('.pz-sup-badge', root);
    titleEl = $('[data-sup-title]', root);
    backBtn = $('[data-sup-back]', root);
    listCount = $('[data-sup-listcount]', root);
    ['home', 'new', 'list', 'chat'].forEach(function (k) { views[k] = $('[data-view="' + k + '"]', root); });

    fab.addEventListener('click', function () { panelOpen ? closePanel() : openPanel(); });
    $('[data-sup-close]', root).addEventListener('click', closePanel);
    backBtn.addEventListener('click', goBack);
    root.addEventListener('click', function (e) {
      var g = e.target.closest('[data-sup-go]');
      if (!g) { return; }
      if (g.dataset.supGo === 'new') { openNew(); } else { openList(); }
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && panelOpen) { closePanel(); } });
    document.addEventListener('click', function (e) {
      var t = e.target.closest ? e.target.closest('[data-open-support]') : null;
      if (!t) { return; }
      e.preventDefault();
      var chat = t.getAttribute('data-support-chat');
      openPanel(t.hasAttribute('data-support-new') ? 'new' : chat ? 'chat' : null, chat);
    });
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden && !panelOpen) { http('GET', cfg.urls.summary).then(function (d) { setBadge(d.unread); }).catch(function () {}); }
    });
    setupSearch();

    // Unread badge: asked once when the page loads (polling runs only while a chat is open).
    http('GET', cfg.urls.summary).then(function (d) { setBadge(d.unread); }).catch(function () {});

    // Full-page conversation (My support > a chat) reuses the same thread code.
    var page = document.querySelector('[data-support-page]');
    if (page) {
      var pt = new Thread(page, page.getAttribute('data-chat-id'), { page: true });
      pt.start();
      window.addEventListener('beforeunload', function () { pt.stop(); });
    }
  }

  window.PzSupport = { open: function (view, chatId) { openPanel(view, chatId); } };
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
