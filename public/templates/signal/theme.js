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

  /* 7. 套餐行光斑 + 指针跟随（桌面 hover / 手机点按） */
  (function rows() {
    var rows = [].slice.call(document.querySelectorAll('.prow'));
    if (!rows.length) return;
    var plans = document.querySelector('.plans');
    var touch = window.matchMedia('(hover:none)').matches || (navigator.maxTouchPoints || 0) > 0 || ('ontouchstart' in window);
    function pick(el) {
      rows.forEach(function (x) { if (x !== el) x.classList.remove('on'); });
      el.classList.add('on');
      if (plans) plans.classList.add('has-on');
    }
    if (touch) {
      var hot = rows.filter(function (x) { return x.classList.contains('hot'); })[0] || rows[0];
      pick(hot);
    }
    rows.forEach(function (el) {
      if (fine) {
        el.addEventListener('mousemove', function (e) {
          var r = el.getBoundingClientRect();
          el.style.setProperty('--mx', (e.clientX - r.left) + 'px');
          el.style.setProperty('--my', (e.clientY - r.top) + 'px');
        });
        el.addEventListener('pointerenter', function () { pick(el); });
        el.addEventListener('pointerleave', function () {
          el.classList.remove('on');
          if (plans) plans.classList.remove('has-on');
        });
      }
      el.addEventListener('pointerdown', function () { pick(el); }, { passive: true });
      el.addEventListener('touchstart', function () { pick(el); }, { passive: true });
    });
  })();

  /* 7.5 套餐区定位：让内容贴到固定头下方，而不是停在区块 150px 内边距上 */
  (function plansAnchor() {
    function headerH() {
      var hr = document.querySelector('.headrow');
      return (hr ? hr.getBoundingClientRect().height : 0) || 74;
    }
    // 把 #plans 锚点从「区块外框」挪到「标题」，这样浏览器原生跳转也正好停在头部下方
    (function moveId() {
      var sec = document.getElementById('plans');
      if (!sec || sec.classList.contains('sec-head')) return;
      var head = sec.querySelector('.sec-head');
      if (!head) return;
      sec.removeAttribute('id');
      head.id = 'plans';
    })();
    window.__goPlans = function (smooth) {
      var sec = document.getElementById('plans');
      if (!sec) return false;
      var head = sec.classList.contains('sec-head') ? sec : (sec.querySelector('.sec-head') || sec);
      var hr = headerH();
      var y = head.getBoundingClientRect().top + window.pageYOffset - hr - 14;
      if (y < 0) y = 0;
      window.scrollTo({ top: y, behavior: (smooth && !reduce) ? 'smooth' : 'auto' });
      try { history.replaceState(null, '', '#plans'); } catch (err) {}
      return true;
    };
    if (location.hash === '#plans') {
      [80, 400, 1000].forEach(function (t) {
        setTimeout(function () { window.__goPlans(false); }, t);
      });
      addEventListener('load', function () { setTimeout(function () { window.__goPlans(false); }, 60); });
    }
  })();

  /* 8. 站内无刷新导航（pjax） */
  (function pjax() {
    var can = !!window.fetch && !!window.DOMParser && !!(window.history && history.pushState);
    if ('scrollRestoration' in history) { try { history.scrollRestoration = 'manual'; } catch (e) {} }
    // 首屏元素已由上面的 IIFE 绑定，打标记避免重复
    document.querySelectorAll('.prow,[data-mag],[data-count],.bgvid,.hero').forEach(function (el) { el.setAttribute('data-sig', '1'); });

    function isPage(u) {
      if (!u || u.origin !== location.origin) return false;
      // 从后台管理页出发的跳转不做无刷新：否则头部和抽屉还停留在后台版本（点「返回前台」后抽屉仍是 MENU MANAGE）
      if (/^\/admin(\/|$)/.test(location.pathname)) return false;
      var p = u.pathname;
      if (/^\/(admin|assets|dl|templates|notify|pay|api|s)(\/|$)/.test(p)) return false;
      if (/\.[a-z0-9]{2,5}$/i.test(p)) return false;
      return true;
    }

    function setActive(u) {
      var norm = u.pathname.replace(/\/+$/, '') || '/';
      document.querySelectorAll('.navpill a,.drawer a').forEach(function (a) {
        var t; try { t = new URL(a.getAttribute('href') || '', location.href); } catch (e) { return; }
        if (t.hash) return;
        var p = t.pathname.replace(/\/+$/, '') || '/';
        if (p === norm) a.setAttribute('on', ''); else a.removeAttribute('on');
      });
    }

    // 同步 body 级装饰层（首页有背景视频，内页有 ambient）
    function syncBody(doc) {
      var dv = doc.querySelector('body > .bgvid'), cv = document.querySelector('body > .bgvid');
      if (dv && !cv) {
        document.body.insertBefore(document.importNode(dv, true), document.body.firstChild);
      } else if (!dv && cv) {
        cv.remove();
      }
      var ds = doc.querySelector('body > .scrim'), cs = document.querySelector('body > .scrim');
      if (ds && cs && ds.className !== cs.className) cs.className = ds.className;
      var da = doc.querySelector('body > .ambient'), ca = document.querySelector('body > .ambient');
      if (da && !ca) {
        var g = document.querySelector('body > .grain') || document.body.firstChild;
        document.body.insertBefore(document.importNode(da, true), g);
      } else if (!da && ca) {
        ca.remove();
      }
    }

    function runScripts(scope) {
      [].slice.call(scope.querySelectorAll('script')).forEach(function (o) {
        var s = document.createElement('script');
        for (var i = 0; i < o.attributes.length; i++) s.setAttribute(o.attributes[i].name, o.attributes[i].value);
        s.textContent = o.textContent;
        o.parentNode.replaceChild(s, o);
      });
    }

    // 顶部进度线（读取等待时给一点反馈，贴合站点用的强调色）
    var bar = document.createElement('div');
    bar.id = 'sigbar';
    document.body.appendChild(bar);
    function barStart() {
      bar.style.transition = 'none';
      bar.style.width = '0';
      bar.style.opacity = '1';
      requestAnimationFrame(function () {
        bar.style.transition = 'width .55s cubic-bezier(.2,.8,.2,1)';
        bar.style.width = '72%';
      });
    }
    function barEnd() {
      bar.style.transition = 'width .18s linear, opacity .32s ease';
      bar.style.width = '100%';
      setTimeout(function () {
        bar.style.opacity = '0';
        setTimeout(function () { bar.style.width = '0'; }, 340);
      }, 180);
    }

    var pcache = {};
    function prefetch(href) {
      if (!can) return;
      var u; try { u = new URL(href, location.href); } catch (e) { return; }
      if (!isPage(u) || u.search || u.hash) return;
      var hit = pcache[u.href];
      if (hit && Date.now() - hit.t < 30000) return;
      pcache[u.href] = {
        t: Date.now(),
        p: fetch(u.href, { credentials: 'same-origin', headers: { 'Accept': 'text/html' } })
          .then(function (r) { return r.ok ? r.text() : Promise.reject(0); })
          .catch(function () { return ''; })
      };
    }
    document.addEventListener('mouseover', function (e) {
      var a = e.target.closest && e.target.closest('a');
      if (a) prefetch(a.href);
    }, { passive: true });
    document.addEventListener('touchstart', function (e) {
      var a = e.target.closest && e.target.closest('a');
      if (a) prefetch(a.href);
    }, { passive: true });

    var busy = false;
    var lastKey = location.pathname + location.search;

    // 记住每个页面离开时的滚动位置，返回时回到原处
    function sKey() { return 'sigY:' + location.pathname + location.search; }
    function saveY() {
      try { sessionStorage.setItem(sKey(), String(Math.round(window.scrollY))); } catch (e) {}
    }
    function readY(k) {
      try { var v = sessionStorage.getItem(k); return v === null ? null : +v; } catch (e) { return null; }
    }
    // 站点 CSS 开了 scroll-behavior:smooth，普通的 scrollTo 会被动画化。
    // 恢复位置必须瞬间到位，所以临时把 smooth 关掉。
    // 瞬间定位：短时间内保持 scroll-behavior:auto，
    // 否则页面高度变化时浏览器会自己补一段平滑滚动（看起来像"从上滑到下"）
    function jumpTo(y) {
      var de = document.documentElement;
      de.style.scrollBehavior = 'auto';
      void document.body.offsetHeight;   // 先让浏览器算完新高度（会做一次 clamp），再定位
      window.scrollTo(0, y);
      requestAnimationFrame(function () { window.scrollTo(0, y); });
      setTimeout(function () {
        if (Math.abs(window.scrollY - y) > 4) window.scrollTo(0, y);
        de.style.scrollBehavior = '';
      }, 220);
    }
    function jumpEl(el) {
      var de = document.documentElement;
      de.style.scrollBehavior = 'auto';
      void document.body.offsetHeight;
      el.scrollIntoView({ block: 'start' });   // 保留 scroll-margin-top 的头部让位
      var target = window.scrollY;
      requestAnimationFrame(function () { if (Math.abs(window.scrollY - target) > 4) window.scrollTo(0, target); });
      setTimeout(function () { de.style.scrollBehavior = ''; }, 220);
    }
    function restoreScroll(y) {
      if (typeof y !== 'number' || isNaN(y)) return;
      jumpTo(y);
      setTimeout(function () { if (Math.abs(window.scrollY - y) > 6) jumpTo(y); }, 140);
    }
    addEventListener('pagehide', saveY);

    /* 页面快照：返回时直接把原来的节点放回去，不重新请求、不重绘滚动 */
    var vcache = {}, vorder = [];
    function decorHTML(sel) { var el = document.querySelector(sel); return el ? el.outerHTML : ''; }
    function stashPage(key) {
      var m = document.querySelector('main');
      if (!m || !key) return;
      var at = vorder.indexOf(key);
      if (at >= 0) vorder.splice(at, 1);
      vcache[key] = {
        node: m,
        title: document.title,
        y: Math.round(window.scrollY),
        bg: decorHTML('body > .bgvid'),
        amb: decorHTML('body > .ambient'),
        scrim: (document.querySelector('.scrim') || {}).className || ''
      };
      vorder.push(key);
      while (vorder.length > 8) { var k = vorder.shift(); if (k !== key) delete vcache[k]; }
    }
    function applyDecor(sd) {
      var bg = document.querySelector('body > .bgvid');
      if (sd.bg) {
        if (!bg) {
          var t1 = document.createElement('div'); t1.innerHTML = sd.bg;
          var v = t1.firstElementChild;
          document.body.insertBefore(v, document.body.firstChild);
          bg = v;
        }
        if (bg && bg.play) { try { var pr = bg.play(); if (pr && pr.catch) pr.catch(function () {}); } catch (e) {} }
      } else if (bg) { bg.parentNode.removeChild(bg); }

      var amb = document.querySelector('body > .ambient');
      if (sd.amb) {
        if (!amb) {
          var t2 = document.createElement('div'); t2.innerHTML = sd.amb;
          var a = t2.firstElementChild;
          var scEl = document.querySelector('.scrim');
          if (scEl && scEl.parentNode) scEl.parentNode.insertBefore(a, scEl.nextSibling);
          else document.body.insertBefore(a, document.querySelector('header') || null);
        }
      } else if (amb) { amb.parentNode.removeChild(amb); }

      var sc = document.querySelector('.scrim');
      if (sc && sd.scrim) sc.className = sd.scrim;
    }
    function restoreCached(key) {
      var sd = vcache[key];
      if (!sd || !sd.node) return false;
      var cur = document.querySelector('main');
      if (!cur) return false;
      stashPage(lastKey);   // 把正在离开的页面也存下来，返回/前进都能用
      sd.node.classList.remove('pj-leave', 'pj-enter');
      sd.node.style.animation = 'none';
      cur.parentNode.replaceChild(sd.node, cur);
      document.title = sd.title;
      applyDecor(sd);
      try { setActive(new URL(location.href)); } catch (e) {}
      jumpTo(sd.y);
      // 浏览器可能在同一轮里再套一次自己的滚动恢复，稍后校正一次（仍然是瞬移）
      setTimeout(function () { if (Math.abs(window.scrollY - sd.y) > 6) jumpTo(sd.y); }, 60);
      lastKey = key;
      return true;
    }

    function load(href, push, restoreY, noSave) {
      var u; try { u = new URL(href, location.href); } catch (e) { location.href = href; return; }
      if (busy) return;
      busy = true;
      if (!noSave) saveY();
      stashPage(lastKey);
      barStart();
      // 兜底：转场事件偶发不回调时，0.9s 后释放锁，避免后续点击回退成整页跳转
      setTimeout(function () { busy = false; }, 900);

      function applyDom(doc) {
        var nm = doc.querySelector('main');
        if (!nm) throw new Error('no main');
        var cur = document.querySelector('main');
        var node = document.importNode(nm, true);
        cur.parentNode.replaceChild(node, cur);
        syncBody(doc);
        document.title = doc.title || document.title;
        setActive(u);
        runScripts(node);
        if (window.__sigInit) window.__sigInit();
        if (typeof restoreY === 'number') {
          restoreScroll(restoreY);
        } else if (u.hash) {
          var t = document.getElementById(u.hash.slice(1));
          if (t) jumpEl(t); else jumpTo(0);
        } else {
          jumpTo(0);
        }
        document.body.classList.remove('out');
        return node;
      }

      var hit = pcache[u.href];
      var pre = (hit && Date.now() - hit.t < 30000) ? hit.p : null;
      function live() {
        return fetch(u.href, { credentials: 'same-origin', headers: { 'X-Sig-Pjax': '1', 'Accept': 'text/html' } })
          .then(function (r) { if (!r.ok) throw new Error('http'); return r.text(); });
      }
      var req = pre ? pre.then(function (html) { return html || live(); }) : live();
      req.then(function (html) {
          if (!html) throw new Error('empty');
          var doc = new DOMParser().parseFromString(html, 'text/html');
          if (push) { try { history.pushState({ y: 0 }, '', u.href); } catch (e) {} }
          lastKey = u.pathname + u.search;

          barEnd();
          // 出场：内容轻微上移淡出（CSS 动画，不依赖 rAF）
          var old = document.querySelector('main');
          if (!reduce && old) old.classList.add('pj-leave');
          setTimeout(function () {
            var node;
            try { node = applyDom(doc); } catch (err) { busy = false; location.href = u.href; return; }
            if (!reduce) {
              node.classList.add('pj-enter');
              // 入场动画收尾：卸类的同时锁掉 theme 自带的 pagein，
              // 否则 pagein 会重新从透明开始，出现「亮一下又暗下去」的闪烁
              var settle = function () {
                node.classList.remove('pj-enter');
                node.style.animation = 'none';
              };
              node.addEventListener('animationend', settle, { once: true });
              setTimeout(settle, 700);
            }
            busy = false;
          }, reduce ? 0 : 150);
        })
        .catch(function () { busy = false; barEnd(); location.href = u.href; });
    }
    window.__sigPjax = load;

    if (can) {
      document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        var a = e.target.closest && e.target.closest('a');
        if (!a) return;
        if (a.target === '_blank' || a.hasAttribute('download') || a.hasAttribute('data-no-pjax')) return;
        var href = a.getAttribute('href') || '';
        if (!href || href.charAt(0) === '#' || /^(mailto:|tel:|javascript:)/i.test(href)) return;
        var u; try { u = new URL(a.href, location.href); } catch (err) { return; }
        if (!isPage(u)) return;
        // 同页锚点：只滚动，不重载
        if (u.pathname === location.pathname && u.hash) {
          e.preventDefault();
          document.body.classList.remove('out');
          if (u.hash === '#plans' && window.__goPlans) { window.__goPlans(true); return; }
          var t = document.getElementById(u.hash.slice(1));
          if (t) { t.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' }); try { history.replaceState(null, '', u.hash); } catch (e2) {} }
          return;
        }
        if (u.href === location.href) { e.preventDefault(); window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' }); return; }
        e.preventDefault();
        load(u.href, true);
      });

      // 站内 GET 表单（如「我的订阅」邮箱查询）也走无刷新
      document.addEventListener('submit', function (e) {
        var f = e.target;
        if (!f || !f.tagName || f.tagName.toLowerCase() !== 'form') return;
        if ((f.getAttribute('method') || 'get').toLowerCase() !== 'get') return;
        var act = f.getAttribute('action') || location.pathname;
        var u; try { u = new URL(act, location.href); } catch (err) { return; }
        if (!isPage(u)) return;
        e.preventDefault();
        var qs = new URLSearchParams();
        new FormData(f).forEach(function (v, k) { if (typeof v === 'string') qs.append(k, v); });
        u.search = qs.toString();
        load(u.href, true);
      });

      addEventListener('popstate', function (ev) {
        if (!isPage(location)) return;
        // 只是同页锚点变化（如 #plans）时不动内容，交给浏览器/主题处理
        if ((location.pathname + location.search) === lastKey) return;
        // 先把当前页的位置记到它自己的 key 上（此时 URL 已切换，不能再用 saveY）
        try { sessionStorage.setItem('sigY:' + lastKey, String(Math.round(window.scrollY))); } catch (e) {}
        if (restoreCached(location.pathname + location.search)) return;
        var y = (ev.state && typeof ev.state.y === 'number') ? ev.state.y : readY(sKey());
        load(location.href, false, y === null ? 0 : y, true);
      });
    }
    addEventListener('pageshow', function (ev) {
      document.body.classList.remove('out');
      // 从 bfcache 恢复（手机返回手势常见）：把滚动位置还原
      if (ev && ev.persisted) {
        var y = readY(sKey());
        if (y > 0) restoreScroll(y);
      }
    });
  })();

  /* 8.5 pjax 之后重新绑定页面级效果 */
  window.__sigInit = function () {
    // #plans 锚点重新挂到标题上
    var sec = document.getElementById('plans');
    if (sec && !sec.classList.contains('sec-head')) {
      var hd = sec.querySelector('.sec-head');
      if (hd) { sec.removeAttribute('id'); hd.id = 'plans'; }
    }

    // 首屏视频
    document.querySelectorAll('.bgvid:not([data-sig])').forEach(function (v) {
      v.setAttribute('data-sig', '1');
      function ready() { v.classList.add('ready'); }
      if (v.readyState >= 2) ready();
      v.addEventListener('loadeddata', ready, { once: true });
      v.addEventListener('canplay', ready, { once: true });
      var p = v.play && v.play(); if (p && p.catch) p.catch(function () {});
      setTimeout(ready, 2500);
      if (reduce) return;
      var raf = 0;
      addEventListener('scroll', function () {
        if (raf) return;
        raf = requestAnimationFrame(function () {
          raf = 0;
          var y = Math.min(window.scrollY || 0, 900);
          v.style.transform = 'translate3d(0,' + (-y * 0.07).toFixed(2) + 'px,0) scale(' + (1.04 + y * 0.00004).toFixed(4) + ')';
        });
      }, { passive: true });
    });

    // 首屏文字视差
    var hero = document.querySelector('.hero:not([data-sig])');
    if (hero && fine && !reduce) {
      hero.setAttribute('data-sig', '1');
      var ht = hero.querySelector('.hero-title'), hc = hero.querySelector('.hero-copy');
      var hraf = 0, hx = 0, hy = 0;
      function happly() {
        hraf = 0;
        if (ht) ht.style.transform = 'translate3d(' + (hx * -9).toFixed(2) + 'px,' + (hy * -5).toFixed(2) + 'px,0)';
        if (hc) hc.style.transform = 'translate3d(' + (hx * 3).toFixed(2) + 'px,' + (hy * 2).toFixed(2) + 'px,0)';
      }
      hero.addEventListener('mousemove', function (e) {
        hx = e.clientX / innerWidth - 0.5; hy = e.clientY / innerHeight - 0.5;
        if (!hraf) hraf = requestAnimationFrame(happly);
      }, { passive: true });
      hero.addEventListener('mouseleave', function () { hx = 0; hy = 0; if (!hraf) hraf = requestAnimationFrame(happly); });
    }

    // 套餐行
    var rows = [].slice.call(document.querySelectorAll('.prow:not([data-sig])'));
    if (rows.length) {
      var plans = document.querySelector('.plans');
      var touch = window.matchMedia('(hover:none)').matches || (navigator.maxTouchPoints || 0) > 0 || ('ontouchstart' in window);
      function pick(el) {
        document.querySelectorAll('.prow').forEach(function (x) { if (x !== el) x.classList.remove('on'); });
        el.classList.add('on');
        if (plans) plans.classList.add('has-on');
      }
      rows.forEach(function (el) {
        el.setAttribute('data-sig', '1');
        if (fine) {
          el.addEventListener('mousemove', function (e) {
            var r = el.getBoundingClientRect();
            el.style.setProperty('--mx', (e.clientX - r.left) + 'px');
            el.style.setProperty('--my', (e.clientY - r.top) + 'px');
          });
          el.addEventListener('pointerenter', function () { pick(el); });
          el.addEventListener('pointerleave', function () { el.classList.remove('on'); if (plans) plans.classList.remove('has-on'); });
        }
        el.addEventListener('pointerdown', function () { pick(el); }, { passive: true });
        el.addEventListener('touchstart', function () { pick(el); }, { passive: true });
      });
      if (touch) { var hot = rows.filter(function (x) { return x.classList.contains('hot'); })[0] || rows[0]; pick(hot); }
    }

    // 数字滚动
    document.querySelectorAll('[data-count]:not([data-sig])').forEach(function (el) {
      el.setAttribute('data-sig', '1');
      var end = parseFloat(el.getAttribute('data-count')) || 0;
      var dec = parseInt(el.getAttribute('data-dec'), 10) || 0;
      if (el.getBoundingClientRect().top >= innerHeight * 0.96) return;
      if (reduce) { el.textContent = end.toFixed(dec); return; }
      var t0 = performance.now(), dur = 1500;
      function tick(t) {
        var p = Math.max(0, Math.min(1, (t - t0) / dur));
        el.textContent = (end * (1 - Math.pow(1 - p, 3))).toFixed(dec);
        if (p < 1) requestAnimationFrame(tick);
      }
      requestAnimationFrame(tick);
    });

    // 磁吸
    if (fine && !reduce) {
      document.querySelectorAll('[data-mag]:not([data-sig])').forEach(function (el) {
        el.setAttribute('data-sig', '1');
        el.addEventListener('mousemove', function (e) {
          var r = el.getBoundingClientRect();
          el.style.transform = 'translate(' + ((e.clientX - r.left - r.width / 2) * 0.1).toFixed(1) + 'px,' + ((e.clientY - r.top - r.height / 2) * 0.14 - 1).toFixed(1) + 'px)';
        });
        el.addEventListener('mouseleave', function () { el.style.transform = ''; });
      });
    }

    if (typeof check === 'function') check();
    if (location.hash === '#plans' && window.__goPlans) window.__goPlans(false);
    var dr = document.getElementById('drawer');
    if (dr) { dr.classList.remove('on'); var mk = document.getElementById('menumask'); if (mk) mk.classList.remove('on'); }
  };
  window.__sigInit();

  /* 8.6 整页返回（例如从支付页退回）时恢复原滚动位置 */
  (function restoreOnBack() {
    try {
      var nav = performance.getEntriesByType && performance.getEntriesByType('navigation')[0];
      if (!nav || nav.type !== 'back_forward' || location.hash) return;
      var v = sessionStorage.getItem('sigY:' + location.pathname + location.search);
      if (v === null) return;
      var y = parseFloat(v);
      if (!(y > 0)) return;
      var de = document.documentElement, prev = de.style.scrollBehavior;
      de.style.scrollBehavior = 'auto';
      window.scrollTo(0, y);
      de.style.scrollBehavior = prev;
      setTimeout(function () {
        if (Math.abs(window.scrollY - y) > 6) {
          de.style.scrollBehavior = 'auto'; window.scrollTo(0, y); de.style.scrollBehavior = prev;
        }
      }, 160);
    } catch (e) {}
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

  /* 11. 卡片入场后释放 transform */
  document.querySelectorAll('.rv').forEach(function (el) {
    el.addEventListener('transitionend', function () { el.style.willChange = 'auto'; }, { once: true });
  });
})();

