<?php // Runs before the page paints so the saved theme and sidebar state do not flash. ?>
<script>
(function () {
  try {
    var d = document.documentElement;
<?php if (!empty($user) && !empty($user['theme_preference'])): ?>
    localStorage.setItem('sh-theme', '<?= e($user['theme_preference']) ?>');   // the saved account theme wins after login
<?php endif; ?>
    var t = localStorage.getItem('sh-theme');
    if (t === 'dark' || t === 'light') d.setAttribute('data-theme', t);
    if (localStorage.getItem('sh-sidebar') === 'collapsed') d.classList.add('sidebar-collapsed');
  } catch (e) {}
})();
</script>
