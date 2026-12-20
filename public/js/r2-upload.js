/* Uploads a file straight from the browser to Cloudflare R2, then tells the server it is done. */
(function () {
  var meta = document.querySelector('meta[name=csrf-token]');
  var csrf = meta ? meta.content : '';

  function post(url, body) {
    return fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
      body: JSON.stringify(body)
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) {
        if (!r.ok) { throw new Error(j.message || 'Something went wrong. Please try again.'); }
        return j;
      });
    });
  }

  function put(url, file, type, progress) {
    return new Promise(function (resolve, reject) {
      var x = new XMLHttpRequest();
      x.open('PUT', url);
      x.setRequestHeader('Content-Type', type);
      x.upload.onprogress = function (e) { if (e.lengthComputable) { progress(Math.round(e.loaded / e.total * 100)); } };
      x.onload = function () { x.status < 300 ? resolve() : reject(new Error('The storage refused the file (' + x.status + '). Check the R2 CORS rules in the README.')); };
      x.onerror = function () { reject(new Error('Could not reach the storage. Check the R2 CORS rules in the README.')); };
      x.send(file);
    });
  }

  function send(box, file, poster, slot) {
    return post(box.dataset.presign, { slot: slot, mime: file.type, size: file.size, poster: poster })
      .then(function (p) {
        return put(p.url, file, p.contentType, function (pc) { box.querySelector('.js-msg').textContent = 'Uploading ' + pc + '%'; })
          .then(function () { return p.key; });
      });
  }

  document.querySelectorAll('[data-upload]').forEach(function (box) {
    var slot = box.dataset.slot;
    var file = box.querySelector('input[name=file]');
    var posterInput = box.querySelector('input[name=poster]');
    var alt = box.querySelector('input[name=alt]');
    var btn = box.querySelector('button.js-go');
    var msg = box.querySelector('.js-msg');

    btn.addEventListener('click', function () {
      if (!file.files.length) { msg.textContent = 'Choose a file first.'; return; }
      btn.disabled = true;
      msg.textContent = 'Starting...';
      var main = file.files[0];
      send(box, main, false, slot).then(function (key) {
        if (posterInput && posterInput.files.length) {
          return send(box, posterInput.files[0], true, slot).then(function (pk) { return [key, pk]; });
        }
        return [key, null];
      }).then(function (keys) {
        msg.textContent = 'Checking...';
        return post(box.dataset.complete, { slot: slot, key: keys[0], poster_key: keys[1], alt: alt ? alt.value : '' });
      }).then(function () {
        msg.textContent = 'Done.';
        window.location.reload();
      }).catch(function (e) {
        msg.textContent = e.message;
        btn.disabled = false;
      });
    });
  });
})();
