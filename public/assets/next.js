/* HIDR / SIGNAL — motion layer */
(function () {
  'use strict';
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var fine = window.matchMedia && matchMedia('(pointer: fine)').matches;

  /* ---------- 1. 极光背景 ---------- */
  (function aurora() {
    var cv = document.getElementById('aurora');
    if (!cv) return;
    var ctx = cv.getContext('2d');
    if (!ctx) return;
    var blobs = [
      { c: '0,229,160', a: 0.16, x: 0.22, y: 0.18, r: 0.52, sx: 0.00009, sy: 0.00013, p: 0.0 },
      { c: '59,201,255', a: 0.13, x: 0.78, y: 0.10, r: 0.46, sx: 0.00011, sy: 0.00008, p: 2.1 },
      { c: '124,92,255', a: 0.11, x: 0.55, y: 0.85, r: 0.55, sx: 0.00007, sy: 0.00010, p: 4.2 }
    ];
    var W = 0, H = 0, dpr = 1, raf = 0, last = 0, t0 = performance.now();

    function resize() {
      dpr = Math.min(window.devicePixelRatio || 1, 1.5);
      W = Math.floor(innerWidth * 0.55);
      H = Math.floor(innerHeight * 0.55);
      cv.width = Math.max(2, Math.floor(W * dpr));
      cv.height = Math.max(2, Math.floor(H * dpr));
      cv.style.width = '100%';
      cv.style.height = '100%';
    }
    function frame(now) {
      raf = requestAnimationFrame(frame);
      if (now - last < 33) return;           // ~30fps
      last = now;
      var t = now - t0;
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      ctx.clearRect(0, 0, W, H);
      ctx.globalCompositeOperation = 'lighter';
      for (var i = 0; i < blobs.length; i++) {
        var b = blobs[i];
        var x = (b.x + Math.sin(t * b.sx + b.p) * 0.16) * W;
        var y = (b.y + Math.cos(t * b.sy + b.p * 1.3) * 0.14) * H;
        var r = b.r * Math.max(W, H) * (0.92 + Math.sin(t * 0.0004 + b.p) * 0.06);
        var g = ctx.createRadialGradient(x, y, 0, x, y, r);
        g.addColorStop(0, 'rgba(' + b.c + ',' + b.a + ')');
        g.addColorStop(0.55, 'rgba(' + b.c + ',' + (b.a * 0.45) + ')');
        g.addColorStop(1, 'rgba(' + b.c + ',0)');
        ctx.fillStyle = g;
        ctx.beginPath();
        ctx.arc(x, y, r, 0, Math.PI * 2);
        ctx.fill();
      }
      ctx.globalCompositeOperation = 'source-over';
    }
    resize();
    addEventListener('resize', resize, { passive: true });
    document.addEventListener('visibilitychange', function () {
      if (document.hidden) { cancelAnimationFrame(raf); raf = 0; }
      else if (!raf) { t0 = performance.now() - 1000; raf = requestAnimationFrame(frame); }
    });
    if (!reduce) raf = requestAnimationFrame(frame);
    else {
      // 静态渲染一帧
      var now = performance.now(); last = -99; frame(now);
      cancelAnimationFrame(raf); raf = 0;
    }
  })();

  /* ---------- 2. 滚动进度 + 导航状态 ---------- */
  (function scrollUI() {
    var bar = document.getElementById('progress');
    var head = document.querySelector('header.site');
    function onScroll() {
      var h = document.documentElement;
      var max = h.scrollHeight - innerHeight;
      var p = max > 0 ? (h.scrollTop || document.body.scrollTop) / max : 0;
      if (bar) bar.style.width = (p * 100).toFixed(2) + '%';
      if (head) head.classList.toggle('scrolled', (h.scrollTop || 0) > 8);
    }
    addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  })();

  /* ---------- 3. 进入视口揭示（scroll 检测，兼容老旧内核） ---------- */
  var pendingReveal = [].slice.call(document.querySelectorAll('[data-reveal]'));
  function checkReveal() {
    if (!pendingReveal.length) return;
    var vh = window.innerHeight || document.documentElement.clientHeight;
    pendingReveal = pendingReveal.filter(function (el) {
      var r = el.getBoundingClientRect();
      if (r.top < vh * 0.94 && r.bottom > 0) { el.classList.add('in'); return false; }
      return true;
    });
  }
  (function reveal() {
    if (reduce) { pendingReveal.forEach(function (e) { e.classList.add('in'); }); pendingReveal = []; return; }
    var tick = 0;
    function onScroll() {
      if (tick) return;
      tick = requestAnimationFrame(function () { tick = 0; checkReveal(); });
    }
    addEventListener('scroll', onScroll, { passive: true });
    addEventListener('resize', onScroll, { passive: true });
    checkReveal();
  })();

  /* ---------- 4. 数字滚动 ---------- */
  var pendingCount = [].slice.call(document.querySelectorAll('[data-count]'));
  function runCount(el) {
    var end = parseFloat(el.getAttribute('data-count')) || 0;
    var dec = (parseInt(el.getAttribute('data-dec'), 10) || 0);
    if (reduce) { el.textContent = end.toFixed(dec); return; }
    var t0 = performance.now(), dur = 1300;
    function tick(t) {
      var p = Math.max(0, Math.min(1, (t - t0) / dur));
      var e = 1 - Math.pow(1 - p, 3);
      el.textContent = (end * e).toFixed(dec);
      if (p < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
    setTimeout(function () { el.textContent = end.toFixed(dec); }, dur + 120);
  }
  function checkCount() {
    if (!pendingCount.length) return;
    var vh = window.innerHeight || document.documentElement.clientHeight;
    pendingCount = pendingCount.filter(function (el) {
      if (el.getBoundingClientRect().top < vh * 0.95) { runCount(el); return false; }
      return true;
    });
  }
  addEventListener('scroll', function () {
    if (!pendingCount.length) return;
    requestAnimationFrame(checkCount);
  }, { passive: true });
  checkCount();

  /* ---------- 5. 卡片倾斜 + 光斑 ---------- */
  (function tilt() {
    if (!fine || reduce) return;
    var nodes = document.querySelectorAll('[data-tilt]');
    nodes.forEach(function (el) {
      var max = parseFloat(el.getAttribute('data-tilt-max') || '4');
      var raf = 0, tx = 0, ty = 0, rx = 0, ry = 0;
      function apply() {
        raf = 0;
        el.style.transform = 'perspective(1100px) rotateX(' + rx.toFixed(2) + 'deg) rotateY(' + ry.toFixed(2) + 'deg) translateZ(0)';
      }
      el.addEventListener('mousemove', function (e) {
        var r = el.getBoundingClientRect();
        var px = (e.clientX - r.left) / r.width;
        var py = (e.clientY - r.top) / r.height;
        el.style.setProperty('--mx', (px * 100).toFixed(1) + '%');
        el.style.setProperty('--my', (py * 100).toFixed(1) + '%');
        ry = (px - 0.5) * 2 * max;
        rx = -(py - 0.5) * 2 * max;
        if (!raf) raf = requestAnimationFrame(apply);
      });
      el.addEventListener('mouseleave', function () {
        rx = 0; ry = 0;
        el.style.transition = 'transform .5s cubic-bezier(.2,.7,.2,1)';
        apply();
        setTimeout(function () { el.style.transition = ''; }, 500);
      });
    });
  })();

  /* ---------- 6. 磁吸按钮 ---------- */
  (function magnetic() {
    if (!fine || reduce) return;
    document.querySelectorAll('[data-mag]').forEach(function (el) {
      el.addEventListener('mousemove', function (e) {
        var r = el.getBoundingClientRect();
        var x = (e.clientX - r.left - r.width / 2) * 0.12;
        var y = (e.clientY - r.top - r.height / 2) * 0.16;
        el.style.transform = 'translate(' + x.toFixed(1) + 'px,' + (y - 2).toFixed(1) + 'px)';
      });
      el.addEventListener('mouseleave', function () { el.style.transform = ''; });
    });
  })();

  /* ---------- 7. 指针光晕 ---------- */
  (function cursorGlow() {
    if (!fine || reduce) return;
    var g = document.createElement('div');
    g.setAttribute('aria-hidden', 'true');
    g.style.cssText = 'position:fixed;left:0;top:0;width:520px;height:520px;margin:-260px 0 0 -260px;pointer-events:none;z-index:0;border-radius:50%;opacity:0;transition:opacity .6s;background:radial-gradient(circle,rgba(0,229,160,.055),rgba(59,201,255,.025) 40%,transparent 68%);will-change:transform;mix-blend-mode:screen';
    document.body.appendChild(g);
    var tx = 0, ty = 0, x = 0, y = 0, raf = 0;
    function loop() {
      x += (tx - x) * 0.12; y += (ty - y) * 0.12;
      g.style.transform = 'translate3d(' + x + 'px,' + y + 'px,0)';
      raf = (Math.abs(tx - x) > .5 || Math.abs(ty - y) > .5) ? requestAnimationFrame(loop) : 0;
    }
    addEventListener('mousemove', function (e) {
      tx = e.clientX; ty = e.clientY;
      g.style.opacity = '1';
      if (!raf) raf = requestAnimationFrame(loop);
    }, { passive: true });
    addEventListener('mouseleave', function () { g.style.opacity = '0'; });
  })();

  /* ---------- 8. 页面切换 ---------- */
  (function pageTransitions() {
    if (reduce) return;
    document.addEventListener('click', function (e) {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      var a = e.target.closest && e.target.closest('a');
      if (!a) return;
      var href = a.getAttribute('href') || '';
      if (!href || href.charAt(0) !== '/' || href.charAt(1) === '/') return;
      if (a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-no-transition')) return;
      if (href.indexOf('#') === 0) return;
      if (a.host && a.host !== location.host) return;
      e.preventDefault();
      document.body.classList.add('page-out');
      setTimeout(function () { location.href = href; }, 190);
    });
    addEventListener('pageshow', function () { document.body.classList.remove('page-out'); });
  })();

  /* ---------- 9. 抽屉（兜底，ui.js 之外的 ID 绑定） ---------- */
  (function drawer() {
    var b = document.getElementById('menubtn'), d = document.getElementById('drawer'), m = document.getElementById('menumask');
    if (!b || !d || b.dataset.bound) return;
    b.dataset.bound = '1';
    function tog(v) {
      var on = (v === undefined) ? !d.classList.contains('on') : v;
      d.classList.toggle('on', on);
      if (m) m.classList.toggle('on', on);
      b.setAttribute('aria-expanded', on ? 'true' : 'false');
      document.body.style.overflow = on ? 'hidden' : '';
    }
    b.addEventListener('click', function () { tog(); });
    if (m) m.addEventListener('click', function () { tog(false); });
    d.querySelectorAll('a').forEach(function (a) { a.addEventListener('click', function () { tog(false); }); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tog(false); });
  })();
})();
