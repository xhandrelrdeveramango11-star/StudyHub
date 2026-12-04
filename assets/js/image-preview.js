// Image picker: accepts photos up to the size in data-max-pick (50 MB), shrinks them in the browser,
// shows a preview, and lets the user remove the image. Only the small copy is uploaded.
(function () {
  function shrink(file, maxPx, quality) {
    return new Promise(function (resolve, reject) {
      var url = URL.createObjectURL(file), img = new Image();
      img.onload = function () {
        var w = img.naturalWidth, h = img.naturalHeight, s = Math.min(1, maxPx / Math.max(w, h));
        var cw = Math.max(1, Math.round(w * s)), ch = Math.max(1, Math.round(h * s));
        var c = document.createElement('canvas'); c.width = cw; c.height = ch;
        var ctx = c.getContext('2d'); ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, cw, ch); ctx.drawImage(img, 0, 0, cw, ch);
        URL.revokeObjectURL(url);
        c.toBlob(function (b) { b ? resolve(b) : reject(); }, 'image/jpeg', quality);
      };
      img.onerror = function () { URL.revokeObjectURL(url); reject(); };
      img.src = url;
    });
  }
  document.querySelectorAll('input[type=file][data-image-input]').forEach(function (input) {
    var maxPick = parseInt(input.dataset.maxPick, 10), maxPx = parseInt(input.dataset.maxPx, 10);
    var quality = parseFloat(input.dataset.quality || '0.85');
    var preview = document.querySelector(input.dataset.preview);
    var removeBtn = document.querySelector(input.dataset.remove);
    var flag = document.querySelector(input.dataset.flag);
    var msg = document.querySelector(input.dataset.message);
    var holder = document.querySelector(input.dataset.placeholder || '#none');
    function say(t) { if (msg) msg.textContent = t || ''; }
    input.addEventListener('change', function () {
      var f = input.files[0];
      if (!f) return;
      if (['image/jpeg', 'image/png', 'image/webp'].indexOf(f.type) === -1) { say('Please choose a JPG, PNG or WebP image.'); input.value = ''; return; }
      if (f.size > maxPick) { say('That image is larger than ' + Math.round(maxPick / 1048576) + ' MB.'); input.value = ''; return; }
      say('Preparing image...');
      shrink(f, maxPx, quality).then(function (blob) {
        var file = new File([blob], f.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' });
        var dt = new DataTransfer(); dt.items.add(file); input.files = dt.files;
        if (preview) { preview.src = URL.createObjectURL(blob); preview.hidden = false; }
        if (holder) holder.hidden = true;
        if (removeBtn) removeBtn.hidden = false;
        if (flag) flag.value = '0';
        say('Ready: ' + (blob.size / 1048576).toFixed(2) + ' MB after resizing.');
      }).catch(function () { say('Could not read that image. Try a different one.'); input.value = ''; });
    });
    if (removeBtn) removeBtn.addEventListener('click', function () {
      input.value = '';
      if (preview) { preview.hidden = true; preview.removeAttribute('src'); }
      if (holder) holder.hidden = false;
      removeBtn.hidden = true;
      if (flag) flag.value = '1';
      say('');
    });
  });
})();
