/* Demo recorder: record or upload, save, AI edit (the AI plans, this browser renders). */
(function () {
    'use strict';
    var C = window.PZ_REC;
    var $ = function (id) { return document.getElementById(id); };
    var cv = $('rec-canvas'), ctx = cv.getContext('2d'), W = cv.width, H = cv.height;
    var live = document.createElement('video'); live.muted = true; live.playsInline = true;
    var result = $('rec-result');
    var BG = { coral: ['#0B1F3A', '#FF6B57'], ocean: ['#0A2A66', '#2EA8FF'], forest: ['#06291D', '#2BB673'], plain: ['#16181d', '#16181d'], light: ['#EEF1F6', '#FFFFFF'] };
    var blob = null, duration = 0, itemId = C.itemId, editId = null, busy = false;
    var rec = null, screen = null, mic = null, timer = null, focus = { x: 0.5, y: 0.5 }, zoom = 1;

    function say(m) { $('rec-time').textContent = m || ''; }
    function fail(m) { $('rec-err').textContent = m || ''; }
    function lock(v) { busy = v; ['rec-start', 'rec-save', 'ai-edit', 'rec-file'].forEach(function (i) { if ($(i)) { $(i).disabled = v; } }); }
    function mimeFor(list) { for (var i = 0; i < list.length; i++) { if (MediaRecorder.isTypeSupported(list[i])) { return list[i]; } } return ''; }

    function paint(src, z, fx, fy, caption) {
        var c = BG[$('rec-bg').value] || BG.coral, g = ctx.createLinearGradient(0, 0, W, H);
        g.addColorStop(0, c[0]); g.addColorStop(1, c[1]); ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
        var vw = src.videoWidth, vh = src.videoHeight;
        if (vw) {
            var s = Math.min(W * 0.9 / vw, H * 0.9 / vh), dw = vw * s, dh = vh * s;
            var sw = vw / z, sh = vh / z;
            var sx = Math.min(Math.max(fx * vw - sw / 2, 0), vw - sw), sy = Math.min(Math.max(fy * vh - sh / 2, 0), vh - sh);
            ctx.drawImage(src, sx, sy, sw, sh, (W - dw) / 2, (H - dh) / 2, dw, dh);
        }
        if (caption) {
            ctx.font = '600 34px sans-serif'; ctx.textAlign = 'center';
            var w = Math.min(ctx.measureText(caption).width + 40, W - 40);
            ctx.fillStyle = 'rgba(0,0,0,.75)'; ctx.fillRect((W - w) / 2, H - 100, w, 56);
            ctx.fillStyle = '#fff'; ctx.fillText(caption, W / 2, H - 61, W - 80);
        }
    }

    function show(b, seconds) {
        blob = b; duration = seconds;
        var url = URL.createObjectURL(b);
        result.removeAttribute('crossorigin'); result.src = url; result.classList.remove('d-none');
        $('rec-dl').href = url; $('rec-dl').download = 'demo.' + (b.type === 'video/mp4' ? 'mp4' : 'webm');
        $('rec-after').classList.remove('d-none');
    }

    /* Browser recordings report no duration until you seek past the end. */
    function probe(v) {
        return new Promise(function (ok, no) {
            v.onerror = function () { no(new Error('This browser cannot read that video. Try an MP4.')); };
            v.onloadedmetadata = function () {
                if (isFinite(v.duration)) { return ok(v.duration); }
                v.ontimeupdate = function () { v.ontimeupdate = null; var d = v.duration; v.currentTime = 0; ok(d); };
                v.currentTime = 1e101;
            };
        });
    }
    function open(src, cors) {
        var v = document.createElement('video'); v.muted = true; v.playsInline = true; v.preload = 'auto';
        if (cors) { v.crossOrigin = 'anonymous'; }
        var p = probe(v); v.src = src;
        return p.then(function (d) { v.pzDuration = d; return v; });
    }
    function seek(v, t) { return new Promise(function (ok) { v.onseeked = function () { v.onseeked = null; ok(); }; v.currentTime = t; }); }

    // ---- record ----
    function idle() { if (rec && rec.state === 'recording') { return; } if (!busy) { paint(live, 1, 0.5, 0.5); } }
    setInterval(idle, 500);

    $('rec-start').addEventListener('click', async function () {
        fail('');
        if (!navigator.mediaDevices || !navigator.mediaDevices.getDisplayMedia || !window.MediaRecorder) { return fail('This browser cannot record the screen. Use Chrome, Edge or Firefox on a computer, or upload a video.'); }
        var limit = Math.min(C.max, Math.max(5, parseInt($('rec-len').value, 10) || C.max));
        $('rec-len').value = limit;
        try {
            screen = await navigator.mediaDevices.getDisplayMedia({ video: { frameRate: 30 }, audio: true });
            var ac = new AudioContext(), dest = ac.createMediaStreamDestination(), has = false;
            if (screen.getAudioTracks().length) { ac.createMediaStreamSource(new MediaStream(screen.getAudioTracks())).connect(dest); has = true; }
            if ($('rec-mic').checked) {
                try { mic = await navigator.mediaDevices.getUserMedia({ audio: true }); ac.createMediaStreamSource(mic).connect(dest); has = true; } catch (e) { fail('Microphone was not allowed, recording without it.'); }
            }
            live.srcObject = screen; await live.play();
            var tracks = cv.captureStream(30).getVideoTracks();
            if (has) { tracks = tracks.concat(dest.stream.getAudioTracks()); }
            var chunks = [], type = mimeFor(['video/webm;codecs=vp9,opus', 'video/webm;codecs=vp8,opus', 'video/webm', 'video/mp4']);
            rec = new MediaRecorder(new MediaStream(tracks), { mimeType: type, videoBitsPerSecond: 2500000 });
            var t0 = Date.now(), cur = { z: 1, x: 0.5, y: 0.5 };
            rec.ondataavailable = function (e) { if (e.data.size) { chunks.push(e.data); } };
            rec.onstop = function () {
                clearInterval(timer); screen.getTracks().forEach(function (t) { t.stop(); }); if (mic) { mic.getTracks().forEach(function (t) { t.stop(); }); }
                live.srcObject = null; ac.close();
                itemId = null; editId = null;
                show(new Blob(chunks, { type: rec.mimeType.split(';')[0] }), Math.min(limit, (Date.now() - t0) / 1000));
                $('rec-start').classList.remove('d-none'); $('rec-stop').classList.add('d-none'); say('Done. Preview, then save.');
            };
            rec.start(1000);
            $('rec-start').classList.add('d-none'); $('rec-stop').classList.remove('d-none');
            timer = setInterval(function () {
                cur.z += (zoom - cur.z) * 0.15; cur.x += (focus.x - cur.x) * 0.15; cur.y += (focus.y - cur.y) * 0.15;
                paint(live, cur.z, cur.x, cur.y);
                var s = (Date.now() - t0) / 1000; say('Recording ' + Math.floor(s) + ' of ' + limit + ' seconds');
                if (s >= limit) { stop(); }
            }, 33);
            screen.getVideoTracks()[0].onended = stop;
        } catch (e) { fail(e.name === 'NotAllowedError' ? 'Sharing was cancelled.' : 'Could not start: ' + e.message); }
    });
    function stop() { if (rec && rec.state !== 'inactive') { rec.stop(); } }
    $('rec-stop').addEventListener('click', stop);
    $('rec-zoom').addEventListener('input', function () { zoom = this.value / 10; });
    cv.addEventListener('click', function (e) {
        var r = cv.getBoundingClientRect(); focus = { x: (e.clientX - r.left) / r.width, y: (e.clientY - r.top) / r.height };
        if (zoom === 1) { zoom = 1.8; $('rec-zoom').value = 18; }
    });

    // ---- upload ----
    $('rec-file').addEventListener('change', async function () {
        var f = this.files[0]; if (!f) { return; }
        fail('');
        try {
            if (f.type !== 'video/mp4' && f.type !== 'video/webm') { throw new Error('Use an MP4 or WebM video.'); }
            var v = await open(URL.createObjectURL(f));
            if (v.pzDuration > C.max + 1) { throw new Error('That video is ' + Math.round(v.pzDuration) + ' seconds. The most allowed is ' + C.max + ' seconds.'); }
            itemId = null; editId = null; show(f, v.pzDuration);
            $('rec-title').value = f.name.replace(/\.\w+$/, '').slice(0, 120); say('Ready. Press Save.');
        } catch (e) { fail(e.message); this.value = ''; }
    });

    // ---- save ----
    async function json(url, body, isForm) {
        var headers = { 'Accept': 'application/json', 'X-CSRF-TOKEN': C.csrf };
        if (!isForm) { headers['Content-Type'] = 'application/json'; }
        var r = await fetch(url, { method: 'POST', headers: headers, body: isForm ? body : JSON.stringify(body) });
        var j = await r.json().catch(function () { return {}; });
        if (!r.ok) { throw new Error(j.message || 'That did not work (' + r.status + ').'); }
        return j;
    }
    async function save() {
        var type = blob.type === 'video/mp4' ? 'video/mp4' : 'video/webm';
        say('Uploading...');
        var p = await json(C.presign, { mime: type, size: blob.size, duration: duration, edit_id: editId });
        var up = await fetch(p.upload_url, { method: 'PUT', headers: { 'Content-Type': type }, body: blob });
        if (!up.ok) { throw new Error('Upload failed (' + up.status + ').'); }
        var done = await json(C.complete, { key: p.key, title: $('rec-title').value, site_id: C.siteId || '', duration: duration, edit_id: editId });
        if (!editId) { itemId = done.id; }
        editId = null; say('Saved to your studio.');
    }
    if ($('rec-save')) {
        $('rec-save').addEventListener('click', async function () {
            if (!blob) { return fail('This video is already saved.'); }
            fail(''); lock(true);
            try { await save(); blob = null; } catch (e) { fail(e.message); say(''); }
            lock(false);
        });
    }

    // ---- AI edit ----
    function wav(buffer) {
        var data = buffer.getChannelData(0), view = new DataView(new ArrayBuffer(44 + data.length * 2));
        function str(o, s) { for (var i = 0; i < s.length; i++) { view.setUint8(o + i, s.charCodeAt(i)); } }
        str(0, 'RIFF'); view.setUint32(4, 36 + data.length * 2, true); str(8, 'WAVEfmt '); view.setUint32(16, 16, true);
        view.setUint16(20, 1, true); view.setUint16(22, 1, true); view.setUint32(24, buffer.sampleRate, true); view.setUint32(28, buffer.sampleRate * 2, true);
        view.setUint16(32, 2, true); view.setUint16(34, 16, true); str(36, 'data'); view.setUint32(40, data.length * 2, true);
        for (var i = 0; i < data.length; i++) { view.setInt16(44 + i * 2, Math.max(-1, Math.min(1, data[i])) * 0x7fff, true); }
        return new Blob([view], { type: 'audio/wav' });
    }
    async function audioOf(src) {
        try {
            var bytes = await (await fetch(src)).arrayBuffer(), ac = new AudioContext(), a = await ac.decodeAudioData(bytes); ac.close();
            var off = new OfflineAudioContext(1, Math.ceil(Math.min(a.duration, C.max) * 8000), 8000), n = off.createBufferSource();
            n.buffer = a; n.connect(off.destination); n.start();
            return wav(await off.startRendering());
        } catch (e) { return null; /* no sound track */ }
    }
    async function framesOf(v, d) {
        var small = document.createElement('canvas'), s = Math.min(1, 640 / v.videoWidth);
        small.width = v.videoWidth * s; small.height = v.videoHeight * s;
        var n = Math.min(24, Math.max(4, Math.ceil(d / 4))), out = [];
        for (var i = 0; i < n; i++) {
            var t = d * (i + 0.5) / n; await seek(v, t);
            small.getContext('2d').drawImage(v, 0, 0, small.width, small.height);
            out.push({ t: Math.round(t * 10) / 10, data: small.toDataURL('image/jpeg', 0.6).split(',')[1] });
        }
        return out;
    }
    function inSpan(list, t) { return (list || []).find(function (x) { return t >= x.from && t < x.to; }); }

    async function render(src, plan, d) {
        var v = await open(src, src.indexOf('blob:') !== 0);
        v.muted = false;
        var ac = new AudioContext(), dest = ac.createMediaStreamDestination(); ac.createMediaElementSource(v).connect(dest); await ac.resume();
        var type = mimeFor(['video/mp4;codecs=avc1.42E01E,mp4a.40.2', 'video/webm;codecs=vp8,opus', 'video/webm']);
        var chunks = [], out = new MediaRecorder(new MediaStream(cv.captureStream(30).getVideoTracks().concat(dest.stream.getAudioTracks())), { mimeType: type, videoBitsPerSecond: 2500000 });
        out.ondataavailable = function (e) { if (e.data.size) { chunks.push(e.data); } };
        var start = plan.trim.start, end = Math.min(plan.trim.end, d), length = 0, z = 1, x = 0.5, y = 0.5;
        await seek(v, start); paint(v, 1, x, y);
        out.start(1000); await v.play();
        await new Promise(function (ok, no) {
            var jumping = false, last = performance.now();
            var loop = setInterval(async function () {
                var now = performance.now(), t = v.currentTime;
                if (jumping) { last = now; return; }
                length += (now - last) / 1000; last = now;
                var cut = inSpan(plan.cuts, t), target = cut ? cut.to : t;
                if (t >= end || v.ended || target >= end) { clearInterval(loop); return ok(); }
                if (cut) {
                    jumping = true; out.pause(); v.pause();
                    try { await seek(v, target); await v.play(); out.resume(); } catch (e) { clearInterval(loop); no(e); }
                    jumping = false; return;
                }
                var zm = inSpan(plan.zooms, t), cap = inSpan(plan.captions, t);
                z += ((zm ? zm.scale : 1) - z) * 0.12; x += ((zm ? zm.x : 0.5) - x) * 0.12; y += ((zm ? zm.y : 0.5) - y) * 0.12;
                paint(v, z, x, y, cap && cap.text);
                say('Editing your video: ' + Math.round(t) + ' of ' + Math.round(end) + ' seconds');
            }, 33);
        });
        await new Promise(function (ok) { out.onstop = ok; out.stop(); });
        v.pause(); ac.close();
        return { blob: new Blob(chunks, { type: type.split(';')[0] }), seconds: Math.min(C.max, length) };
    }

    if ($('ai-edit')) {
        $('ai-edit').addEventListener('click', async function () {
            fail(''); lock(true);
            try {
                if (!itemId) { if (!blob) { throw new Error('Record or upload a video first.'); } await save(); }
                var src = result.src, cors = src.indexOf('blob:') !== 0;
                say('Watching your video...');
                var v = await open(src, cors), d = Math.min(v.pzDuration, C.max);
                var form = new FormData(), captions = $('ai-captions').checked;
                form.append('duration', d); form.append('captions', captions ? '1' : '0'); form.append('instruction', $('ai-note').value);
                form.append('frames', JSON.stringify(await framesOf(v, d)));
                var audio = await audioOf(src); if (audio) { form.append('audio', audio, 'audio.wav'); }
                say('The AI is planning the edit...');
                var r = await json(C.ai.replace('ITEMID', itemId), form, true);
                var done = await render(src, r.plan, d);
                editId = r.edit_id; show(done.blob, done.seconds);
                $('rec-title').value = ('Edited: ' + ($('rec-title').value || 'demo')).slice(0, 120);
                say((r.plan.note || 'Edit ready.') + ' Preview it, then press Save.');
            } catch (e) { fail(e.message); say(''); }
            lock(false);
        });
    }

    // Opened from the studio to edit a saved recording.
    if (C.itemUrl) {
        result.src = C.itemUrl; result.classList.remove('d-none');
        $('rec-dl').href = C.itemUrl; $('rec-after').classList.remove('d-none');
    }
    paint(live, 1, 0.5, 0.5);
})();