/* 12. hero-actions：高亮随指针/触摸转移（委托，兼容 pjax 注入内容；触摸滑动时保持稳定） */
(function () {
  function rootOf(el) { return el && el.closest ? el.closest('.hero-actions') : null; }
  function pick(a) {
    var h = rootOf(a);
    if (!h) return;
    h.classList.add('ha-any');
    h.querySelectorAll('a.btn').forEach(function (x) { x.classList.toggle('ha-hl', x === a); });
  }
  function clear(h) {
    if (!h) return;
    h.classList.remove('ha-any');
    h.querySelectorAll('a.btn').forEach(function (x) { x.classList.remove('ha-hl'); });
  }
  function target(e) {
    var t = e.target;
    if (!t || !t.closest) return null;
    if (t.nodeType === 3) t = t.parentElement;
    return t.closest ? t.closest('.hero-actions a.btn') : null;
  }
  function clearAt(el) { clear(rootOf(el)); }
  var touchA = null;
  document.addEventListener('touchstart', function (e) {
    var a = target(e);
    if (!a) return;
    touchA = a;
    pick(a);
  }, { passive: true, capture: true });
  document.addEventListener('pointerover', function (e) {
    if (e.pointerType === 'touch' || touchA) return;
    var a = target(e); if (a) pick(a);
  }, true);
  document.addEventListener('pointerdown', function (e) {
    if (e.pointerType === 'touch') return;
    var a = target(e); if (a) pick(a);
  }, true);
  document.addEventListener('pointerout', function (e) {
    if (e.pointerType === 'touch' || touchA) return;
    var h = rootOf(e.target);
    if (!h) return;
    var rt = e.relatedTarget;
    if (rt && h.contains(rt)) return;
    clear(h);
  }, true);
})();
