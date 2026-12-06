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

})();
