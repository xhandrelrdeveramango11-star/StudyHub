// Collapsible sidebar (desktop) and slide-in drawer (mobile).
(function () {
  var root = document.documentElement, body = document.body;
  var toggle = document.getElementById('sidebarToggle');
  var menu = document.getElementById('mobileMenuBtn');
  var overlay = document.getElementById('sidebarOverlay');
  if (toggle) toggle.addEventListener('click', function () {
    var collapsed = root.classList.toggle('sidebar-collapsed');
    try { localStorage.setItem('sh-sidebar', collapsed ? 'collapsed' : 'expanded'); } catch (e) {}
  });
  if (menu) menu.addEventListener('click', function () { body.classList.toggle('sidebar-open'); });
  if (overlay) overlay.addEventListener('click', function () { body.classList.remove('sidebar-open'); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') body.classList.remove('sidebar-open'); });
})();
