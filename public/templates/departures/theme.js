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
    var KEY = 'dp-theme-v2';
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
    function explicit() {
      try {
        var v = localStorage.getItem(KEY);
        return (v === 'night' || v === 'day') ? v : null;
      } catch (e) { return null; }
    }
    var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
    function sysMode() { return mq && mq.matches ? 'night' : 'day'; }
    paint(root.getAttribute('data-theme') === 'night' ? 'night' : (explicit() || sysMode()));
    if (mq) {
      var onSys = function (e) { if (!explicit()) paint(e.matches ? 'night' : 'day'); };
      if (mq.addEventListener) mq.addEventListener('change', onSys);
      else if (mq.addListener) mq.addListener(onSys);
    }
    if (btn) {
      btn.addEventListener('click', function () {
        var next = root.getAttribute('data-theme') === 'night' ? 'day' : 'night';
        paint(next);
        try { localStorage.setItem(KEY, next); } catch (e) {}
      });
    }
  })();


  /* 15. 航线层：世界地图 + 飞机飞往不同地区（窄屏跟随镜头，回滑掉头） */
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
    var W = 0, H = 0, dpr = 1, cur = 0, tgt = 0, raf = 0;
    var COL = { ink: '#111110', amber: '#E4572E', night: false };
    var mapImg = new Image(), mapReady = false, mapLayer = null;
    var rect = { w: 0, h: 0, y: 0, zoom: false };
    var turn = 0, turnTarget = 0;
    var CITIES = [
      { c: 'NRT', lat: 35.68, lon: 139.69 },
      { c: 'HKG', lat: 22.32, lon: 114.17 },
      { c: 'SIN', lat: 1.35, lon: 103.82 },
      { c: 'DXB', lat: 25.25, lon: 55.36 },
      { c: 'FRA', lat: 50.03, lon: 8.57 },
      { c: 'LAX', lat: 33.94, lon: -118.41 }
    ];
    var PLANE = new Path2D('M21 16v-2l-8-5V3.5A1.5 1.5 0 0 0 11.5 2 1.5 1.5 0 0 0 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z');

    function refreshColors() {
      var cs = getComputedStyle(root);
      COL.ink = (cs.getPropertyValue('--ink') || '').trim() || '#111110';
      COL.amber = (cs.getPropertyValue('--amber') || '').trim() || '#E4572E';
      COL.night = root.getAttribute('data-theme') === 'night';
    }

    /* 横屏铺满宽度；竖屏按高度铺满 + 横向跟随飞机 */
    function metrics() {
      var wide = W >= H * 1.05;
      if (wide) {
        var mw = W;
        var mh = mw * 0.5;
        return { w: mw, h: mh, y: (H - mh) / 2, zoom: false };
      }
      var mh2 = H;
      var mw2 = mh2 * 2;
      return { w: mw2, h: mh2, y: 0, zoom: true };
    }

    function proj(c) {
      return {
        x: (c.lon + 180) / 360 * rect.w,
        y: (90 - c.lat) / 180 * rect.h + rect.y,
        c: c.c
      };
    }

    function ctrl(a, b) {
      var d = Math.hypot(b.x - a.x, b.y - a.y);
      return { x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 - d * 0.12 };
    }
    function at(a, b, t) {
      var c = ctrl(a, b), u = 1 - t;
      return {
        x: u * u * a.x + 2 * u * t * c.x + t * t * b.x,
        y: u * u * a.y + 2 * u * t * c.y + t * t * b.y,
        tx: 2 * u * (c.x - a.x) + 2 * t * (b.x - c.x),
        ty: 2 * u * (c.y - a.y) + 2 * t * (b.y - c.y)
      };
    }

    function buildMap() {
      if (!mapReady || !W) return;
      rect = metrics();
      var tmp = document.createElement('canvas');
      tmp.width = 1000; tmp.height = 500;
      var tc = tmp.getContext('2d');
      tc.drawImage(mapImg, 0, 0, 1000, 500);
      var d;
      try { d = tc.getImageData(0, 0, 1000, 500).data; } catch (e) { return; }
      var off = document.createElement('canvas');
      off.width = Math.round(rect.w * dpr); off.height = Math.round(rect.h * dpr);
      var oc = off.getContext('2d');
      oc.setTransform(dpr, 0, 0, dpr, 0, 0);
      oc.fillStyle = COL.night ? 'rgba(243,240,231,' + (rect.h > H * 0.9 ? '.24' : '.30') + ')' : 'rgba(17,17,16,' + (rect.h > H * 0.9 ? '.20' : '.26') + ')';
      var step = W < 720 ? 4 : 5;
      for (var y = 0; y < rect.h; y += step) {
        var sy = Math.min(499, Math.floor(y / rect.h * 500));
        for (var x = 0; x < rect.w; x += step) {
          var sx = Math.min(999, Math.floor(x / rect.w * 1000));
          if (d[(sy * 1000 + sx) * 4] > 128) oc.fillRect(x, y, 1.8, 1.8);
        }
      }
      mapLayer = off;
    }

    function drawPlane(x, y, ang, s, color) {
      ctx.save();
      ctx.translate(x, y); ctx.rotate(ang + Math.PI / 2); ctx.scale(s, s); ctx.translate(-12, -12);
      ctx.fillStyle = color; ctx.fill(PLANE);
      ctx.restore();
    }

    function label(txt, x, y, color) {
      if (x < -30 || x > W + 30) return;
      ctx.save();
      ctx.font = '500 11px ui-monospace,SFMono-Regular,Menlo,Consolas,monospace';
      ctx.fillStyle = color;
      ctx.fillText(txt, x, y);
      ctx.restore();
    }

    function draw(p) {
      ctx.clearRect(0, 0, W, H);
      var night = COL.night, amber = COL.amber;
      root.style.setProperty('--dp-p', p.toFixed(4));
      if (!mapReady || !mapLayer) return;

      var pts = CITIES.map(proj);
      var segs = pts.length - 1;
      var t = 0.03 + 0.94 * p;
      var ft = t * segs;
      var si = Math.max(0, Math.min(segs - 1, Math.floor(ft)));
      var lt = Math.max(0, Math.min(1, ft - si));
      var pos = at(pts[si], pts[si + 1], lt);

      /* 窄屏：镜头跟着飞机走 */
      var ox = 0;
      if (rect.zoom) {
        ox = W * 0.5 - pos.x;
        ox = Math.max(W - rect.w, Math.min(0, ox));
      }

      var top = Math.max(0, rect.y);
      var vh = Math.max(1, Math.min(H, rect.y + rect.h) - top);
      ctx.drawImage(mapLayer, (-ox) * dpr, (top - rect.y) * dpr, W * dpr, vh * dpr, 0, top, W, vh);
      ctx.save();
      ctx.translate(ox, 0);

      /* 已飞过 */
      ctx.save();
      ctx.strokeStyle = amber; ctx.lineWidth = 1; ctx.globalAlpha = night ? 0.20 : 0.16;
      for (var i = 0; i < si; i++) {
        var A = pts[i], B = pts[i + 1], C = ctrl(A, B);
        ctx.beginPath(); ctx.moveTo(A.x, A.y); ctx.quadraticCurveTo(C.x, C.y, B.x, B.y); ctx.stroke();
      }
      ctx.restore();

      /* 当前航段 */
      var a = pts[si], b = pts[si + 1];
      ctx.save();
      ctx.strokeStyle = amber; ctx.lineWidth = 1.4; ctx.globalAlpha = night ? 0.60 : 0.52;
      ctx.setLineDash([4, 6]);
      ctx.beginPath();
      for (var k = 0; k <= 26; k++) {
        var q = at(a, b, lt * k / 26);
        if (k === 0) ctx.moveTo(q.x, q.y); else ctx.lineTo(q.x, q.y);
      }
      ctx.stroke();
      ctx.restore();

      /* 城市 */
      var dotCol = night ? 'rgba(243,240,231,.45)' : 'rgba(17,17,16,.40)';
      ctx.save(); ctx.fillStyle = dotCol;
      for (var j = 0; j < pts.length; j++) { ctx.beginPath(); ctx.arc(pts[j].x, pts[j].y, 2, 0, Math.PI * 2); ctx.fill(); }
      ctx.restore();
      label(a.c, a.x + 8, a.y + 4, night ? 'rgba(243,240,231,.55)' : 'rgba(17,17,16,.50)');
      label(b.c, b.x + 8, b.y + 4, night ? 'rgba(243,240,231,.70)' : 'rgba(17,17,16,.66)');

      /* 飞机：回滑时掉头 */
      var ang = Math.atan2(pos.ty, pos.tx) + turn;
      var scale = W < 720 ? 0.82 : 0.95;
      var g = ctx.createRadialGradient(pos.x, pos.y, 0, pos.x, pos.y, 30 * scale);
      g.addColorStop(0, night ? 'rgba(95,198,245,.28)' : 'rgba(228,87,46,.20)');
      g.addColorStop(1, 'rgba(0,0,0,0)');
      ctx.fillStyle = g;
      ctx.beginPath(); ctx.arc(pos.x, pos.y, 30 * scale, 0, Math.PI * 2); ctx.fill();
      drawPlane(pos.x, pos.y, ang, scale, night ? '#F2703F' : '#E4572E');
      cv.setAttribute('data-dir', turn > Math.PI / 2 ? 'back' : 'fwd');
      ctx.restore();
    }

    function tick() {
      raf = 0;
      cur += (tgt - cur) * 0.16;
      if (Math.abs(tgt - cur) < 0.0008) cur = tgt;
      turn += (turnTarget - turn) * 0.16;
      draw(cur);
      if (cur !== tgt || Math.abs(turnTarget - turn) > 0.01) raf = requestAnimationFrame(tick);
    }
    function progress() {
      var raw = document.documentElement.scrollHeight - window.innerHeight;
      /* 短页面给一个最小行程：否则滑动一点就走完整条航线，飞机看起来在飞 */
      var min = Math.max(900, window.innerHeight * 1.4);
      var max = Math.max(raw, min);
      return Math.max(0, Math.min(1, (window.scrollY || 0) / max));
    }
    function onScroll() {
      var p = progress();
      if (p > tgt + 0.0004) turnTarget = 0;
      else if (p < tgt - 0.0004) turnTarget = Math.PI;
      tgt = p;
      if (!raf) raf = requestAnimationFrame(tick);
    }

    function resize() {
      W = window.innerWidth; H = window.innerHeight;
      dpr = Math.min(window.devicePixelRatio || 1, 1.5);
      cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr);
      cv.style.width = W + 'px'; cv.style.height = H + 'px';
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      refreshColors();
      buildMap();
      draw(cur);
    }

    var __sc = document.querySelector('script[src*="theme.js"]');
    var __base = __sc ? __sc.src.replace(/[^\/]*$/, '') : '';
    mapImg.onload = function () { mapReady = true; buildMap(); draw(cur); };
    mapImg.onerror = function () { mapReady = false; };
    mapImg.src = __base + 'world.png';

    refreshColors();
    resize();
    cur = tgt = progress();
    draw(cur);

    if (!reduce) {
      window.addEventListener('scroll', onScroll, { passive: true });
      window.addEventListener('resize', function () { resize(); tgt = progress(); }, { passive: true });
      if (window.MutationObserver) {
        new MutationObserver(function () { refreshColors(); buildMap(); draw(cur); })
          .observe(root, { attributes: true, attributeFilter: ['data-theme'] });
      }
    }
  })();
  
  /* 16. :has() 不支持时的兜底（QQ/X5 旧内核） */
  (function pickFallback() {
    function sync(root) {
      var picks = root.querySelectorAll('.regionpick .pick');
      for (var i = 0; i < picks.length; i++) {
        var inp = picks[i].querySelector('input');
        if (!inp) continue;
        if (inp.checked) {
          picks[i].classList.add('is-on');
          picks[i].style.color = '#0D0D0C';
          picks[i].style.webkitTextFillColor = '#0D0D0C';
        } else {
          picks[i].classList.remove('is-on');
          picks[i].style.color = '';
          picks[i].style.webkitTextFillColor = '';
        }
      }
    }
    var roots = document.querySelectorAll('.regionpick');
    for (var i = 0; i < roots.length; i++) {
      if (roots[i].querySelector('.region-chip')) roots[i].classList.add('is-chips');
      sync(roots[i]);
    }
    document.addEventListener('change', function (e) {
      var t = e.target;
      if (!t || !t.closest) return;
      var rp = t.closest('.regionpick');
      if (rp) sync(rp);
    });
  })();

})();
