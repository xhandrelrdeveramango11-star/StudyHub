// Any element with data-copy="text" copies that text when clicked and shows a popup.
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-copy]');
  if (!b) return;
  var text = b.getAttribute('data-copy');
  function done() { if (window.showToast) window.showToast('success', 'Copied: ' + text); }
  function fallback() {
    var t = document.createElement('textarea');
    t.value = text; t.style.position = 'fixed'; t.style.opacity = '0';
    document.body.appendChild(t); t.select();
    try { document.execCommand('copy'); done(); } catch (err) { if (window.showToast) window.showToast('error', 'Could not copy. Select the ID and copy it by hand.'); }
    document.body.removeChild(t);
  }
  if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(text).then(done, fallback);
  else fallback();
});
