// Study timer: Start, Pause, Resume, End and Save. State lives in localStorage so a page reload keeps it running.
(function () {
  var box = document.getElementById('timer-box');
  if (!box) return;
  var KEY = 'sh-timer', s = null, tick = null;
  var el = function (id) { return document.getElementById(id); };
  var display = el('timer-display'), subject = el('timer-subject'), notes = el('timer-notes'), msg = el('timer-msg');
  var bStart = el('timer-start'), bPause = el('timer-pause'), bResume = el('timer-resume'), bEnd = el('timer-end'), bDiscard = el('timer-discard');
  try { s = JSON.parse(localStorage.getItem(KEY)); } catch (e) { s = null; }

  function persist() { try { if (s) localStorage.setItem(KEY, JSON.stringify(s)); else localStorage.removeItem(KEY); } catch (e) {} }
  function elapsed() {
    if (!s) return 0;
    var ms = s.accumulated + (s.state === 'running' ? Date.now() - s.resumedAt : 0);
    return Math.floor(ms / 1000);
  }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function render() {
    var t = elapsed();
    display.textContent = pad(Math.floor(t / 3600)) + ':' + pad(Math.floor(t % 3600 / 60)) + ':' + pad(t % 60);
    var state = s ? s.state : 'idle';
    bStart.hidden = state !== 'idle';
    bPause.hidden = state !== 'running';
    bResume.hidden = state !== 'paused';
    bEnd.hidden = state === 'idle';
    bDiscard.hidden = state === 'idle';
    subject.disabled = state !== 'idle';
    if (s && !subject.value) subject.value = s.subject;
    if (s && !notes.value) notes.value = s.notes || '';
    if (state === 'running' && !tick) tick = setInterval(render, 1000);
    if (state !== 'running' && tick) { clearInterval(tick); tick = null; }
  }
  function toast(type, text) { if (window.showToast) window.showToast(type, text); }
  function say(t, bad) { msg.textContent = t || ''; msg.style.color = bad ? 'var(--danger)' : ''; }

  bStart.addEventListener('click', function () {
    if (!subject.value.trim()) { say('Enter what you are studying first.', true); toast('error', 'Enter what you are studying first.'); return; }
    s = { state: 'running', startedAt: Date.now(), accumulated: 0, resumedAt: Date.now(), subject: subject.value.trim(), notes: notes.value };
    persist(); say(''); render();
    toast('success', 'Study session started. Good luck!');
  });
  bPause.addEventListener('click', function () { s.accumulated += Date.now() - s.resumedAt; s.state = 'paused'; persist(); render(); toast('info', 'Study session paused.'); });
  bResume.addEventListener('click', function () { s.resumedAt = Date.now(); s.state = 'running'; persist(); render(); toast('success', 'Study session resumed.'); });
  notes.addEventListener('input', function () { if (s) { s.notes = notes.value; persist(); } });
  bDiscard.addEventListener('click', function () {
    function discard() { s = null; persist(); subject.value = ''; notes.value = ''; say(''); render(); toast('delete', 'Study session discarded.'); }
    if (window.showConfirm) {
      window.showConfirm('Discard this study session without saving?', { okText: 'Discard' }).then(function (yes) { if (yes) discard(); });
    } else if (confirm('Discard this study session without saving?')) { discard(); }
  });
  bEnd.addEventListener('click', function () {
    var secs = elapsed();
    if (secs < 60) { say('Sessions under 1 minute are not saved. Keep studying or discard it.', true); toast('error', 'Sessions under 1 minute are not saved.'); return; }
    if (s.state === 'running') { s.accumulated += Date.now() - s.resumedAt; s.state = 'paused'; persist(); render(); }
    var token = document.querySelector('meta[name="csrf-token"]').content;
    var body = new URLSearchParams({ subject: s.subject, notes: notes.value, started_at: Math.floor(s.startedAt / 1000), duration_seconds: secs });
    bEnd.disabled = true; say('Saving...');
    fetch(box.dataset.saveUrl, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-Token': token }, body: body })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d.ok) { s = null; persist(); location.href = box.dataset.afterUrl; }
        else { say(d.message || 'Could not save the session.', true); toast('error', d.message || 'Could not save the session.'); bEnd.disabled = false; }
      })
      .catch(function () { say('Network problem. Your timer is kept; try again.', true); toast('error', 'Network problem. Your timer is kept; try again.'); bEnd.disabled = false; });
  });
  render();
})();
