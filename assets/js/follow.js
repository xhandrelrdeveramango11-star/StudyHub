// Follow / Unfollow buttons (no page reload). Shows a popup message for each action.
document.addEventListener('click', function (e) {
  var b = e.target.closest('.follow-btn');
  if (!b || b.disabled) return;
  var token = document.querySelector('meta[name="csrf-token"]').content;
  var base = document.querySelector('meta[name="base-url"]').content;
  function toast(type, msg) { if (window.showToast) window.showToast(type, msg); }
  b.disabled = true;
  fetch(base + '/actions/toggle_follow.php', {
    method: 'POST', credentials: 'same-origin',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': token },
    body: 'user_id=' + encodeURIComponent(b.dataset.user)
  }).then(function (r) { return r.json(); }).then(function (d) {
    if (d.ok) {
      b.classList.toggle('is-following', d.following);
      b.classList.toggle('btn-secondary', d.following);
      b.classList.toggle('btn-primary', !d.following);
      b.querySelector('.follow-label').textContent = d.following ? 'Following' : 'Follow';
      var counter = document.getElementById('followers-count');       // on a profile page
      if (counter && typeof d.followers === 'number') counter.textContent = d.followers;
      toast(d.following ? 'success' : 'delete', d.message);
    } else { toast('error', d.message || 'Could not update.'); }
  }).catch(function () { toast('error', 'Network problem. Please try again.'); })
    .then(function () { b.disabled = false; });
});
