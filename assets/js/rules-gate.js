// The "I have read and agree" button turns on once the reader has scrolled to the end of the rules.
(function () {
  var btn = document.getElementById('agree-btn');
  var end = document.getElementById('rules-end');
  if (!btn || !end || !('IntersectionObserver' in window)) return;
  var hint = document.getElementById('agree-hint');
  btn.classList.add('is-disabled');
  btn.setAttribute('aria-disabled', 'true');
  if (hint) hint.hidden = false;
  var seen = new IntersectionObserver(function (entries) {
    if (entries[0].isIntersecting) {
      btn.classList.remove('is-disabled');
      btn.removeAttribute('aria-disabled');
      if (hint) hint.hidden = true;
      seen.disconnect();
    }
  });
  seen.observe(end);
})();
