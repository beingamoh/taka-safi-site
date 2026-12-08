(function () {
  var DAYS = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
  var reduce = false; // animations always on

  // ---- Theme toggle
  var tb = document.getElementById('theme-btn');
  if (tb) tb.addEventListener('click', function () {
    var root = document.documentElement;
    var dark = root.getAttribute('data-theme') === 'dark' ||
      (!root.getAttribute('data-theme') && window.matchMedia('(prefers-color-scheme: dark)').matches);
    var next = dark ? 'light' : 'dark';
    root.setAttribute('data-theme', next);
    try { localStorage.setItem('ts-theme', next); } catch (e) {}
  });

  // ---- Toasts
  function closeToast(t) { t.classList.add('out'); setTimeout(function () { t.remove(); }, 320); }
  document.querySelectorAll('.toast').forEach(function (t) {
    t.querySelector('.toast-x').addEventListener('click', function () { closeToast(t); });
    setTimeout(function () { closeToast(t); }, 8000);
  });

  // ---- Home: area picker, countdown, week strip
  var tool = document.getElementById('week-tool');
  if (tool) {
    var data = {};
    try { data = JSON.parse(tool.getAttribute('data-schedules')) || {}; } catch (e) {}
    var chips = document.querySelectorAll('#area-chips .chip');
    var week = document.getElementById('week');
    var note = document.getElementById('week-note');
    var big = document.getElementById('cd-big');
    var sub = document.getElementById('cd-sub');
    var now = new Date();
    var todayIdx = (now.getDay() + 6) % 7;
    var current = chips.length ? chips[0].getAttribute('data-area') : '';

    function daysUntil(dayName) { return (DAYS.indexOf(dayName) - todayIdx + 7) % 7; }

    function draw() {
      var entries = data[current] || [];
      var on = {};
      entries.forEach(function (x) { on[x.day] = x; });
      week.innerHTML = '';
      DAYS.forEach(function (d, i) {
        var li = document.createElement('li');
        li.className = (on[d] ? 'on ' : '') + (i === todayIdx ? 'today' : '');
        li.innerHTML = '<span class="d">' + d.slice(0, 3) + '</span><span class="m">' + (on[d] ? 'Collection' : '') + '</span>';
        if (on[d]) li.setAttribute('aria-label', d + ': collection');
        week.appendChild(li);
      });
      if (!entries.length) {
        big.textContent = 'No schedule yet';
        sub.textContent = '';
        note.textContent = 'Check again later for ' + current + '.';
        return;
      }
      var best = entries.slice().sort(function (a, b) { return daysUntil(a.day) - daysUntil(b.day); })[0];
      var n = daysUntil(best.day);
      big.textContent = n === 0 ? 'Today' : n === 1 ? 'Tomorrow' : n + ' days';
      sub.textContent = best.day + ' in ' + current + ', ' + best.frequency.toLowerCase();
      note.textContent = 'Last updated ' + entries[0].updated + '.' + (best.notes ? ' ' + best.notes : '');
      if (!reduce) { big.classList.remove('pop'); void big.offsetWidth; big.classList.add('pop'); }
    }
    function select(area) {
      current = area;
      chips.forEach(function (c) {
        var on = c.getAttribute('data-area') === area;
        c.classList.toggle('on', on);
        c.setAttribute('aria-selected', on ? 'true' : 'false');
      });
      draw();
    }
    chips.forEach(function (c) { c.addEventListener('click', function () { select(c.getAttribute('data-area')); }); });
    document.querySelectorAll('.area-card').forEach(function (c) {
      c.addEventListener('click', function () {
        select(c.getAttribute('data-area'));
        tool.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'center' });
      });
    });
    draw();
  }

  // ---- Count-up numbers
  document.querySelectorAll('[data-count]').forEach(function (el) {
    var target = parseInt(el.getAttribute('data-count'), 10) || 0;
    if (reduce || target === 0) { el.textContent = target; return; }
    var start = null;
    function step(ts) {
      if (!start) start = ts;
      var p = Math.min((ts - start) / 900, 1);
      el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
      if (p < 1) requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  });

  // ---- Report form: live summary, progress, meter
  var form = document.getElementById('report-form');
  if (form) {
    var pvArea = document.getElementById('pv-area'), pvCat = document.getElementById('pv-cat'), pvDesc = document.getElementById('pv-desc');
    var ta = document.getElementById('description');
    var meter = document.getElementById('desc-meter');
    var steps = document.querySelectorAll('#form-progress li');
    function setPv(el, text, empty) { el.textContent = text; el.classList.toggle('empty-val', !!empty); }
    function update() {
      var a = form.querySelector('input[name=location_id]:checked');
      var c = form.querySelector('input[name=category]:checked');
      var len = ta.value.trim().length;
      setPv(pvArea, a ? a.getAttribute('data-label') : 'Not chosen yet', !a);
      setPv(pvCat, c ? c.getAttribute('data-label') : 'Not chosen yet', !c);
      setPv(pvDesc, len ? ta.value.trim() : 'Nothing written yet', !len);
      meter.style.width = Math.min(100, (len / 10) * 100) + '%';
      meter.classList.toggle('ok', len >= 10);
      var done = [!!a, !!c, len >= 10];
      steps.forEach(function (li, i) { li.classList.toggle('done', done[i]); });
    }
    form.addEventListener('change', update);
    ta.addEventListener('input', update);
    form.addEventListener('submit', function () {
      var b = document.getElementById('send-btn');
      setTimeout(function () { b.disabled = true; b.textContent = 'Sending...'; }, 0);
    });
    update();
  }

  // ---- Character counters
  document.querySelectorAll('textarea[data-count]').forEach(function (t) {
    var out = document.getElementById(t.getAttribute('data-count'));
    function upd() { if (out) out.textContent = t.value.length; }
    t.addEventListener('input', upd); upd();
  });

  // ---- Copy reference number
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var text = b.getAttribute('data-copy');
      var done = function () { var o = b.innerHTML; b.textContent = 'Copied'; setTimeout(function () { b.innerHTML = o; }, 1500); };
      if (navigator.clipboard) navigator.clipboard.writeText(text).then(done); else done();
    });
  });
})();
