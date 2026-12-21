    /* Joins the clips into one file in the browser (R2 must allow GET in its CORS rules). */
    window.pzJoinClips = function (it, label) {
        var v = document.createElement('video'); v.crossOrigin = 'anonymous'; v.playsInline = true; v.preload = 'auto';
        var cv = document.createElement('canvas'), ctx = cv.getContext('2d'), chunks = [], i = 0, total = 0, rec = null;
        var ac = new AudioContext(), dest = ac.createMediaStreamDestination(); ac.createMediaElementSource(v).connect(dest);
        var type = ['video/mp4;codecs=avc1.42E01E,mp4a.40.2', 'video/webm;codecs=vp8,opus', 'video/webm'].filter(function (t) { return MediaRecorder.isTypeSupported(t); })[0];
        var draw = setInterval(function () {
            if (!rec || v.paused) { return; }
            ctx.drawImage(v, 0, 0, cv.width, cv.height);
            label.textContent = 'Joining ' + Math.round(total + v.currentTime) + 's';
            if (total + v.currentTime >= it.seconds) { finish(); }
        }, 33);
        function finish() { clearInterval(draw); v.pause(); if (rec.state !== 'inactive') { rec.stop(); } }
        v.onloadeddata = function () {
            if (!rec) {
                cv.width = v.videoWidth; cv.height = v.videoHeight;
                rec = new MediaRecorder(new MediaStream(cv.captureStream(30).getVideoTracks().concat(dest.stream.getAudioTracks())), { mimeType: type, videoBitsPerSecond: 5000000 });
                rec.ondataavailable = function (e) { if (e.data.size) { chunks.push(e.data); } };
                rec.onstop = function () {
                    var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(chunks, { type: type.split(';')[0] }));
                    a.download = 'ad-video.' + (type.indexOf('mp4') > 0 ? 'mp4' : 'webm'); a.click(); label.textContent = 'Download full video'; ac.close();
                };
                rec.start(1000);
            } else if (rec.state === 'paused') { rec.resume(); }
            v.play();
        };
        v.onended = function () { total += v.duration; if (++i < it.clips.length && total < it.seconds) { rec.pause(); v.src = it.clips[i]; } else { finish(); } };
        v.onerror = function () { clearInterval(draw); label.textContent = 'Could not join the clips'; };
        v.src = it.clips[0];
    };
