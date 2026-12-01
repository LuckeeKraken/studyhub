/* Study Hub client script: theme, reading progress, resume, quiz, toasts */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var csrf = ($('meta[name=csrf]') || {}).content || '';
  var base = ($('meta[name=base]') || {}).content || '';

  function api(action, body) {
    return fetch(base + '/index.php?p=api&a=' + action, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
      body: JSON.stringify(body || {}),
      keepalive: true,
      credentials: 'same-origin'
    }).then(function (r) { return r.json(); });
  }

  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }

  /* ---------- toasts & confetti ---------- */
  function toast(msg, ms) {
    var box = $('#toasts'); if (!box) return;
    var t = document.createElement('div'); t.className = 'toast'; t.textContent = msg; box.appendChild(t);
    setTimeout(function () { t.style.opacity = '0'; t.style.transition = 'opacity .4s'; setTimeout(function () { t.remove(); }, 450); }, ms || 3200);
  }
  function celebrate(res) {
    if (res && res.xp) toast('+' + res.xp + ' XP ⭐');
    ((res && res.badges) || []).forEach(function (b, i) { setTimeout(function () { toast(b.icon + ' Badge unlocked: ' + b.name, 4200); confetti(); }, 500 + i * 700); });
  }
  function confetti() {
    if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var c = $('#confetti'); if (!c) return;
    var ctx = c.getContext('2d'); c.width = innerWidth; c.height = innerHeight;
    var colors = ['#4f46e5', '#7c3aed', '#06b6d4', '#f59e0b', '#16a34a', '#e11d48'];
    var ps = []; for (var i = 0; i < 120; i++) ps.push({ x: innerWidth / 2, y: innerHeight * .6, vx: (Math.random() - .5) * 14, vy: -Math.random() * 14 - 4, s: 4 + Math.random() * 5, c: colors[i % colors.length], r: Math.random() * 6 });
    var f = 0;
    (function tick() {
      ctx.clearRect(0, 0, c.width, c.height);
      ps.forEach(function (p) { p.vy += .35; p.x += p.vx; p.y += p.vy; p.r += .2; ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.r); ctx.fillStyle = p.c; ctx.fillRect(-p.s / 2, -p.s / 2, p.s, p.s * .6); ctx.restore(); });
      if (++f < 110) requestAnimationFrame(tick); else ctx.clearRect(0, 0, c.width, c.height);
    })();
  }

  /* ---------- theme ---------- */
  function setTheme(t) {
    document.documentElement.dataset.theme = t;
    try { localStorage.setItem('sh-theme', t); } catch (e) { }
    $$('[data-theme-set]').forEach(function (b) { b.classList.toggle('on', b.dataset.themeSet === t); });
    api('theme', { theme: t });
  }
  $$('[data-theme-set]').forEach(function (b) { b.addEventListener('click', function () { setTheme(b.dataset.themeSet); var m = $('#themeMenu'); if (m) m.hidden = true; }); });
  var tb = $('#themeBtn'), tm = $('#themeMenu');
  if (tb && tm) {
    tb.addEventListener('click', function (e) { e.stopPropagation(); tm.hidden = !tm.hidden; });
    document.addEventListener('click', function (e) { if (!tm.contains(e.target)) tm.hidden = true; });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tm.hidden = true; });
  }

  /* ---------- chapter page ---------- */
  var cfgEl = $('#chapterCfg');
  if (!cfgEl) return;
  var cfg = JSON.parse(cfgEl.textContent);
  var bar = $('#readBar'), tocFill = $('#tocFill');
  var heads = $$('#prose h2, #prose h3');
  var tocLinks = $$('#toc a');
  var lastSent = -1, lastAnchor = null, dirty = false, timer = null;

  function maxScroll() { return Math.max(1, document.documentElement.scrollHeight - innerHeight); }
  function currentPct() { return Math.min(100, Math.max(0, Math.round(scrollY / maxScroll() * 100))); }
  function currentAnchor() {
    var cur = null;
    for (var i = 0; i < heads.length; i++) { if (heads[i].getBoundingClientRect().top < 120) cur = heads[i].id; else break; }
    return cur;
  }
  function onScroll() {
    var p = currentPct();
    if (bar) bar.style.width = p + '%';
    if (tocFill) tocFill.style.width = p + '%';
    var a = currentAnchor();
    var secs = $$('#prose h2'); var active = null;
    secs.forEach(function (h) { if (h.getBoundingClientRect().top < 160) active = h.id; });
    var quiz = $('#quiz'); if (quiz && quiz.getBoundingClientRect().top < 200) active = 'quiz';
    tocLinks.forEach(function (l) { l.classList.toggle('active', l.getAttribute('href') === '#' + active); });
    if (p !== lastSent || a !== lastAnchor) { dirty = true; if (!timer) timer = setTimeout(flush, 2500); }
  }
  function flush() {
    timer = null; if (!dirty) return; dirty = false;
    lastSent = currentPct(); lastAnchor = currentAnchor();
    api('scroll', { course: cfg.course, chapter: cfg.chapter, pct: lastSent, anchor: lastAnchor }).catch(function () { });
  }
  addEventListener('scroll', onScroll, { passive: true });
  addEventListener('resize', onScroll);
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') flush(); });
  addEventListener('pagehide', flush);

  // resume where the reader left off (skip when arriving via #hash)
  if (!location.hash && cfg.startPct > 2 && cfg.startPct < 100) {
    requestAnimationFrame(function () {
      var target = cfg.anchor && document.getElementById(cfg.anchor);
      if (target) { target.scrollIntoView(); } else { scrollTo(0, maxScroll() * cfg.startPct / 100); }
      toast('Picked up where you left off 📍');
      onScroll();
    });
  } else { onScroll(); }

  // font size
  var fs = parseInt(getComputedStyle(document.documentElement).getPropertyValue('--fs')) || 17;
  function setFs(n) { fs = Math.max(14, Math.min(24, n)); document.documentElement.style.setProperty('--fs', fs + 'px'); try { localStorage.setItem('sh-font', fs); } catch (e) { } }
  var fd = $('#fontDown'), fu = $('#fontUp');
  if (fd) fd.onclick = function () { setFs(fs - 1); };
  if (fu) fu.onclick = function () { setFs(fs + 1); };

  // toc toggle (mobile)
  var tt = $('#tocToggle'), toc = $('#toc');
  if (tt && toc) {
    tt.onclick = function () { toc.classList.toggle('open'); };
    tocLinks.forEach(function (l) { l.addEventListener('click', function () { toc.classList.remove('open'); }); });
  }

  // complete / undo
  var cb = $('#completeBtn'), ub = $('#undoBtn'), dn = $('#doneNote');
  if (cb) cb.onclick = function () {
    cb.disabled = true;
    api('complete', { course: cfg.course, chapter: cfg.chapter }).then(function (r) {
      cb.disabled = false;
      if (!r.ok) { toast(r.error || 'Could not save'); return; }
      cb.hidden = true; dn.hidden = false; confetti(); celebrate(r);
      toast('Chapter complete! Material: ' + r.material + '%');
    }).catch(function () { cb.disabled = false; toast('Network error, try again'); });
  };
  if (ub) ub.onclick = function () {
    api('uncomplete', { course: cfg.course, chapter: cfg.chapter }).then(function () { cb.hidden = false; dn.hidden = true; });
  };

  // admin video form
  var vf = $('#videoForm');
  if (vf) vf.addEventListener('submit', function (e) {
    e.preventDefault();
    api('video', { course: cfg.course, chapter: cfg.chapter, title: vf.title.value, url: vf.url.value }).then(function (r) {
      if (r.ok) { toast('Video saved'); setTimeout(function () { location.reload(); }, 600); } else toast(r.error || 'Could not save');
    });
  });

  /* ---------- quiz ---------- */
  var qb = $('#quizBody');
  if (qb && cfg.questions.length) {
    var qs = cfg.questions;
    var render = function () {
      qb.innerHTML = qs.map(function (q, i) {
        var multi = q.type === 'multi';
        return '<fieldset class="q" data-id="' + esc(q.id) + '" style="border:0;margin-inline:0;min-width:0">' +
          '<legend class="q-text" style="padding:0"><span class="q-num">' + (i + 1) + '</span>' + esc(q.q) + '</legend>' +
          (multi ? '<div class="q-hint">Select all that apply for this question as instructed.</div>' : '') +
          q.options.map(function (o, k) {
            return '<label class="opt"><input type="' + (multi ? 'checkbox' : 'radio') + '" name="q_' + esc(q.id) + '" value="' + k + '"><span><b>' + String.fromCharCode(65 + k) + '.</b> ' + esc(o) + '</span></label>';
          }).join('') + '<div class="q-explain" hidden></div></fieldset>';
      }).join('');
      $$('.opt input', qb).forEach(function (inp) {
        inp.addEventListener('change', function () {
          var q = inp.closest('.q');
          $$('.opt', q).forEach(function (l) { l.classList.toggle('picked', l.querySelector('input').checked); });
        });
      });
    };
    render();
    var sub = $('#quizSubmit'), retry = $('#quizRetry'), res = $('#quizResult');
    sub.onclick = function () {
      var answers = {}, missing = null;
      qs.forEach(function (q) {
        var picked = $$('input[name="q_' + q.id + '"]:checked', qb).map(function (i) { return parseInt(i.value, 10); });
        answers[q.id] = picked;
        if (!picked.length && !missing) missing = q.id;
      });
      if (missing) { toast('Answer every question first 🙂'); var m = $('.q[data-id="' + missing + '"]', qb); if (m) m.scrollIntoView({ behavior: 'smooth', block: 'center' }); return; }
      sub.disabled = true;
      api('quiz', { course: cfg.course, chapter: cfg.chapter, answers: answers }).then(function (r) {
        sub.disabled = false;
        if (!r.ok) { toast(r.error || 'Could not grade'); return; }
        r.results.forEach(function (x) {
          var q = $('.q[data-id="' + x.id + '"]', qb); if (!q) return;
          q.classList.add(x.correct ? 'ok' : 'bad');
          $$('.opt', q).forEach(function (l, k) {
            var inp = l.querySelector('input'); inp.disabled = true;
            if (x.answer.indexOf(k) > -1) l.classList.add('right');
            else if (inp.checked) l.classList.add('wrong');
          });
          var ex = $('.q-explain', q);
          ex.hidden = false;
          ex.innerHTML = '<b>' + (x.correct ? '✅ Correct. ' : '❌ Not quite. ') + '</b>' + esc(x.explain);
        });
        var pct = r.total ? Math.round(r.score / r.total * 100) : 0;
        res.hidden = false; res.className = 'quiz-result' + (pct >= 85 ? ' good' : '');
        res.innerHTML = (pct === 100 ? '🎯 Perfect! ' : pct >= 85 ? '🎉 Great work! ' : '💪 Good effort. ') + 'You scored <b>' + r.score + '/' + r.total + '</b> (' + pct + '%).' +
          (pct < 85 ? ' Re-read the explanations above, then try again to lift your practice score.' : '') +
          '<br><small>Course practice mastery is now ' + r.practice + '%.</small>';
        sub.hidden = true; retry.hidden = false;
        res.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        if (pct === 100) confetti();
        celebrate(r);
      }).catch(function () { sub.disabled = false; toast('Network error, try again'); });
    };
    retry.onclick = function () { render(); res.hidden = true; sub.hidden = false; retry.hidden = true; $('#quiz').scrollIntoView({ behavior: 'smooth' }); };
  }
})();
