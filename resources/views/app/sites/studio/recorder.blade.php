@extends('layouts.dashboard', ['area' => 'app'])
@section('title', 'Screen demo recorder')
@section('heading', 'Screen demo recorder')

@section('content')
<p class="text-body-secondary">Record your screen, a window or a browser tab. Your video gets a background and rounded frame, and you control the zoom while you record. When you stop, you can preview it, then save it to your studio. <a href="{{ route('app.studio', $site ? ['site' => $site->id] : []) }}">Back to Marketing Studio</a></p>

@if (! $r2)
<div class="alert alert-warning">File storage is not set up yet, so recordings cannot be saved. You can still record and download them.</div>
@endif

<div class="row g-3">
  <div class="col-12 col-xl-8">
    <div class="card"><div class="card-body">
      <canvas id="rec-canvas" width="1280" height="720" style="width:100%;border-radius:10px;background:#111;aspect-ratio:16/9" aria-label="Recording preview"></canvas>
      <div id="rec-hint" class="small text-body-secondary mt-2">Press "Start recording", then choose what to share. While recording, click on the preview to point the zoom at that spot.</div>
      <video id="rec-result" class="d-none mt-3" controls style="width:100%;border-radius:10px"></video>
    </div></div>
  </div>
  <div class="col-12 col-xl-4">
    <div class="card mb-3"><div class="card-body">
      <h2 class="h6">Look</h2>
      <label class="form-label small mb-1" for="rec-bg">Background</label>
      <select id="rec-bg" class="form-select form-select-sm mb-2">
        <option value="coral">Coral and navy</option><option value="ocean">Ocean blue</option><option value="forest">Forest green</option><option value="plain">Plain dark</option><option value="light">Soft light</option>
      </select>
      <label class="form-label small mb-1" for="rec-pad">Frame padding</label>
      <input id="rec-pad" class="form-range" type="range" min="0" max="12" value="6">
      <div class="form-check mb-0"><input class="form-check-input" type="checkbox" id="rec-mic"><label class="form-check-label small" for="rec-mic">Add my microphone</label></div>
    </div></div>
    <div class="card mb-3"><div class="card-body">
      <h2 class="h6">Zoom</h2>
      <label class="form-label small mb-1" for="rec-zoom">Zoom level: <span id="rec-zoom-val">1.0x</span></label>
      <input id="rec-zoom" class="form-range" type="range" min="10" max="30" value="10">
      <div class="d-flex gap-2"><button class="btn btn-sm btn-outline-secondary" type="button" id="rec-zin">Zoom in</button><button class="btn btn-sm btn-outline-secondary" type="button" id="rec-zout">Zoom out</button></div>
      <div class="small text-body-secondary mt-2">Zoom moves smoothly. Click the preview to choose where it zooms to.</div>
    </div></div>
    <div class="card"><div class="card-body">
      <div class="d-flex gap-2 flex-wrap">
        <button class="btn btn-primary" type="button" id="rec-start">Start recording</button>
        <button class="btn btn-danger d-none" type="button" id="rec-stop">Stop</button>
      </div>
      <div id="rec-time" class="small text-body-secondary mt-2"></div>
      <div id="rec-after" class="d-none mt-3">
        <label class="form-label small mb-1" for="rec-title">Name</label>
        <input id="rec-title" class="form-control form-control-sm mb-2" maxlength="120" placeholder="e.g. How to order">
        <div class="d-flex gap-2 flex-wrap">
          @if ($r2)<button class="btn btn-primary btn-sm" type="button" id="rec-save">Save to my studio</button>@endif
          <a class="btn btn-outline-secondary btn-sm" id="rec-dl" download="screen-demo.webm" href="#">Download</a>
        </div>
      </div>
      <div class="small text-danger mt-2 d-none" id="rec-err"></div>
    </div></div>
  </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };
    var cv = $('rec-canvas'), ctx = cv.getContext('2d');
    var W = cv.width, H = cv.height;
    var video = document.createElement('video'); video.muted = true; video.playsInline = true;
    var stream = null, recorder = null, chunks = [], blob = null, mime = '';
    var zoom = 1, zoomTarget = 1, fx = 0.5, fy = 0.5, tfx = 0.5, tfy = 0.5, raf = null, t0 = 0, timer = null;
    var recording = false;

    var BG = {
        coral: ['#0B1F3A', '#FF6B57'], ocean: ['#0A2A66', '#2EA8FF'], forest: ['#06291D', '#2BB673'],
        plain: ['#16181d', '#16181d'], light: ['#EEF1F6', '#FFFFFF']
    };

    function showErr(m) { var e = $('rec-err'); e.textContent = m; e.classList.toggle('d-none', ! m); }

    function roundRect(x, y, w, h, r) {
        ctx.beginPath(); ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r);
        ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath();
    }

    function draw() {
        var c = BG[$('rec-bg').value] || BG.coral;
        var g = ctx.createLinearGradient(0, 0, W, H); g.addColorStop(0, c[0]); g.addColorStop(1, c[1]);
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);

        // Smooth zoom: ease toward the target every frame.
        zoom += (zoomTarget - zoom) * 0.08; fx += (tfx - fx) * 0.08; fy += (tfy - fy) * 0.08;

        var pad = parseInt($('rec-pad').value, 10) / 100;
        var fw = W * (1 - pad * 2), fh = H * (1 - pad * 2), fxp = W * pad, fyp = H * pad;
        if (video.videoWidth) {
            var vr = video.videoWidth / video.videoHeight, boxr = fw / fh, dw, dh;
            if (vr > boxr) { dw = fw; dh = fw / vr; } else { dh = fh; dw = fh * vr; }
            var dx = fxp + (fw - dw) / 2, dy = fyp + (fh - dh) / 2;
            ctx.save();
            ctx.shadowColor = 'rgba(0,0,0,.35)'; ctx.shadowBlur = 30; ctx.shadowOffsetY = 12;
            roundRect(dx, dy, dw, dh, 14); ctx.fillStyle = '#000'; ctx.fill();
            ctx.restore();
            ctx.save(); roundRect(dx, dy, dw, dh, 14); ctx.clip();
            // Zoom around the chosen focus point inside the frame.
            var sw = video.videoWidth / zoom, sh = video.videoHeight / zoom;
            var sx = Math.min(Math.max(fx * video.videoWidth - sw / 2, 0), video.videoWidth - sw);
            var sy = Math.min(Math.max(fy * video.videoHeight - sh / 2, 0), video.videoHeight - sh);
            ctx.drawImage(video, sx, sy, sw, sh, dx, dy, dw, dh);
            ctx.restore();
            cv._frame = {x: dx, y: dy, w: dw, h: dh};
        } else {
            ctx.fillStyle = 'rgba(255,255,255,.7)'; ctx.font = '28px sans-serif'; ctx.textAlign = 'center';
            ctx.fillText('Your screen will appear here', W / 2, H / 2);
        }
        raf = requestAnimationFrame(draw);
    }

    function setZoom(v) {
        zoomTarget = Math.min(3, Math.max(1, v));
        $('rec-zoom').value = Math.round(zoomTarget * 10);
        $('rec-zoom-val').textContent = zoomTarget.toFixed(1) + 'x';
        if (zoomTarget === 1) { tfx = 0.5; tfy = 0.5; }
    }
    $('rec-zoom').addEventListener('input', function () { setZoom(this.value / 10); });
    $('rec-zin').addEventListener('click', function () { setZoom(zoomTarget + 0.5); });
    $('rec-zout').addEventListener('click', function () { setZoom(zoomTarget - 0.5); });
    cv.addEventListener('click', function (e) {
        var f = cv._frame; if (! f) return;
        var r = cv.getBoundingClientRect();
        var px = (e.clientX - r.left) / r.width * W, py = (e.clientY - r.top) / r.height * H;
        // Point inside the frame, mapped to a point of the source picture, accounting for the current zoom.
        var u = Math.min(1, Math.max(0, (px - f.x) / f.w)), v = Math.min(1, Math.max(0, (py - f.y) / f.h));
        tfx = fx - 0.5 / zoom + u / zoom; tfy = fy - 0.5 / zoom + v / zoom;
        if (zoomTarget === 1) setZoom(1.8);
    });

    function pickMime() {
        var list = ['video/webm;codecs=vp9,opus', 'video/webm;codecs=vp8,opus', 'video/webm', 'video/mp4'];
        for (var i = 0; i < list.length; i++) { if (window.MediaRecorder && MediaRecorder.isTypeSupported(list[i])) return list[i]; }
        return '';
    }

    $('rec-start').addEventListener('click', async function () {
        showErr('');
        if (! navigator.mediaDevices || ! navigator.mediaDevices.getDisplayMedia || ! window.MediaRecorder) {
            showErr('This browser cannot record the screen. Use Chrome, Edge or Firefox on a computer.'); return;
        }
        try {
            var screen = await navigator.mediaDevices.getDisplayMedia({video: {frameRate: 30}, audio: true});
            var tracks = [];
            var canvasStream = cv.captureStream(30);
            canvasStream.getVideoTracks().forEach(function (t) { tracks.push(t); });
            // Mix tab/system audio and the microphone into one track.
            var AC = window.AudioContext || window.webkitAudioContext, ac = new AC(), dest = ac.createMediaStreamDestination(), hasAudio = false;
            if (screen.getAudioTracks().length) { ac.createMediaStreamSource(new MediaStream(screen.getAudioTracks())).connect(dest); hasAudio = true; }
            if ($('rec-mic').checked) {
                try { var mic = await navigator.mediaDevices.getUserMedia({audio: true}); ac.createMediaStreamSource(mic).connect(dest); hasAudio = true; } catch (e) { showErr('Microphone was not allowed, recording without it.'); }
            }
            if (hasAudio) dest.stream.getAudioTracks().forEach(function (t) { tracks.push(t); });
            stream = screen;
            video.srcObject = screen; await video.play();

            mime = pickMime();
            chunks = [];
            recorder = new MediaRecorder(new MediaStream(tracks), mime ? {mimeType: mime, videoBitsPerSecond: 5000000} : {});
            recorder.ondataavailable = function (e) { if (e.data && e.data.size) chunks.push(e.data); };
            recorder.onstop = finish;
            screen.getVideoTracks()[0].addEventListener('ended', stop);
            recorder.start(1000);
            recording = true; t0 = Date.now();
            $('rec-start').classList.add('d-none'); $('rec-stop').classList.remove('d-none');
            $('rec-after').classList.add('d-none'); $('rec-result').classList.add('d-none');
            timer = setInterval(function () { var s = Math.floor((Date.now() - t0) / 1000); $('rec-time').textContent = 'Recording ' + Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); }, 500);
        } catch (e) {
            showErr(e && e.name === 'NotAllowedError' ? 'Sharing was cancelled. Press Start recording and choose a screen, window or tab.' : 'Could not start: ' + (e.message || e));
        }
    });

    function stop() {
        if (! recording) return;
        recording = false; clearInterval(timer);
        try { recorder.stop(); } catch (e) {}
        if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
        $('rec-stop').classList.add('d-none'); $('rec-start').classList.remove('d-none');
    }
    $('rec-stop').addEventListener('click', stop);

    function finish() {
        var type = (recorder.mimeType || mime || 'video/webm').split(';')[0];
        blob = new Blob(chunks, {type: type});
        var url = URL.createObjectURL(blob);
        var r = $('rec-result'); r.src = url; r.classList.remove('d-none');
        $('rec-dl').href = url; $('rec-dl').download = 'screen-demo.' + (type === 'video/mp4' ? 'mp4' : 'webm');
        $('rec-after').classList.remove('d-none');
        $('rec-time').textContent = 'Done. Preview below, then save or download.';
        video.srcObject = null; setZoom(1);
    }

    var save = $('rec-save');
    if (save) save.addEventListener('click', async function () {
        if (! blob) return;
        save.disabled = true; showErr('');
        var csrf = document.querySelector('meta[name=csrf-token]').content;
        var type = blob.type === 'video/mp4' ? 'video/mp4' : 'video/webm';
        try {
            var p = await fetch('{{ route('app.studio.recording.presign') }}', {method: 'POST', headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf}, body: JSON.stringify({mime: type})});
            if (! p.ok) throw new Error('Could not prepare the upload.');
            var pj = await p.json();
            var up = await fetch(pj.upload_url, {method: 'PUT', headers: {'Content-Type': type}, body: blob});
            if (! up.ok) throw new Error('Upload failed (' + up.status + ').');
            var c = await fetch('{{ route('app.studio.recording.complete') }}', {method: 'POST', headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf}, body: JSON.stringify({key: pj.key, title: $('rec-title').value, site_id: '{{ $site?->id }}'})});
            if (! c.ok) throw new Error('Saved the file but could not record it.');
            window.location = '{{ route('app.studio', $site ? ['site' => $site->id] : []) }}';
        } catch (e) { showErr(e.message || 'Could not save.'); save.disabled = false; }
    });

    draw();
})();
</script>
@endpush
