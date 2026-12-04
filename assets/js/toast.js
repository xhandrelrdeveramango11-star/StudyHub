// Small popup messages. Green = success/created, red = deleted/error. They close by themselves after a moment.
// Use from other scripts:  showToast('success', 'Room successfully created.')
(function () {
  var ICONS = {
    success: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
    'delete': '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>',
    error: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>',
    warning: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
    info: '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'
  };
  var TITLES = { success: 'Success', 'delete': 'Deleted', error: 'Error', warning: 'Notice', info: 'Notice' };
  var TIMES = { success: 2400, 'delete': 2400, error: 4200, warning: 4200, info: 2400 };   // errors stay a little longer so they can be read
  var root = null;

  function getRoot() {
    if (!root) {
      root = document.createElement('div');
      root.className = 'toast-root';
      root.setAttribute('aria-live', 'polite');
      document.body.appendChild(root);
    }
    return root;
  }
  function show(type, message, ms) {
    if (!ICONS[type]) type = 'info';
    var t = document.createElement('div');
    t.className = 'toast toast-' + type;
    t.setAttribute('role', type === 'error' ? 'alert' : 'status');
    t.innerHTML = '<span class="toast-icon">' + ICONS[type] + '</span><div class="toast-text"><strong></strong><span></span></div>' +
                  '<button type="button" class="toast-close" aria-label="Dismiss">&times;</button><i class="toast-bar"></i>';
    t.querySelector('strong').textContent = TITLES[type];
    t.querySelector('.toast-text span').textContent = message;
    var d = ms || TIMES[type];
    t.querySelector('.toast-bar').style.animationDuration = d + 'ms';
    getRoot().appendChild(t);
    var timer = setTimeout(close, d);
    function close() {
      clearTimeout(timer);
      t.classList.add('toast-out');
      setTimeout(function () { if (t.parentNode) t.parentNode.removeChild(t); }, 300);
    }
    t.addEventListener('click', close);
    return t;
  }
  window.showToast = show;

  var data = document.getElementById('toast-data');   // messages sent by the server after a page action
  if (data) {
    try {
      JSON.parse(data.textContent).forEach(function (f, i) { setTimeout(function () { show(f[0], f[1]); }, i * 250); });
    } catch (e) {}
  }
})();
