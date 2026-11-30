// Draws the study calendar (week / month / year) as a 1096 x 1096 PNG picture and downloads it.
// Everything happens in the browser with a <canvas>, so no server work and no extra library is needed.
(function () {
  var box = document.getElementById('export-box');
  if (!box) return;
  var SIZE = 1096, LEFT = 72, RIGHT = 1024, CW = RIGHT - LEFT;   // content area is 952 px wide
  var FONT = '"Segoe UI", system-ui, -apple-system, Roboto, Helvetica, Arial, sans-serif';
  var MONTHS = ['January','February','March','April','May','June','July','August','September','October','November','December'];
  var DAYS = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];

  function palette() {
    var dark = document.documentElement.getAttribute('data-theme') === 'dark';
    return dark ? {
      bg1: '#0b1f4a', bg2: '#02040a', panel: '#0e1528', border: '#243455', text: '#e6edf7', muted: '#94a5c0',
      accent: '#60a5fa', accent2: '#3b82f6', box: '#111b33', hi: '#04122e',
      levels: ['#131c33', '#16346b', '#1d4fb0', '#3b7bea', '#8dbbff'], blobA: 'rgba(59,130,246,.40)', blobB: 'rgba(30,64,175,.45)'
    } : {
      bg1: '#d6f0da', bg2: '#ffe4c7', panel: '#ffffff', border: '#d5e2d4', text: '#1c2b21', muted: '#5a6b5f',
      accent: '#15803d', accent2: '#ea580c', box: '#f0f6ef', hi: '#ffffff',
      levels: ['#ebf1ea', '#cdeccf', '#86d08f', '#2f9e4f', '#136b33'], blobA: 'rgba(74,222,128,.45)', blobB: 'rgba(251,146,60,.45)'
    };
  }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function ymd(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
  function parse(s) { var p = s.split('-'); return new Date(+p[0], +p[1] - 1, +p[2]); }
  function addDays(d, n) { return new Date(d.getFullYear(), d.getMonth(), d.getDate() + n); }
  function fmtDur(s) {
    if (s < 60) return s + 's';
    var m = Math.floor(s / 60), h = Math.floor(m / 60); m %= 60;
    return h > 0 ? h + 'h ' + pad(m) + 'm' : m + 'm';
  }
  function level(sec, mins) {
    if (sec <= 0) return 0;
    var m = sec / 60;
    return m < mins[0] ? 1 : m < mins[1] ? 2 : m < mins[2] ? 3 : 4;
  }
  function rr(ctx, x, y, w, h, r) {
    ctx.beginPath(); ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath();
  }
  function txt(ctx, s, x, y, size, weight, color, align) {
    ctx.font = weight + ' ' + size + 'px ' + FONT; ctx.fillStyle = color; ctx.textAlign = align || 'left'; ctx.textBaseline = 'alphabetic';
    ctx.fillText(s, x, y);
  }
  function loadLogo() {
    return new Promise(function (resolve) {
      var link = document.querySelector('link[rel="icon"]');
      if (!link) return resolve(null);
      var img = new Image();
      img.onload = function () { resolve(img); };
      img.onerror = function () { resolve(null); };
      img.src = link.href;
    });
  }

  // ----- one month as a grid. big = day numbers and minutes, small = tiny squares for the yearly picture -----
  function monthGrid(ctx, P, data, year, month, x, y, w, big) {
    var first = new Date(year, month, 1), count = new Date(year, month + 1, 0).getDate();
    var offset = (first.getDay() + 6) % 7;                           // Monday = 0
    var weeks = Math.ceil((offset + count) / 7);
    var gap = big ? 8 : 3, cw, ch, top = y;
    if (big) {
      cw = Math.floor((w - 6 * gap) / 7); ch = 84;
      for (var i = 0; i < 7; i++) txt(ctx, DAYS[i], x + i * (cw + gap) + cw / 2, y + 18, 16, '600', P.muted, 'center');
      top = y + 28;
    } else { cw = 22; ch = 22; }
    for (var d = 1; d <= count; d++) {
      var idx = offset + d - 1, col = idx % 7, row = Math.floor(idx / 7);
      var key = year + '-' + pad(month + 1) + '-' + pad(d), sec = data.totals[key] || 0, lv = level(sec, data.level_minutes);
      var cx = x + col * (cw + gap), cy = top + row * (ch + gap);
      rr(ctx, cx, cy, cw, ch, big ? 10 : 4); ctx.fillStyle = P.levels[lv]; ctx.fill();
      if (key === data.today) { ctx.lineWidth = big ? 3 : 2; ctx.strokeStyle = P.accent2; ctx.stroke(); }
      if (big) {
        var hi = lv >= 3;
        txt(ctx, String(d), cx + 10, cy + 26, 20, '700', hi ? P.hi : P.text);
        if (sec > 0) txt(ctx, fmtDur(sec), cx + 10, cy + ch - 12, 15, '600', hi ? P.hi : P.muted);
      }
    }
    return weeks;
  }

  function drawWeek(ctx, P, data, y) {
    var start = parse(data.from), max = 1, i, key;
    for (i = 0; i < 7; i++) max = Math.max(max, data.totals[ymd(addDays(start, i))] || 0);
    var rowH = 74, gap = 10, trackX = LEFT + 140, trackW = CW - 140 - 150;
    for (i = 0; i < 7; i++) {
      var d = addDays(start, i); key = ymd(d);
      var sec = data.totals[key] || 0, lv = level(sec, data.level_minutes), ry = y + i * (rowH + gap);
      txt(ctx, DAYS[i] + ' ' + d.getDate(), LEFT, ry + 46, 24, '700', key === data.today ? P.accent2 : P.text);
      rr(ctx, trackX, ry + 20, trackW, 34, 10); ctx.fillStyle = P.levels[0]; ctx.fill();
      if (sec > 0) { rr(ctx, trackX, ry + 20, Math.max(18, trackW * sec / max), 34, 10); ctx.fillStyle = P.levels[lv]; ctx.fill(); }
      txt(ctx, sec ? fmtDur(sec) : '-', RIGHT, ry + 46, 24, '700', sec ? P.text : P.muted, 'right');
    }
  }

  function drawYear(ctx, P, data, y) {
    var year = parse(data.from).getFullYear(), bw = 223, bh = 183, gx = 20, gy = 20;
    for (var m = 0; m < 12; m++) {
      var bx = LEFT + (m % 4) * (bw + gx), by = y + Math.floor(m / 4) * (bh + gy);
      var sum = 0, last = new Date(year, m + 1, 0).getDate();
      for (var d = 1; d <= last; d++) sum += data.totals[year + '-' + pad(m + 1) + '-' + pad(d)] || 0;
      txt(ctx, MONTHS[m].slice(0, 3), bx + 25, by + 22, 20, '700', P.text);
      txt(ctx, sum ? fmtDur(sum) : '-', bx + bw - 25, by + 22, 16, '600', P.muted, 'right');
      monthGrid(ctx, P, data, year, m, bx + 25, by + 36, 172, false);
    }
  }

  function render(data, logo) {
    var P = palette(), c = document.createElement('canvas');
    c.width = SIZE; c.height = SIZE;
    var ctx = c.getContext('2d');

    var g = ctx.createLinearGradient(0, 0, SIZE, SIZE); g.addColorStop(0, P.bg1); g.addColorStop(1, P.bg2);
    ctx.fillStyle = g; ctx.fillRect(0, 0, SIZE, SIZE);
    [[130, 160, 170, P.blobA], [990, 210, 110, P.blobB], [920, 990, 190, P.blobA], [90, 960, 120, P.blobB]].forEach(function (b) {
      ctx.beginPath(); ctx.arc(b[0], b[1], b[2], 0, Math.PI * 2); ctx.fillStyle = b[3]; ctx.fill();
    });
    rr(ctx, 36, 36, 1024, 1024, 28); ctx.fillStyle = P.panel; ctx.fill(); ctx.lineWidth = 2; ctx.strokeStyle = P.border; ctx.stroke();

    // header: logo, name, kind of report, period
    if (logo) ctx.drawImage(logo, LEFT, 70, 56, 56);
    else { rr(ctx, LEFT, 70, 56, 56, 12); ctx.fillStyle = P.accent; ctx.fill(); }
    txt(ctx, 'StudyHub', LEFT + 72, 110, 34, '800', P.text);
    var kind = { week: 'WEEKLY STUDY LOG', month: 'MONTHLY STUDY LOG', year: 'YEARLY STUDY LOG' }[data.period];
    txt(ctx, kind, RIGHT, 108, 20, '700', P.muted, 'right');
    txt(ctx, data.label, LEFT, 188, 50, '800', P.accent);

    // statistics
    var s = data.stats, items = [
      [(s.seconds / 3600).toFixed(1) + ' h', 'Hours studied'], [String(s.sessions), 'Sessions'],
      [String(s.active_days), 'Active days'], [s.longest_streak + (s.longest_streak === 1 ? ' day' : ' days'), 'Longest streak']
    ], bw = Math.floor((CW - 3 * 16) / 4);
    items.forEach(function (it, i) {
      var bx = LEFT + i * (bw + 16);
      rr(ctx, bx, 212, bw, 88, 14); ctx.fillStyle = P.box; ctx.fill();
      txt(ctx, it[0], bx + 18, 255, 34, '800', P.text);
      txt(ctx, it[1], bx + 18, 281, 15, '600', P.muted);
    });

    // calendar picture
    if (data.period === 'week') drawWeek(ctx, P, data, 330);
    else if (data.period === 'month') { var f = parse(data.from); monthGrid(ctx, P, data, f.getFullYear(), f.getMonth(), LEFT, 330, CW, true); }
    else drawYear(ctx, P, data, 330);

    // legend and footer
    txt(ctx, 'Less', LEFT, 968, 16, '600', P.muted);
    for (var i = 0; i < 5; i++) { rr(ctx, LEFT + 50 + i * 30, 952, 22, 22, 5); ctx.fillStyle = P.levels[i]; ctx.fill(); }
    txt(ctx, 'More', LEFT + 50 + 5 * 30 + 4, 968, 16, '600', P.muted);
    ctx.fillStyle = P.border; ctx.fillRect(LEFT, 992, CW, 2);
    txt(ctx, 'Generated ' + data.generated, LEFT, 1030, 16, '500', P.muted);
    txt(ctx, '@' + data.nickname, RIGHT, 1032, 30, '800', P.accent, 'right');   // username, bottom-right corner
    return c;
  }

  function download(canvas, name) {
    canvas.toBlob(function (blob) {
      var a = document.createElement('a');
      a.href = URL.createObjectURL(blob); a.download = name;
      document.body.appendChild(a); a.click(); a.remove();
      setTimeout(function () { URL.revokeObjectURL(a.href); }, 3000);
    }, 'image/png');
  }
  function say(type, msg) { if (window.showToast) window.showToast(type, msg); }

  box.querySelectorAll('[data-export-period]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var label = btn.textContent;
      btn.disabled = true; btn.textContent = 'Preparing...';
      fetch(box.dataset.url + '?period=' + encodeURIComponent(btn.dataset.exportPeriod) + '&date=' + encodeURIComponent(btn.dataset.date), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (!data.ok) throw new Error(data.message || 'Could not load your study data.');
          return loadLogo().then(function (logo) { return [data, logo]; });
        })
        .then(function (res) {
          var data = res[0], canvas = render(res[0], res[1]);
          download(canvas, 'studyhub-' + data.period + '-' + data.label.replace(/[^A-Za-z0-9]+/g, '-').replace(/^-|-$/g, '') + '.png');
          say('success', 'Calendar picture successfully saved.');
        })
        .catch(function (e) { say('error', e.message || 'Could not create the picture.'); })
        .then(function () { btn.disabled = false; btn.textContent = label; });
    });
  });
})();
