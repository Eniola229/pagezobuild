/* Pagezo page editor (plain JS, no build step), GrapesJS.
 *
 * Same way of working as a modern drag-and-drop builder: sections on the left (click or drag),
 * Layers, a Media library, site-wide design tokens, a style panel (Design) and a Settings panel
 * for the selected element on the right. The AI lives in two places: an AI tab in the left
 * panel and an AI pop-up button on the canvas. Both share one conversation.
 *
 * What is saved: the page HTML (cleaned of editor leftovers) and the page CSS the style panel
 * produced. Site-wide colours and fonts are Design Tokens saved on the site, never in page CSS.
 */
(function () {
    'use strict';

    const cfgEl = document.getElementById('pb-config');
    if (!cfgEl) { return; }

    const $ = (s, r) => (r || document).querySelector(s);
    const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));

    function failLoading(msg) {
        const t = $('#pb-loading-text');
        const l = $('#pb-loading');
        if (t) { t.textContent = msg; }
        if (l) { const s = $('.spin', l); if (s) { s.style.display = 'none'; } }
    }

    if (typeof grapesjs === 'undefined') { failLoading('The editor files did not load. Refresh the page and try again.'); return; }

    let cfg;
    try { cfg = JSON.parse(cfgEl.textContent); } catch (e) { failLoading('The editor could not read this page. Refresh and try again.'); return; }

    const csrf = cfg.csrf;
    const tokens = Object.assign({}, cfg.tokens);
    const locked = (cfg.locked || []).slice();
    const askHistory = [];
    let dirty = false;
    let ready = false;

    // ── small helpers ───────────────────────────────────────────────────
    const esc = (s) => String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

    function h(tag, attrs, kids) {
        const el = document.createElement(tag);
        Object.keys(attrs || {}).forEach((k) => {
            if (k === 'text') { el.textContent = attrs[k]; } else if (k === 'html') { el.innerHTML = attrs[k]; } else { el.setAttribute(k, attrs[k]); }
        });
        (kids || []).forEach((c) => { if (c) { el.appendChild(c); } });
        return el;
    }

    // Customers never see raw server or validation text: they get a short sentence about what to do next.
    const FIELD_MESSAGES = {
        html: 'This page has nothing in it yet. Add a section first.',
        instruction: 'Type what you want the AI to change first.',
        title: 'Please give this page a name.',
        css: 'Some of the styling on this page is too large to save. Remove some custom styling and try again.',
        mime: 'That file type is not supported. Use JPG, PNG, WebP, GIF, SVG, MP4 or WebM.',
        size: 'That file is too large. Try a smaller one.',
        key: 'That upload could not be completed. Please try again.'
    };
    function friendlyError(status, data) {
        if (status === 419) { return 'Your session expired. Refresh the page to sign in again.'; }
        if (status === 422 && data && data.errors) {
            const field = Object.keys(data.errors)[0].split('.')[0];
            // messages we wrote ourselves (e.g. "This page is empty…") are kept; raw rule text is replaced
            return FIELD_MESSAGES[field] || 'Something in your changes could not be accepted. Please check it and try again.';
        }
        if (status === 422 && data && data.message) { return data.message; }
        if (status === 402 || status === 502) { return (data && data.message) || 'That did not work just now. Please try again in a moment.'; }
        if (status === 401) { return 'You are signed out. Refresh the page to sign in again.'; }
        if (status === 403) { return 'You do not have access to do that.'; }
        if (status === 404) { return 'This could not be found. Refresh the page and try again.'; }
        if (status === 429) { return 'You are going a little fast. Wait a moment and try again.'; }
        return 'Something went wrong on our side. Please try again in a moment.';
    }

    async function api(url, opts) {
        opts = opts || {};
        const res = await fetch(url, {
            method: opts.method || 'GET',
            credentials: 'same-origin',
            headers: Object.assign({ 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, opts.body ? { 'Content-Type': 'application/json' } : {}),
            body: opts.body ? JSON.stringify(opts.body) : undefined
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const err = new Error(friendlyError(res.status, data));
            err.status = res.status;
            throw err;
        }
        return data;
    }

    // ── toast ───────────────────────────────────────────────────────────
    const toastEl = $('#pb-toast');
    let toastTimer;
    function toast(msg, opts) {
        opts = opts || {};
        toastEl.className = (opts.err ? 'err ' : '') + 'show';
        toastEl.innerHTML = '<span></span>';
        toastEl.firstChild.textContent = msg;
        if (opts.link) {
            const a = document.createElement('a');
            a.href = opts.link.href; a.textContent = opts.link.label;
            if (opts.link.blank) { a.target = '_blank'; a.rel = 'noopener'; }
            toastEl.appendChild(a);
        }
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { toastEl.classList.remove('show'); }, opts.ms || 3600);
    }

    // ── design tokens (site-wide; live in the canvas as CSS variables) ──
    function tokenCss() {
        const vars = Object.keys(tokens)
            .filter((k) => /^[a-z0-9_]+$/.test(k) && typeof tokens[k] === 'string' && !/[{};<>]|url\s*\(/i.test(tokens[k]))
            .map((k) => '--pb-' + k.replace(/_/g, '-') + ':' + tokens[k] + ';');
        return ':root{' + vars.join('') + '}';
    }

    // ── links: friendly "Link to" list ──────────────────────────────────
    const quickLinks = (cfg.pages || []).map((p) => ({ label: p.title + ' page', value: p.path }));
    if (cfg.whatsapp) { quickLinks.push({ label: 'WhatsApp', value: cfg.whatsapp }); }

    const pbPlugin = (ed) => {
        ed.Components.addType('pb-link', {
            extend: 'link',
            isComponent: (el) => (el.tagName === 'A' ? { type: 'pb-link' } : false),
            model: {
                defaults: {
                    traits: [
                        { type: 'select', name: 'quick', label: 'Link to', changeProp: true,
                          options: [{ id: '', name: 'Choose a page…' }].concat(quickLinks.map((l) => ({ id: l.value, name: l.label }))) },
                        { name: 'href', label: 'Web address' },
                        { type: 'select', name: 'target', label: 'Opens in', options: [{ id: '', name: 'Same tab' }, { id: '_blank', name: 'New tab' }] },
                        { name: 'title', label: 'Tooltip' }
                    ]
                },
                init() { this.on('change:quick', () => { const v = this.get('quick'); if (v) { this.addAttributes({ href: v }); } }); }
            }
        });

        // pictures: a clear button in Settings that opens the picture library
        ed.Components.addType('image', {
            model: {
                defaults: {
                    traits: [
                        {
                            type: 'button', name: 'pb-pick', text: 'Choose or upload picture', full: true,
                            command: (e2) => {
                                const sel = e2.getSelected();
                                if (!sel) { return; }
                                e2.runCommand('core:open-assets', {
                                    target: sel, types: ['image'], accept: 'image/*',
                                    onSelect() { e2.Modal.close(); e2.AssetManager.setTarget(null); }
                                });
                            }
                        },
                        { name: 'alt', label: 'Description (for search and screen readers)' }
                    ]
                }
            }
        });
    };

    // ── media upload (browser straight to Cloudflare R2) ────────────────
    let media = [];

    async function uploadOne(file, alt) {
        const presigned = await api(cfg.mediaPresign, { method: 'POST', body: { mime: file.type, size: file.size } });
        const put = await fetch(presigned.url, { method: 'PUT', headers: { 'Content-Type': file.type }, body: file });
        if (!put.ok) { throw new Error('The upload to storage failed (' + put.status + '). Try again.'); }
        const done = await api(cfg.mediaComplete, { method: 'POST', body: { key: presigned.key, alt: alt || '' } });
        return done.item;
    }

    async function uploadMany(files, alt, onMsg) {
        const list = Array.from(files || []);
        const added = [];
        for (let i = 0; i < list.length; i++) {
            if (onMsg) { onMsg('Uploading ' + (i + 1) + ' of ' + list.length + '…'); }
            try {
                const item = await uploadOne(list[i], alt);
                media.unshift(item);
                added.push(item);
                if (item.kind === 'image') {
                    editor.AssetManager.add({ type: 'image', src: item.url, name: item.alt || '', mediaId: item.id });
                }
            } catch (err) {
                if (onMsg) { onMsg(err.message, true); }
                toast(err.message, { err: true, ms: 7000 });
                renderMedia();
                return added;
            }
        }
        renderMedia();
        if (onMsg) { onMsg(added.length ? 'Uploaded.' : ''); }
        return added;
    }

    // ── editor ──────────────────────────────────────────────────────────
    const editor = grapesjs.init({
        plugins: [pbPlugin],
        container: '#gjs',
        height: '100%',
        width: 'auto',
        fromElement: false,
        storageManager: false,
        undoManager: { trackSelection: false },
        panels: { defaults: [] },
        components: cfg.bodyHtml || '',
        style: cfg.pageCss || '',
        selectorManager: { componentFirst: true, appendTo: document.createElement('div') },
        blockManager: { appendTo: '#pb-blocks', appendOnClick: false },
        layerManager: { appendTo: '#pb-layers' },
        traitManager: { appendTo: '#pb-traits' },
        styleManager: { appendTo: '#pb-styles', sectors: [] },
        deviceManager: { devices: [
            { id: 'Desktop', name: 'Desktop', width: '' },
            { id: 'Tablet', name: 'Tablet', width: '820px', widthMedia: '992px' },
            { id: 'Mobile', name: 'Mobile', width: '390px', widthMedia: '600px' }
        ] },
        canvas: { styles: [cfg.fontsCss, cfg.baseCss].concat(cfg.templateCss || []) },
        assetManager: {
            assets: [],
            disableUpload: false,
            dropzone: false,
            noAssets: 'No pictures yet. Drop a picture here or click to upload.',
            uploadFile(ev) {
                const files = ev.dataTransfer ? ev.dataTransfer.files : ev.target.files;
                const target = editor.getSelected();
                uploadMany(files, '', null).then((added) => {
                    if (added.length && target && target.is && target.is('image')) {
                        target.set('src', added[0].url);
                        editor.Modal.close();
                        toast('Picture added.', { ms: 2200 });
                    } else if (added.length) {
                        toast('Uploaded. Click a picture to use it.', { ms: 3000 });
                    }
                });
            }
        },
        richTextEditor: { actions: ['bold', 'italic', 'underline', 'strikethrough'] }
    });

    window.pbEditor = editor;
    window.PBBlocks(editor, cfg);

    // removing a picture from the gallery deletes it from the library for good
    editor.on('asset:remove', (asset) => {
        const id = asset && asset.get && asset.get('mediaId');
        if (!id) { return; }
        api(cfg.mediaDelete.replace('__ID__', encodeURIComponent(id)), { method: 'DELETE' })
            .then(() => { media = media.filter((m) => m.id !== id); renderMedia(); })
            .catch((err) => toast(err.message, { err: true }));
    });

    // ── style panel: a short, friendly set of controls ──────────────────
    const fontOptions = [{ id: 'inherit', label: 'Site font' }].concat(Object.keys(cfg.fonts || {}).map((n) => ({ id: cfg.fonts[n], label: n })));
    const sm = editor.StyleManager;
    [
        { id: 'text', name: 'Text', open: true, properties: [
            { property: 'font-family', type: 'select', options: fontOptions, default: 'inherit', full: true },
            { property: 'font-size', type: 'number', units: ['px', 'rem', 'em'], min: 8 },
            { property: 'font-weight', type: 'select', default: '400', options: [
                { id: '400', label: 'Regular' }, { id: '500', label: 'Medium' }, { id: '600', label: 'Semi-bold' }, { id: '700', label: 'Bold' }, { id: '800', label: 'Extra bold' }] },
            { property: 'color', type: 'color', full: true },
            { property: 'text-align', type: 'radio', full: true, options: [
                { id: 'left', label: 'Left' }, { id: 'center', label: 'Center' }, { id: 'right', label: 'Right' }] },
            { property: 'line-height', type: 'number', units: ['', 'px', 'em'], step: 0.1 },
            { property: 'letter-spacing', type: 'number', units: ['px', 'em'], step: 0.5 }
        ] },
        { id: 'space', name: 'Spacing and size', open: false, properties: [
            { property: 'margin', type: 'composite', full: true, properties: [
                { property: 'margin-top', type: 'number', units: ['px', 'rem', '%'], default: '0' }, { property: 'margin-right', type: 'number', units: ['px', 'rem', '%'], default: '0' },
                { property: 'margin-bottom', type: 'number', units: ['px', 'rem', '%'], default: '0' }, { property: 'margin-left', type: 'number', units: ['px', 'rem', '%'], default: '0' }] },
            { property: 'padding', type: 'composite', full: true, properties: [
                { property: 'padding-top', type: 'number', units: ['px', 'rem', '%'], default: '0' }, { property: 'padding-right', type: 'number', units: ['px', 'rem', '%'], default: '0' },
                { property: 'padding-bottom', type: 'number', units: ['px', 'rem', '%'], default: '0' }, { property: 'padding-left', type: 'number', units: ['px', 'rem', '%'], default: '0' }] },
            { property: 'width', type: 'number', units: ['px', '%', 'rem', 'vw'], default: 'auto' },
            { property: 'max-width', type: 'number', units: ['px', '%', 'rem'], default: 'none' },
            { property: 'min-height', type: 'number', units: ['px', 'vh', 'rem'], default: '0' },
            { property: 'height', type: 'number', units: ['px', '%', 'vh', 'rem'], default: 'auto' }
        ] },
        { id: 'layout', name: 'Layout', open: false, properties: [
            { property: 'display', type: 'select', full: true, default: 'block', options: [
                { id: 'block', label: 'Block' }, { id: 'flex', label: 'Flex row' }, { id: 'grid', label: 'Grid' }, { id: 'inline-block', label: 'Inline' }, { id: 'none', label: 'Hidden' }] },
            { property: 'flex-direction', type: 'select', default: 'row', options: [{ id: 'row', label: 'Row' }, { id: 'column', label: 'Column' }] },
            { property: 'justify-content', type: 'select', default: 'flex-start', options: [
                { id: 'flex-start', label: 'Start' }, { id: 'center', label: 'Center' }, { id: 'flex-end', label: 'End' }, { id: 'space-between', label: 'Space between' }] },
            { property: 'align-items', type: 'select', default: 'stretch', options: [
                { id: 'stretch', label: 'Stretch' }, { id: 'flex-start', label: 'Start' }, { id: 'center', label: 'Center' }, { id: 'flex-end', label: 'End' }] },
            { property: 'gap', type: 'number', units: ['px', 'rem'], default: '0' }
        ] },
        { id: 'bg', name: 'Background', open: false, properties: [
            { property: 'background-color', type: 'color', full: true },
            { property: 'background-image', type: 'file', full: true, default: 'none' },
            { property: 'background-size', type: 'select', default: 'auto', options: [{ id: 'auto', label: 'Auto' }, { id: 'cover', label: 'Cover' }, { id: 'contain', label: 'Contain' }] },
            { property: 'background-position', type: 'select', default: '0% 0%', options: [{ id: 'center center', label: 'Center' }, { id: 'top center', label: 'Top' }, { id: 'bottom center', label: 'Bottom' }] }
        ] },
        { id: 'border', name: 'Border and effects', open: false, properties: [
            { property: 'border-radius', type: 'number', units: ['px', '%'], default: '0' },
            { property: 'opacity', type: 'slider', min: 0, max: 1, step: 0.05, default: '1' },
            { property: 'border-width', type: 'number', units: ['px'], default: '0' },
            { property: 'border-color', type: 'color' },
            { property: 'border-style', type: 'select', default: 'none', full: true, options: [{ id: 'none', label: 'None' }, { id: 'solid', label: 'Solid' }, { id: 'dashed', label: 'Dashed' }] },
            { property: 'box-shadow', type: 'select', full: true, default: 'none', options: [
                { id: 'none', label: 'No shadow' }, { id: '0 4px 14px rgba(0,0,0,.12)', label: 'Soft' },
                { id: '0 14px 40px rgba(0,0,0,.25)', label: 'Medium' }, { id: '0 30px 70px rgba(0,0,0,.4)', label: 'Large' }] }
        ] }
    ].forEach((s) => sm.addSector(s.id, s));

    // ── friendly layer names ────────────────────────────────────────────
    const NAMES = {
        pb: 'Section', 'pb-sec': 'Content', 'pb-hero': 'Hero', 'pb-hero-text': 'Hero text', 'pb-hero-media': 'Hero picture', 'pb-head': 'Section heading',
        'pb-cards': 'Cards', 'pb-card': 'Card', 'pb-btn': 'Button', 'pb-btn-ghost': 'Outline button', 'pb-eyebrow': 'Label', 'pb-nav': 'Menu',
        'pb-nav-links': 'Menu links', 'pb-nav-brand': 'Brand', 'pb-footer': 'Footer', 'pb-footer-grid': 'Footer columns', 'pb-footer-col': 'Footer column',
        'pb-gallery': 'Gallery', 'pb-faq': 'Questions', 'pb-cta-band': 'Call to action', 'pb-about': 'About', 'pb-about-media': 'About picture',
        'pb-about-text': 'About text', 'pb-plan': 'Plan', 'pb-prod': 'Product', 'pb-tile': 'Link tile', 'pb-img': 'Picture', 'pb-tinted': 'Tinted band',
        'pb-actions': 'Buttons', 'pb-contact': 'Contact', 'pb-steps-list': 'Steps', 'pb-hours-list': 'Hours', 'pb-menu-group': 'Menu group', 'pb-links': 'Links'
    };
    const EXTRA_TYPES = { columns: 'Columns', band: 'Tinted band' };
    const TAGS = { h1: 'Heading', h2: 'Heading', h3: 'Heading', h4: 'Heading', h5: 'Heading', h6: 'Heading', p: 'Paragraph', a: 'Link', img: 'Picture', ul: 'List', ol: 'List', li: 'List item', span: 'Text', summary: 'Question', details: 'Question and answer', header: 'Header', footer: 'Footer', nav: 'Menu', table: 'Table', hr: 'Divider', section: 'Section', figure: 'Figure', figcaption: 'Caption', button: 'Button', form: 'Form', input: 'Field' };

    const nameIt = (c) => {
        if (!c || !c.get || c.get('name')) { return; }
        const attrs = (c.getAttributes && c.getAttributes()) || {};
        const t = attrs['data-block-type'];
        if (t && ((cfg.blockLabels || {})[t] || EXTRA_TYPES[t])) { c.set('name', cfg.blockLabels[t] || EXTRA_TYPES[t]); return; }
        const cls = (c.getClasses && c.getClasses()) || [];
        for (const k of cls) { if (NAMES[k]) { c.set('name', NAMES[k]); return; } }
        const tag = (c.get('tagName') || '').toLowerCase();
        if (TAGS[tag] && c.get('type') !== 'wrapper') { c.set('name', TAGS[tag]); }
    };
    editor.on('component:create', nameIt);

    // ── component toolbar ───────────────────────────────────────────────
    const TB = (d) => '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + d + '</svg>';
    const TOOLBAR = [
        { label: TB('<path d="M12 19V5M5 12l7-7 7 7"/>'), attributes: { title: 'Select parent' }, command: (ed) => ed.runCommand('core:component-exit', { force: 1 }) },
        { label: TB('<path d="M5 9l-3 3 3 3M9 5l3-3 3 3M15 19l-3 3-3-3M19 9l3 3-3 3M2 12h20M12 2v20"/>'), attributes: { title: 'Drag to move', draggable: true }, command: 'tlb-move' },
        { label: TB('<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>'), attributes: { title: 'Duplicate' }, command: 'tlb-clone' },
        { label: TB('<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>'), attributes: { title: 'Delete' }, command: 'tlb-delete' }
    ];
    editor.on('component:selected', (c) => { if (c && c.get('removable') !== false && c.get('draggable') !== false) { c.set('toolbar', TOOLBAR); } });

    // collapsible side panels give the page more room
    const togglePanel = (cls) => { document.body.classList.toggle(cls); setTimeout(() => editor.refresh(), 60); };
    $('#pbEdgeL').onclick = () => togglePanel('hide-left');
    $('#pbEdgeR').onclick = () => togglePanel('hide-right');

    // ── section ids (the AI and "Lock from AI" address sections by data-block-id) ──
    function allBlocks() {
        const w = editor.getWrapper();
        const found = w ? w.find('[data-block-id]') : [];
        return Array.isArray(found) ? found : [];
    }
    function freshBlockId(used) {
        let n = used.size + 1;
        while (used.has('s' + n)) { n++; }
        return 's' + n;
    }
    /** Dropping, duplicating or AI-inserting a section can create a repeated id; give every section its own. */
    function normalizeBlockIds() {
        const seen = new Set();
        const bad = [];
        allBlocks().forEach((c) => {
            const id = c.getAttributes()['data-block-id'];
            if (!id || seen.has(id) || !/^s\d+$/.test(id)) { bad.push(c); } else { seen.add(id); }
        });
        bad.forEach((c) => { const id = freshBlockId(seen); seen.add(id); c.addAttributes({ 'data-block-id': id }); });
    }
    editor.on('block:drag:stop', () => setTimeout(normalizeBlockIds, 0));
    editor.on('component:clone', () => setTimeout(normalizeBlockIds, 0));

    function blockIdOf(comp) {
        let c = comp;
        while (c && c.getAttributes) {
            const id = c.getAttributes()['data-block-id'];
            if (id) { return id; }
            c = c.parent && c.parent();
        }
        return null;
    }

    // ── helper CSS inside the canvas (editor-only, never saved) ─────────
    function canvasStyle(id, css) {
        const doc = editor.Canvas.getDocument();
        if (!doc) { return null; }
        let st = doc.getElementById(id);
        if (!st) { st = doc.createElement('style'); st.id = id; doc.head.appendChild(st); }
        if (css != null) { st.textContent = css; }
        return st;
    }
    function applyTokensToCanvas() { canvasStyle('pb-tokens', tokenCss()); }

    function refreshLocked() {
        const doc = editor.Canvas.getDocument();
        if (!doc) { return; }
        doc.querySelectorAll('[data-block-id]').forEach((el) => el.classList.toggle('pb-locked', locked.indexOf(el.getAttribute('data-block-id')) !== -1));
    }

    function flash(els) {
        els.forEach((el) => {
            if (!el || !el.classList) { return; }
            el.classList.add('pb-ai-flash');
            setTimeout(() => { el.classList.remove('pb-ai-flash'); }, 1600);
        });
    }

    // what GrapesJS leaves behind (editor-only classes and attributes, stray <br>) is never saved
    function cleanHtml(html) {
        const doc = new DOMParser().parseFromString('<body>' + html + '</body>', 'text/html');
        doc.querySelectorAll('*').forEach((el) => {
            Array.from(el.classList).forEach((c) => { if (c.indexOf('gjs-') === 0 || c === 'pb-locked' || c === 'pb-ai-flash') { el.classList.remove(c); } });
            if (el.getAttribute('class') === '') { el.removeAttribute('class'); }
            ['contenteditable', 'spellcheck', 'tabindex', 'draggable'].forEach((a) => el.removeAttribute(a));
            Array.from(el.attributes).forEach((at) => { if (at.name.indexOf('data-gjs') === 0) { el.removeAttribute(at.name); } });
        });
        doc.querySelectorAll('a > br:last-child, button > br:last-child, label > br:last-child, span > br:last-child').forEach((br) => br.remove());
        return doc.body.innerHTML.trim();
    }
    const pageHtml = () => cleanHtml(editor.getHtml());
    const pageCss = () => editor.getCss({ avoidProtected: true });

    // ── status and unsaved-changes tracking ─────────────────────────────
    const statusEl = $('#pbStatus');
    function setStatus(kind, text) { statusEl.className = 'pb-status ' + kind; $('span', statusEl).textContent = text; }
    function markDirty() { if (!ready) { return; } dirty = true; setStatus('dirty', 'Unsaved changes'); }
    editor.on('update', markDirty);
    window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

    // ── canvas setup (runs once the page frame is ready) ────────────────
    editor.on('load', () => {
        const doc = editor.Canvas.getDocument();
        applyTokensToCanvas();
        canvasStyle('pb-helper', [
            // GrapesJS ships "body{background:#fff}" for its frame; the site's own colours must win
            'html,body{background:var(--pb-color-bg,#fff)!important}',
            'html,body{overflow-x:hidden}',
            '.pb-locked{outline:2px dashed #94a3b8;outline-offset:-2px}',
            '.pb-ai-flash{outline:3px solid #ff6b5b!important;outline-offset:-3px}',
            // live widgets (store, booking, donate) are drawn by the site script, which does not run while editing
            '[data-pz-store],[data-pz-booking],[data-pz-donate]{min-height:72px}'
        ].join('\n'));

        // links never navigate inside the editor
        doc.addEventListener('click', (ev) => { const a = ev.target.closest && ev.target.closest('a'); if (a) { ev.preventDefault(); } }, true);

        const wrap = editor.getWrapper();
        wrap.onAll(nameIt);
        normalizeBlockIds();
        refreshLocked();
        // the page itself is never selectable (a click on empty space must not select the whole page)
        wrap.set({ selectable: false, hoverable: false, highlightable: false, badgable: false, copyable: false, removable: false, draggable: false });

        editor.UndoManager.clear();
        refreshUndo();
        setTimeout(() => { ready = true; }, 400);
        $('#pb-loading').classList.add('done');
        loadMedia();
    });

    // ── tabs ────────────────────────────────────────────────────────────
    $$('.pb-tabs').forEach((tabs) => {
        tabs.addEventListener('click', (e) => {
            const b = e.target.closest('button'); if (!b) { return; }
            $$('button', tabs).forEach((x) => x.classList.toggle('on', x === b));
            const side = tabs.parentElement;
            $$('.pb-pane', side).forEach((p) => p.classList.toggle('on', p.id === b.dataset.pane));
        });
    });

    // ── blocks: search, and click to add ────────────────────────────────
    $('#pbSearch').addEventListener('input', (e) => {
        const q = e.target.value.trim().toLowerCase();
        $$('#pb-blocks .gjs-block').forEach((el) => { el.style.display = !q || el.textContent.toLowerCase().includes(q) ? '' : 'none'; });
        $$('#pb-blocks .gjs-block-category').forEach((c) => {
            const any = $$('.gjs-block', c).some((b) => b.style.display !== 'none');
            c.style.display = any ? '' : 'none';
            if (q && any) { c.classList.add('gjs-open'); const body = c.querySelector('.gjs-blocks-c'); if (body) { body.style.display = ''; } }
        });
    });

    $('#pb-blocks').addEventListener('click', (e) => {
        const el = e.target.closest('.gjs-block'); if (!el) { return; }
        const label = (el.querySelector('.gjs-block-label') || {}).textContent;
        const block = editor.Blocks.getAll().find((b) => (b.get('label') || '').toString() === (label || '').trim());
        if (!block) { return; }

        const wrap = editor.getWrapper();
        const list = wrap.components();
        const content = block.get('content');

        // below the selected section when there is one, otherwise at the bottom of the page
        let at = list.length;
        const sel = editor.getSelected();
        if (sel) {
            let top = sel;
            while (top && top.parent && top.parent() && top.parent() !== wrap) { top = top.parent(); }
            const idx = top ? list.indexOf(top) : -1;
            if (idx >= 0) { at = idx + 1; }
        }

        const added = list.add(content, { at: at });
        const c = Array.isArray(added) ? added[0] : added;
        setTimeout(() => {
            normalizeBlockIds();
            if (c) { editor.select(c); const v = c.getEl && c.getEl(); if (v && v.scrollIntoView) { v.scrollIntoView({ behavior: 'smooth', block: 'center' }); } }
        }, 60);
        // Live sections (products, courses, bookings, giving) show what you add elsewhere: point to the place to add it.
        const kind = c && c.getAttributes ? (c.getAttributes()['data-block-type'] || '') : '';
        const m = (cfg.manage || {})[kind];
        if (m) {
            toast(m.text + ' Nothing to show yet?', { link: { href: m.url, label: m.label + ' (new tab)', blank: true }, ms: 12000 });
            addBubble('ai', m.text + ' If you have none yet, ' + m.label.toLowerCase() + ' here: ' + m.url + ' (it opens in a new tab, then come back and reload this page).');
        } else {
            toast('Added. Drag it to move it, or click it to edit.', { ms: 2400 });
        }
    });

    // ── selection panel ─────────────────────────────────────────────────
    const nameOf = (c) => c.getName ? c.getName() : (c.get('tagName') || 'Element');
    const lockBtn = $('#pbLock');

    function updateLockButton() {
        const sel = editor.getSelected();
        const id = sel ? blockIdOf(sel) : null;
        lockBtn.style.display = id ? '' : 'none';
        const on = !!id && locked.indexOf(id) !== -1;
        lockBtn.classList.toggle('on', on);
        $('span', lockBtn).textContent = on ? 'Locked from AI' : 'Lock from AI';
    }

    editor.on('component:selected', () => {
        const sel = editor.getSelected();
        document.body.classList.toggle('has-sel', !!sel);
        updateChatSelection();
        if (!sel) { return; }
        const nameBox = $('#pbSelName');
        nameBox.innerHTML = '';
        nameBox.append(document.createTextNode(nameOf(sel)));
        const tag = document.createElement('small'); tag.textContent = '<' + (sel.get('tagName') || 'div') + '>'; nameBox.append(tag);

        const chain = []; let p = sel.parent();
        while (p && p.get('type') !== 'wrapper' && chain.length < 5) { chain.unshift(p); p = p.parent(); }
        const crumbs = $('#pbCrumbs'); crumbs.innerHTML = '';
        chain.forEach((c) => {
            const b = document.createElement('button'); b.textContent = nameOf(c); b.onclick = () => editor.select(c);
            crumbs.append(b); const s = document.createElement('span'); s.className = 'sep'; s.textContent = '›'; crumbs.append(s);
        });
        const cur = document.createElement('span'); cur.textContent = nameOf(sel); crumbs.append(cur);

        const traits = sel.get('traits');
        const tab = $('.pb-tabs[data-tabs="right"] button[data-pane="pb-settings"]');
        tab.style.opacity = traits && traits.length > 0 ? 1 : 0.45;
        updateLockButton();
    });
    editor.on('component:deselected', () => {
        document.body.classList.toggle('has-sel', !!editor.getSelected());
        updateChatSelection();
    });

    lockBtn.onclick = () => {
        const sel = editor.getSelected();
        const id = sel ? blockIdOf(sel) : null;
        if (!id) { return; }
        const i = locked.indexOf(id);
        if (i === -1) { locked.push(id); toast('This section is locked. The AI will not change it.', { ms: 2600 }); } else { locked.splice(i, 1); toast('Unlocked.', { ms: 1600 }); }
        refreshLocked();
        updateLockButton();
        dirty = true; setStatus('dirty', 'Unsaved changes');
    };

    // ── top bar ─────────────────────────────────────────────────────────
    $$('[data-device]').forEach((b) => b.addEventListener('click', () => {
        editor.setDevice(b.dataset.device);
        $$('[data-device]').forEach((x) => x.classList.toggle('on', x === b));
    }));

    const undoB = $('#pbUndo'), redoB = $('#pbRedo');
    function refreshUndo() { undoB.disabled = !editor.UndoManager.hasUndo(); redoB.disabled = !editor.UndoManager.hasRedo(); }
    editor.on('update', refreshUndo); editor.on('undo', refreshUndo); editor.on('redo', refreshUndo);
    undoB.onclick = () => editor.UndoManager.undo();
    redoB.onclick = () => editor.UndoManager.redo();

    $('#pbOutline').onclick = function () {
        const on = this.classList.toggle('on');
        canvasStyle('pb-outline', on ? 'body *{outline:1px dashed rgba(255,107,91,.55)!important;outline-offset:-1px}' : '');
    };

    $('#pbPreview').onclick = function () {
        const on = this.classList.toggle('on');
        document.body.classList.toggle('pb-previewing', on);
        if (on) { toggleAi(false); }
        editor.select();
        canvasStyle('pb-preview', on ? '.gjs-selected,.gjs-hovered,.gjs-comp-selected,.pb-locked{outline:0!important}' : '');
        editor.Commands[on ? 'run' : 'stop']('core:preview');
        editor.refresh();
    };

    // dropdowns
    function dd(btn, menu) {
        btn.addEventListener('click', (e) => { e.stopPropagation(); const o = menu.classList.contains('open'); $$('.pb-menu').forEach((m) => m.classList.remove('open')); if (!o) { menu.classList.add('open'); } });
        menu.addEventListener('click', (e) => e.stopPropagation());
    }
    document.addEventListener('click', () => $$('.pb-menu').forEach((m) => m.classList.remove('open')));
    dd($('#pbPageBtn'), $('#pbPageMenu')); dd($('#pbMore'), $('#pbMoreMenu'));

    /** Links and forms that leave the editor ask first when there is unsaved work. */
    function leaving(e) {
        if (dirty && !window.confirm('You have unsaved changes on this page. Leave without saving?')) { e.preventDefault(); return false; }
        dirty = false;
        return true;
    }

    // page menu: every page of the site, and a way to add one
    (function () {
        const menu = $('#pbPageMenu');
        menu.appendChild(h('h6', { text: 'Pages' }));
        (cfg.pages || []).forEach((p) => {
            const a = h('a', { href: p.url, text: p.title });
            if (p.id === cfg.pageId) { a.className = 'cur'; }
            if (p.home) { a.appendChild(h('span', { class: 'tag', text: 'Home' })); }
            a.addEventListener('click', leaving);
            menu.appendChild(a);
        });
        menu.appendChild(h('h6', { text: 'New page' }));
        const form = h('form', { method: 'POST', action: cfg.newPageUrl, class: 'pb-newpage' });
        form.appendChild(h('input', { type: 'hidden', name: '_token', value: csrf }));
        form.appendChild(h('input', { type: 'text', name: 'title', maxlength: '160', placeholder: 'Page name, e.g. Services', required: 'required', class: 'pb-input' }));
        form.appendChild(h('button', { type: 'submit', class: 'pb-btn', text: 'Add' }));
        form.addEventListener('submit', leaving);
        menu.appendChild(form);
    })();

    $('#pbBack').addEventListener('click', leaving);
    $('#pbPublish').addEventListener('click', leaving);

    // code viewer
    $('#pbCode').onclick = () => {
        $('#pbMoreMenu').classList.remove('open');
        const html = pageHtml();
        const css = pageCss();
        const wrapEl = document.createElement('div');
        wrapEl.innerHTML = '<div class="pb-code-tabs"><button class="pb-btn" data-c="html">HTML</button><button class="pb-btn" data-c="css">CSS</button></div><textarea class="pb-code" readonly></textarea>';
        const ta = $('textarea', wrapEl); ta.value = html;
        wrapEl.addEventListener('click', (e) => { const b = e.target.closest('[data-c]'); if (b) { ta.value = b.dataset.c === 'css' ? (css || '/* no custom styles */') : html; } });
        editor.Modal.open({ title: 'Page code (read-only)', content: wrapEl });
    };

    // ── site design tokens and page settings ────────────────────────────
    $$('[data-token]').forEach((input) => {
        const apply = () => {
            let v = input.value.trim();
            if (v === '') { return; }
            const key = input.dataset.token;
            if (key === 'font_heading' || key === 'font_body') { v = (cfg.fonts && cfg.fonts[v]) || ("'" + v + "', system-ui, sans-serif"); }
            tokens[key] = v;
            applyTokensToCanvas();
            dirty = true; setStatus('dirty', 'Unsaved changes');
        };
        input.addEventListener('input', apply);
        input.addEventListener('change', apply);
    });
    ['#pb-page-title', '#pb-seo-title', '#pb-seo-description'].forEach((sel) => {
        const el = $(sel);
        if (el) { el.addEventListener('input', () => { dirty = true; setStatus('dirty', 'Unsaved changes'); }); }
    });

    // ── media library ───────────────────────────────────────────────────
    const grid = $('#pb-media-grid');
    const mediaMsg = $('#pb-media-msg');
    function setMediaMsg(text, isErr) { mediaMsg.textContent = text || ''; mediaMsg.className = 'pb-msg' + (isErr ? ' err' : ''); }

    function renderMedia() {
        grid.innerHTML = '';
        if (!media.length) { grid.appendChild(h('p', { class: 'pb-hint pb-hint-flush', text: 'No pictures yet. Upload your first one above.' })); return; }
        media.forEach((item) => {
            const cell = h('button', { type: 'button', class: 'pb-media-item', title: item.alt || (item.kind === 'video' ? 'Video' : 'Use this picture') });
            if (item.kind === 'image') {
                cell.appendChild(h('img', { src: item.url, alt: item.alt || '', loading: 'lazy' }));
            } else {
                cell.appendChild(h('span', { class: 'pb-vid', text: 'Video' }));
            }
            cell.addEventListener('click', () => useMedia(item));
            grid.appendChild(cell);
        });
    }

    async function loadMedia() {
        try {
            const j = await api(cfg.mediaList);
            media = j.items || [];
            renderMedia();
            editor.AssetManager.getAll().reset(media.filter((m) => m.kind === 'image').map((m) => ({ type: 'image', src: m.url, name: m.alt || '', mediaId: m.id })));
        } catch (err) {
            setMediaMsg(err.message, true);
        }
    }

    function useMedia(item) {
        if (item.kind !== 'image') {
            if (navigator.clipboard) { navigator.clipboard.writeText(item.url).catch(() => {}); }
            toast('Video link copied. Paste it into a button or link address.', { ms: 3200 });
            return;
        }
        const sel = editor.getSelected();
        if (sel && sel.is && sel.is('image')) {
            sel.set('src', item.url);
            if (item.alt) { sel.addAttributes({ alt: item.alt }); }
            toast('Picture changed.', { ms: 1800 });
            return;
        }
        const html = '<img class="pb-img" src="' + esc(item.url) + '" alt="' + esc(item.alt || '') + '">';
        const tag = sel ? (sel.get('tagName') || '').toLowerCase() : '';
        const target = sel && sel.append && sel.get('droppable') !== false && tag !== 'img' && tag !== 'input' ? sel : editor.getWrapper();
        target.append(html);
        toast(target === editor.getWrapper() ? 'Picture added at the bottom of the page.' : 'Picture added inside the selected block.', { ms: 2400 });
    }

    $('#pb-media-pick').onclick = () => $('#pb-media-file').click();
    $('#pb-media-file').addEventListener('change', async (e) => {
        const input = e.target;
        const files = Array.from(input.files || []);
        if (!files.length) { return; }
        await uploadMany(files, $('#pb-media-alt').value, setMediaMsg);
        input.value = '';
        $('#pb-media-alt').value = '';
    });
    const drop = $('#pbMediaDrop');
    ['dragenter', 'dragover'].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.add('over'); }));
    ['dragleave', 'drop'].forEach((ev) => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.remove('over'); }));
    drop.addEventListener('drop', (e) => { if (e.dataTransfer && e.dataTransfer.files.length) { uploadMany(e.dataTransfer.files, $('#pb-media-alt').value, setMediaMsg); } });

    // ── the AI: one conversation, shown in the left AI tab and in the pop-up ──
    const chat = { log: [], mounts: [], busy: false, credits: cfg.creditsLeft };

    const SUGGESTIONS = [
        'Make the main heading bigger',
        'Rewrite the intro in a friendlier tone',
        'Change the button text to Book now',
        'Add a questions section with 4 answers'
    ];

    function selectionLabel() {
        const sel = editor.getSelected();
        return sel ? 'Selected: ' + nameOf(sel) : 'Nothing selected: I will look at the whole page. Click an element to point me at it.';
    }

    function creditsLabel() { return chat.credits + ' credit' + (chat.credits === 1 ? '' : 's') + ' left this month · 1 per change'; }

    function mountChat(host) {
        const root = h('div', { class: 'pb-chat' });
        const m = { root: root };

        if (!cfg.aiOn) {
            root.appendChild(h('div', { class: 'pb-chat-off' }, [
                h('b', { text: 'The AI is not available yet' }),
                h('p', { text: cfg.aiNotice || 'AI editing is not available on your account right now.' }),
                h('p', { class: 'pb-chat-off-sub', text: 'Everything else in the editor works without it: drag sections in, click text to type, and use the Design panel to style anything.' })
            ]));
            host.appendChild(root);
            m.add = function () {}; m.addAction = function () {}; m.busy = function () {}; m.sel = function () {}; m.credits = function () {};
            chat.mounts.push(m);
            return m;
        }

        m.logEl = h('div', { class: 'pb-chat-log' });
        m.selEl = h('div', { class: 'pb-chat-sel', text: selectionLabel() });
        m.chips = h('div', { class: 'pb-chat-chips' });
        SUGGESTIONS.forEach((s) => {
            const b = h('button', { type: 'button', text: s });
            b.addEventListener('click', () => { m.input.value = s; m.input.focus(); });
            m.chips.appendChild(b);
        });
        m.input = h('textarea', { rows: '3', maxlength: '1000', placeholder: 'Tell the AI what to change, e.g. make the hero heading bigger and change the button to Shop now' });
        m.send = h('button', { type: 'button', class: 'pb-btn primary', text: 'Ask the AI' });
        m.foot = h('div', { class: 'pb-chat-foot', text: creditsLabel() });

        const submit = () => { const t = m.input.value.trim(); if (!t) { return; } m.input.value = ''; askAi(t); };
        m.send.addEventListener('click', submit);
        m.input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); submit(); }
        });

        root.appendChild(m.logEl);
        root.appendChild(m.selEl);
        root.appendChild(m.chips);
        root.appendChild(h('div', { class: 'pb-chat-form' }, [m.input, m.send]));
        root.appendChild(m.foot);
        host.appendChild(root);

        m.add = function (who, text) {
            m.logEl.appendChild(h('div', { class: 'pb-bubble ' + (who === 'me' ? 'me' : 'ai'), text: text }));
            m.logEl.scrollTop = m.logEl.scrollHeight;
        };
        m.addAction = function (label, fn) {
            const b = h('button', { type: 'button', class: 'pb-bubble-action', text: label });
            b.addEventListener('click', () => { b.disabled = true; fn(); });
            m.logEl.appendChild(b);
            m.logEl.scrollTop = m.logEl.scrollHeight;
        };
        m.busy = function (on) {
            m.send.disabled = on; m.input.disabled = on;
            m.send.textContent = on ? 'Thinking…' : 'Ask the AI';
            const old = m.logEl.querySelector('.typing');
            if (old) { old.remove(); }
            if (on) { m.logEl.appendChild(h('div', { class: 'pb-bubble ai typing', html: '<i></i><i></i><i></i>' })); m.logEl.scrollTop = m.logEl.scrollHeight; }
        };
        m.sel = function () { m.selEl.textContent = selectionLabel(); };
        m.credits = function () { m.foot.textContent = creditsLabel(); };

        chat.log.forEach((entry) => { if (entry.action) { m.addAction(entry.action.label, entry.action.fn); } else { m.add(entry.who, entry.text); } });
        chat.mounts.push(m);
        return m;
    }

    function addBubble(who, text) { chat.log.push({ who: who, text: text }); chat.mounts.forEach((m) => m.add(who, text)); }
    function addAction(label, fn) { chat.log.push({ action: { label: label, fn: fn } }); chat.mounts.forEach((m) => m.addAction(label, fn)); }
    function updateChatSelection() { chat.mounts.forEach((m) => m.sel()); }

    $$('[data-chat-host]').forEach(mountChat);
    if (cfg.aiOn) { addBubble('ai', 'Hi. Tell me what to change on this page, in plain words. I change the page right here so you can see it, and you can undo any change. Nothing is saved until you press Save.'); }

    // One conversation for the whole website: show what was said before (also on the website page) and pick up new messages from there.
    const seenAi = new Set();
    (cfg.aiHistory || []).forEach((h) => {
        seenAi.add(h.id);
        addBubble(h.role === 'user' ? 'me' : 'ai', (h.source === 'site' ? 'On the website page: ' : '') + h.body);
    });
    if (cfg.aiMessagesUrl) {
        const pollSiteChat = async () => {
            if (document.hidden) { return; }
            try {
                const d = await api(cfg.aiMessagesUrl);
                (d.messages || []).forEach((m) => {
                    if (seenAi.has(m.id) || m.status === 'queued' || m.status === 'working') { return; }
                    seenAi.add(m.id);
                    if (m.source === 'editor') { return; }
                    addBubble(m.role === 'user' ? 'me' : 'ai', 'On the website page: ' + m.body);
                    const touched = (m.pages || []).some((p) => p.id === cfg.pageId);
                    if (m.role === 'ai' && m.status === 'done' && (touched || m.kind === 'build')) {
                        if (dirty) { addBubble('ai', 'This page was changed from the website page. Save or discard your edits here, then reload to see it.'); }
                        else { addAction('Reload to see the change', () => { window.location.reload(); }); }
                    }
                });
            } catch (e) { /* the next poll tries again */ }
        };
        setInterval(pollSiteChat, 8000);
    }

    // pop-up open / close
    const pop = $('#pbAiPop'), fab = $('#pbAiFab');
    function toggleAi(force) {
        const open = typeof force === 'boolean' ? force : !pop.classList.contains('open');
        pop.classList.toggle('open', open);
        fab.classList.toggle('active', open);
        fab.setAttribute('aria-expanded', open ? 'true' : 'false');
        pop.setAttribute('aria-hidden', open ? 'false' : 'true');
        if (open) { const m = chat.mounts.find((x) => pop.contains(x.root)); if (m && m.input) { setTimeout(() => m.input.focus(), 80); } }
    }
    fab.onclick = () => toggleAi();
    $('#pbAiClose').onclick = () => toggleAi(false);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && pop.classList.contains('open')) { toggleAi(false); } });

    // ── applying the AI's operations to the canvas ──────────────────────
    const toArray = (found) => Promise.resolve(found).then((r) => (Array.isArray(r) ? r : []));
    const findAll = (selector) => {
        const w = editor.getWrapper();
        if (!w) { return Promise.resolve([]); }
        let out;
        try { out = w.find(selector); } catch (e) { out = []; }
        return toArray(out);
    };

    const cssToObject = (css) => {
        const obj = {};
        String(css || '').split(';').forEach((pair) => {
            const idx = pair.indexOf(':');
            if (idx > 0) { const k = pair.slice(0, idx).trim(); const v = pair.slice(idx + 1).trim(); if (k && v) { obj[k] = v; } }
        });
        return obj;
    };

    const selectorTouchesLocked = (selector) => { const low = (selector || '').toLowerCase(); return locked.some((id) => low.indexOf('data-block-id="' + id.toLowerCase() + '"') !== -1); };

    async function applyOps(ops) {
        let applied = 0;
        const touched = [];

        for (const op of ops) {
            const action = op.action;

            if (action === 'page_css') {
                editor.Css.addRules(op.css);
                applied++;
                continue;
            }
            if (selectorTouchesLocked(op.selector)) { continue; }

            const found = await findAll(op.selector);
            const comp = found[0];
            if (!comp) { continue; }
            const bid = blockIdOf(comp);
            if (bid && locked.indexOf(bid) !== -1) { continue; }

            const parent = comp.parent();

            if (action === 'update_text') {
                comp.components(esc(op.text));
                touched.push(comp); applied++;
            } else if (action === 'replace_html' && parent) {
                const coll = parent.components();
                const idx = coll.indexOf(comp);
                const added = coll.add(op.html, { at: Math.max(0, idx) });
                comp.remove();
                touched.push(Array.isArray(added) ? added[0] : added); applied++;
            } else if ((action === 'insert_after' || action === 'insert_before') && parent) {
                const coll = parent.components();
                const idx = coll.indexOf(comp);
                const added = coll.add(op.html, { at: action === 'insert_after' ? idx + 1 : idx });
                touched.push(Array.isArray(added) ? added[0] : added); applied++;
            } else if (action === 'delete' && parent) {
                comp.remove(); applied++;
            } else if (action === 'set_style') {
                comp.addStyle(cssToObject(op.css));
                touched.push(comp); applied++;
            }
        }

        normalizeBlockIds();
        refreshLocked();
        setTimeout(() => { flash(touched.map((c) => c && c.getEl && c.getEl()).filter(Boolean)); }, 80);
        if (applied > 0) { dirty = true; setStatus('dirty', 'Unsaved changes'); }
        return applied;
    }

    const undoGroups = () => { try { return editor.UndoManager.getStackGroup().length; } catch (e) { return -1; } };

    async function askAi(instruction) {
        if (chat.busy || !instruction.trim() || !cfg.aiOn) { return; }
        if (chat.credits < 1) { addBubble('ai', 'You are out of AI credits for this month. Upgrade your plan to keep going.'); return; }

        if (!pageHtml()) {
            addBubble('me', instruction);
            addBubble('ai', 'This page is empty, so there is nothing for me to change yet. Add a section from the Add tab first, then ask me again.');
            return;
        }

        chat.busy = true;
        chat.mounts.forEach((m) => m.busy(true));
        addBubble('me', instruction);

        const sel = editor.getSelected();
        let selectedHtml = '';
        if (sel) { try { selectedHtml = (sel.toHTML ? sel.toHTML() : '').slice(0, 5800); } catch (e) { selectedHtml = ''; } }

        try {
            const body = await api(cfg.aiUrl, { method: 'POST', body: {
                instruction: instruction,
                html: pageHtml(),
                css: pageCss().slice(0, 59000),
                selected: selectedHtml,
                history: askHistory.slice(-8).map((t) => t.slice(0, 480))
            } });

            chat.credits = Math.max(0, chat.credits - 1);
            chat.mounts.forEach((m) => m.credits());
            askHistory.push(instruction);
            if (askHistory.length > 8) { askHistory.shift(); }

            if (body.note) { addBubble('ai', body.note); }

            const before = undoGroups();
            const applied = await applyOps(body.ops || []);
            const after = undoGroups();
            refreshUndo();

            if (applied > 0) {
                addBubble('ai', 'Done: ' + applied + ' change' + (applied === 1 ? '' : 's') + ' on the page. Press Save to keep them.');
                const steps = before >= 0 && after >= 0 ? after - before : 0;
                if (steps > 0) {
                    addAction('Undo this change', () => {
                        for (let i = 0; i < steps && editor.UndoManager.hasUndo(); i++) { editor.UndoManager.undo(); }
                        refreshUndo();
                        toast('Change undone.', { ms: 1800 });
                    });
                }
            } else {
                addBubble('ai', 'I could not find a safe place to make that change (it may be inside a locked section). Click the part you mean, then ask again.');
            }
        } catch (err) {
            addBubble('ai', err.message);
        } finally {
            chat.busy = false;
            chat.mounts.forEach((m) => m.busy(false));
        }
    }

    // ── save ────────────────────────────────────────────────────────────
    const saveB = $('#pbSave');
    async function save() {
        if (saveB.disabled) { return; }
        const html = pageHtml();
        if (!html) { toast('The page is empty. Add at least one section before saving.', { err: true, ms: 5000 }); return; }

        saveB.disabled = true; setStatus('busy', 'Saving…');
        try {
            const title = ($('#pb-page-title').value || '').trim() || cfg.pageTitle;
            const data = await api(cfg.saveUrl, { method: 'PUT', body: {
                title: title,
                html: html,
                css: pageCss(),
                locked_blocks: locked,
                theme: tokens,
                seo_title: ($('#pb-seo-title').value || '').trim(),
                seo_description: ($('#pb-seo-description').value || '').trim()
            } });
            dirty = false; setStatus('', 'All changes saved');
            cfg.pageTitle = title;
            $('#pbPageLabel').textContent = title;
            if (data.css_ok === false) {
                toast(data.message, { err: true, ms: 8000 });
            } else {
                toast('Saved.', { link: { href: $('#pbPublish').href, label: 'Publish →' }, ms: 4200 });
            }
        } catch (err) {
            setStatus('dirty', 'Not saved');
            toast(err.message, { err: true, ms: 7000 });
        } finally { saveB.disabled = false; }
    }
    saveB.onclick = save;
    document.addEventListener('keydown', (e) => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); save(); } });
    editor.on('canvas:frame:load', ({ window: w }) => {
        if (!w) { return; }
        w.addEventListener('keydown', (e) => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); save(); } });
    });
})();
