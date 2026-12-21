/*
 * Marketing Studio.
 * A chat-style workspace: pick what to make on the left, describe it at the bottom, and the
 * result appears in the feed. Nothing reloads the page: a video that is being made shows as a
 * live card and updates itself when it is ready, and any creation can be edited.
 */
(function () {
    'use strict';
    var C = window.PZ_STUDIO;
    if (!C) { return; }

    // ---------- tiny helpers ----------
    function $(s, r) { return (r || document).querySelector(s); }
    function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
    function el(tag, cls, kids) {
        var e = document.createElement(tag);
        if (cls) { e.className = cls; }
        (kids || []).forEach(function (k) {
            if (k === null || k === undefined || k === false) { return; }
            e.appendChild(typeof k === 'string' ? document.createTextNode(k) : k);
        });
        return e;
    }
    function icon(name) {
        var src = document.querySelector('#sw-icons [data-i="' + name + '"] svg');
        return src ? src.cloneNode(true) : document.createTextNode('');
    }
    function store(k, v) {
        try { if (v === undefined) { return window.sessionStorage.getItem(k); } if (v === null) { window.sessionStorage.removeItem(k); } else { window.sessionStorage.setItem(k, v); } } catch (e) { /* private mode */ }
        return null;
    }

    var T = {};
    C.tools.forEach(function (t) { T[t.id] = t; });
    var feed = $('#sw-feed'), brief = $('#f-brief'), sendBtn = $('#studio-send'), errBox = $('#gen-error'), hintBox = $('#tool-hint');
    var field = $('[data-pz-field][data-name="studio_inputs"]');
    var studioEl = $('#studio');

    var items = C.items.slice();            // oldest first, like a chat
    var credits = C.credits;
    var state = { tool: C.firstTool, size: 'landscape', purpose: '', channel: 'instagram', site: C.siteId || '', product: '', course: '', editing: null, extra: {}, sending: 0 };
    var tmpN = 0;

    // ---------- labels ----------
    var TAGS = {
        flyer: ['image-plus', 'Flyer'], copy: ['pen-line', 'Ad copy'], video: ['film', 'Ads video'],
        remove_bg: ['scissors', 'Background removed'], enhance: ['sparkles', 'Enhanced picture'],
        edit_image: ['wand-sparkles', 'Edited picture'], edit_copy: ['wand-sparkles', 'Edited copy'], edit_video: ['wand-sparkles', 'New video version']
    };
    var FAMILY = { image: 'flyer', text: 'copy', video: 'video' };
    var CREDIT_FOR = { video: 'videos', flyer: 'flyers', remove_bg: 'flyers', enhance: 'flyers', copy: 'ai' };
    var CREDIT_LABEL = { videos: 'videos left', flyers: 'flyers left', ai: 'credits left' };

    function tagFor(it) {
        if (it.role === 'screen_demo') { return ['monitor', 'Screen demo']; }
        return TAGS[it.tool] || [it.kind === 'video' ? 'film' : (it.kind === 'text' ? 'pen-line' : 'image'), 'Creation'];
    }
    function sizeLabel(code) {
        var m = /^(\d+)x(\d+)$/.exec(code || '');
        if (m) { return m[1] + ' x ' + m[2] + ' px'; }
        return ({ landscape: 'Wide 16:9', portrait: 'Tall 9:16', square: 'Square 1:1' })[code] || '';
    }
    function ratioOf(code) {
        var m = /^(\d+)x(\d+)$/.exec(code || '');
        if (m) { return Math.max(0.25, Math.min(4, parseInt(m[1], 10) / parseInt(m[2], 10))); }
        return ({ landscape: 16 / 9, portrait: 9 / 16, square: 1 })[code] || 16 / 9;
    }
    function shapeStyle(node, code) {
        var r = ratioOf(code);
        node.style.setProperty('--sw-ratio', String(r));
        node.style.setProperty('--sw-w', Math.round(Math.max(180, Math.min(560, 440 * r))) + 'px');
    }
    function ago(iso) {
        var d = iso ? new Date(iso) : new Date(), s = Math.max(0, Math.round((Date.now() - d.getTime()) / 1000));
        if (s < 60) { return 'just now'; }
        if (s < 3600) { return Math.round(s / 60) + ' min ago'; }
        if (s < 86400) { return Math.round(s / 3600) + ' h ago'; }
        return d.toLocaleDateString(undefined, { day: 'numeric', month: 'short' }) + ' ' + d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }
    function elapsed(iso) {
        var s = Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 1000)), m = Math.floor(s / 60);
        return m > 0 ? m + 'm ' + ('0' + (s % 60)).slice(-2) + 's' : s + 's';
    }

    function showErr(t) { errBox.textContent = t; errBox.classList.remove('d-none'); }
    function hideErr() { errBox.classList.add('d-none'); }
    var toastTimer;
    function toast(msg) {
        var t = $('#sw-toast'); t.innerHTML = ''; t.appendChild(icon('circle-check')); t.appendChild(document.createTextNode(msg));
        t.classList.remove('d-none'); clearTimeout(toastTimer); toastTimer = setTimeout(function () { t.classList.add('d-none'); }, 4500);
    }

    // ---------- the feed ----------
    function nearBottom() { return feed.scrollHeight - feed.scrollTop - feed.clientHeight < 140; }
    function toBottom() { feed.scrollTop = feed.scrollHeight; }

    function userText(it) {
        var t = (it.brief || '').trim();
        if (!t) { t = (it.prompt || '').trim(); }
        return t || tagFor(it)[1];
    }

    function pendingBody(it) {
        var body = el('div', 'sw-body');
        if (it.kind === 'text') {
            body.appendChild(el('div', 'sw-lines', [el('i'), el('i'), el('i'), el('i')]));
            return body;
        }
        var isVideo = it.kind === 'video';
        var title = isVideo ? (it.tool === 'edit_video' ? 'Making the new version' : 'Making your video') : (it.tool === 'edit_image' ? 'Applying your change' : 'Designing your picture');
        var sub = isVideo ? 'This usually takes a few minutes. You can keep working or leave this page, it will be here when it is ready.' : 'Usually under a minute.';
        var inner = el('div', 'sw-skel-in', [el('div', 'sw-spin'), el('div', 'sw-skel-title', [title]), isVideo ? el('div', 'sw-bar-ind') : null,
            isVideo ? el('div', 'sw-skel-sub', ['Started ', el('b', null, [elapsed(it.created_at)]), ' ago']) : null, el('div', 'sw-skel-sub', [sub])]);
        if (isVideo) { inner.querySelector('b').setAttribute('data-since', it.created_at); }
        var media = el('div', 'sw-media sw-skel', [inner]);
        shapeStyle(media, it.size || (isVideo ? 'landscape' : 'square'));
        body.appendChild(media);
        return body;
    }

    function doneBody(it, fresh) {
        var body = el('div', 'sw-body');
        if (it.kind === 'text') {
            var parts = (it.text || '').split(/\n\s*---\s*\n/).map(function (x) { return x.trim(); }).filter(Boolean);
            var box = el('div', 'sw-copy');
            parts.forEach(function (p) {
                var b = el('button', 'sw-mini', [icon('copy'), 'Copy']); b.type = 'button';
                b.addEventListener('click', function () { copyText(p, b); });
                box.appendChild(el('div', 'sw-copy-item', [el('pre', null, [p]), b]));
            });
            body.appendChild(box);
            return body;
        }
        if (it.kind === 'video') {
            var vm = el('div', 'sw-media' + (fresh ? ' is-pop' : '')); shapeStyle(vm, it.size || 'landscape');
            var v = document.createElement('video'); v.controls = true; v.playsInline = true; v.preload = 'metadata'; v.src = it.url || '';
            if (it.clips && it.clips.length) { playClips(v, it); }
            vm.appendChild(v); body.appendChild(vm);
            return body;
        }
        var im = el('div', 'sw-media' + (it.tool === 'remove_bg' ? ' is-cutout' : '') + (fresh ? ' is-pop' : ''));
        im.style.aspectRatio = 'auto'; im.style.width = 'fit-content'; im.style.maxWidth = '100%';
        var img = document.createElement('img'); img.src = it.url || ''; img.alt = ''; img.loading = 'lazy';
        img.style.maxHeight = '460px'; img.style.width = 'auto'; img.style.maxWidth = '100%'; img.style.height = 'auto';
        img.addEventListener('click', function () { var lb = $('#sw-lightbox'); $('img', lb).src = it.url; lb.classList.remove('d-none'); });
        im.appendChild(img); body.appendChild(im);
        if (it.text) { body.appendChild(el('p', 'sw-skel-sub mt-2 mb-0', [it.text])); }
        return body;
    }

    /* A longer ad is several clips: play them one after another and stop at the chosen length. */
    function playClips(v, it) {
        var i = 0, before = 0;
        v.onended = function () {
            before += v.duration || 0;
            if (i + 1 < it.clips.length && before < it.seconds) { v.src = it.clips[++i]; v.play(); } else { i = 0; before = 0; v.src = it.clips[0]; }
        };
        v.ontimeupdate = function () { if (it.seconds && before + v.currentTime >= it.seconds && !v.paused) { v.pause(); i = 0; before = 0; v.src = it.clips[0]; } };
    }

    function failedBody(it) {
        return el('div', 'sw-body', [el('div', 'sw-fail', [icon('triangle-alert'), el('span', null, [it.error || 'That did not work. Please try again.'])])]);
    }

    function copyText(text, btn) {
        var done = function () { if (btn) { var o = btn.lastChild.textContent; btn.lastChild.textContent = 'Copied'; setTimeout(function () { btn.lastChild.textContent = o; }, 1500); } };
        if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(text).then(done); return; }
        var ta = document.createElement('textarea'); ta.value = text; document.body.appendChild(ta); ta.select();
        try { document.execCommand('copy'); done(); } catch (e) { /* ignore */ } document.body.removeChild(ta);
    }

    function actionsFor(it) {
        var row = el('div', 'sw-actions');
        function btn(label, ic, cls, fn) { var b = el('button', 'sw-btn ' + (cls || ''), [icon(ic), label]); b.type = 'button'; b.addEventListener('click', function () { fn(b); }); return b; }

        if (it.status === 'done' && it.editable) {
            row.appendChild(btn(it.kind === 'video' ? 'Change it' : 'Edit', 'pencil', 'primary', function () { startEdit(it); }));
        }
        if (it.status === 'done' && it.role === 'screen_demo') {
            row.appendChild(btn('Edit with AI', 'wand-sparkles', 'primary', function () { window.location = C.recorderUrl + '?item=' + encodeURIComponent(it.id); }));
        }
        if (it.status === 'done' && it.clips && it.clips.length) {
            row.appendChild(btn('Download full video', 'download', '', function (b) { window.pzJoinClips(it, b.lastChild); }));
        } else if (it.status === 'done' && it.url) {
            var a = el('a', 'sw-btn', [icon('download'), 'Download']); a.href = C.downloadUrl.replace('IDTOKEN', it.id); a.setAttribute('download', ''); row.appendChild(a);
        }
        if (it.status === 'done' && it.kind === 'text' && it.text) {
            var t = el('a', 'sw-btn', [icon('download'), 'Download']); t.href = C.downloadUrl.replace('IDTOKEN', it.id); t.setAttribute('download', ''); row.appendChild(t);
            row.appendChild(btn('Copy all', 'copy', '', function (b) { copyText(it.text, b); }));
        }
        if (it.status === 'failed') {
            row.appendChild(btn('Try again', 'rotate-ccw', 'primary', function () { retry(it); }));
        }
        if (it.status !== 'pending' || !it.tmp) {
            row.appendChild(btn('Delete', 'trash-2', 'danger', function (b) {
                if (!b.classList.contains('is-sure')) { b.classList.add('is-sure'); b.lastChild.textContent = 'Sure?'; setTimeout(function () { b.classList.remove('is-sure'); b.lastChild.textContent = 'Delete'; }, 3000); return; }
                removeItem(it);
            }));
        }
        return row;
    }

    function renderTurn(it, fresh) {
        var tag = tagFor(it);
        var parent = it.parent_id ? items.filter(function (x) { return x.id === it.parent_id; })[0] : null;
        var bubble = el('div', 'sw-bubble', [it.tool && it.tool.indexOf('edit_') === 0 ? el('small', null, [parent ? 'Change to the ' + tagFor(parent)[1].toLowerCase() + ' above' : 'Change to an earlier creation']) : null, userText(it)]);

        var meta = [];
        var sz = sizeLabel(it.size); if (sz && it.kind !== 'text' && it.role !== 'screen_demo') { meta.push(sz); }
        if (it.about) { meta.push(it.about); }
        if (it.site) { meta.push(it.site); }
        meta.push(ago(it.created_at));

        var status = el('span', 'sw-status ' + it.status, [icon(it.status === 'done' ? 'circle-check' : (it.status === 'failed' ? 'triangle-alert' : 'clock')), it.status === 'done' ? 'Ready' : (it.status === 'failed' ? 'Failed' : 'Making')]);
        var head = el('div', 'sw-card-h', [el('span', 'sw-tag', [icon(tag[0]), tag[1]]), el('span', 'sw-meta', [meta.join(' \u00b7 ')]), status]);
        var body = it.status === 'pending' ? pendingBody(it) : (it.status === 'failed' ? failedBody(it) : doneBody(it, fresh));
        var card = el('div', 'sw-card', [head, body, actionsFor(it)]);

        var node = el('article', 'sw-turn', [it.role === 'screen_demo' ? null : el('div', 'sw-ask', [bubble]), card]);
        node.dataset.id = it.id; node.dataset.status = it.status;
        return node;
    }

    function nodeFor(id) { return $$('.sw-turn', feed).filter(function (n) { return n.dataset.id === id; })[0]; }

    function paintAll() {
        $$('.sw-turn', feed).forEach(function (n) { n.remove(); });
        items.forEach(function (it) { feed.appendChild(renderTurn(it, false)); });
        feed.classList.toggle('has-items', items.length > 0);
        feed.style.scrollBehavior = 'auto'; toBottom(); feed.style.scrollBehavior = '';
    }

    function addItem(it, fresh) {
        items.push(it);
        feed.classList.add('has-items');
        var stick = nearBottom();
        feed.appendChild(renderTurn(it, fresh));
        if (stick || fresh) { toBottom(); }
    }

    function replaceItem(oldId, it, fresh) {
        var i = items.map(function (x) { return x.id; }).indexOf(oldId);
        if (i < 0) { items.push(it); } else { items[i] = it; }
        var old = nodeFor(oldId), stick = nearBottom();
        var n = renderTurn(it, fresh);
        if (old) { old.replaceWith(n); } else { feed.appendChild(n); }
        if (stick) { toBottom(); }
    }

    function removeItem(it) {
        function gone() {
            items = items.filter(function (x) { return x.id !== it.id; });
            var n = nodeFor(it.id); if (n) { n.remove(); }
            feed.classList.toggle('has-items', items.length > 0);
            if (state.editing && state.editing.id === it.id) { stopEdit(); }
        }
        if (it.tmp) { gone(); return; }
        fetch(C.deleteUrl.replace('ITEMTOKEN', encodeURIComponent(it.id)), {
            method: 'DELETE', headers: { 'X-CSRF-TOKEN': C.csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin'
        }).then(function (r) { if (r.ok) { gone(); } else { showErr('That could not be deleted. Please try again.'); } }).catch(function () { showErr('No connection. Please try again.'); });
    }

    // ---------- live updates (no page reload) ----------
    var pollTimer = null, pollFails = 0;
    function pendingIds() { return items.filter(function (i) { return i.status === 'pending' && !i.tmp; }).map(function (i) { return i.id; }); }

    function schedulePoll() {
        clearTimeout(pollTimer);
        if (!pendingIds().length) { return; }
        var wait = document.hidden ? 15000 : Math.min(4000 + pollFails * 2000, 12000);
        pollTimer = setTimeout(poll, wait);
    }

    function poll() {
        var ids = pendingIds();
        if (!ids.length) { return; }
        fetch(C.hubUrl + (C.hubUrl.indexOf('?') < 0 ? '?' : '&') + 'ids=' + encodeURIComponent(ids.join(',')), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) { if (!r.ok) { throw new Error('poll'); } return r.json(); })
            .then(function (j) {
                pollFails = 0;
                if (j.credits) { setCredits(j.credits); }
                (j.items || []).forEach(function (fresh) {
                    var cur = items.filter(function (x) { return x.id === fresh.id; })[0];
                    if (!cur || cur.status === fresh.status) { return; }
                    replaceItem(fresh.id, fresh, true);
                    if (fresh.status === 'done') { toast('Your ' + tagFor(fresh)[1].toLowerCase() + ' is ready.'); notifyTitle(); }
                    if (fresh.status === 'failed') { toast('One of your creations did not finish.'); }
                });
            })
            .catch(function () { pollFails++; })
            .then(schedulePoll);
    }

    var baseTitle = document.title;
    function notifyTitle() { if (document.hidden) { document.title = '(Ready) ' + baseTitle; } }
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { document.title = baseTitle; if (pendingIds().length) { clearTimeout(pollTimer); poll(); } } });

    // "Started 2m 05s ago" ticks once a second without redrawing the card.
    setInterval(function () { $$('[data-since]').forEach(function (b) { b.textContent = elapsed(b.getAttribute('data-since')); }); }, 1000);

    // ---------- plan counters ----------
    function setCredits(c) {
        credits = c;
        $$('[data-left]').forEach(function (n) { var v = c[n.dataset.left] ? c[n.dataset.left].left : 0; n.textContent = v; n.classList.toggle('is-zero', v === 0); });
        paintCredit();
    }
    function activeToolId() { return state.editing ? FAMILY[state.editing.kind] : state.tool; }
    function paintCredit() {
        var key = CREDIT_FOR[activeToolId()] || 'ai', left = credits[key] ? credits[key].left : 0;
        $('#sw-credit-n').textContent = left; $('#sw-credit-l').textContent = CREDIT_LABEL[key];
        $('#sw-credit').classList.toggle('is-zero', left === 0);
    }

    // ---------- options panel ----------
    function applyTool() {
        var id = activeToolId(), t = T[id];
        $$('.sw-tool').forEach(function (b) { var on = b.dataset.tool === state.tool && !state.editing; b.classList.toggle('active', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); });
        var editing = !!state.editing;
        studioEl.classList.toggle('is-editing', editing);
        $('#sw-edit-note').classList.toggle('d-none', !editing);
        $('#sec-size').classList.toggle('is-hidden', !t.sizes || editing);
        $('#sec-length').classList.toggle('is-hidden', t.kind !== 'video' || editing);
        $('#sec-purpose').classList.toggle('is-hidden', !t.ask || editing);
        $('#sec-channel').classList.toggle('is-hidden', !t.channel || editing);
        $('#custom-wrap').classList.toggle('d-none', state.size !== 'custom' || !t.sizes);
        $('#sw-pics').classList.toggle('d-none', editing);

        if (editing) {
            var k = state.editing.kind;
            brief.placeholder = k === 'image' ? 'What should change? Example: make the background blue and the headline bigger.'
                : (k === 'text' ? 'How should it change? Example: shorter, and mention free delivery.' : 'What should change in the new version? Example: slower, brighter, end with "Order today".');
            hintBox.textContent = k === 'video' ? 'Video models cannot edit a finished clip, so this makes a new version with your change. It uses one video.' : (k === 'image' ? 'Your original stays as it is. The edit is saved as a new picture.' : 'Your original stays as it is. The change is saved as new copy.');
        } else {
            brief.placeholder = t.ph;
            hintBox.textContent = t.off || t.hint;
        }
        sendBtn.disabled = state.sending > 0 || !t.on;
        renderIdeas(); renderChips(); paintCredit();
    }

    function renderIdeas() {
        var box = $('#sw-ideas'); box.innerHTML = '';
        (T[state.tool].ex || []).forEach(function (x) { var b = el('button', null, [x]); b.type = 'button'; b.addEventListener('click', function () { brief.value = x; autoGrow(); brief.focus(); saveDraft(); }); box.appendChild(b); });
    }

    function openSec(name) { var d = $('.sw-sec[data-sec="' + name + '"]'); if (d && !d.classList.contains('is-hidden')) { d.open = true; d.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); } }

    function renderChips() {
        var box = $('#sw-chips'); box.innerHTML = '';
        function chip(ic, text, sec, cls, fn) {
            var b = el('button', 'sw-chip ' + (cls || ''), [icon(ic), el('span', null, [text])]); b.type = 'button';
            b.addEventListener('click', fn || function () { openSec(sec); }); box.appendChild(b);
        }
        if (state.editing) {
            var tg = tagFor(state.editing);
            chip('pencil', 'Editing: ' + tg[1].toLowerCase(), '', 'is-edit', stopEdit);
            return;
        }
        var t = T[state.tool];
        chip(t.icon, t.title, 'tools');
        if (t.sizes) { chip('layers', state.size === 'custom' ? 'Custom size' : sizeLabel(state.size).split(' ')[0], 'size'); }
        if (t.ask && state.purpose) { chip('image-plus', state.purpose, 'purpose'); }
        if (t.channel) { chip('pen-line', state.channel.charAt(0).toUpperCase() + state.channel.slice(1), 'channel'); }
        if (state.site) {
            var s = C.catalog.filter(function (x) { return x.id === state.site; })[0];
            if (s) { chip('image', s.name, 'site'); }
        }
        var n = pictureKeys().length; if (n) { chip('image', n + (n === 1 ? ' picture' : ' pictures') + ' added', 'site'); }
    }

    $$('.sw-tool').forEach(function (b) { b.addEventListener('click', function () { state.tool = b.dataset.tool; hideErr(); applyTool(); }); });

    $$('.sw-sizes button').forEach(function (b) { b.addEventListener('click', function () {
        state.size = b.dataset.size; $$('.sw-sizes button').forEach(function (x) { x.classList.toggle('active', x === b); }); applyTool();
    }); });
    $$('#purpose-pills button').forEach(function (b) { b.addEventListener('click', function () {
        state.purpose = state.purpose === b.dataset.purpose ? '' : b.dataset.purpose;
        $$('#purpose-pills button').forEach(function (x) { x.classList.toggle('active', x.dataset.purpose === state.purpose); }); renderChips(); if (!brief.value) { brief.focus(); }
    }); });
    $$('#channel-pills button').forEach(function (b) { b.addEventListener('click', function () {
        state.channel = b.dataset.channel; $$('#channel-pills button').forEach(function (x) { x.classList.toggle('active', x === b); }); renderChips();
    }); });

    // website, product, course (all already on the page, so no reload)
    var selSite = $('#f-site'), selProduct = $('#f-product'), selCourse = $('#f-course'), tray = $('#tray-product');
    function fillSelect(sel, rows, none) {
        sel.innerHTML = ''; var o = document.createElement('option'); o.value = ''; o.textContent = none; sel.appendChild(o);
        rows.forEach(function (r) { var x = document.createElement('option'); x.value = r.id; x.textContent = r.name; sel.appendChild(x); });
    }
    function currentSite() { return C.catalog.filter(function (x) { return x.id === state.site; })[0]; }
    function showSite() {
        var s = currentSite(); $('#site-extra').classList.toggle('d-none', !s);
        state.product = ''; state.course = ''; state.extra = {};
        if (s) { fillSelect(selProduct, s.products, 'None'); fillSelect(selCourse, s.courses, 'None'); }
        showTray(); renderChips();
    }
    function showTray() {
        var s = currentSite(), row = null;
        if (s) { row = s.products.filter(function (r) { return r.id === state.product; })[0] || s.courses.filter(function (r) { return r.id === state.course; })[0] || null; }
        var grid = $('[data-grid]', tray); grid.innerHTML = ''; state.extra = {};
        if (!row || !row.images.length) { tray.classList.add('d-none'); return; }
        row.images.forEach(function (im) { var i = document.createElement('img'); i.src = im.url; i.alt = ''; i.dataset.key = im.key; i.className = 'pick-thumb'; grid.appendChild(i); });
        tray.classList.remove('d-none');
    }
    selSite.addEventListener('change', function () { state.site = selSite.value; showSite(); });
    selProduct.addEventListener('change', function () { state.product = selProduct.value; if (state.product) { state.course = ''; selCourse.value = ''; } showTray(); renderChips(); });
    selCourse.addEventListener('change', function () { state.course = selCourse.value; if (state.course) { state.product = ''; selProduct.value = ''; } showTray(); renderChips(); });
    tray.addEventListener('click', function (e) {
        var t = e.target.closest('.pick-thumb'); if (!t) { return; }
        if (state.extra[t.dataset.key]) { delete state.extra[t.dataset.key]; } else { state.extra[t.dataset.key] = 1; }
        t.classList.toggle('on', !!state.extra[t.dataset.key]); renderChips();
    });

    function clearPictures() {
        var b; while (field && (b = $('[data-remove]', field))) { b.click(); }
    }
    if (field) { field.addEventListener('pz:change', function () { renderChips(); }); }

    function pictureKeys() {
        var k = (field && field._items ? field._items.map(function (i) { return i.key; }) : []).concat(Object.keys(state.extra));
        return k.filter(function (v, i) { return v && k.indexOf(v) === i; }).slice(0, 6);
    }

    // ---------- composer ----------
    function autoGrow() { brief.style.height = 'auto'; brief.style.height = Math.min(200, brief.scrollHeight) + 'px'; }
    function saveDraft() { if (!state.editing) { store('pz-studio-draft', brief.value || null); } }
    brief.addEventListener('input', function () { autoGrow(); saveDraft(); hideErr(); });
    brief.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); submit(); }
        if (e.key === 'Escape' && state.editing) { stopEdit(); }
    });
    sendBtn.addEventListener('click', submit);

    function startEdit(it) {
        state.editing = it; hideErr(); brief.value = ''; autoGrow();
        var bar = $('#sw-edit'); bar.classList.remove('d-none');
        var th = $('#sw-edit-thumb'); th.innerHTML = '';
        if (it.kind === 'image' && it.url) { var i = document.createElement('img'); i.src = it.url; i.alt = ''; th.appendChild(i); } else { th.appendChild(icon(tagFor(it)[0])); }
        $('#sw-edit-title').textContent = 'Editing your ' + tagFor(it)[1].toLowerCase();
        $('#sw-edit-sub').textContent = it.kind === 'text' ? (it.text || '').slice(0, 90) : userText(it).slice(0, 90);
        applyTool(); brief.focus();
        $('#sw-composer').scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }
    function stopEdit() {
        state.editing = null; $('#sw-edit').classList.add('d-none'); brief.value = store('pz-studio-draft') || ''; autoGrow(); applyTool();
    }
    $('#sw-edit-cancel').addEventListener('click', stopEdit);

    function retry(it) {
        if (it.tool && it.tool.indexOf('edit_') === 0) {
            var src = items.filter(function (x) { return x.id === it.parent_id; })[0];
            if (src && src.editable) { startEdit(src); brief.value = it.brief || ''; autoGrow(); return; }
        }
        var id = it.tool && T[it.tool] ? it.tool : ({ image: 'flyer', text: 'copy', video: 'video' })[it.kind];
        if (state.editing) { stopEdit(); }
        state.tool = id; brief.value = it.brief || ''; autoGrow(); applyTool(); hideErr(); brief.focus();
    }

    $('#sw-reset').addEventListener('click', function () {
        stopEdit(); brief.value = ''; store('pz-studio-draft', null); autoGrow();
        state.purpose = ''; state.extra = {}; $$('#purpose-pills button').forEach(function (x) { x.classList.remove('active'); });
        clearPictures(); hideErr(); applyTool();
    });

    function submit() {
        if (sendBtn.disabled) { return; }
        hideErr();
        var edit = state.editing, id = activeToolId(), t = T[id];
        if (!t.on) { showErr(t.off || 'That tool is not available.'); return; }
        var text = brief.value.trim();
        var keys = edit ? [] : pictureKeys();

        if (edit && !text) { showErr('Tell me what to change first (a few words is enough).'); return; }
        if (!edit && t.needs && !keys.length) { showErr('Choose or upload at least one picture first.'); return; }
        if (!edit && id === 'flyer' && !state.purpose && !text && !state.product && !state.course && !keys.length) { showErr('First choose what the flyer is for, then tell me a little about it.'); return; }
        if (!edit && (id === 'copy' || id === 'video') && !text && !state.product && !state.course && !keys.length) { showErr('Tell me what it is about first (a few words is enough).'); return; }

        var size = '';
        if (!edit && t.sizes) {
            size = state.size;
            if (size === 'custom') {
                var w = parseInt($('#f-w').value, 10), h = parseInt($('#f-h').value, 10);
                if (!(w >= 256 && w <= 4096 && h >= 256 && h <= 4096)) { showErr('Custom size: width and height must each be between 256 and 4096.'); openSec('size'); return; }
                size = w + 'x' + h;
            }
        }
        var body = { site_id: edit ? '' : (state.site || ''), product_id: edit ? '' : state.product, course_id: edit ? '' : state.course, brief: text, input_keys: keys };
        if (edit) { body.edit_of = edit.id; }
        if (size) { body.size = size; }
        if (!edit && id === 'video' && $('#f-seconds').value) {
            var secs = parseInt($('#f-seconds').value, 10);
            if (!(secs >= 5 && secs <= C.adMax)) { showErr('Choose between 5 and ' + C.adMax + ' seconds.'); openSec('length'); return; }
            body.seconds = secs;
        }
        if (!edit && id === 'flyer' && state.purpose) { body.purpose = state.purpose; }
        if (!edit && id === 'copy') { body.channel = state.channel; }

        // Show the card at once: the person sees their request land and that it is being made.
        var kind = edit ? edit.kind : t.kind;
        var tmp = {
            id: 'tmp-' + (++tmpN), tmp: true, role: '', kind: kind, status: 'pending', url: null, text: null, error: null,
            tool: edit ? 'edit_' + kind.replace('text', 'copy') : id, brief: text, prompt: t.title, size: edit ? (edit.size || null) : (size || null),
            about: null, site: null, editable: false, parent_id: edit ? edit.id : null, created_at: new Date().toISOString()
        };
        addItem(tmp, true);

        brief.value = ''; store('pz-studio-draft', null); autoGrow();
        if (!edit) { clearPictures(); state.extra = {}; $$('.pick-thumb', tray).forEach(function (x) { x.classList.remove('on'); }); }
        if (edit) { state.editing = null; $('#sw-edit').classList.add('d-none'); }
        state.sending++; sendBtn.classList.add('is-busy'); applyTool();

        fetch(C.createUrl.replace('KINDTOKEN', edit ? FAMILY[edit.kind] : id), {
            method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': C.csrf, 'Accept': 'application/json' }, credentials: 'same-origin', body: JSON.stringify(body)
        }).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, status: r.status, j: j }; });
        }).then(function (r) {
            if (r.j.credits) { setCredits(r.j.credits); }
            if (!r.ok) {
                var msg = r.j.message || (r.status === 419 ? 'Your session expired. Reload the page and try again.' : 'The studio could not finish that. Please try again.');
                var failed = r.j.failed || null;
                var shown = failed ? Object.assign({}, failed, { error: msg, brief: text }) : Object.assign({}, tmp, { status: 'failed', error: msg, tmp: true });
                replaceItem(tmp.id, shown, true);
                (r.j.items || []).forEach(function (x) { addItem(x, true); });
                return;
            }
            var made = r.j.items || [];
            if (!made.length) { removeItem(tmp); return; }
            replaceItem(tmp.id, made[0], true);
            made.slice(1).forEach(function (x) { addItem(x, true); });
            schedulePoll();
        }).catch(function () {
            replaceItem(tmp.id, Object.assign({}, tmp, { status: 'failed', error: 'No connection. Check your internet and try again.' }), true);
        }).then(function () {
            state.sending--; sendBtn.classList.remove('is-busy'); applyTool();
        });
    }

    // ---------- lightbox ----------
    var lb = $('#sw-lightbox');
    lb.addEventListener('click', function () { lb.classList.add('d-none'); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { lb.classList.add('d-none'); } });

    // ---------- start ----------
    var draft = store('pz-studio-draft'); if (draft) { brief.value = draft; }
    showSite();
    paintAll();
    applyTool(); setCredits(credits); autoGrow();
    if (window.matchMedia && window.matchMedia('(max-width: 991.98px)').matches) {
        $$('.sw-sec').forEach(function (d) { if (d.dataset.sec !== 'tools') { d.open = false; } });
    }
    schedulePoll();
})();
