/* Bell dropdown, live unread count, browser-permission pop-up and push sign-up. */
(function () {
    var root = document.getElementById('pz-bell');
    if (!root) { return; }
    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var list = root.querySelector('[data-list]');
    var empty = root.querySelector('[data-empty]');
    var badge = root.querySelector('[data-badge]');
    var unreadTab = root.querySelector('[data-unread-count]');
    var tabs = root.querySelectorAll('[data-tab]');
    var tab = 'all';
    var items = [];
    var pushActive = false;
    var seenKey = 'pz_seen_notifications';

    function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function post(url, body) {
        return fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify(body || {}), credentials: 'same-origin' });
    }
    function seen() { try { return JSON.parse(localStorage.getItem(seenKey) || '[]'); } catch (e) { return []; } }
    function saveSeen(ids) { try { localStorage.setItem(seenKey, JSON.stringify(ids.slice(0, 60))); } catch (e) {} }

    function render() {
        var shown = items.filter(function (n) { return tab === 'all' || n.unread; });
        var unread = items.filter(function (n) { return n.unread; }).length;
        badge.textContent = unread > 9 ? '9+' : unread;
        badge.hidden = unread === 0;
        unreadTab.textContent = unread;
        empty.hidden = shown.length > 0;
        list.innerHTML = shown.map(function (n) {
            return '<a class="pz-n-item' + (n.unread ? ' is-unread' : '') + '" href="' + esc(n.go) + '">' +
                '<span class="pz-n-ico"></span>' +
                '<span class="pz-n-txt"><strong>' + esc(n.title) + '</strong><span>' + esc(n.body) + '</span><em>' + esc(n.when) + ' ago</em></span></a>';
        }).join('');
        // The icon glyph is the same bell for every row; the type is shown by the title itself.
        list.querySelectorAll('.pz-n-ico').forEach(function (el) { el.innerHTML = root.querySelector('[data-bell-svg]').innerHTML; });
    }

    function localAlert(fresh) {
        if (pushActive || !('Notification' in window) || Notification.permission !== 'granted') { return; }
        fresh.slice(0, 2).forEach(function (n) {
            try {
                var note = new Notification(n.title, { body: n.body, tag: n.id });
                note.onclick = function () { window.focus(); window.location.href = n.go; };
            } catch (e) {}
        });
    }

    function load() {
        return fetch(root.dataset.feed, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (!d) { return; }
                var known = seen();
                var fresh = d.items.filter(function (n) { return n.unread && known.indexOf(n.id) === -1; });
                var firstRun = known.length === 0;
                items = d.items;
                saveSeen(d.items.map(function (n) { return n.id; }).concat(known));
                render();
                if (!firstRun && fresh.length) { localAlert(fresh); }
            }).catch(function () {});
    }

    tabs.forEach(function (t) {
        t.addEventListener('click', function (e) {
            e.preventDefault(); e.stopPropagation();
            tab = t.dataset.tab;
            tabs.forEach(function (x) { x.classList.toggle('active', x === t); });
            render();
        });
    });
    root.querySelector('[data-mark-all]').addEventListener('click', function (e) {
        e.preventDefault(); e.stopPropagation();
        items.forEach(function (n) { n.unread = false; });
        render();
        post(root.dataset.readAll);
    });

    load();
    setInterval(function () { if (!document.hidden) { load(); } }, 60000);

    // ---------------------------------------------------------- browser permission + push
    var vapid = root.dataset.vapid || '';
    function b64(s) {
        var pad = '='.repeat((4 - s.length % 4) % 4);
        var raw = atob((s + pad).replace(/-/g, '+').replace(/_/g, '/'));
        var out = new Uint8Array(raw.length);
        for (var i = 0; i < raw.length; i++) { out[i] = raw.charCodeAt(i); }
        return out;
    }
    function subscribe() {
        if (!('serviceWorker' in navigator) || !('PushManager' in window)) { return Promise.resolve(false); }
        return navigator.serviceWorker.register(root.dataset.sw).then(function () { return navigator.serviceWorker.ready; }).then(function (reg) {
            if (!vapid) { return false; }
            return reg.pushManager.getSubscription().then(function (sub) {
                return sub || reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64(vapid) });
            }).then(function (sub) {
                return post(root.dataset.subscribe, sub.toJSON()).then(function () { pushActive = true; return true; });
            });
        }).catch(function () { return false; });
    }

    if ('Notification' in window && Notification.permission === 'granted') { subscribe(); }

    var modal = document.getElementById('pz-push-ask');
    var secure = window.isSecureContext !== false;

    // Show the right help for the state the browser is in.
    function showState() {
        if (!modal) { return; }
        var perm = ('Notification' in window) ? Notification.permission : 'unsupported';
        modal.querySelector('[data-blocked]').hidden = !(secure && perm === 'denied');
        modal.querySelector('[data-insecure]').hidden = secure;
        modal.querySelector('[data-allow]').hidden = !(secure && perm === 'default');
    }
    function openModal() { showState(); modal.hidden = false; }

    if (modal && 'Notification' in window && (Notification.permission === 'default' || Notification.permission === 'denied' || !secure)) {
        var snooze = 0;
        try { snooze = parseInt(localStorage.getItem('pz_push_snooze') || '0', 10); } catch (e) {}
        var dismissedNow = false;
        try { dismissedNow = sessionStorage.getItem('pz_push_dismissed') === '1'; } catch (e) {}
        // A person who blocked notifications is shown how to unblock them, but only once a week.
        var blockedSeen = 0;
        try { blockedSeen = parseInt(localStorage.getItem('pz_push_blocked_seen') || '0', 10); } catch (e) {}
        var blockedNow = Notification.permission === 'denied' || !secure;
        if (!dismissedNow && Date.now() > snooze && (!blockedNow || Date.now() > blockedSeen)) {
            setTimeout(function () {
                openModal();
                if (blockedNow) { try { localStorage.setItem('pz_push_blocked_seen', String(Date.now() + 7 * 86400000)); } catch (e) {} }
            }, 1800);
        }
        var close = function (days) {
            modal.hidden = true;
            try { sessionStorage.setItem('pz_push_dismissed', '1'); localStorage.setItem('pz_push_snooze', String(Date.now() + days * 86400000)); } catch (e) {}
        };
        modal.querySelector('[data-allow]').addEventListener('click', function () {
            Notification.requestPermission().then(function (p) {
                if (p === 'granted') { modal.hidden = true; subscribe().then(function () { load(); }); }
                else { showState(); } // blocked, or the box was closed: explain instead of hiding
            });
        });
        modal.querySelector('[data-later]').addEventListener('click', function () { close(1); });
        modal.querySelector('[data-never]').addEventListener('click', function () { close(60); });
    }

    // The settings page button
    document.querySelectorAll('[data-enable-push]').forEach(function (b) {
        b.addEventListener('click', function () {
            if (!('Notification' in window)) { alert('This browser does not support notifications.'); return; }
            if (window.isSecureContext === false) { alert('Browsers only allow notifications on a secure address (https, or localhost). Open the site with https and try again.'); return; }
            if (Notification.permission === 'denied') {
                alert('Notifications are blocked for this site in your browser. Click the lock icon at the left of the address bar, find Notifications, choose Allow, then refresh this page.');
                return;
            }
            Notification.requestPermission().then(function (p) {
                if (p === 'granted') { subscribe().then(function () { b.textContent = 'Browser notifications are on'; b.disabled = true; }); }
                else if (p === 'denied') { alert('Notifications are blocked for this site in your browser. Click the lock icon at the left of the address bar, find Notifications, choose Allow, then refresh this page.'); }
                else { alert('The permission box was closed. Press the button again and choose Allow.'); }
            });
        });
    });
})();
