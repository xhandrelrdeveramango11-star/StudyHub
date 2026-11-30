// Light/dark theme toggle with a smooth transition. Saved in localStorage (instant) and in the account.
(function () {
  var root = document.documentElement, timer = null;
  function setTheme(next) {
    root.classList.add('theme-switching');                 // turns on the fade (see base.css)
    clearTimeout(timer);
    timer = setTimeout(function () { root.classList.remove('theme-switching'); }, 800);
    root.setAttribute('data-theme', next);
    try { localStorage.setItem('sh-theme', next); } catch (e) {}
    if (document.body.classList.contains('app')) {         // logged-in pages also save to the database
      var token = document.querySelector('meta[name="csrf-token"]');
      var base = document.querySelector('meta[name="base-url"]');
      if (token && base) {
        fetch(base.content + '/actions/save_theme.php', {
          method: 'POST', credentials: 'same-origin',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': token.content },
          body: 'theme=' + encodeURIComponent(next)
        });
      }
    }
  }
  var btn = document.getElementById('themeToggle');
  if (btn) btn.addEventListener('click', function () {
    setTheme(root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
  });
  document.querySelectorAll('[data-set-theme]').forEach(function (b) {
    b.addEventListener('click', function () { setTheme(b.getAttribute('data-set-theme')); });
  });
})();
