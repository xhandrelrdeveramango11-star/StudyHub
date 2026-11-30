// Custom confirmation popup (replaces the browser's "localhost says" box).
//  - Any <form data-confirm="Question?"> or <button data-confirm="Question?"> asks first, then submits.
//  - From other scripts:  showConfirm('Discard this?', { okText: 'Discard' }).then(function (yes) { ... })
// Red style for risky actions (delete, remove, discard...), green style for approve / reactivate.
(function () {
  var POSITIVE = /^\s*(approve|reactivate|restore|unhide|enable)/i;
  var KNOWN = /^(delete|remove|clear|discard|leave|suspend|reject|approve|reactivate|restore|unhide|hide|deactivate)$/i;
  var ICON_DANGER = '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>';
  var ICON_OK = '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>';

  function showConfirm(message, opts) {
    opts = opts || {};
    return new Promise(function (resolve) {
      var first = (String(message).match(/^\s*(\w+)/) || ['', ''])[1];
      var positive = opts.type ? opts.type === 'success' : POSITIVE.test(message);
      var okText = opts.okText || (KNOWN.test(first) ? first.charAt(0).toUpperCase() + first.slice(1).toLowerCase() : 'Confirm');
      var title = opts.title || (positive ? 'Please confirm' : 'Are you sure?');
      var previous = document.activeElement;

      var back = document.createElement('div');
      back.className = 'modal-backdrop';
      back.innerHTML = '<div class="modal ' + (positive ? 'modal-success' : 'modal-danger') + '" role="dialog" aria-modal="true" aria-labelledby="modal-title" aria-describedby="modal-msg">' +
        '<div class="modal-icon">' + (positive ? ICON_OK : ICON_DANGER) + '</div>' +
        '<h3 id="modal-title"></h3><p id="modal-msg"></p>' +
        '<div class="modal-actions"><button type="button" class="btn btn-secondary" data-act="cancel">Cancel</button>' +
        '<button type="button" class="btn ' + (positive ? 'btn-primary' : 'btn-danger') + '" data-act="ok"></button></div></div>';
      back.querySelector('#modal-title').textContent = title;
      back.querySelector('#modal-msg').textContent = message;
      var okBtn = back.querySelector('[data-act=ok]'), cancelBtn = back.querySelector('[data-act=cancel]');
      okBtn.textContent = okText;
      document.body.appendChild(back);
      requestAnimationFrame(function () { back.classList.add('show'); });
      (positive ? okBtn : cancelBtn).focus();            // risky actions start on Cancel, so Enter is safe

      function close(result) {
        document.removeEventListener('keydown', onKey, true);
        back.classList.remove('show');
        setTimeout(function () { if (back.parentNode) back.parentNode.removeChild(back); }, 200);
        if (previous && previous.focus) { try { previous.focus(); } catch (e) {} }
        resolve(result);
      }
      function onKey(e) {
        if (e.key === 'Escape') { e.preventDefault(); close(false); }
        else if (e.key === 'Tab') {                       // keep focus inside the popup
          var a = document.activeElement;
          if (a !== okBtn && a !== cancelBtn) { e.preventDefault(); cancelBtn.focus(); }
          else if (e.shiftKey && a === cancelBtn) { e.preventDefault(); okBtn.focus(); }
          else if (!e.shiftKey && a === okBtn) { e.preventDefault(); cancelBtn.focus(); }
        }
      }
      document.addEventListener('keydown', onKey, true);
      back.addEventListener('click', function (e) { if (e.target === back) close(false); });
      cancelBtn.addEventListener('click', function () { close(false); });
      okBtn.addEventListener('click', function () { close(true); });
    });
  }
  window.showConfirm = showConfirm;

  // remember which button submitted the form (older browsers do not tell us)
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('button, input[type=submit]') : null;
    if (b && b.form) b.form.__submitter = b;
  }, true);

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || !form.getAttribute) return;
    if (form.__confirmed) { form.__confirmed = false; return; }   // already confirmed: let it through
    var sub = e.submitter || form.__submitter || null;
    var msg = (sub && sub.getAttribute && sub.getAttribute('data-confirm')) || form.getAttribute('data-confirm');
    if (!msg) return;
    e.preventDefault();
    showConfirm(msg).then(function (yes) {
      if (!yes) return;
      form.__confirmed = true;
      if (form.requestSubmit) { try { form.requestSubmit(sub || undefined); } catch (err) { form.submit(); } }
      else form.submit();
    });
  }, true);
})();
