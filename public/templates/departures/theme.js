/* SIGNAL — motion layer */
(function () {
  'use strict';
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var fine = window.matchMedia && matchMedia('(pointer: fine)').matches;

  /* 1. 视频：加载完成渐显 + 视差 */
  (function video() {
    var v = document.querySelector('.bgvid');
    if (!v) return;
    function ready() { v.classList.add('ready'); }
    if (v.readyState >= 2) ready();
    v.addEventListener('loadeddata', ready, { once: true });
    v.addEventListener('canplay', ready, { once: true });
    var p = v.play && v.play();
    if (p && p.catch) p.catch(function () {});
    setTimeout(ready, 2500);

    if (reduce) { v.style.transform = 'none'; return; }
    var raf = 0;
    function move() {
      raf = 0;
      var y = Math.min(window.scrollY || 0, 900);
      v.style.transform = 'translate3d(0,' + (-y * 0.07).toFixed(2) + 'px,0) scale(' + (1.04 + y * 0.00004).toFixed(4) + ')';
    }
    addEventListener('scroll', function () { if (!raf) raf = requestAnimationFrame(move); }, { passive: true });
  })();

  /* 2. 顶部状态 */
  (function head() {
    var h = document.querySelector('.sitehead');
    if (!h) return;
    var on = false;
    function s() {
      var v = (window.scrollY || 0) > 30;
      if (v !== on) { on = v; h.classList.toggle('scrolled', v); }
    }
    addEventListener('scroll', s, { passive: true }); s();
  })();

  /* 3. 指针光 */
  (function light() {
    if (!fine || reduce) return;
    var el = document.getElementById('cursorlight');
    if (!el) return;
    var tx = 0, ty = 0, x = 0, y = 0, raf = 0;
    function loop() {
      x += (tx - x) * 0.1; y += (ty - y) * 0.1;
      el.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px,0)';
      raf = (Math.abs(tx - x) > .6 || Math.abs(ty - y) > .6) ? requestAnimationFrame(loop) : 0;
    }
    addEventListener('mousemove', function (e) {
      tx = e.clientX; ty = e.clientY;
      if (el.style.opacity !== '1') el.style.opacity = '1';
      if (!raf) raf = requestAnimationFrame(loop);
    }, { passive: true });
    document.addEventListener('mouseleave', function () { el.style.opacity = '0'; });
  })();

  /* 4. 滚动揭示 */
  function check() {
    var vh = window.innerHeight || document.documentElement.clientHeight;
    var list = document.querySelectorAll('.rv:not(.in)');
    for (var i = 0; i < list.length; i++) {
      if (list[i].getBoundingClientRect().top < vh * 0.93) list[i].classList.add('in');
    }
  }
  (function reveal() {
    if (reduce) { document.querySelectorAll('.rv').forEach(function (e) { e.classList.add('in'); }); return; }
    var t = 0;
    function s() { if (t) return; t = requestAnimationFrame(function () { t = 0; check(); }); }
    addEventListener('scroll', s, { passive: true });
    addEventListener('resize', s, { passive: true });
    check();
  })();

  /* 5. 数字滚动 */
  var counts = [].slice.call(document.querySelectorAll('[data-count]'));
  function run(el) {
    var end = parseFloat(el.getAttribute('data-count')) || 0;
    var dec = parseInt(el.getAttribute('data-dec'), 10) || 0;
    if (reduce) { el.textContent = end.toFixed(dec); return; }
    var t0 = performance.now(), dur = 1500;
    function tick(t) {
      var p = Math.max(0, Math.min(1, (t - t0) / dur));
      var e = 1 - Math.pow(1 - p, 3);
      el.textContent = (end * e).toFixed(dec);
      if (p < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
    setTimeout(function () { el.textContent = end.toFixed(dec); }, dur + 140);
  }
  function checkCount() {
    if (!counts.length) return;
    var vh = window.innerHeight || document.documentElement.clientHeight;
    counts = counts.filter(function (el) {
      if (el.getBoundingClientRect().top < vh * 0.96) { run(el); return false; }
      return true;
    });
  }
  addEventListener('scroll', function () { if (counts.length) requestAnimationFrame(checkCount); }, { passive: true });
  checkCount();

  /* 6. 磁吸 */
  (function mag() {
    if (!fine || reduce) return;
    document.querySelectorAll('[data-mag]').forEach(function (el) {
      el.addEventListener('mousemove', function (e) {
        var r = el.getBoundingClientRect();
        var dx = (e.clientX - r.left - r.width / 2) * 0.1;
        var dy = (e.clientY - r.top - r.height / 2) * 0.14;
        el.style.transform = 'translate(' + dx.toFixed(1) + 'px,' + (dy - 1).toFixed(1) + 'px)';
      });
      el.addEventListener('mouseleave', function () { el.style.transform = ''; });
    });
  })();

  /* 6.5 首屏文字微视差 */
  (function heroParallax() {
    if (!fine || reduce) return;
    var hero = document.querySelector('.hero');
    var title = document.querySelector('.hero-title');
    var copy = document.querySelector('.hero-copy');
    if (!hero || !title) return;
    var raf = 0, tx = 0, ty = 0;
    function apply() {
      raf = 0;
      title.style.transform = 'translate3d(' + (tx * -9).toFixed(2) + 'px,' + (ty * -5).toFixed(2) + 'px,0)';
      if (copy) copy.style.transform = 'translate3d(' + (tx * 3).toFixed(2) + 'px,' + (ty * 2).toFixed(2) + 'px,0)';
    }
    hero.addEventListener('mousemove', function (e) {
      tx = e.clientX / innerWidth - 0.5;
      ty = e.clientY / innerHeight - 0.5;
      if (!raf) raf = requestAnimationFrame(apply);
    }, { passive: true });
    hero.addEventListener('mouseleave', function () {
      tx = 0; ty = 0;
      if (!raf) raf = requestAnimationFrame(apply);
    });
  })();

  /* 7. 套餐行光斑 */
  (function rows() {
    if (!fine) return;
    document.querySelectorAll('.prow').forEach(function (el) {
      el.addEventListener('mousemove', function (e) {
        var r = el.getBoundingClientRect();
        el.style.setProperty('--mx', (e.clientX - r.left) + 'px');
        el.style.setProperty('--my', (e.clientY - r.top) + 'px');
      });
    });
  })();

  /* 8. 页面转场 */
  (function trans() {
    if (reduce) return;
    document.addEventListener('click', function (e) {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      var a = e.target.closest && e.target.closest('a');
      if (!a) return;
      var href = a.getAttribute('href') || '';
      if (!href || href.charAt(0) !== '/' || href.charAt(1) === '/') return;
      if (a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-no-transition')) return;
      if (a.host && a.host !== location.host) return;
      // 同页锚点 / 同路径只改 hash：不拦截，否则淡出后不刷新会变空白
      var u;
      try { u = new URL(href, location.href); } catch (_) { return; }
      if (u.pathname === location.pathname && u.search === location.search) return;
      e.preventDefault();
      document.body.classList.add('out');
      setTimeout(function () { location.href = href; }, 190);
    });
    addEventListener('pageshow', function () { document.body.classList.remove('out'); });
  })();

  /* 9. 抽屉兜底 */
  (function drawer() {
    var b = document.getElementById('menubtn'), d = document.getElementById('drawer'), m = document.getElementById('menumask');
    if (!b || !d || b.dataset.b) return;
    b.dataset.b = '1';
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


  /* 10. 内页编排：区块入场 + 表单反馈 */
  (function inner() {
    var m = document.querySelector('main.wrap');
    if (!m) return;
    var nodes = m.querySelectorAll('.panel, .hero, .dlcard');
    Array.prototype.forEach.call(nodes, function (el, i) {
      if (el.classList.contains('rv')) return;
      el.classList.add('rv');
      el.style.setProperty('--d', Math.min(i * 70, 420) + 'ms');
      el.addEventListener('transitionend', function () { el.style.willChange = 'auto'; }, { once: true });
    });
    // 已在视口内的立刻触发
    requestAnimationFrame(function () { dispatchEvent(new Event('scroll')); });
    setTimeout(function () { dispatchEvent(new Event('scroll')); }, 120);

    if (fine && !reduce) {
      Array.prototype.forEach.call(m.querySelectorAll('.panel'), function (p) {
        p.addEventListener('mousemove', function (e) {
          var r = p.getBoundingClientRect();
          p.style.setProperty('--mx', (e.clientX - r.left).toFixed(0) + 'px');
          p.style.setProperty('--my', (e.clientY - r.top).toFixed(0) + 'px');
        }, { passive: true });
      });
    }

    Array.prototype.forEach.call(m.querySelectorAll('form'), function (f) {
      f.addEventListener('submit', function () {
        var b = f.querySelector('button[type=submit],button:not([type])');
        if (b && !b.classList.contains('is-loading')) b.classList.add('is-loading');
      });
    });
  })();


  /* 13. 出发时钟 */
  (function clock() {
    var el = document.getElementById('dpClock');
    if (!el) return;
    var f;
    try { f = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Shanghai', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false }); }
    catch (e) { f = null; }
    function tick() {
      var d = new Date();
      if (f) { el.textContent = f.format(d); return; }
      function p(n) { return (n < 10 ? '0' : '') + n; }
      el.textContent = p(d.getHours()) + ':' + p(d.getMinutes()) + ':' + p(d.getSeconds());
    }
    tick(); setInterval(tick, 1000);
  })();

  /* 11. 卡片入场后释放 transform */
  document.querySelectorAll('.rv').forEach(function (el) {
    el.addEventListener('transitionend', function () { el.style.willChange = 'auto'; }, { once: true });
  });

  /* 14. 夜间模式切换（localStorage 记忆，跨页面保持） */
  (function themeToggle() {
    var KEY = 'dp-theme';
    var root = document.documentElement;
    var btn = document.getElementById('themetog');
    var meta = document.querySelector('meta[name="theme-color"]');
    function paint(mode) {
      var night = mode === 'night';
      if (night) root.setAttribute('data-theme', 'night');
      else root.removeAttribute('data-theme');
      if (meta) meta.setAttribute('content', night ? '#0D0D0C' : '#F5F2E9');
      if (btn) {
        var ico = btn.querySelector('.t-ico');
        var txt = btn.querySelector('.t-txt');
        if (ico) ico.textContent = night ? '☀' : '☾';
        if (txt) txt.textContent = night ? '日间' : '夜间';
        btn.setAttribute('aria-label', night ? '切换到日间模式' : '切换到夜间模式');
        btn.setAttribute('title', night ? '切换到日间模式' : '切换到夜间模式');
        btn.setAttribute('aria-pressed', night ? 'true' : 'false');
      }
    }
    var stored = 'day';
    try { stored = localStorage.getItem(KEY) === 'night' ? 'night' : 'day'; } catch (e) {}
    paint(root.getAttribute('data-theme') === 'night' ? 'night' : stored);
    if (btn) {
      btn.addEventListener('click', function () {
        var next = root.getAttribute('data-theme') === 'night' ? 'day' : 'night';
        paint(next);
        try { localStorage.setItem(KEY, next); } catch (e) {}
      });
    }
  })();


  /* 15. 航线层：滚动时飞机沿着航线穿过整个页面（后台不加载） */
  (function flightPath() {
    if (location.pathname.indexOf('/admin') === 0) return;
    var root = document.documentElement;
    if (root.classList.contains('dp-flight-ready')) return;
    root.classList.add('dp-flight-ready');

    var cv = document.createElement('canvas');
    cv.className = 'dp-flight';
    cv.setAttribute('aria-hidden', 'true');
    var wa = document.createElement('div'); wa.className = 'dp-wash dp-wash-a'; wa.setAttribute('aria-hidden', 'true');
    var wb = document.createElement('div'); wb.className = 'dp-wash dp-wash-b'; wb.setAttribute('aria-hidden', 'true');
    var deco = document.createElement('div');
    deco.className = 'dp-sky-deco';
    deco.setAttribute('aria-hidden', 'true');
    deco.innerHTML = '<i class="dp-cloud c1"></i><i class="dp-cloud c2"></i><i class="dp-cloud c3"></i><i class="dp-sun"></i>';
    document.body.appendChild(wa);
    document.body.appendChild(wb);
    document.body.appendChild(deco);
    document.body.appendChild(cv);

    var ctx = cv.getContext('2d');
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    var W = 0, H = 0, dpr = 1, samples = [], len = 1, cur = 0, tgt = 0, raf = 0, stars = [];
    var PLANE = new Path2D('M21 16v-2l-8-5V3.5A1.5 1.5 0 0 0 11.5 2 1.5 1.5 0 0 0 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z');

    function bez(t, P) {
      var u = 1 - t, a = u*u*u, b = 3*u*u*t, c = 3*u*t*t, d = t*t*t;
      return { x: a*P[0].x + b*P[1].x + c*P[2].x + d*P[3].x,
               y: a*P[0].y + b*P[1].y + c*P[2].y + d*P[3].y };
    }

    function build() {
      var mob = W < 720;
      var P = mob
        ? [{x:-0.18*W,y:1.00*H},{x:0.18*W,y:0.86*H},{x:0.70*W,y:0.42*H},{x:1.14*W,y:-0.05*H}]
        : [{x:-0.10*W,y:0.99*H},{x:0.24*W,y:0.92*H},{x:0.62*W,y:0.44*H},{x:1.08*W,y:-0.06*H}];
      samples = [];
      var prev = null, total = 0, N = 220;
      for (var i = 0; i <= N; i++) {
        var pt = bez(i / N, P);
        if (prev) total += Math.hypot(pt.x - prev.x, pt.y - prev.y);
        samples.push({ x: pt.x, y: pt.y, d: total });
        prev = pt;
      }
      len = Math.max(1, total);
      stars = [];
      var seed = 7;
      for (var k = 0; k < 46; k++) {
        seed = (seed * 16807) % 2147483647;
        var sx = (seed % 1000) / 1000 * W;
        seed = (seed * 16807) % 2147483647;
        var sy = (seed % 1000) / 1000 * H;
        seed = (seed * 16807) % 2147483647;
        stars.push({ x: sx, y: sy, r: 0.5 + (seed % 100) / 100 * 1.1 });
      }
    }

    function resize() {
      W = window.innerWidth; H = window.innerHeight;
      dpr = Math.min(window.devicePixelRatio || 1, 1.5);
      cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr);
      cv.style.width = W + 'px'; cv.style.height = H + 'px';
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      build();
      draw(cur);
    }

    function at(d) {
      if (d <= 0) return samples[0];
      if (d >= len) return samples[samples.length - 1];
      var lo = 0, hi = samples.length - 1;
      while (lo < hi) { var m = (lo + hi) >> 1; if (samples[m].d < d) lo = m + 1; else hi = m; }
      return samples[lo];
    }

    function drawPlane(x, y, ang, s, color) {
      ctx.save();
      ctx.translate(x, y);
      ctx.rotate(ang + Math.PI / 2);
      ctx.scale(s, s);
      ctx.translate(-12, -12);
      ctx.fillStyle = color;
      ctx.fill(PLANE);
      ctx.restore();
    }

    function draw(p) {
      if (!samples.length) return;
      ctx.clearRect(0, 0, W, H);
      var css = getComputedStyle(root);
      var ink = (css.getPropertyValue('--ink') || '').trim() || '#111110';
      var amber = (css.getPropertyValue('--amber') || '').trim() || '#E4572E';
      var night = root.getAttribute('data-theme') === 'night';
      root.style.setProperty('--dp-p', p.toFixed(4));

      if (night) {
        ctx.save();
        ctx.fillStyle = 'rgba(243,240,231,' + (0.10 + p * 0.45) + ')';
        for (var k = 0; k < stars.length; k++) {
          ctx.beginPath();
          ctx.arc(stars[k].x, stars[k].y, stars[k].r, 0, Math.PI * 2);
          ctx.fill();
        }
        ctx.restore();
      }

      /* 整条航线：淡虚线 */
      ctx.save();
      ctx.globalAlpha = night ? 0.16 : 0.12;
      ctx.strokeStyle = ink;
      ctx.lineWidth = 1;
      ctx.setLineDash([2, 7]);
      ctx.beginPath();
      ctx.moveTo(samples[0].x, samples[0].y);
      for (var i = 1; i < samples.length; i++) ctx.lineTo(samples[i].x, samples[i].y);
      ctx.stroke();
      ctx.restore();

      /* 飞行进度映射：起步就让飞机在画面内 */
      var q = 0.14 + 0.82 * p;
      var d = len * q;

      /* 已飞过的航迹 */
      ctx.save();
      ctx.globalAlpha = night ? 0.60 : 0.52;
      ctx.strokeStyle = amber;
      ctx.lineWidth = 1.4;
      ctx.setLineDash([4, 6]);
      ctx.beginPath();
      ctx.moveTo(samples[0].x, samples[0].y);
      for (var j = 1; j < samples.length; j++) {
        if (samples[j].d > d) break;
        ctx.lineTo(samples[j].x, samples[j].y);
      }
      var end = at(d);
      ctx.lineTo(end.x, end.y);
      ctx.stroke();
      ctx.restore();

      var pt = at(d);
      var a1 = at(Math.min(len, d + 2));
      var a0 = at(Math.max(0, d - 2));
      var ang = Math.atan2(a1.y - a0.y, a1.x - a0.x);
      var scale = W < 720 ? 0.78 : 0.95;

      var g = ctx.createRadialGradient(pt.x, pt.y, 0, pt.x, pt.y, 30 * scale);
      g.addColorStop(0, night ? 'rgba(95,198,245,.30)' : 'rgba(228,87,46,.22)');
      g.addColorStop(1, 'rgba(0,0,0,0)');
      ctx.fillStyle = g;
      ctx.beginPath();
      ctx.arc(pt.x, pt.y, 30 * scale, 0, Math.PI * 2);
      ctx.fill();

      drawPlane(pt.x, pt.y, ang, scale, night ? '#F2703F' : '#E4572E');
    }

    function tick() {
      raf = 0;
      cur += (tgt - cur) * 0.16;
      if (Math.abs(tgt - cur) < 0.0008) cur = tgt;
      draw(cur);
      if (cur !== tgt) raf = requestAnimationFrame(tick);
    }

    function progress() {
      var max = document.documentElement.scrollHeight - window.innerHeight;
      return max > 0 ? Math.max(0, Math.min(1, window.scrollY / max)) : 0;
    }

    function onScroll() {
      tgt = progress();
      if (!raf) raf = requestAnimationFrame(tick);
    }

    resize();
    cur = tgt = progress();
    draw(cur);

    if (!reduce) {
      window.addEventListener('scroll', onScroll, { passive: true });
      window.addEventListener('resize', function () { resize(); tgt = progress(); }, { passive: true });
      if (window.MutationObserver) {
        new MutationObserver(function () { draw(cur); })
          .observe(root, { attributes: true, attributeFilter: ['data-theme'] });
      }
    }
  })();

})();
