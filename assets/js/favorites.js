// Add/remove a favorite without reloading the page.
document.addEventListener('click', function (e) {
  var b = e.target.closest('.fav-btn');
  if (!b) return;
  var token = document.querySelector('meta[name="csrf-token"]').content;
  var base = document.querySelector('meta[name="base-url"]').content;
  fetch(base + '/actions/toggle_favorite.php', {
    method: 'POST', credentials: 'same-origin',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-Token': token },
    body: 'post_id=' + encodeURIComponent(b.dataset.post)
  }).then(function (r) { return r.json(); }).then(function (d) {
    if (d.ok) {
      b.classList.toggle('is-fav', d.favorited);
      var l = b.querySelector('.fav-label');
      if (l) l.textContent = d.favorited ? 'Saved to favorites' : 'Add to favorites';
      if (window.showToast) window.showToast(d.favorited ? 'success' : 'delete', d.favorited ? 'Successfully added to favorites.' : 'Successfully removed from favorites.');
    } else if (window.showToast) { window.showToast('error', d.message || 'Could not update favorite.'); }
  }).catch(function () { if (window.showToast) window.showToast('error', 'Network problem. Please try again.'); });
});
