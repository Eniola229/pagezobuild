<dialog id="lib-view" style="border:0;border-radius:12px;padding:12px;width:min(900px,94vw)">
    <div class="d-flex justify-content-between align-items-center mb-2"><strong id="lib-title"></strong><button type="button" class="btn btn-sm btn-outline-secondary" id="lib-close">Close</button></div>
    <div id="lib-body"></div>
</dialog>
@push('scripts')
<script>
(function () {
    var d = document.getElementById('lib-view'), body = document.getElementById('lib-body');
    function shut() { body.innerHTML = ''; if (d.open) { d.close(); } }
    document.getElementById('lib-close').addEventListener('click', shut);
    d.addEventListener('close', function () { body.innerHTML = ''; });
    document.querySelectorAll('[data-view]').forEach(function (b) {
        b.addEventListener('click', function () {
            body.innerHTML = '';
            document.getElementById('lib-title').textContent = b.dataset.title || '';
            var el;
            if (b.dataset.view === 'video') {
                var clips = JSON.parse(b.dataset.src), max = parseFloat(b.dataset.seconds) || 0, i = 0, before = 0;
                el = document.createElement('video'); el.controls = true; el.autoplay = true; el.playsInline = true; el.src = clips[0];
                // Longer ads are several clips: play them one after another.
                el.onended = function () { before += el.duration || 0; if (i + 1 < clips.length && (!max || before < max)) { el.src = clips[++i]; } else { i = 0; before = 0; el.src = clips[0]; el.autoplay = false; } };
                el.ontimeupdate = function () { if (clips.length && max && b.dataset.trim && before + el.currentTime >= max) { el.pause(); } };
            } else if (b.dataset.view === 'image') {
                el = document.createElement('img'); el.src = b.dataset.src; el.alt = '';
            } else {
                el = document.createElement('pre'); el.textContent = b.dataset.src; el.style.whiteSpace = 'pre-wrap';
            }
            el.style.width = '100%'; el.style.maxHeight = '75vh'; el.style.objectFit = 'contain';
            body.appendChild(el); d.showModal();
        });
    });
    document.querySelectorAll('[data-copy]').forEach(function (b) {
        b.addEventListener('click', function () { navigator.clipboard.writeText(b.dataset.copy).then(function () { b.textContent = 'Copied'; }); });
    });
})();
</script>
@endpush
