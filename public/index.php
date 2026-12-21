<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/hiddify.php';
require __DIR__ . '/../app/payment.php';
require __DIR__ . '/../app/alipay.php';
require __DIR__ . '/../app/wechat.php';
require __DIR__ . '/../app/mailer.php';
require __DIR__ . '/../app/notify.php';
require __DIR__ . '/../app/update.php';
require __DIR__ . '/../app/theme.php';
require __DIR__ . '/../app/seo.php';
require __DIR__ . '/../app/geetest.php';
require __DIR__ . '/../app/turnstile.php';
require __DIR__ . '/../app/stats.php';
require __DIR__ . '/../app/tongji.php';
require_once __DIR__ . '/../app/promo.php';

if (!is_installed()) { header('Location: /install.php'); exit; }

$path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/');
if ($path === '') $path = '/';

// 推广链接点击统计（?ref=CODE）
if (!preg_match('#^/(admin|api|assets|uploads|downloads)(/|$)#', $path)) aff_maybe_track($path);

/* ================= 视图 ================= */


/** 百度统计自定义事件入队（在 page_head 输出 _hmt.push(['_trackEvent',…])） */
function tj_evt(string $cat, string $act, string $label, float $val = 0.0): void {
    $GLOBALS['__tj_events'][] = ['c' => $cat, 'a' => $act, 'l' => $label, 'v' => $val];
}

function page_head(string $title, array $opt = []): void {
    $seo = seo_meta(seo_path(), $title);
    echo '<!doctype html><html lang="' . e($seo['lang']) . '"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">';
    echo '<style>html{background:#0D0D0C}</style>';
    echo '<title>' . e($seo['title']) . '</title>';
    echo seo_head_html($seo);
    echo '<meta name="theme-color" content="#000000">';
    echo '<link rel="icon" href="/favicon.ico" sizes="16x16 32x32 48x48">';
    echo '<link rel="icon" href="/favicon.svg" type="image/svg+xml">';
    echo '<link rel="apple-touch-icon" href="/apple-touch-icon.png">';
    echo '<meta name="color-scheme" content="light dark">';
    echo '<meta name="force-rendering" content="webkit">';
    echo '<meta name="nightmode" content="disable">';
    echo '<link rel="preload" as="font" type="font/woff2" href="/assets/fonts/inter-300.woff2" crossorigin>';
    echo '<link rel="preload" as="font" type="font/woff2" href="/assets/fonts/serif-italic.woff2" crossorigin>';
    $__p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $__adminArea = (bool)preg_match('#^/admin(/|$)#', $__p);
    if ($__adminArea) {
        // 旧版 style.css 带绿色背景图/蒙层，先压掉，避免进入后台时闪一下旧主题
        echo '<style>html,body{background:#0A0A0A !important;color:#F2F2F2 !important}body::before,body::after{display:none !important}</style>';
        echo '<link rel="stylesheet" href="/assets/style.css?v=' . (@filemtime(__DIR__ . '/assets/style.css') ?: '1') . '">';
    }
    $__tplId = tpl_active();
    echo '<link rel="stylesheet" href="' . tpl_asset_url($__tplId, 'theme.css', '/assets/signal.css') . '">';
    if (is_file(tpl_root() . '/' . $__tplId . '/night.css')) {
        echo '<link rel="stylesheet" href="' . tpl_asset_url($__tplId, 'night.css', '/assets/signal.css') . '">';
        echo '<script>(function(){try{if(/MQQBrowser|QQBrowser|MicroMessenger|QQ\//i.test(navigator.userAgent))document.documentElement.classList.add("ua-qq")}catch(e){}var t=null;try{t=localStorage.getItem("dp-theme-v2")}catch(e){}if(t!=="night"&&t!=="day"){try{t=window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches?"night":"day"}catch(e){t="day"}}if(t==="night"){document.documentElement.setAttribute("data-theme","night");var m=document.querySelector("meta[name=theme-color]");if(m)m.setAttribute("content","#0D0D0C")}})();</script>';
    }
    if ($__adminArea) echo '<link rel="stylesheet" href="' . tpl_asset_url($__tplId, 'admin.css', '/assets/admin.css') . '">';
    $__tjRaw = trim((string)cfg('baidu_tj_code'));
    $__tjId = '';
    if ($__tjRaw !== '') {
        if (preg_match('/hm\.js\?([A-Za-z0-9]{8,64})/', $__tjRaw, $__tjm)) $__tjId = $__tjm[1];
        elseif (preg_match('/^[A-Za-z0-9]{8,64}$/', $__tjRaw)) $__tjId = $__tjRaw;
    }
    $__tjOrder = $_SESSION['tj_aff_order'] ?? null;
    unset($_SESSION['tj_aff_order']);
    if (!$__adminArea && setting('baidu_tj_on') === '1' && $__tjId !== '') {
        if (is_array($__tjOrder) && !empty($__tjOrder['code'])) {
            tj_evt('推广链接', '下单', aff_link_url((string)$__tjOrder['code']), (float)($__tjOrder['amount'] ?? 0));
        }
        echo str_replace('__TJ_ID__', $__tjId, <<<'HM'
<script>
var _hmt = _hmt || [];
(function() {
  var hm = document.createElement("script");
  hm.src = "https://hm.baidu.com/hm.js?__TJ_ID__";
  var s = document.getElementsByTagName("script")[0]; 
  s.parentNode.insertBefore(hm, s);
})();
</script>
HM
        );
        echo "\n";
        $__tje = $GLOBALS['__tj_events'] ?? [];
        if ($__tje) {
            echo '<script>(function(){var q=' . json_encode(array_values($__tje), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';for(var i=0;i<q.length;i++){var e=q[i];_hmt.push(["_trackEvent",e.c,e.a,e.l,e.v]);}})();</script>' . "\n";
        }
    }
    $GLOBALS['__tj_events'] = [];
    if (!$__adminArea) stats_snippet();
    echo '</head><body>';
    if (!empty($opt['video'])) {
        $v = (string)$opt['video'];
        echo '<video class="bgvid" autoplay muted loop playsinline preload="auto" poster="' . e($v . '.jpg') . '" aria-hidden="true"><source src="' . e($v . '.mp4') . '" type="video/mp4"></video>';
        echo '<div class="scrim" aria-hidden="true"></div>';
    } else {
        echo '<div class="scrim page-only" aria-hidden="true"></div>';
        echo '<div class="ambient" aria-hidden="true"></div>';
    }
    echo '<div class="grain" aria-hidden="true"></div><div id="cursorlight" aria-hidden="true"></div>';
}
function nav_links(): array {
    $raw = trim((string)setting('nav_links', ''));
    // 没配置就不输出；抽屉里已有内置教程入口，避免重复
    if ($raw === '') return [];
    $j = json_decode($raw, true);
    if (!is_array($j)) return [];
    $out = [];
    foreach ($j as $it) {
        if (!is_array($it)) continue;
        $t = trim((string)($it['title'] ?? ''));
        $u = trim((string)($it['url'] ?? ''));
        if ($t === '' || $u === '') continue;
        if (!preg_match('#^(https?://|/)#i', $u)) continue;
        $out[] = ['title' => $t, 'url' => $u];
    }
    return $out;
}

function tpl_root(): string { return APP_ROOT . '/public/templates'; }
function tpl_list(): array {
    $out = [];
    foreach (glob(tpl_root() . '/*/template.json') ?: [] as $mf) {
        $j = json_decode((string)@file_get_contents($mf), true);
        if (!is_array($j)) continue;
        $id  = basename(dirname($mf));
        $dir = dirname($mf);
        $out[] = [
            'id'      => $id,
            'name'    => (string)($j['name'] ?? $id),
            'desc'    => (string)($j['desc'] ?? ''),
            'version' => (string)($j['version'] ?? ''),
            'author'  => (string)($j['author'] ?? ''),
            'preview' => is_file($dir . '/preview.jpg') ? '/templates/' . $id . '/preview.jpg' : (is_file($dir . '/preview.png') ? '/templates/' . $id . '/preview.png' : ''),
            'css'     => is_file($dir . '/theme.css'),
            'js'      => is_file($dir . '/theme.js'),
            'zip'     => is_file($dir . '/theme.zip'),
        ];
    }
    usort($out, function ($a, $b) { return strcmp($a['id'], $b['id']); });
    return $out;
}
function tpl_active(): string {
    $t = (string)setting('tpl_active', '');
    if ($t !== '' && is_file(tpl_root() . '/' . $t . '/template.json')) return $t;
    // 首次部署默认启用 SIGNAL
    if (is_file(tpl_root() . '/signal/template.json')) return 'signal';
    $all = tpl_list();
    return $all ? $all[0]['id'] : 'signal';
}
function tpl_asset_url(string $id, string $file, string $fallback): string {
    $p = tpl_root() . '/' . $id . '/' . $file;
    // 用内容哈希而不是 mtime：同一秒内多次部署也不会命中旧缓存
    if (is_file($p)) return '/templates/' . rawurlencode($id) . '/' . $file . '?v=' . substr(md5_file($p) ?: (string)filemtime($p), 0, 10);
    $f = APP_ROOT . '/public' . $fallback;
    $h = is_file($f) ? (md5_file($f) ?: '') : '';
    return $fallback . '?v=' . ($h !== '' ? substr($h, 0, 10) : '1');
}

function tut_dl_local(string $file): bool {
    return is_file(__DIR__ . '/downloads/' . $file);
}
function tut_dl(string $file, string $fallback): string {
    return tut_dl_local($file) ? '/downloads/' . $file : $fallback;
}
function mock_pay_box(string $orderNo): void {
    echo '<div class="paygroup"><div class="paygrouptitle">测试</div>';
    echo '<form method="post" action="/mock-pay" style="margin:6px 0">' . csrf_field();
    echo '<input type="hidden" name="order_no" value="' . e($orderNo) . '">';
    echo '<button class="btn wide" type="submit">模拟支付成功<span class="muted small" style="margin-left:8px">仅管理员 · 不扣款</span></button>';
    echo '</form></div>';
}
function server_edit_form(?array $edit, string $action = ''): void {
    echo '<div class="panel" id="srvform">' . ($action === '' ? '<h3>' . ($edit ? '编辑服务器 #' . (int)$edit['id'] : '添加服务器') . '</h3>' : '') . '<form method="post"' . ($action !== '' ? ' action="' . e($action) . '"' : '') . '>' . csrf_field();
    echo '<input type="hidden" name="act" value="' . ($edit ? 'edit' : 'add') . '">';
    if ($edit) echo '<input type="hidden" name="id" value="' . (int)$edit['id'] . '">';
    echo '<label>管理地址（完整链接，含 UUID）<input type="text" name="admin_url" required value="' . e($edit['admin_url'] ?? '') . '" placeholder="https://域名/后台路径/xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"></label>';
    echo '<label>管理员密码' . ($edit ? '（留空不修改）' : '') . '<input type="password" name="password" ' . ($edit ? '' : 'required') . '></label>';
    echo '<div class="row2"><label>显示名称<input type="text" name="name" value="' . e($edit['name'] ?? '') . '" placeholder="如：日本-东京"></label>';
    echo '<label>自定义地区（留空自动检测）<input type="text" name="region" value="' . e($edit['region'] ?? '') . '" placeholder="如：日本"></label></div>';
    echo '<label>面板时区（小时，留空自动检测）<input type="text" name="tz_offset_h" value="' . e($edit ? setting('server_tz_h_' . (int)$edit['id']) : '') . '" placeholder="如 8 / 9 / -5 / 3.5"></label>';
    echo '<div class="row2"><label>排序<input type="number" name="sort" value="' . (int)($edit['sort'] ?? 0) . '"></label>';
    echo '<label class="row" style="margin-top:34px"><input type="checkbox" name="enabled" value="1" ' . (!isset($edit['enabled']) || (int)$edit['enabled'] ? 'checked' : '') . '> 上架销售</label></div>';
    echo '<button class="btn">' . ($edit ? '保存修改' : '添加') . '</button></form></div>';
}
function drawer_script(): void {
    echo '<script>(function(){var b=document.getElementById("menubtn"),d=document.getElementById("drawer"),m=document.getElementById("menumask");'
       . 'if(!b||!d)return;function tog(v){var on=(v===undefined)?!d.classList.contains("on"):v;d.classList.toggle("on",on);m.classList.toggle("on",on);b.setAttribute("aria-expanded",on?"true":"false");document.body.style.overflow=on?"hidden":"";}'
       . 'b.addEventListener("click",function(){tog();});m.addEventListener("click",function(){tog(false);});'
       . 'd.querySelectorAll("a").forEach(function(a){a.addEventListener("click",function(){tog(false);});});'
       . 'document.addEventListener("keydown",function(e){if(e.key==="Escape")tog(false);});})();</script>';
}
function nav(array $opt = []): void {
    $site = cfg('site_name', '云商城');
    $reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $adminPage = is_admin() && str_starts_with($reqPath, '/admin');
    $on = function (string $p) use ($reqPath): string {
        return ($reqPath === $p || ($p !== '/' && str_starts_with($reqPath, $p . '/'))) ? ' on' : '';
    };
    $mark = '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><path d="M2.5 13.6V8.2"/><path d="M6.9 15.8V4.4"/><path d="M11.3 13.2V7"/><path d="M15.7 16.4V3.6"/></svg>';
    $arrow = '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8h10M9 4l4 4-4 4"/></svg>';

    echo '<header class="sitehead" id="sitehead"><div class="shell"><div class="headrow">';
    echo '<a class="brand" href="/" aria-label="' . e($site) . '">' . $mark . '<span>' . e($site) . '</span><i>®</i></a>';
    echo '<nav class="navpill" aria-label="主导航">';
    if ($adminPage) {
        echo '<a href="/">前台</a><a href="/admin"' . $on('/admin') . '>概览</a><a href="/admin/orders"' . $on('/admin/orders') . '>订单</a><a href="/admin/users"' . $on('/admin/users') . '>用户</a><a href="/admin/promo"' . $on('/admin/promo') . '>推广</a><a href="/admin/settings"' . $on('/admin/settings') . '>设置</a>';
    } else {
        echo '<a href="/#plans">套餐</a><a href="/query"' . $on('/query') . '>我的订阅</a><a href="/tutorial"' . $on('/tutorial') . '>使用教程</a>';
    }
    echo '</nav>';
    echo '<div class="headright">';
    if (is_file(tpl_root() . '/' . tpl_active() . '/night.css')) {
        echo '<button class="themetog" id="themetog" type="button" aria-label="切换夜间模式" title="切换夜间模式"><i class="t-ico">☾</i><span class="t-txt">夜间</span></button>';
    }
    echo $adminPage ? '<a class="btn sm" href="/">返回前台</a>' : '<a class="btn" href="/#plans">立即开始</a>';
    echo '<button class="menubtn" id="menubtn" aria-label="菜单" aria-expanded="false"><i></i><i></i><i></i></button>';
    echo '</div></div></div></header>';

    echo '<div class="mask" id="menumask"></div><aside class="drawer" id="drawer">';
    echo '<div class="drawerhd">' . ($adminPage ? 'MANAGE' : 'MENU') . '</div>';
    if ($adminPage) {
        foreach ([['概览','/admin'],['订单','/admin/orders'],['用户','/admin/users'],['推广','/admin/promo'],['服务器','/admin/servers'],['套餐','/admin/plans'],['设置','/admin/settings']] as $it) {
            echo '<a href="' . e($it[1]) . '">' . e($it[0]) . '</a>';
        }
        echo '<div class="drawerhr"></div><a href="/">返回前台</a><a href="/admin/logout">退出登录</a>';
    } else {
        echo '<a href="/">首页</a><a href="/#plans">套餐</a><a href="/query">我的订阅</a><a href="/tutorial">使用教程</a>' . (aff_enabled() ? '<a href="/promo">推广返佣</a>' : '');
        $links = nav_links();
        if ($links) {
            $fixedPath = ['/' => 1, '/query' => 1, '/tutorial' => 1];
            $fixedTitle = ['首页' => 1, '套餐' => 1, '我的订阅' => 1, '使用教程' => 1];
            $custom = [];
            foreach ($links as $l) {
                if (isset($fixedTitle[trim($l['title'])])) continue;
                // 站外链接（https://其他域名/ 路径为 /）不能被站内固定路径过滤掉
                if (!preg_match('#^https?://#i', $l['url'])) {
                    $cp = parse_url($l['url'], PHP_URL_PATH) ?: '/';
                    $cp = rtrim($cp, '/'); if ($cp === '') $cp = '/';
                    if (isset($fixedPath[$cp])) continue;
                }
                $custom[] = $l;
            }
            if ($custom) { echo '<div class="drawerhr"></div>'; foreach ($custom as $l) { $ext = (bool)preg_match('#^https?://#i', $l['url']); echo '<a href="' . e($l['url']) . '"' . ($ext ? ' target="_blank" rel="noopener"' : '') . '>' . e($l['title']) . '</a>'; } }
        }
        echo '<div class="drawerhr"></div><a href="/admin">管理后台</a>';
    }
    echo '</aside>';
}
function page_foot(): void {
    $site = e(cfg('site_name', '云商城'));
    $mark = '<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M2.5 13.6V8.2"/><path d="M6.9 15.8V4.4"/><path d="M11.3 13.2V7"/><path d="M15.7 16.4V3.6"/></svg>';
    echo '<footer class="sitefoot"><div class="shell"><div class="footrow">';
    echo '<div class="footbrand">' . $mark . '<span>' . $site . '</span></div>';
    echo '<div class="footlinks"><a href="/#plans">套餐</a><a href="/query">我的订阅</a><a href="/tutorial">使用教程</a><a href="/admin">管理后台</a></div>';
    echo '<div class="footnote">© ' . date('Y') . ' ' . $site . ' · ALL ROUTES OPEN</div>';
    echo '</div></div></footer>';
    $__p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if (preg_match('#^/admin(/|$)#', $__p) && !str_starts_with($__p, '/admin/login')) {
        echo '<script src="/assets/ui.js?v=' . (@filemtime(__DIR__ . '/assets/ui.js') ?: '1') . '"></script>';
    }
    echo '<script src="' . tpl_asset_url(tpl_active(), 'theme.js', '/assets/signal.js') . '"></script>';
    echo seo_body_html();
    echo '<script>(function(){var ts=document.querySelectorAll("main table");for(var i=0;i<ts.length;i++){var rs=ts[i].querySelectorAll("tr"),head=null;for(var j=0;j<rs.length;j++){if(rs[j].querySelector("th")){head=rs[j];break;}}if(!head)continue;var ls=[],cs=head.children;for(var k=0;k<cs.length;k++)ls.push(cs[k].textContent.trim());for(var m=0;m<rs.length;m++){if(rs[m]===head)continue;var tds=rs[m].children;for(var n=0;n<tds.length;n++){if(ls[n])tds[n].setAttribute("data-label",ls[n]);}}}})();</script>'
       . '<script>(function(){var al=document.querySelectorAll("main > .alert[data-flash]");if(!al.length||!location.hash)return;setTimeout(function(){var f=al[0];var r=f.getBoundingClientRect();if(r.top>=0&&r.top<innerHeight-100)return;try{f.scrollIntoView({behavior:"smooth",block:"center"});}catch(e){}setTimeout(function(){try{var r2=f.getBoundingClientRect();if(r2.top<0||r2.top>innerHeight-100)f.scrollIntoView({block:"center",behavior:"instant"});}catch(e){}},600);},450);})();</script></body></html>';
}
function alerts(): void {
    foreach (take_flashes() as $f) echo '<div class="alert ' . e($f['t']) . '" data-flash="1">' . nl2br(e($f['m'])) . '</div>';
}
function page(string $title, callable $body, array $opt = []): void {
    page_head($title, $opt); nav($opt);
    $__mc = empty($opt['bare']) ? 'wrap' : 'home';
    if (!empty($opt['main_class'])) $__mc .= ' ' . $opt['main_class'];
    $__p0 = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if ($__mc === 'wrap' && preg_match('#^/(query|order/|s/)#', $__p0)) $__mc .= ' sub';
    echo '<main class="' . e($__mc) . '">';
    if (empty($opt['no_alerts'])) alerts();
    $body(); echo '</main>';
    page_foot(); exit;
}

function plan_post_values(array $post): array {
    $name  = trim((string)($post['name'] ?? ''));
    $kind  = (($post['kind'] ?? 'normal') === 'topup') ? 'topup' : 'normal';
    $days  = $kind === 'topup' ? 0 : (isset($post['no_expire']) ? 0 : max(1, (int)($post['days'] ?? 30)));
    $gbRaw = (float)($post['traffic_gb'] ?? 0);
    $unit  = in_array(($post['traffic_unit'] ?? 'gb'), ['gb', 'mb', 'tb'], true) ? $post['traffic_unit'] : 'gb';
    $gb    = round($unit === 'mb' ? $gbRaw / 1024 : ($unit === 'tb' ? $gbRaw * 1024 : $gbRaw), 4);
    $price = (float)($post['price'] ?? 0);
    $err   = '';
    if ($name === '')      $err = '套餐名称不能为空';
    elseif ($gbRaw <= 0)   $err = '流量必须大于 0';
    elseif ($gb <= 0)      $err = '流量太小了（最小 1MB）';
    elseif ($price < 0)    $err = '价格不能为负数';
    return [[
        'name' => $name, 'kind' => $kind, 'days' => $days, 'traffic_gb' => $gb, 'price' => $price,
        'enabled' => isset($post['enabled']) ? 1 : 0, 'sort' => (int)($post['sort'] ?? 0),
        'badge' => trim((string)($post['badge'] ?? '')), 'descr' => trim((string)($post['descr'] ?? '')),
        'scope' => (($post['scope'] ?? 'single') === 'all' ? 'all' : 'single'),
        'reset_mode' => (in_array(($post['reset_mode'] ?? 'no_reset'), ['no_reset', 'monthly'], true) ? $post['reset_mode'] : 'no_reset'),
    ], $err];
}
function plan_form(array $src, string $action, string $err, string $title): void {
    $kind  = (($src['kind'] ?? 'normal') === 'topup') ? 'topup' : 'normal';
    $scope = (($src['scope'] ?? 'single') === 'all') ? 'all' : 'single';
    $days  = (int)($src['days'] ?? 30);
    $noExp = $kind === 'normal' && $days === 0;
    $unit  = in_array(($src['traffic_unit'] ?? 'gb'), ['gb', 'mb', 'tb'], true) ? $src['traffic_unit'] : 'gb';
    $tnum  = (string)($src['traffic_gb'] ?? '');
    $on    = array_key_exists('enabled', $src) ? (int)$src['enabled'] : 1;
    $v = function ($k, $d = '') use ($src) { return e((string)($src[$k] ?? $d)); };
    echo '<div class="actions" style="justify-content:space-between;align-items:center">';
    echo '<h2 style="margin:0">' . e($title) . '</h2><a class="btn ghost" href="/admin/plans">返回套餐管理</a></div>';
    echo '<div class="panel">';
    if ($err !== '') echo '<div class="alert err">' . e($err) . '</div>';
    echo '<form method="post"' . ($action !== '' ? ' action="' . e($action) . '"' : '') . '>' . csrf_field();
    echo '<script>function planKindUI(){var s=document.getElementById("plankind");if(!s)return;var t=s.value==="topup";'
       . 'document.getElementById("planNoExpireWrap").style.display=t?"none":"";'
       . 'document.getElementById("planDaysWrap").style.display=t?"none":"";'
       . 'document.getElementById("planScopeWrap").style.display=t?"none":"";'
       . 'var rw=document.getElementById("planResetWrap");if(rw)rw.style.display=t?"none":"";'
       . 'var d=document.getElementById("plandays");if(d){d.disabled=t;d.required=!t;}}</script>';
    echo '<label>套餐类型<select name="kind" id="plankind" data-nice onchange="planKindUI()"><option value="normal"' . ($kind === 'normal' ? ' selected' : '') . '>普通套餐（新开 / 续费）</option><option value="topup"' . ($kind === 'topup' ? ' selected' : '') . '>流量加量包（只加流量，不延长到期）</option></select></label>';
    echo '<div class="row2"><label>名称<input type="text" name="name" required value="' . $v('name') . '"></label><label>排序<input name="sort" type="number" value="' . $v('sort', '0') . '"></label></div>';
    echo '<label class="row" id="planNoExpireWrap" style="margin:8px 0;display:' . ($kind === 'topup' ? 'none' : '') . '"><input type="checkbox" name="no_expire" value="1"' . ($noExp ? ' checked' : '') . ' onchange="var w=document.getElementById(\'planDaysWrap\'),d=document.getElementById(\'plandays\');w.style.display=this.checked?\'none\':\'\';d.disabled=this.checked;d.required=!this.checked;"> 纯流量套餐（不设到期时间，流量用完为止）</label>';
    echo '<div class="row2"><label id="planDaysWrap"' . ($kind === 'topup' ? ' style="display:none"' : '') . '>天数<input name="days" id="plandays" type="number" value="' . $v('days', '30') . '"' . ($kind === 'topup' ? ' disabled' : ' required') . '></label><label>流量数量<input name="traffic_gb" type="number" step="0.001" min="0.001" value="' . e($tnum) . '" required placeholder="可填 0.5 / 0.001"></label></div>';
    echo '<label>流量单位<select name="traffic_unit" data-nice><option value="mb"' . ($unit === 'mb' ? ' selected' : '') . '>MB</option><option value="gb"' . ($unit === 'gb' ? ' selected' : '') . '>GB（1 GB = 1024 MB）</option><option value="tb"' . ($unit === 'tb' ? ' selected' : '') . '>TB（1 TB = 1024 GB）</option></select></label>';
    echo '<div class="row2"><label>价格<input name="price" type="number" step="0.01" value="' . $v('price', '9.90') . '" required></label><label>角标<input type="text" name="badge" placeholder="推荐" value="' . $v('badge') . '"></label></div>';
    echo '<label id="planScopeWrap"' . ($kind === 'topup' ? ' style="display:none"' : '') . '>节点范围<select name="scope" data-nice><option value="single"' . ($scope === 'single' ? ' selected' : '') . '>单地区（用户选择一个地区）</option><option value="all"' . ($scope === 'all' ? ' selected' : '') . '>全地区（包含所有服务器，一个订阅链接）</option></select></label>';
    echo '<label id="planResetWrap"' . ($kind === 'topup' ? ' style="display:none"' : '') . '>流量重置<select name="reset_mode" data-nice><option value="no_reset"' . ((($src['reset_mode'] ?? 'no_reset') === 'no_reset') ? ' selected' : '') . '>不重置（买多少用多少）</option><option value="monthly"' . ((($src['reset_mode'] ?? '') === 'monthly') ? ' selected' : '') . '>每月重置（每 30 天流量归零，配额不变）</option></select></label>';
    echo '<label>描述<input type="text" name="descr" placeholder="100GB / 30天，纯流量填 100GB / 不限时" value="' . $v('descr') . '"></label>';
    echo '<label class="row"><input type="checkbox" name="enabled" value="1"' . ($on ? ' checked' : '') . '> 立即上架</label>';
    echo '<div class="actions"><button class="btn">保存套餐</button><a class="btn ghost" href="/admin/plans">取消</a></div>';
    echo '</form></div>';
}

/* ================= 前台 ================= */
if ($path === '/api/hit') {
    header('Content-Type: application/json');
    $raw = (string)file_get_contents('php://input');
    $j = json_decode($raw, true);
    if (is_array($j)) {
        $sid = preg_replace('/[^A-Za-z0-9_]/', '', (string)($j['sid'] ?? ''));
        if ($sid !== '' && strlen($sid) <= 40) {
            try {
                $vid = preg_replace('/[^A-Za-z0-9_]/', '', (string)($j['vid'] ?? ''));
                stats_hit($sid, (string)($j['path'] ?? '/'), (int)($j['dwell'] ?? 0), (string)($j['ref'] ?? ''), $vid);
            } catch (Throwable $e) {}
        }
    }
    echo '{"ok":1}';
    exit;
}
elseif ($path === '/') {
    $plans = db()->query("SELECT * FROM plans WHERE enabled=1 ORDER BY sort,id")->fetchAll();
    $servers = all_servers(true);
    page('首页', function () use ($plans, $servers) {
        $min = $plans ? min(array_map(fn($p) => (float)$p['price'], $plans)) : 0;
        $nodeN = count($servers);
        $ready = shop_ready();
        $arrow = '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8h10M9 4l4 4-4 4"/></svg>';
        // 模板自带首页（完全自定义文案与结构）
        $__tplHome = tpl_root() . '/' . tpl_active() . '/home.php';
        if (is_file($__tplHome)) { include $__tplHome; return; }

        /* ---------- 首屏 ---------- */
        echo '<section class="hero"><div class="shell">';
        echo '<div class="hero-copy">';
        echo '<div class="hero-badge anim" style="--d:.10s"><span class="dot"></span><span>' . ($ready ? '全线路在线' : '线路准备中') . '</span><span class="sep"></span><span class="en">GLOBAL NETWORK</span></div>';
        echo '<h1 class="hero-title"><span class="line"><span>世界再大，</span></span><span class="line"><span>一键抵达。</span></span></h1>';
        echo '<p class="hero-serif anim" style="--d:.92s">Every route. Zero latency.</p>';
        echo '<p class="hero-lede anim" style="--d:1.02s">多协议 · 全平台 · 智能选路。支付后自动开通，Windows / macOS / iOS / Android 一键接入。</p>';
        echo '<style>.hero-actions a.btn{transition:transform .3s var(--ease),box-shadow .2s ease}.hero-actions a.btn:not(.ghost){order:1}.hero-actions a.btn.ghost{order:2}.hero-actions a.btn::after{transition:none}.hero-actions a.btn.ghost::after{background:linear-gradient(115deg,transparent 32%,rgba(255,255,255,.34) 48%,transparent 66%);z-index:0}.hero-actions a.btn.ghost.ha-hl::after,.hero-actions a.btn.ghost:hover::after{background:linear-gradient(115deg,transparent 32%,rgba(0,0,0,.14) 48%,transparent 66%)}.hero-actions a.btn.ha-hl::after{transform:translateX(130%);transition:transform .7s ease}@media(hover:hover){.hero-actions a.btn:hover::after{transform:translateX(130%);transition:transform .7s ease}.hero-actions a.btn.ghost:hover{color:#000;background:#fff;border-color:#fff;box-shadow:0 6px 26px rgba(255,255,255,.18)}.hero-actions a.btn.ghost:hover ~ a.btn{color:#fff;background:linear-gradient(135deg,rgba(255,255,255,.12),rgba(0,0,0,.4) 52%,rgba(190,200,215,.09));border-color:rgba(200,200,200,.42);box-shadow:none}}.hero-actions a.btn.ghost:focus-visible{color:#000;background:#fff;border-color:#fff;box-shadow:0 6px 26px rgba(255,255,255,.18)}.hero-actions a.btn.ghost:focus-visible ~ a.btn{color:#fff;background:linear-gradient(135deg,rgba(255,255,255,.12),rgba(0,0,0,.4) 52%,rgba(190,200,215,.09));border-color:rgba(200,200,200,.42);box-shadow:none}.hero-actions.ha-any a.btn:not(.ha-hl){color:#fff;background:linear-gradient(135deg,rgba(255,255,255,.12),rgba(0,0,0,.4) 52%,rgba(190,200,215,.09));border-color:rgba(200,200,200,.42);box-shadow:none}.hero-actions a.btn.ha-hl{color:#000;background:#fff;border-color:#fff;box-shadow:0 6px 26px rgba(255,255,255,.18)}</style>';
        echo '<div class="hero-actions anim" ontouchstart="" style="--d:1.14s"><a class="btn ghost" data-mag href="/query">查询订阅</a><a class="btn ghost" data-mag href="/promo">推广返佣</a><a class="btn" data-mag href="#plans">选择套餐↓</a></div>';
        echo '<script>document.addEventListener("touchstart",function(){},{passive:true});</script>';
        echo '</div>';
        echo '<div class="hero-stats">';
        echo '<div class="st anim" style="--d:1.24s"><b>' . ($nodeN > 0 ? '<span data-count="' . $nodeN . '">' . $nodeN . '</span>' : '—') . '</b><span>可用节点</span></div>';
        echo '<div class="st anim" style="--d:1.32s"><b>¥<span data-count="' . e(money($min)) . '" data-dec="2">' . e(money($min)) . '</span></b><span>起售价格</span></div>';
        echo '<div class="st anim" style="--d:1.4s"><b>4</b><span>全平台覆盖</span></div>';
        echo '<div class="st anim" style="--d:1.48s"><b>24/7</b><span>自动开通</span></div>';
        echo '</div>';
        echo '</div></section>';

        /* ---------- 协议 ---------- */
        $clients = ['Clash', 'Clash Verge', 'sing-box', 'Shadowrocket', 'Stash', 'v2rayN', 'Surge', 'Quantumult X', 'Windows', 'macOS', 'iOS', 'Android'];
        $line = '';
        foreach ($clients as $c) $line .= '<span>' . e($c) . '</span>';
        echo '<div class="marquee" aria-hidden="true"><div class="marquee-track">' . $line . $line . '</div></div>';

        /* ---------- 01 特性 ---------- */
        echo '<section class="sec"><div class="shell">';
        echo '<div class="sec-head"><div><div class="sec-index">01 / Infrastructure</div><h2 class="sec-title">安静地，快。</h2><p class="hero-serif" style="margin-top:12px;font-size:19px">Built for the long run.</p></div>';
        echo '<p class="sec-note">从链路到客户端，每一环都为稳定让路。没有花哨的开关，只有一直在线的连接。</p></div>';
        echo '<div class="feats">';
        $feats = [
            ['01', '智能选路', '客户端自动挑选延迟最低的节点，线路变化无需手动切换。'],
            ['02', '多协议兼容', 'Clash、sing-box、v2rayN 等主流客户端一键导入，不锁设备、不限终端。'],
            ['03', '秒级开通', '支付完成即自动下发订阅，无需等待人工审核，扫码后立刻可用。'],
        ];
        foreach ($feats as $k => $f) {
            echo '<div class="feat rv" style="--d:' . ($k * 90) . 'ms"><span class="n">' . $f[0] . '</span><h3>' . e($f[1]) . '</h3><p>' . e($f[2]) . '</p></div>';
        }
        echo '</div></div></section>';

        /* ---------- 02 套餐 ---------- */
        echo '<section class="sec" id="plans"><div class="shell">';
        echo '<div class="sec-head"><div><div class="sec-index">02 / Pricing</div><h2 class="sec-title">选择你的速度</h2></div>';
        echo '<p class="sec-note">按流量与时长自由选择。支付后自动开通，用量与到期随时可查。</p></div>';
        echo '<div class="plans">';
        $i = 0;
        foreach ($plans as $pl) {
            $isTop = (($pl['kind'] ?? 'normal') === 'topup');
            $hot = (($pl['badge'] ?? '') === '推荐');
            $days = (int)$pl['days'];
            $desc = $pl['descr'] !== '' ? $pl['descr'] : (($pl['scope'] ?? 'single') === 'all' ? '全地区节点' : '单地区可选');
            $traffic = gb_text($pl['traffic_gb']);
            $dur = $isTop ? '叠加' : ($days > 0 ? ($days >= 36500 ? '长期' : $days . ' 天') : '不限时');
            echo '<a class="prow' . ($hot ? ' hot' : '') . ' rv" href="/buy?plan=' . (int)$pl['id'] . '" style="--d:' . ($i * 55) . 'ms">';
            echo '<span class="prow-main"><span class="prow-name">' . e($pl['name']);
            if (($pl['badge'] ?? '') !== '') echo '<i class="prow-tag' . ($hot ? '' : ' ghost') . '">' . e($pl['badge']) . '</i>';
            echo '</span><span class="prow-desc">' . e($desc) . '</span></span>';
            echo '<span class="prow-m">' . e($traffic) . '<small>流量</small></span>';
            echo '<span class="prow-m">' . e($dur) . '<small>' . ($isTop ? '不延长' : '有效期') . '</small></span>';
            echo '<span class="prow-price"><em>¥</em>' . e(money((float)$pl['price'])) . '</span>';
            echo '<span class="prow-go">' . $arrow . '</span>';
            echo '</a>';
            $i++;
        }
        echo '</div>';
        echo '<p class="small muted" style="margin-top:20px">同一订阅支持多端同时登录，具体设备数以客户端为准。</p>';
        echo '</div></section>';

        /* ---------- 幽灵统计 ---------- */
        echo '<section class="ghostband"><div class="ghostword" aria-hidden="true">LATENCY</div><div class="shell"><div class="stats-row">';
        echo '<div class="stat-big rv"><b>' . ($nodeN > 0 ? '<span data-count="' . $nodeN . '">' . $nodeN . '</span>' : '—') . '</b><span>Available Nodes</span></div>';
        echo '<div class="stat-big rv" style="--d:110ms"><b>4</b><span>Platforms</span></div>';
        echo '<div class="stat-big rv" style="--d:220ms"><b>24/7</b><span>Auto Provisioning</span></div>';
        echo '</div></div></section>';

        /* ---------- 03 步骤 ---------- */
        echo '<section class="sec"><div class="shell">';
        echo '<div class="sec-head"><div><div class="sec-index">03 / How it works</div><h2 class="sec-title">三步开始</h2></div><p class="sec-note">不需要教程也能上手。真的卡住了，教程里有每个客户端的截图。</p></div>';
        echo '<div class="steps">';
        $steps = [
            ['01', '选择套餐', '按流量与时长挑一档，全地区订阅一个链接覆盖所有节点。', ''],
            ['02', '扫码支付', '支付宝或微信扫码，支付完成后系统自动开通，无需等待。', ''],
            ['03', '导入使用', '复制订阅链接到客户端，一键更新节点，全平台通用。', '/tutorial'],
        ];
        foreach ($steps as $k => $st) {
            echo '<div class="step rv" style="--d:' . ($k * 90) . 'ms"><span class="n">' . $st[0] . '</span><h3>' . e($st[1]) . '</h3><p>' . e($st[2]) . '</p>';
            if ($st[3] !== '') echo '<a href="' . e($st[3]) . '">查看使用教程' . $arrow . '</a>';
            echo '</div>';
        }
        echo '</div></div></section>';

        /* ---------- 收尾 ---------- */
        echo '<section class="cta"><div class="shell">';
        echo '<p class="serif rv">Ready when you are.</p>';
        echo '<h2 class="rv" style="--d:80ms">现在开始，<br>接入全球网络。</h2>';
        echo '<p class="rv" style="--d:160ms">最低 ¥' . e(money($min)) . ' 起，支付完成自动开通。</p>';
        echo '<div class="rv" style="--d:240ms"><a class="btn" data-mag href="#plans">选择套餐' . $arrow . '</a></div>';
        echo '</div></section>';
    }, ['bare' => true, 'video' => '/assets/media/signal']);
}

elseif ($path === '/buy') {
    $planId = (int)($_GET['plan'] ?? 0);
    $st = db()->prepare("SELECT * FROM plans WHERE id=? AND enabled=1");
    $st->execute([$planId]);
    $plan = $st->fetch();
    if (!$plan) { flash('套餐不存在或已下架', 'err'); redirect('/'); }
    $servers = all_servers(true);
    $scope = plan_scope((int)$plan['id']);
    // 从订阅页带过来的目标订阅（加量包用）
    $target = trim((string)($_GET['sub'] ?? ''));
    $tEmail = '';
    if ($target !== '') {
        $tSub0 = get_sub_by_token($target);
        $tOrd0 = $tSub0 ? null : get_order_by_token($target);
        if (!$tSub0 && !$tOrd0) { flash('订阅不存在或已失效', 'err'); redirect('/'); }
        $tEmail = strtolower(trim((string)($tSub0 ? $tSub0['email'] : $tOrd0['email'])));
    }

    page('购买 ' . $plan['name'], function () use ($plan, $servers, $scope, $target, $tEmail) {
        echo '<div class="panel narrow"><h2>' . e($plan['name']) . '</h2>';
        echo '<p class="muted">' . e(days_label($plan['days'])) . ' · ' . e(gb_text($plan['traffic_gb'])) . ' · ¥' . e(money((float)$plan['price'])) . '</p>';
        echo '<form method="post" action="/order">' . csrf_field();
        echo '<input type="hidden" name="plan_id" value="' . (int)$plan['id'] . '">';

        if (($plan['kind'] ?? 'normal') === 'topup') {
            echo '<div class="alert ok">流量加量包：只增加 <b>' . gb_text($plan['traffic_gb']) . '</b> 流量，<b>到期时间不变</b>，不延长天数。'
               . '<br><span class="muted small">说明：每月重置的套餐（季度/包年/长期），加量只在当前计费周期内有效。</span></div>';
            if ($tEmail !== '') {
                echo '<div class="alert ok">正在为订阅 <b>' . e($tEmail) . '</b> 加量。</div>';
                echo '<input type="hidden" name="email" value="' . e($tEmail) . '">';
                echo '<input type="hidden" name="target" value="' . e($target) . '">';
            } else {
                echo '<label>邮箱（必须是已购买套餐的邮箱）<input type="email" name="email" required placeholder="you@example.com"></label>';
            }
            human_field();
            echo '<label>联系方式（选填，QQ/微信）<input type="text" name="contact" placeholder="方便售后联系"></label>';
            echo '<button class="btn wide" type="submit">提交订单</button></form></div>';
            return;
        }

        if ($scope === 'all') {
            echo '<div class="alert ok">本套餐包含 <b>全部 ' . count($servers) . ' 个地区</b>的节点，开通后只需一个订阅链接即可使用所有节点。</div>';
            echo '<input type="hidden" name="server_id" value="0">';
            echo '<div class="regionpick">';
            foreach ($servers as $s) {
                echo '<span class="region-chip">' . e(server_region($s)) . (server_city($s) !== '' ? '<i>' . e(server_city($s)) . '</i>' : '') . '</span>';
            }
            echo '</div>';
        } else {
            echo '<label>选择节点地区</label><div class="regionpick">';
            foreach ($servers as $i => $s) {
                echo '<label class="pick"><input type="radio" name="server_id" value="' . (int)$s['id'] . '"' . ($i === 0 ? ' checked' : '') . ' required>';
                echo '<span><b>' . e(server_region($s)) . '</b><em>' . (server_city($s) !== '' ? e(server_city($s)) : 'STANDARD') . '</em></span></label>';
            }
            if (!$servers) echo '<div class="alert warn">暂无可售节点</div>';
            echo '</div>';
        }

        if ($tEmail !== '') {
            echo '<div class="alert ok">正在为 <b>' . e($tEmail) . '</b> 下单，邮箱已锁定。</div>';
            echo '<input type="hidden" name="email" value="' . e($tEmail) . '">';
            echo '<label>邮箱<input type="email" value="' . e($tEmail) . '" readonly></label>';
        } else {
            echo '<label>邮箱（用于接收订阅，务必填写正确）<input type="email" name="email" required placeholder="you@example.com"></label>';
        }
        human_field();
        echo '<label>联系方式（选填，QQ/微信）<input type="text" name="contact" placeholder="方便售后联系"></label>';
        echo '<button class="btn wide" type="submit">提交订单</button>';
        echo '</form></div>';
    }, ['main_class' => 'buy']);
}

elseif ($path === '/order' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!is_admin() && !rate_hit('order:' . login_ip(), 20, 60)) {
        flash('下单太频繁，请稍后再试', 'err');
        redirect('/');
    }
    $planId = (int)($_POST['plan_id'] ?? 0);
    $serverId = (int)($_POST['server_id'] ?? 0);
    $email  = strtolower(trim((string)($_POST['email'] ?? '')));
    $contact = trim((string)($_POST['contact'] ?? ''));
    $st = db()->prepare("SELECT * FROM plans WHERE id=? AND enabled=1");
    $st->execute([$planId]);
    $plan = $st->fetch();
    if (!$plan) { flash('套餐不存在', 'err'); redirect('/'); }
    $gt = human_check('order');
    if (empty($gt['ok'])) { flash((string)($gt['msg'] ?? '请先完成人机验证'), 'err'); redirect('/buy?plan=' . $planId); }
    if (plan_kind($planId) === 'topup') {
        $target = trim((string)($_POST['target'] ?? ''));
        if ($target !== '') {
            $tSub2 = get_sub_by_token($target);
            $tOrd2 = $tSub2 ? null : get_order_by_token($target);
            if (!$tSub2 && !$tOrd2) { flash('订阅不存在或已失效', 'err'); redirect('/buy?plan=' . $planId); }
            $email = strtolower(trim((string)($tSub2 ? $tSub2['email'] : $tOrd2['email'])));
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('邮箱格式不正确', 'err'); redirect('/buy?plan=' . $planId); }
        $chk = topup_check($email, $target);
        if (empty($chk['ok'])) { flash($chk['msg'], 'err'); redirect('/buy?plan=' . $planId); }
        $no = order_no();
        $ins = db()->prepare("INSERT INTO orders (order_no,plan_id,plan_name,days,traffic_gb,amount,email,contact,status,created_at,server_id,region,note,topup_target)
                              VALUES (?,?,?,?,?,?,?,?,'pending',?,0,'加量包','topup',?)");
        $ins->execute([$no, (int)$plan['id'], (string)$plan['name'], 0, (float)$plan['traffic_gb'], (float)$plan['price'],
                       $email, $contact, now(), $target]);
        aff_bind_order($no, $email);
        $ac0 = (string)db()->query("SELECT aff_code FROM orders WHERE order_no=" . db()->quote($no))->fetchColumn();
        if ($ac0 !== '') $_SESSION['tj_aff_order'] = ['code' => $ac0, 'amount' => (float)$plan['price']];
        redirect('/pay/' . $no);
    }

    $scope = plan_scope($planId);
    if ($scope === 'all') {
        $srv = null; $serverId = 0; $region = '全地区';
    } else {
        $srv = get_server($serverId);
        if (!$srv || !(int)$srv['enabled']) { flash('请选择有效的节点地区', 'err'); redirect('/buy?plan=' . $planId); }
        $region = server_region($srv);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('邮箱格式不正确', 'err'); redirect('/buy?plan=' . $planId); }

    $no = order_no();
    $ins = db()->prepare("INSERT INTO orders (order_no,plan_id,plan_name,days,traffic_gb,amount,email,contact,status,created_at,server_id,region)
                          VALUES (?,?,?,?,?,?,?,?,'pending',?,?,?)");
    $orderDays = (int)$plan['days'] > 0 ? (int)$plan['days'] : NO_EXPIRE_DAYS;
    $ins->execute([$no, $plan['id'], $plan['name'], $orderDays, $plan['traffic_gb'], $plan['price'],
                   $email, $contact, now(), $serverId, $region]);
    aff_bind_order($no, $email);
    $ac0 = (string)db()->query("SELECT aff_code FROM orders WHERE order_no=" . db()->quote($no))->fetchColumn();
    if ($ac0 !== '') $_SESSION['tj_aff_order'] = ['code' => $ac0, 'amount' => (float)$plan['price']];
    redirect('/pay/' . $no);
}

elseif (preg_match('#^/pay/([A-Za-z0-9]+)/status$#', $path, $m)) {
    $o = get_order($m[1]);
    if (!$o) { http_response_code(404); exit('{"status":"none"}'); }
    $ch = (string)($_GET['ch'] ?? '');
    if ($o['status'] === 'pending' && $ch === 'alipay_qr' && alipay_configured('alipay_qr')) {
        $q = alipay_query($o['order_no'], 'alipay_qr');
        if ($q['ok'] && in_array($q['state'], ['TRADE_SUCCESS', 'TRADE_FINISHED'], true)) {
            mark_paid($o['order_no'], $q['trade'], 'alipay_qr');
        }
    } elseif ($o['status'] === 'pending'
              && in_array($ch, ['wechat_native','wechat_h5','wechat_jsapi'], true)
              && wechat_configured($ch)) {
        $q = wechat_query($o['order_no'], $ch);
        if ($q['ok'] && $q['state'] === 'SUCCESS') mark_paid($o['order_no'], $q['trade'], $ch);
    }
    $o = get_order($m[1]);
    header('Content-Type: application/json');
    echo json_encode(['status' => $o['status'], 'paid' => in_array($o['status'], ['paid', 'provisioned'], true)]);
    exit;
}

elseif (preg_match('#^/pay/([A-Za-z0-9]+)$#', $path, $m)) {
    $o = get_order($m[1]);
    if (!$o) { http_response_code(404); exit('订单不存在'); }
    if ($o['status'] === 'provisioned') redirect('/order/' . $o['order_no']);

    // 微信 JSAPI：授权回调 → 下单 → 拉起支付
    if ($o['status'] === 'pending' && (string)($_GET['ch'] ?? '') === 'wechat_jsapi') {
        $appid  = trim(setting('wechat_jsapi_appid'));
        $secret = secret_decrypt(setting('wechat_jsapi_secret'));
        $code   = (string)($_GET['code'] ?? '');
        if ($code === '') {
            redirect(wechat_oauth_url($appid, site_base() . '/pay/' . $o['order_no'] . '?ch=wechat_jsapi'));
        }
        $ou = wechat_openid($appid, $secret, $code);
        if (!$ou['ok']) { flash('微信授权失败：' . $ou['msg'], 'err'); redirect('/pay/' . $o['order_no']); }
        $pre = wechat_jsapi_order($o, (string)$ou['openid']);
        if (!$pre['ok']) { flash('微信下单失败：' . $pre['msg'], 'err'); redirect('/pay/' . $o['order_no']); }
        $wp = wechat_jsapi_params((string)$pre['prepay_id']);
        page('微信支付', function () use ($o, $wp) {
            echo '<div class="panel narrow center"><h2>微信支付</h2>';
            echo '<p class="muted">订单 ' . e($o['order_no']) . ' · ¥' . e(money((float)$o['amount'])) . '</p>';
            echo '<p class="muted small" id="tip">正在拉起微信支付…</p>';
            echo '<script>var P=' . json_encode($wp, JSON_UNESCAPED_SLASHES) . ';';
            echo 'function go(){if(typeof WeixinJSBridge=="undefined"){document.getElementById("tip").innerText="请在微信中打开本页面";return;}'
               . 'WeixinJSBridge.invoke("getBrandWCPayRequest",P,function(r){if(r.err_msg=="get_brand_wcpay_request:ok"){location.href="/order/' . e($o['order_no']) . '";}else if(r.err_msg=="get_brand_wcpay_request:cancel"){document.getElementById("tip").innerText="已取消支付";}else{document.getElementById("tip").innerText="支付失败："+r.err_msg;}});}';
            echo 'document.addEventListener("WeixinJSBridgeReady",go,false);setTimeout(function(){if(typeof WeixinJSBridge!="undefined")go();},800);';
            echo 'setInterval(function(){fetch("/pay/' . e($o['order_no']) . '/status?ch=wechat_jsapi").then(function(r){return r.json();}).then(function(d){if(d.paid)location.href="/order/' . e($o['order_no']) . '";});},3000);</script>';
            echo '</div>';
        });
        exit;
    }

    $avail  = pay_available();
    $chosen = '';
    $qr     = '';
    $err    = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $o['status'] === 'pending') {
        csrf_check();
        $chosen = (string)($_POST['ch'] ?? '');
        if (in_array($chosen, pay_coming_soon(), true)) { flash('该支付方式开发中，请选择其他方式', 'err'); redirect('/pay/' . $o['order_no']); }
        if (!isset($avail[$chosen])) { flash('该支付方式暂不可用', 'err'); redirect('/pay/' . $o['order_no']); }
        try {

        if ($chosen === 'epay') redirect(epay_pay_url($o, ''));
        // 兼容旧表单/书签里的两个易支付通道
        if ($chosen === 'epay_alipay') redirect(epay_pay_url($o, 'alipay'));
        if ($chosen === 'epay_wxpay')  redirect(epay_pay_url($o, 'wxpay'));
        if ($chosen === 'alipay_page') redirect(alipay_page_url($o));
        if ($chosen === 'alipay_wap')  redirect(alipay_wap_url($o));
        if ($chosen === 'alipay_qr') {
            $r = alipay_precreate($o);
            $qr = $r['ok'] ? (string)$r['qr'] : '';
            $err = $r['ok'] ? '' : ('支付宝下单失败：' . ($r['msg'] ?? ''));
        }
        if ($chosen === 'wechat_native') {
            $r = wechat_native($o);
            $qr = $r['ok'] ? (string)$r['qr'] : '';
            $err = $r['ok'] ? '' : ('微信下单失败：' . ($r['msg'] ?? ''));
        }
        if ($chosen === 'wechat_h5') {
            $r = wechat_h5($o, (string)($_SERVER['REMOTE_ADDR'] ?? ''));
            if ($r['ok']) redirect((string)$r['url']);
            $err = '微信 H5 下单失败：' . ($r['msg'] ?? '');
        }
        if ($chosen === 'wechat_jsapi') {
            $appid = trim(setting('wechat_jsapi_appid'));
            $redir = site_base() . '/pay/' . $o['order_no'] . '?ch=wechat_jsapi';
            redirect(wechat_oauth_url($appid, $redir));
        }

        } catch (Throwable $e) {
            $err = '下单失败：' . $e->getMessage();
        }
    }

    page('支付订单', function () use ($o, $avail, $chosen, $qr, $err) {
        echo '<div class="panel narrow"><h2>订单支付</h2>';
        echo '<div class="kv"><span>订单号</span><b>' . e($o['order_no']) . '</b></div>';
        echo '<div class="kv"><span>套餐</span><b>' . e($o['plan_name']) . '</b></div>';
        echo '<div class="kv"><span>地区</span><b>🌍 ' . e($o['region']) . '</b></div>';
        echo '<div class="kv"><span>金额</span><b class="price-sm">¥' . e(money((float)$o['amount'])) . '</b></div>';
        echo '<div class="kv"><span>邮箱</span><b>' . e($o['email']) . '</b></div>';

        if ($qr !== '') {
            $label = $chosen === 'wechat_native' ? '微信' : '支付宝';
            echo '<div class="qrpay"><div class="payqr-img"><img class="qrimg" alt="支付二维码" src="' . e(qr_src((string)$qr)) . '"></div></div>';
            echo '<div class="copybox"><input id="qrtext" readonly value="' . e($qr) . '"><button class="btn sm" type="button" onclick="copyQr(this)">复制</button></div>';
            echo '<p class="muted center">请用' . e($label) . '扫描二维码支付 ¥' . e(money((float)$o['amount'])) . '，支付成功后自动开通。</p>';
            echo '<p class="muted center small">支付完成后自动开通</p>';
            echo '<script>(function(){'
               . 'setInterval(function(){fetch("/pay/' . e($o['order_no']) . '/status?ch=' . e($chosen) . '").then(function(r){return r.json();}).then(function(d){if(d.paid){location.href="/order/' . e($o['order_no']) . '";}});},3000);'
               . '})();function copyQr(b){var i=document.getElementById("qrtext");i.select();i.setSelectionRange(0,9999);try{navigator.clipboard.writeText(i.value);}catch(e){document.execCommand("copy");}b.innerText="已复制";setTimeout(function(){b.innerText="复制";},1500);}</script>';
        } elseif ($err !== '') {
            echo '<div class="alert err">' . e($err) . '</div>';
            echo '<a class="btn wide" href="/pay/' . e($o['order_no']) . '">重新选择支付方式</a>';
        } elseif ($o['status'] !== 'pending') {
            $stText = $o['status'] === 'expired' ? '订单已失效（超过 24 小时未付款），请重新下单' : ('订单状态：' . $o['status']);
            echo '<div class="alert ' . ($o['status'] === 'expired' ? 'err' : 'warn') . '">' . e($stText) . '，请到 <a href="/order/' . e($o['order_no']) . '">订单详情</a> 查看。</div>';
        } elseif (!$avail) {
            if (test_mode() && is_admin()) {
                echo '<div class="paylabel">选择支付方式</div>';
                mock_pay_box($o['order_no']);
            } else {
                echo '<div class="alert warn">支付通道维护中，请稍后再试或联系客服。</div>';
            }
        } else {
            echo '<div class="paylabel">选择支付方式</div>';
            // 只显示真正可用的通道，未开通/开发中的一律不渲染
            foreach (pay_categories() as $cat) {
                $rows = [];
                foreach ($cat['methods'] as $id => $c) {
                    if (isset($avail[$id])) $rows[$id] = $c;
                }
                if (!$rows) continue;
                echo '<div class="paygroup"><div class="paygrouptitle">' . e($cat['name']) . '</div>';
                foreach ($rows as $id => $c) {
                    echo '<form method="post" style="margin:6px 0">' . csrf_field();
                    echo '<input type="hidden" name="ch" value="' . e($id) . '">';
                    echo '<button class="btn wide" type="submit">' . e($c['name']) . '<span class="muted small" style="margin-left:8px">' . e($c['note']) . '</span></button>';
                    echo '</form>';
                }
                echo '</div>';
            }
            if (test_mode() && is_admin()) mock_pay_box($o['order_no']);
            echo '<p class="muted center small">支付完成后自动开通</p>';
        }
        if ($o['status'] === 'pending') {
            echo '<button class="btn wide ghost" type="button" onclick="checkPay(this)">我已支付，刷新状态</button>';
            echo '<p class="muted center small" id="payhint" style="min-height:18px;margin-top:6px"></p>';
            echo '<script>function checkPay(b){var t=b.innerText;b.disabled=true;b.innerText="检测中…";'
               . 'fetch("/pay/' . e($o['order_no']) . '/status?ch=' . e($chosen) . '").then(function(r){return r.json();}).then(function(d){'
               . 'if(d.paid){location.href="/order/' . e($o['order_no']) . '";return;}'
               . 'var h=document.getElementById("payhint");if(h)h.innerText="还没收到支付结果，稍等几秒再试";b.disabled=false;b.innerText=t;'
               . '}).catch(function(){b.disabled=false;b.innerText=t;});}</script>';
        }
        echo '</div>';
    }, ['main_class' => 'pay']);
}

elseif ($path === '/mock-pay' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (!is_admin()) { http_response_code(403); exit('无权限'); }
    $o = get_order((string)($_POST['order_no'] ?? ''));
    if (!$o) { http_response_code(404); exit('订单不存在'); }
    mark_paid($o['order_no'], 'MOCK' . time(), 'mock');
    redirect('/order/' . $o['order_no']);
}

elseif ($path === '/notify/alipay') {
    header('Content-Type: text/plain; charset=utf-8');
    if (alipay_notify()) { echo 'success'; } else { http_response_code(400); echo 'fail'; }
    exit;
}

elseif ($path === '/notify/wechat') {
    $body = (string)file_get_contents('php://input');
    $d = wechat_notify($body);
    if ($d === null) wechat_ack(false, '验签失败');
    $no = (string)($d['out_trade_no'] ?? '');
    $o = get_order($no);
    if (!$o) wechat_ack(false, '订单不存在');
    if ((string)($d['trade_state'] ?? '') !== 'SUCCESS') wechat_ack(true);
    $paidFen = (int)($d['amount']['total'] ?? 0);
    if ($paidFen + 1 < (int)round((float)$o['amount'] * 100)) wechat_ack(false, '金额不符');
    mark_paid($no, (string)($d['transaction_id'] ?? ''), (string)($d['_channel'] ?? 'wechat'));
    wechat_ack(true);
}

elseif ($path === '/notify-aff') {
    header('Content-Type: text/plain; charset=utf-8');
    $p = array_merge($_GET, $_POST);
    if (!epay_enabled() || !epay_verify($p)) { http_response_code(400); exit('sign error'); }
    $up = aff_upgrade_by_no((string)($p['out_trade_no'] ?? ''));
    if (!$up) exit('no order');
    if (in_array((string)($p['trade_status'] ?? ''), ['TRADE_SUCCESS', 'SUCCESS'], true)) {
        if ((float)($p['money'] ?? 0) + 0.001 < (float)$up['price']) { slog('warn', 'aff upgrade amount mismatch ' . $up['upgrade_no']); exit('amount'); }
        aff_upgrade_paid($up['upgrade_no']);
    }
    echo 'success';
    exit;
}

elseif ($path === '/return-aff') {
    $no = (string)($_GET['out_trade_no'] ?? '');
    $paidOk = false;
    if ($no !== '' && epay_enabled() && epay_verify($_GET)
        && in_array((string)($_GET['trade_status'] ?? ''), ['TRADE_SUCCESS', 'SUCCESS'], true)) {
        $paidOk = aff_upgrade_paid($no);
    }
    flash($paidOk ? '支付成功，提成比例已升级' : '支付结果确认中，请稍后刷新查看提成比例', $paidOk ? 'ok' : 'err');
    redirect('/promo');
}

elseif ($path === '/notify') {
    $p = array_merge($_GET, $_POST);
    if (!epay_enabled() || !epay_verify($p)) { http_response_code(400); exit('sign error'); }
    $o = get_order((string)($p['out_trade_no'] ?? ''));
    if (!$o) exit('no order');
    if (in_array((string)($p['trade_status'] ?? ''), ['TRADE_SUCCESS', 'SUCCESS'], true)) {
        if ((float)($p['money'] ?? 0) + 0.001 < (float)$o['amount']) { slog('warn', 'amount mismatch ' . $o['order_no']); exit('amount'); }
        mark_paid($o['order_no'], (string)($p['trade_no'] ?? ''), (string)($p['type'] ?? ''));
    }
    exit('success');
}

elseif (preg_match('#^/sub/([a-f0-9]{16,64})$#', $path, $m)) {
    $sub = get_sub_by_token($m[1]);
    if ($sub) {
        $rows = sub_accounts((int)$sub['id']);
        $accs = array_map(fn($a) => ['sub_url' => $a['sub_url'], 'region' => $a['region'], 'server_id' => $a['server_id']], $rows);
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $r = merged_subscription($accs, $ua);
        $ct = $r['type'] === 'yaml' ? 'text/yaml' : 'text/plain';
        header('Content-Type: ' . $ct . '; charset=utf-8');
        header('Profile-Update-Interval: 12');
        header('Cache-Control: no-store');
        $totalBytes = (int)round((float)$sub['quota_gb'] * 1073741824);
        $usedBytes  = (int)round((float)$sub['used_gb'] * 1073741824);
        $expireTs   = (int)(strtotime((string)$sub['expire_at']) ?: 0);
        header('Subscription-Userinfo: upload=0; download=' . $usedBytes . '; total=' . $totalBytes . '; expire=' . $expireTs);
        echo $r['body'];
        exit;
    }
    $o = get_order_by_token($m[1]);
    if (!$o) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); exit('subscription not found'); }
    $accs = order_accounts((int)$o['id']);
    if (!$accs) { http_response_code(404); exit('no nodes'); }
    $r = merged_subscription($accs, $_SERVER['HTTP_USER_AGENT'] ?? '');
    $ct = $r['type'] === 'yaml' ? 'text/yaml' : 'text/plain';
    header('Content-Type: ' . $ct . '; charset=utf-8');
    header('Profile-Update-Interval: 12');
    header('Cache-Control: no-store');
    echo $r['body'];
    exit;
}

elseif (preg_match('#^/s/([a-f0-9]{16,64})$#', $path, $m)) {
    $token = $m[1];
    $sub = get_sub_by_token($token);
    $order = $sub ? null : get_order_by_token($token);

    if (!$sub && !$order) {
        http_response_code(404);
        page_head('订阅不存在');
        nav();
        echo '<main class="wrap"><div class="panel narrow center" style="padding:48px 24px">';
        echo '<h2>订阅不存在</h2><p class="muted">链接可能不完整，或订阅已被删除。</p>';
        echo '<p style="margin-top:18px"><a class="btn" href="/query">用邮箱查询订阅</a></p></div></main>';
        page_foot();
        exit;
    }

    // 页面打开时若数据超过 60 秒，顺手同步一次（enforce=false，不会停号）
    if ($sub) {
        $ls = (string)($sub['last_sync'] ?? '');
        if ($ls === '' || strtotime($ls) < time() - 60) {
            try { pool_sync((int)$sub['id'], false); $sub = get_sub((int)$sub['id']) ?: $sub; } catch (Throwable $e) {}
        }
    } elseif ($order) {
        $ls = (string)($order['last_sync'] ?? '');
        if ($ls === '' || strtotime($ls) < time() - 60) {
            try { sync_order_usage($order); $order = get_order_by_token($token) ?: $order; } catch (Throwable $e) {}
        }
    }

    if ($sub) {
        $email    = (string)$sub['email'];
        $quota    = (float)$sub['quota_gb'];
        $used     = (float)$sub['used_gb'];
        $expireTs = strtotime((string)$sub['expire_at']) ?: 0;
        $status   = (string)$sub['status'];
        $planName = trim((string)($sub['plan_name'] ?? '')) !== '' ? (string)$sub['plan_name'] : '全地区共享套餐';
        $accs     = sub_accounts((int)$sub['id']);
    } else {
        $email    = (string)$order['email'];
        $eff      = single_effective($order);
        $quota    = (float)$eff['quota'];
        $used     = (float)$eff['used'];
        $expireTs = (int)$eff['expire'];
        $status   = (int)($order['panel_enable'] ?? 1) ? 'active' : 'disabled';
        $planName = (string)$order['plan_name'];
        $accs     = order_accounts((int)$order['id']);
    }

    $left     = max(0, $quota - $used);
    $pct      = $quota > 0 ? min(100, $used / $quota * 100) : 0;
    $daysLeft = $expireTs > 0 ? (($expireTs - time()) <= 0 ? -1 : max(1, (int)ceil(($expireTs - time()) / 86400))) : -1;
    $barCls   = $pct >= 95 ? 'bad' : ($pct >= 80 ? 'warn' : '');
    $stMap    = ['active' => ['正常', 'ok'], 'exhausted' => ['流量已用尽', 'bad'], 'expired' => ['已到期', 'bad']];
    if ($daysLeft < 0 && $expireTs > 0) $stMap['active'] = ['已到期', 'bad'];
    [$stTxt, $stCls] = $stMap[$status] ?? [$status, ''];

    $base = rtrim(cfg('site_url'), '/');
    if ($base === '') {
        $base = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
    $rawUrl = $base . '/sub/' . $token;

    $regions = [];
    foreach ($accs as $a) { if (!empty($a['region'])) $regions[$a['region']] = true; }
    $nodeCount = count($accs);

    // 管理员从后台订阅池/订单进来看到的是「该用户的订阅」，用户自己打开仍是「我的订阅」
    $subHead = is_admin() ? '该用户的订阅' : '我的订阅';
    page_head($subHead);
    nav();
    echo '<main class="wrap sub">';
    alerts();

    echo '<div class="panel subpanel">';
    echo '<div class="subhead"><div><div class="muted small">' . e($subHead) . '</div>';
    echo '<h1 class="subtitle">' . e($planName) . '</h1>';
    echo '<div class="muted small mono">' . e($email) . '</div>';
    echo '<div class="muted small">最近使用：' . e(seen_text((string)($sub['last_seen'] ?? ($order['last_seen'] ?? '')))) . '</div></div>';
    echo '<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;justify-content:flex-end">';
    echo '<span class="pill ' . $stCls . ' subpill">' . e($stTxt) . '</span>';
    if (is_admin()) {
        $eh = $sub ? '/admin/subs/' . (int)$sub['id'] . '/edit' : '/admin/orders/' . e((string)$order['order_no']) . '/edit';
        echo '<a class="btn xs ghost" href="' . $eh . '">编辑</a>';
    }
    echo '</div></div>';

    // 池订阅没有 $order；顺带把“不限时”判断统一（剩余超过 10 年视为不限时）
    $ordDays = $sub ? (($daysLeft > 3650) ? NO_EXPIRE_DAYS : 0) : (int)($order['days'] ?? 0);
    echo '<div class="substats">';
    echo '<div><span>已用流量</span><b>' . gb_html($used) . '</b></div>';
    echo '<div><span>剩余流量</span><b>' . ($quota > 0 ? gb_html($left) : '不限量') . '</b></div>';
    [$leftLabel, $leftHtml] = left_cell($expireTs, (int)$ordDays);
    echo '<div><span>到期时间</span><b class="sm">' . e(expire_text($expireTs, (int)$ordDays)) . '</b></div>';
    echo '<div><span>' . $leftLabel . '</span><b>' . $leftHtml . '</b></div>';
    echo '</div>';

    echo '<div class="progress big"><i class="' . $barCls . '" style="width:' . pct_width($pct) . '"></i></div>';
    echo '<div class="muted small" style="margin-top:8px">' . ($quota > 0 ? '已用 ' . e(gb_text($used)) . ' / ' . e(gb_text($quota)) . '（' . pct_text($pct) . '）' : '已用 ' . e(gb_text($used)) . '（不限量）');
    if ($nodeCount > 0) echo ' · ' . $nodeCount . ' 条节点' . ($regions ? ' · ' . e(implode(' / ', array_keys($regions))) : '');
    echo '</div>';
    echo '</div>';

    echo '<div class="panel qrpanel">';
    echo '<h3>扫码导入</h3>';
    echo '<p class="muted small">手机用客户端扫码，或复制链接手动添加订阅。Clash / v2rayN / 小火箭 / sing-box 都填这一条。</p>';
    echo '<div class="qrbox"><img class="qrimg" alt="订阅二维码" src="' . e(qr_src($rawUrl)) . '"></div>';
    echo '<div class="copybox"><input id="suburl" readonly value="' . e($rawUrl) . '"><button class="btn sm" type="button" onclick="copySub(this)">复制</button></div>';
    echo '<p class="muted small">客户端里选择「订阅 / Subscription」→ 粘贴链接 → 更新即可。流量与到期时间会自动显示。</p>';
    echo '</div>';

    $normalPlans = db()->query("SELECT * FROM plans WHERE enabled=1 AND kind<>'topup' ORDER BY sort,id")->fetchAll();
    if ($normalPlans) {
        echo '<div class="panel"><h3>购买 / 续费套餐</h3><p class="muted small">同一套餐续费会叠加到这份订阅；购买不同套餐会新建一份独立订阅（独立链接）</p>';
        foreach ($normalPlans as $np) {
            $same = trim((string)$np['name']) === trim((string)$planName);
            echo '<a class="btn wide" style="margin-top:8px" href="/buy?plan=' . (int)$np['id'] . '&sub=' . e($token) . '">'
               . ($same ? '续费' : '购买') . ' · ' . e($np['name'])
               . ' · ' . e(gb_text((float)$np['traffic_gb'])) . ' · ¥' . e(money((float)$np['price'])) . '</a>';
        }
        echo '</div>';
    }

    $tps = topup_plans();
    if ($tps && $quota > 0) {
        echo '<div class="panel"><h3>流量加量包</h3>';
        if ($expireTs > 0 && $expireTs <= time()) {
            echo '<div class="alert warn">当前订阅已到期，续费后才能购买加量包。</div>';
        } else {
            echo '<p class="muted small">只增加流量，到期时间不变</p>';
            foreach ($tps as $tp) {
                echo '<a class="btn wide" style="margin-top:8px" href="/buy?plan=' . (int)$tp['id'] . '&sub=' . e($token) . '">+' . e(gb_text((float)$tp['traffic_gb'])) . ' · ¥' . e(money((float)$tp['price'])) . '</a>';
            }
        }
        echo '</div>';
    }
    echo '<script>(function(){})();'
       . 'function copySub(b){var i=document.getElementById("suburl");i.select();i.setSelectionRange(0,9999);try{navigator.clipboard.writeText(i.value);}catch(e){document.execCommand("copy");}b.innerText="已复制";setTimeout(function(){b.innerText="复制";},1500);}'
       . '</script>';
    page_foot();
    exit;
}

elseif ($path === '/return') {
    $no = (string)($_GET['out_trade_no'] ?? '');
    $o = $no !== '' ? get_order($no) : null;
    if ($o && $o['status'] === 'pending') {
        // 易支付同步返回（带签名的才认）
        if (epay_enabled() && epay_verify($_GET)
            && in_array((string)($_GET['trade_status'] ?? ''), ['TRADE_SUCCESS', 'SUCCESS'], true)) {
            mark_paid($no, (string)($_GET['trade_no'] ?? ''), (string)($_GET['type'] ?? 'epay'));
        } else {
            // 支付宝页面跳回：主动查一次，避免用户看到「待支付」
            foreach (['alipay_page', 'alipay_wap'] as $ac) {
                if (!alipay_configured($ac)) continue;
                $q = alipay_query($no, $ac);
                if ($q['ok'] && in_array($q['state'], ['TRADE_SUCCESS', 'TRADE_FINISHED'], true)) {
                    mark_paid($no, $q['trade'], $ac);
                    break;
                }
            }
        }
    }
    redirect($no !== '' ? '/order/' . $no : '/query');
}

elseif (preg_match('#^/order/([A-Za-z0-9]+)$#', $path, $m)) {
    $o = get_order($m[1]);
    if (!$o) { http_response_code(404); exit('订单不存在'); }
    if ($o['status'] === 'paid') { provision_order((int)$o['id']); $o = get_order($m[1]); }
    // 推广成交事件（百度统计）：同一订单只上报一次
    if (!empty($o['aff_code']) && in_array($o['status'], ['paid', 'provisioned'], true)) {
        $k = 'o' . (string)$o['order_no'];
        if (empty($_SESSION['tj_aff_seen'][$k])) {
            $_SESSION['tj_aff_seen'][$k] = 1;
            tj_evt('推广链接', '成交', aff_link_url((string)$o['aff_code']), (float)$o['amount']);
        }
    }

    page('订单详情', function () use ($o) {
        echo '<div class="panel narrow"><h2>订单详情</h2>';
        $map = ['pending' => ['待支付', 'warn'], 'paid' => ['已支付，开通中', 'warn'],
                'provisioned' => ['已开通', 'ok'], 'failed' => ['开通失败', 'err'],
                'expired' => ['已失效（超过 24 小时未付款）', 'err']];
        [$txt, $cls] = $map[$o['status']] ?? [$o['status'], ''];
        echo '<div class="alert ' . $cls . '">' . e($txt) . '</div>';
        // 支付完成后自动刷新（覆盖从网关跳回时异步通知还没到的空档）
        if (in_array($o['status'], ['pending', 'paid'], true)) {
            echo '<script>(function(){var cur=' . json_encode((string)$o['status']) . ';'
               . 'setInterval(function(){fetch("/pay/' . e((string)$o['order_no']) . '/status")'
               . '.then(function(r){return r.json();})'
               . '.then(function(d){if(d.status&&d.status!==cur){location.reload();}})'
               . '.catch(function(){});},3000);})();</script>';
        }
        echo '<div class="kv"><span>订单号</span><b>' . e($o['order_no']) . '</b></div>';
        echo '<div class="kv"><span>套餐</span><b>' . e($o['plan_name']) . '</b></div>';
        if (!empty($o['region'])) echo '<div class="kv"><span>地区</span><b>🌍 ' . e($o['region']) . '</b></div>';
        echo '<div class="kv"><span>金额</span><b>¥' . e(money((float)$o['amount'])) . '</b></div>';

        if (is_admin() && $o['status'] === 'provisioned') {
            $eh = (int)($o['sub_id'] ?? 0) > 0 ? '/admin/subs/' . (int)$o['sub_id'] . '/edit' : '/admin/orders/' . e((string)$o['order_no']) . '/edit';
            echo '<div class="actions" style="margin:10px 0"><a class="btn ghost" href="' . $eh . '">编辑用户</a></div>';
        }

        if (($o['note'] ?? '') === 'topup' && $o['status'] === 'provisioned') {
            echo '<div class="alert ok">流量加量包已到账：<b>+' . gb_text($o['traffic_gb']) . '</b>，原订阅的到期时间不变。</div>';
            $sid = (int)($o['sub_id'] ?? 0);
            if ($sid > 0) {
                $sbT = get_sub($sid);
                if ($sbT) echo '<a class="btn wide" href="/s/' . e((string)$sbT['token']) . '">查看订阅</a>';
            }
            echo '</div>';
            return;
        }

        if ($o['status'] === 'provisioned') {
            $accs     = order_accounts((int)$o['id']);
            $isMerged = ($o['note'] ?? '') === 'merged';
            $isPool   = ($o['note'] ?? '') === 'pool' && !empty($o['sub_id']);
            $sb       = $isPool ? get_sub((int)$o['sub_id']) : null;

            $eff      = $sb ? null : single_effective($o);
            $quota    = $sb ? (float)$sb['quota_gb'] : (float)$eff['quota'];
            $used     = $sb ? (float)$sb['used_gb']  : (float)$eff['used'];
            $expireTs = $sb ? (strtotime((string)$sb['expire_at']) ?: 0) : (int)$eff['expire'];
            $st       = $sb['status'] ?? 'active';
            $stTxt    = ['active' => '正常', 'exhausted' => '流量已用尽', 'expired' => '已到期'][$st] ?? $st;
            $stCls    = $st === 'active' ? 'ok' : 'bad';
            if ($expireTs > 0 && $expireTs < time()) { $stTxt = '已到期'; $stCls = 'bad'; }

            $nodeList = $sb ? sub_accounts((int)$sb['id']) : $accs;
            $nodeCnt  = count($nodeList);
            $regions  = [];
            foreach ($nodeList as $a) { if (!empty($a['region'])) $regions[$a['region']] = true; }

            $left     = max(0, $quota - $used);
            $pct      = $quota > 0 ? min(100, $used / $quota * 100) : 0;
            $bar      = $pct >= 95 ? 'bad' : ($pct >= 80 ? 'warn' : '');
            $daysLeft = $expireTs > 0 ? (($expireTs - time()) <= 0 ? -1 : max(1, (int)ceil(($expireTs - time()) / 86400))) : -1;

            $rawUrl = (string)$o['sub_url'];
            if ($rawUrl === '' && !empty($o['sub_token'])) {
                $b = rtrim(cfg('site_url'), '/');
                if ($b === '') $b = (((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
                $rawUrl = $b . '/sub/' . $o['sub_token'];
            }

            echo '<div class="subhead" style="margin-bottom:4px"><div class="muted small">订阅状态</div>';
            echo '<span class="pill ' . $stCls . ' subpill">' . e($stTxt) . '</span></div>';

            echo '<div class="substats">';
            echo '<div><span>已用流量</span><b>' . gb_html($used) . '</b></div>';
            echo '<div><span>剩余流量</span><b>' . ($quota > 0 ? gb_html($left) : '不限量') . '</b></div>';
            [$leftLabel, $leftHtml] = left_cell($expireTs, (int)$o['days']);
            echo '<div><span>到期时间</span><b class="sm">' . e(expire_text($expireTs, (int)$o['days'])) . '</b></div>';
            echo '<div><span>' . $leftLabel . '</span><b>' . $leftHtml . '</b></div>';
            echo '</div>';
            echo '<div class="progress big"><i class="' . $bar . '" style="width:' . pct_width($pct) . '"></i></div>';
            echo '<div class="muted small" style="margin-top:8px">' . ($quota > 0 ? '共 ' . e(gb_text($quota)) . '，已用 ' . pct_text($pct) : '不限量，已用 ' . e(gb_text($used))) . ' · ' . $nodeCnt . ' 条节点'
               . ($regions ? ' · ' . e(implode(' / ', array_keys($regions))) : '') . '</div>';

            $sTok = trim((string)($o['sub_token'] ?? ''));
            if ($sTok !== '') echo '<div class="actions" style="margin:18px 0 0"><a class="btn" href="/s/' . e($sTok) . '">订阅详情页</a><a class="btn ghost" href="/query">我的订阅</a></div>';
            echo '<h3 style="margin-top:24px">扫码导入</h3>';
            echo '<div class="qrbox qrcenter"><img class="qrimg" alt="订阅二维码" src="' . e(qr_src((string)$rawUrl)) . '"></div>';
            echo '<div class="copybox"><input id="suburl" readonly value="' . e($rawUrl) . '">';
            echo '<button class="btn sm" type="button" onclick="copySub(this)">复制</button></div>';
            echo '<p class="muted small">客户端选「订阅 / Subscription」→ 粘贴链接即可。同一套餐续费会自动叠加；不同套餐会新建独立订阅。用量每分钟自动同步。</p>';

            if ($isMerged && $accs) {
                echo '<details class="muted small" style="margin-top:10px"><summary>查看各地区独立链接</summary>';
                foreach ($accs as $a) {
                    echo '<div class="kv"><span>' . e($a['region']) . '</span><b class="mono">' . e($a['sub_url']) . '</b></div>';
                }
                echo '</details>';
            }

            echo "<script>(function(){})();"
               . "function copySub(b){var i=document.getElementById('suburl');i.select();i.setSelectionRange(0,9999);try{navigator.clipboard.writeText(i.value);}catch(e){document.execCommand('copy');}b.innerText='已复制';setTimeout(function(){b.innerText='复制';},1500);}</script>";
        } elseif ($o['status'] === 'pending') {
            echo '<a class="btn wide" href="/pay/' . e($o['order_no']) . '">去支付</a>';
        } elseif ($o['status'] === 'failed') {
            echo '<div class="alert err">' . e($o['note']) . '</div><p class="muted">请联系客服，订单号：' . e($o['order_no']) . '</p>';
        }
        echo '</div>';
    });
}

elseif ($path === '/promo') {
    aff_ready();
    if (!aff_enabled()) { page('推广返佣', function () { echo '<div class="panel narrow"><h2>推广返佣</h2><p class="muted">推广返佣功能暂未开放。</p></div>'; }); }
    if (isset($_GET['logout'])) { unset($_SESSION['aff_email'], $_SESSION['aff_admin_as']); redirect('/promo'); }
    if (is_admin() && isset($_GET['exit'])) { unset($_SESSION['aff_email'], $_SESSION['aff_admin_as']); redirect('/promo'); }
    // 管理员预览某个推广员的推广中心
    if (is_admin() && isset($_GET['as'])) {
        $aa = aff_row_by_id((int)$_GET['as']);
        if ($aa) {
            $_SESSION['aff_email'] = strtolower((string)$aa['email']);
            $_SESSION['aff_admin_as'] = (int)$aa['id'];
            redirect('/promo');
        }
    }
    $email = strtolower(trim((string)($_SESSION['aff_email'] ?? '')));

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $act = (string)($_POST['act'] ?? '');
        if ($act === 'enter') {
            if (!is_admin() && !rate_hit('aff:' . login_ip(), 20, 10)) { flash('操作太频繁，请稍后再试', 'err'); redirect('/promo'); }
            $e = strtolower(trim((string)($_POST['email'] ?? '')));
            if (!filter_var($e, FILTER_VALIDATE_EMAIL)) { flash('邮箱格式不正确', 'err'); redirect('/promo'); }
            $hgp = human_check('promo');
            if (empty($hgp['ok'])) { flash((string)($hgp['msg'] ?? '请先完成人机验证'), 'err'); redirect('/promo'); }
            $row = aff_create($e);
            if (!$row) { flash('生成失败，请稍后重试', 'err'); redirect('/promo'); }
            $_SESSION['aff_email'] = $e;
            redirect('/promo');
        }
        if ($email === '') { flash('请先输入邮箱', 'err'); redirect('/promo'); }
        $me = aff_row_by_email($email);
        if (!$me) { unset($_SESSION['aff_email']); redirect('/promo'); }
        if ($act === 'profile') {
            $pf = (string)($_POST['pf'] ?? '');
            if ($pf === 'usdt') {
                $ua  = trim((string)($_POST['usdt_addr'] ?? ''));
                $uc  = trim((string)($_POST['usdt_chain'] ?? 'TRC20'));
                if (!in_array($uc, aff_usdt_chains(), true)) $uc = 'TRC20';
                if ($ua !== '' && !preg_match('/^[A-Za-z0-9]{16,64}$/', $ua)) { flash('USDT 地址格式不正确（只填地址，不要带空格或前缀）', 'err'); redirect('/promo#payout'); }
                db()->prepare("UPDATE affiliates SET usdt_addr=?, usdt_chain=? WHERE id=?")->execute([$ua, $uc, (int)$me['id']]);
                redirect('/promo?saved=usdt#payout');
            } else {
                $hg = human_check('withdraw');
                if (empty($hg['ok'])) { flash((string)($hg['msg'] ?? '请先完成人机验证'), 'err'); redirect('/promo#payout'); }
                $acc = mb_substr(trim((string)($_POST['alipay_account'] ?? '')), 0, 120);
                $nm  = mb_substr(trim((string)($_POST['alipay_name'] ?? '')), 0, 60);
                db()->prepare("UPDATE affiliates SET alipay_account=?, alipay_name=? WHERE id=?")->execute([$acc, $nm, (int)$me['id']]);
                if (!empty($_FILES['qr']) && (($_FILES['qr']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE)) {
                    $qr = aff_save_qr($_FILES['qr'], (int)$me['id']);
                    if ($qr !== '') db()->prepare("UPDATE affiliates SET qr_file=? WHERE id=?")->execute([$qr, (int)$me['id']]);
                    else { flash('二维码图片上传失败（仅支持 jpg/png/gif/webp，最大 4MB）', 'err'); redirect('/promo#payout'); }
                }
                redirect('/promo?saved=alipay#payout');
            }
            redirect('/promo#payout');
        }
        if ($act === 'withdraw') {
            $amt = round((float)($_POST['amount'] ?? 0), 2);
            $method = (($_POST['method'] ?? 'alipay') === 'usdt') ? 'usdt' : 'alipay';
            $st = aff_stats((int)$me['id']);
            $minWd = max(0.0, (float)setting('aff_min_withdraw', '1'));
            if ($method === 'usdt') {
                if (trim((string)$me['usdt_addr']) === '') { flash('请先填写并保存 USDT 收款地址', 'err'); redirect('/promo#payout'); }
            } else {
                if (trim((string)$me['alipay_account']) === '') { flash('请先填写并保存支付宝收款账号', 'err'); redirect('/promo#payout'); }
            }
            if ($amt <= 0) { flash('请输入正确的提现金额', 'err'); redirect('/promo#payout'); }
            if ($minWd > 0 && $amt < $minWd) { flash('单次提现最低 ¥' . money($minWd), 'err'); redirect('/promo#payout'); }
            if ($amt > $st['balance'] + 0.0001) { flash('可提现余额不足（当前 ¥' . money($st['balance']) . '）', 'err'); redirect('/promo#payout'); }
            $hg = human_check('withdraw');
            if (empty($hg['ok'])) { flash((string)($hg['msg'] ?? '请先完成人机验证'), 'err'); redirect('/promo#payout'); }
            $usdtAmt = $method === 'usdt' ? (floor(($amt / aff_usdt_rate()) * 100) / 100) : 0;
            db()->prepare("INSERT INTO aff_withdraws (aff_id,email,amount,alipay_account,alipay_name,qr_file,method,usdt_addr,usdt_chain,usdt_amount,status,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,'pending',?)")
                ->execute([(int)$me['id'], $me['email'], $amt,
                    (string)$me['alipay_account'], (string)$me['alipay_name'], (string)$me['qr_file'],
                    $method, (string)$me['usdt_addr'], (string)$me['usdt_chain'], $usdtAmt, now()]);
            $wid = (int)db()->lastInsertId();
            if ($method === 'usdt' && aff_okx_auto_enabled() && aff_okx_configured()) {
                $wrow = aff_withdraw_by_id($wid);
                $ores = $wrow ? aff_okx_withdraw($wrow) : ['ok' => false, 'msg' => '提现单读取失败'];
                if (!empty($ores['ok'])) {
                    db()->prepare("UPDATE aff_withdraws SET status='paid', done_at=?, note=? WHERE id=?")
                        ->execute([now(), '自动提币 wdId=' . (string)($ores['wd_id'] ?? ''), $wid]);
                    flash('提现成功，已自动提币 ' . money((float)($ores['amt'] ?? $usdtAmt)) . ' USDT 到你的地址（手续费 ' . money((float)($ores['fee'] ?? 0)) . ' USDT）', 'ok');
                } else {
                    db()->prepare("UPDATE aff_withdraws SET note=? WHERE id=?")
                        ->execute(['自动提币失败：' . mb_substr((string)($ores['msg'] ?? ''), 0, 180), $wid]);
                    flash('提现申请已提交；自动提币未成功（' . mb_substr((string)($ores['msg'] ?? ''), 0, 60) . '），已转人工处理', 'err');
                }
            } else {
                flash($method === 'usdt'
                    ? ('提现申请已提交：¥' . money($amt) . ' ≈ ' . money($usdtAmt) . ' USDT（' . $me['usdt_chain'] . '），等待管理员打款')
                    : '提现申请已提交，等待管理员打款', 'ok');
            }
            redirect('/promo#payout');
        }
        if ($act === 'upgrade') {
            $price = (float)($_POST['price'] ?? 0);
            $rate  = (float)($_POST['rate'] ?? 0);
            $pkg = null;
            foreach (aff_packages() as $p) {
                if (abs($p['price'] - $price) < 0.001 && abs($p['rate'] - $rate) < 0.001) { $pkg = $p; break; }
            }
            if (!$pkg) { flash('该升级套餐不存在', 'err'); redirect('/promo'); }
            if ((float)$me['rate'] >= $pkg['rate'] - 0.001) { flash('你当前的提成比例已不低于该套餐', 'err'); redirect('/promo'); }
            if (!epay_enabled()) { flash('在线支付暂未配置，请联系管理员', 'err'); redirect('/promo'); }
            $hgu = human_check('upgrade');
            if (empty($hgu['ok'])) { flash((string)($hgu['msg'] ?? '请先完成人机验证'), 'err'); redirect('/promo#upgrade'); }
            $up = aff_new_upgrade((int)$me['id'], (float)$pkg['price'], (float)$pkg['rate']);
            if (!$up) { flash('创建升级订单失败，请重试', 'err'); redirect('/promo'); }
            redirect(aff_epay_url($up));
        }
        redirect('/promo');
    }

    $aff = $email !== '' ? aff_row_by_email($email) : null;

    page('推广返佣', function () use ($aff) {
        $pct = function (float $v): string { return rtrim(rtrim(money($v), '0'), '.'); };
        if (!$aff) {
            $base = aff_default_rate();
            $pks = aff_packages();
            $maxRate = $base;
            foreach ($pks as $pk) { if ((float)$pk['rate'] > $maxRate) $maxRate = (float)$pk['rate']; }
            $mw = max(0.0, (float)setting('aff_min_withdraw', '0'));
            $arrow = '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8h10M9 4l4 4-4 4"/></svg>';

            echo '<style>.sec.promohero{padding:120px 0 clamp(48px,6vw,80px)}@media(min-width:561px) and (max-width:1100px){.sec.promohero{padding-top:calc(clamp(96px,12vh,180px) + 18px)}}@media(max-width:560px){.sec.promohero{padding-top:calc(max(76px,calc(50svh - 320px)) + 18px)}}</style>';
            echo '<section class="sec promohero" id="promoTop" style="border-bottom:1px solid var(--line)"><div class="shell">';
            echo '<div class="hero-badge" style="margin:0 0 clamp(8px,1.8vw,26px)"><span class="dot"></span><span>推广返佣</span><span class="sep"></span><span class="en">REFERRAL PROGRAM</span></div>';
            echo '<h1 style="margin:0;font-size:clamp(38px,6.4vw,94px);font-weight:300;line-height:1.02;letter-spacing:-.045em;color:#fff">分享给朋友，<br>每单都有<em style="font-family:var(--serif);font-style:italic;font-weight:400;color:#8e8e8e">你的提成</em>。</h1>';
            echo '<p class="hero-serif" style="margin:20px 0 0">Share it. Earn it.</p>';
            echo '<p class="hero-lede" style="margin:18px 0 0;max-width:580px">把专属推广链接发给朋友、群聊或朋友圈——他们通过链接下单，你就能拿到订单金额 ' . e($pct($base)) . '% 起的提成' . ($maxRate > $base ? '，升级后最高 ' . e($pct($maxRate)) . '%' : '') . '。佣金随时提现到支付宝或 USDT。不用囤货，不用售后。</p>';
            alerts();
            echo '<form method="post" action="/promo" id="join" style="max-width:620px;margin:30px 0 0;scroll-margin-top:110px">' . csrf_field() . '<input type="hidden" name="act" value="enter">';
            echo '<div style="display:flex;gap:10px;flex-wrap:wrap"><input type="email" name="email" required placeholder="输入你的邮箱，一键生成专属推广链接" aria-label="邮箱" style="flex:1;min-width:210px;height:48px">';
            echo '<button class="btn" type="submit" style="height:48px;padding:0 22px">一键生成/查询推广链接' . $arrow . '</button></div>';
            human_field('affEnter', 'promo');
            echo '</form>';
            echo '<p class="muted small" style="margin:14px 0 0">已有推广链接？输入同一邮箱直接进入推广中心查看佣金与提现。</p>';
            echo '</div></section>';

            echo '<section class="ghostband"><div class="ghostword" aria-hidden="true">EARN</div><div class="shell"><div class="stats-row">';
            echo '<div class="stat-big rv"><b>' . e($pct($maxRate)) . '%</b><span>最高提成</span></div>';
            echo '<div class="stat-big rv" style="--d:110ms"><b>永久</b><span>下单归属期</span></div>';
            echo '<div class="stat-big rv" style="--d:220ms"><b>' . ($mw > 0 ? '¥' . e(money($mw)) : '不限') . '</b><span>起提门槛</span></div>';
            echo '</div></div></section>';

            echo '<section class="sec"><div class="shell">';
            echo '<div class="sec-head"><div><div class="sec-index">01 / Why</div><h2 class="sec-title">把一次分享，<em>变成</em>持续收益。</h2></div>';
            echo '<p class="sec-note">不压货、不售后、不垫资。只做一件事：把链接发出去。</p></div>';
            echo '<div class="feats">';
            $feats = [
                ['01', '每单直接分钱', '朋友下单多少，你按订单金额拿 ' . $pct($base) . '% 提成' . ($maxRate > $base ? '，升级后最高 ' . $pct($maxRate) . '%' : '') . '。系统自动结算，不用催、不用报价。'],
                ['02', '永久归属', '对方点开你的链接即绑定，之后任何时候下单都算你的单。换个设备、隔几天再买也不会丢。'],
                ['03', '提现到支付宝 / USDT', ($mw > 0 ? '佣金满 ¥' . money($mw) . ' 随时申请提现' : '佣金随时可申请提现') . '；支付宝约 24-48 小时到账，USDT 5 分钟内到账。'],
            ];
            foreach ($feats as $f) {
                echo '<div class="feat rv"><span class="n">' . $f[0] . '</span><h3>' . e($f[1]) . '</h3><p>' . e($f[2]) . '</p></div>';
            }
            echo '</div></div></section>';

            $ex = db()->query("SELECT name,price FROM plans WHERE enabled=1 AND kind='normal' AND price>=5 ORDER BY price LIMIT 3")->fetchAll();
            if ($ex) {
                echo '<section class="sec" style="padding-top:0"><div class="shell">';
                echo '<div class="sec-head"><div><div class="sec-index">02 / Numbers</div><h2 class="sec-title">卖一单，<em>能赚</em>多少？</h2></div>';
                echo '<p class="sec-note">按当前在售套餐价格实时计算。</p></div>';
                echo '<div style="border-top:1px solid var(--line)">';
                foreach ($ex as $p) {
                    $pv = (float)$p['price'];
                    echo '<div style="display:flex;align-items:baseline;justify-content:space-between;gap:14px;flex-wrap:wrap;padding:22px 0;border-bottom:1px solid var(--line-soft)">';
                    echo '<div style="min-width:0"><span style="font-size:18px;font-weight:400;color:#f0f0f0">' . e((string)$p['name']) . '</span><span class="muted small" style="margin-left:10px">售价 ¥' . e(money($pv)) . '</span></div>';
                    echo '<div style="font-family:var(--mono);font-size:13px;color:#d8d8d8;white-space:nowrap">' . e($pct($base)) . '% → <b style="color:#fff;font-weight:500">¥' . e(money(round($pv * $base / 100, 2))) . '</b>' . ($maxRate > $base ? '<span class="muted" style="margin:0 8px">/</span>' . e($pct($maxRate)) . '% → <b style="color:#fff;font-weight:500">¥' . e(money(round($pv * $maxRate / 100, 2))) . '</b>' : '') . '</div></div>';
                }
                echo '</div>';
                $first = (float)$ex[0]['price'];
                echo '<p class="hero-serif" style="margin:30px 0 0">10 单 = ¥' . e(money(round($first * $base / 100 * 10, 2))) . '。</p>';
                echo '<p class="muted small" style="margin:10px 0 0">按默认 ' . e($pct($base)) . '% 提成、每单 ¥' . e(money($first)) . ' 计算。朋友买得越多，你赚得越多。</p>';
                echo '</div></section>';
            }

            echo '<section class="sec" style="padding-top:0"><div class="shell">';
            echo '<div class="sec-head"><div><div class="sec-index">03 / How it works</div><h2 class="sec-title">三步，<em>开始</em>赚。</h2></div></div>';
            echo '<div class="steps">';
            $steps = [
                ['01', '生成链接', '在上面输入邮箱，立即得到专属推广链接。'],
                ['02', '分享出去', '发给朋友、群聊、朋友圈或社交平台，对方点开即绑定。'],
                ['03', '坐等入账', '对方下单后佣金自动入账，进入推广中心随时提现。'],
            ];
            foreach ($steps as $stx) {
                echo '<div class="step rv"><span class="n">' . $stx[0] . '</span><h3>' . e($stx[1]) . '</h3><p>' . e($stx[2]) . '</p></div>';
            }
            echo '</div></div></section>';

            if ($pks) {
                echo '<section class="sec" style="padding-top:0"><div class="shell">';
                echo '<div class="sec-head"><div><div class="sec-index">04 / Upgrade</div><h2 class="sec-title">想赚更多？<em>升级</em>提成。</h2></div>';
                echo '<p class="sec-note">一次付费，提成比例永久提高。</p></div>';
                echo '<div class="feats">';
                foreach ($pks as $k => $pk) {
                    echo '<div class="feat rv"><span class="n">0' . ($k + 1) . '</span><h3>' . e($pct((float)$pk['rate'])) . '% 提成<span class="muted" style="font-weight:400"> · ¥' . e(money((float)$pk['price'])) . '</span></h3><p>一次付费，终身有效。升级后每笔订单按 ' . e($pct((float)$pk['rate'])) . '% 结算，进入推广中心即可在线升级。</p></div>';
                }
                echo '</div></div></section>';
            }

            echo '<section class="sec" style="padding-top:0"><div class="shell">';
            echo '<div class="sec-head"><div><div class="sec-index">' . ($pks ? '05' : '04') . ' / FAQ</div><h2 class="sec-title">你可能想问。</h2></div></div>';
            echo '<div style="max-width:760px;border-top:1px solid var(--line)">';
            $faq = [
                ['怎么算我的推广单？', '对方点开你的专属链接即永久绑定，之后任何时候在本站下单都自动记为你成交；自己给自己下单不计佣金。'],
                ['佣金怎么提现？', ($mw > 0 ? '佣金满 ¥' . money($mw) . ' 可申请提现' : '佣金随时可申请提现') . '，支持支付宝和 USDT：支付宝约 24-48 小时到账，USDT 5 分钟内到账。'],
                ['需要先买套餐吗？', '不需要。推广本身免费，只要有人通过你的链接下单就能赚提成。'],
                [$maxRate > $base ? '提成能再高吗？' : '提成怎么算？', $maxRate > $base ? '可以。付费升级后提成比例永久提高，最高 ' . $pct($maxRate) . '%。' : '按每笔订单金额的 ' . $pct($base) . '% 计算，自动入账。'],
            ];
            foreach ($faq as $q) {
                echo '<details style="border-bottom:1px solid var(--line-soft);padding:18px 0"><summary>' . e($q[0]) . '</summary><p class="muted small" style="margin:12px 0 0;line-height:1.75">' . e($q[1]) . '</p></details>';
            }
            echo '</div></div></section>';

            echo '<section class="cta"><div class="shell">';
            echo '<p class="serif rv">Start earning.</p>';
            echo '<h2 class="rv" style="--d:80ms">把链接发出去，<br>剩下交给系统。</h2>';
            echo '<p class="rv" style="--d:150ms">输入邮箱就能拿到专属推广链接，有人下单就有佣金。</p>';
            echo '<div class="hero-actions rv" style="--d:200ms;justify-content:center"><a class="btn" href="#promoTop">生成我的推广链接' . $arrow . '</a><a class="btn ghost" href="/">看看套餐</a></div>';
            echo '</div></section>';
            return;
        }
        $st = aff_stats((int)$aff['id']);
        $link = rtrim(site_url(), '/') . '/?ref=' . $aff['code'];

        echo '<div class="panel">';
        echo '<div class="paneltop"><h2 style="margin:0">推广中心</h2><a class="btn ghost sm" href="/promo?logout=1">退出</a></div>';
        if (is_admin() && !empty($_SESSION['aff_admin_as'])) {
            echo '<div class="alert warn" style="margin-top:0">管理员预览中：正在查看 <b>' . e($aff['email']) . '</b> 的推广中心 · <a href="/promo?exit=1">退出预览</a> · <a href="/admin/promo?aff=' . (int)$aff['id'] . '">返回后台详情</a></div>';
        }
        echo '<p class="muted small" style="margin-top:0">账号：' . e($aff['email']) . ' · 当前提成 <b style="color:#fff">' . e($pct((float)$aff['rate'])) . '%</b></p>';
        echo '<label>我的推广链接</label>';
        echo '<div class="copybox"><input id="afflink" readonly value="' . e($link) . '"><button class="btn sm" type="button" onclick="affCopy(this)">复制</button></div>';
        echo '<p class="muted small">把链接发给朋友，对方通过链接访问并在站内下单付款后，系统自动把该笔订单的 ' . e($pct((float)$aff['rate'])) . '% 记入你的佣金。</p>';

        echo '<style>.affmini{display:grid;grid-template-columns:repeat(4,1fr);gap:7px;margin:14px 0 6px}.affmini>div{background:rgba(255,255,255,.03);border:1px solid var(--line-soft);border-radius:10px;padding:8px 4px;text-align:center;min-width:0}.affmini span{display:block;font-size:10.5px;color:#8e8e8e;margin-bottom:3px;white-space:nowrap}.affmini b{display:block;font-size:14px;font-weight:400;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.affmini em{display:block;font-style:normal;font-size:9.5px;color:#7c7c7c;margin-top:2px;white-space:nowrap}</style>';
        echo '<div class="affmini">';
        echo '<div><span>点击量</span><b>' . (int)$st['clicks'] . '</b><em>今日 ' . (int)$st['clicks_today'] . '</em></div>';
        echo '<div><span>成交订单</span><b>' . (int)$st['orders'] . ' 笔</b></div>';
        echo '<div><span>累计提成</span><b>¥' . e(money($st['commission'])) . '</b></div>';
        echo '<div><span>可提现</span><b>¥' . e(money($st['balance'])) . '</b></div>';
        echo '</div>';

        $pkgs = aff_packages();
        $needVUp = human_required('upgrade');
        if ($pkgs) {
            echo '<div class="affpane" id="pane-upgrade">';
            echo '<h3 id="upgrade">升级提成</h3><p class="muted small" style="margin-top:0">一次付费，永久生效。</p><div class="grid3">';
            foreach ($pkgs as $p) {
                $has = (float)$aff['rate'] >= $p['rate'] - 0.001;
                echo '<div class="orderitem" style="padding:14px 16px;display:block;width:auto">';
                echo '<b style="font-size:18px;font-weight:400;display:block;margin-bottom:4px">' . e($pct($p['rate'])) . '% 提成</b>';
                echo '<div class="muted small" style="margin-bottom:10px">¥' . e(money($p['price'])) . ' 一次性买断</div>';
                if ($has) {
                    echo '<span class="pill ok">已拥有</span>';
                } else {
                    echo '<form method="post" action="/promo"' . ($needVUp ? ' class="vfy"' : '') . '>' . csrf_field()
                       . '<input type="hidden" name="act" value="upgrade">'
                       . '<input type="hidden" name="price" value="' . e(money($p['price'])) . '">'
                       . '<input type="hidden" name="rate" value="' . e((string)$p['rate']) . '">';
                    if ($needVUp) human_hidden_fields();
                    echo '<button class="btn sm wide" type="submit">¥' . e(money($p['price'])) . ' 升级</button></form>';
                }
                echo '</div>';
            }
            echo '</div>';
            if ($needVUp && !human_required('withdraw')) human_field_shared('upg', true);
            echo '</div>';
        }

        echo '<h3 id="payout">收款与提现<span class="muted" id="affEta" style="font-size:12px;font-weight:400;margin-left:8px">约24-48小时内到账</span></h3>';
        alerts();
        $minWd = max(0.0, (float)setting('aff_min_withdraw', '1'));
        $canWd = ($st['balance'] + 0.001 >= $minWd && $st['balance'] > 0);
        $curChain = (string)($aff['usdt_chain'] ?? 'TRC20');
        if (!in_array($curChain, aff_usdt_chains(), true)) $curChain = 'TRC20';
        $hasA = trim((string)$aff['alipay_account']) !== '';
        $hasU = trim((string)($aff['usdt_addr'] ?? '')) !== '';

        echo '<style>.afftabs{display:flex;gap:8px;margin:4px 0 14px}.afftabs .btn{min-width:88px}</style>';
        echo '<div class="afftabs" role="tablist">';
        echo '<button type="button" class="btn sm" id="ptAlipay" data-pane="alipay">支付宝</button>';
        echo '<button type="button" class="btn sm ghost" id="ptUsdt" data-pane="usdt">USDT</button>';
        echo '</div>';
        echo '<p class="muted small" style="margin:0 0 10px">' . ($minWd > 0 ? '最低提现金额 ¥' . e(money($minWd)) : '不设最低提现金额') . ' · 请选择提现方式</p>';

        // ===== 支付宝面板 =====
        $needVWd = human_required('withdraw');
        echo '<div class="affpane" id="pane-alipay">';
        echo '<form method="post" action="/promo" enctype="multipart/form-data"' . ($needVWd ? ' class="vfy"' : '') . '>' . csrf_field() . '<input type="hidden" name="act" value="profile"><input type="hidden" name="pf" value="alipay">';
        echo '<div class="row2"><label>支付宝账号<input type="text" name="alipay_account" value="' . e((string)$aff['alipay_account']) . '" placeholder="手机号 / 邮箱"></label>';
        echo '<label>收款人姓名<input type="text" name="alipay_name" value="' . e((string)$aff['alipay_name']) . '"></label></div>';
        echo '<label>支付宝收款二维码（选填，jpg/png 不超过 4MB）<input type="file" name="qr" accept="image/*"></label>';
        if (!empty($aff['qr_file'])) {
            echo '<div style="margin:0 0 12px"><div class="muted small" style="margin-bottom:6px">当前收款二维码</div>'
               . '<a href="/' . e((string)$aff['qr_file']) . '" target="_blank" rel="noopener"><img src="/' . e((string)$aff['qr_file']) . '" alt="支付宝收款二维码" style="width:180px;max-width:100%;border-radius:10px;display:block;border:1px solid var(--line-soft)"></a></div>';
        }
        if ($needVWd) human_hidden_fields();
        echo '<button class="btn sm" type="submit">保存支付宝收款信息</button></form>';
        $affSaved = (($_GET['saved'] ?? '') === 'alipay');
        if ($affSaved) echo '<div id="affSaved" class="alert ok" style="margin:12px 0 0">支付宝收款信息已保存</div>';
        echo '<form method="post" action="/promo" style="margin-top:14px"' . ($needVWd && $canWd ? ' class="vfy"' : '') . '>' . csrf_field() . '<input type="hidden" name="act" value="withdraw"><input type="hidden" name="method" value="alipay">';
        echo '<label>提现金额（元）<input type="number" name="amount" step="0.01" min="' . e(money($minWd > 0 ? $minWd : 0.01)) . '"' . ($canWd ? ' max="' . e(money($st['balance'])) . '"' : '') . ' placeholder="输入想提现的金额（可提 ¥' . e(money($st['balance'])) . '）" required></label>';
        if (!$canWd) echo '<p class="muted small" style="margin:0 0 10px">当前可提现 ¥' . e(money($st['balance'])) . ($minWd > 0 ? '，最低提现 ¥' . e(money($minWd)) : '') . '，暂不能申请提现。</p>';
        if ($needVWd) { human_hidden_fields(); human_field_shared('wdA', false); }
        echo '<button class="btn" type="submit">申请提现到支付宝</button></form>';
        echo '</div>';

        // ===== USDT 面板 =====
        echo '<div class="affpane" id="pane-usdt" style="display:none">';
        echo '<form method="post" action="/promo">' . csrf_field() . '<input type="hidden" name="act" value="profile"><input type="hidden" name="pf" value="usdt">';
        echo '<label>USDT 收款地址<input type="text" name="usdt_addr" value="' . e((string)($aff['usdt_addr'] ?? '')) . '" placeholder="TRC20 地址，如 TXXXXXXXX..."></label>';
        echo '<label>USDT 网络<select name="usdt_chain">';
        foreach (aff_usdt_chains() as $ch) {
            echo '<option value="' . e($ch) . '"' . ($curChain === $ch ? ' selected' : '') . '>' . e($ch) . '</option>';
        }
        echo '</select></label>';
        echo '<button class="btn sm" type="submit">保存 USDT 收款信息</button></form>';
        if (($_GET['saved'] ?? '') === 'usdt') echo '<div id="affSavedU" class="alert ok" style="margin:12px 0 0">USDT 收款信息已保存</div>';
        $usdtBal = floor(($st['balance'] / aff_usdt_rate()) * 100) / 100;
        echo '<form method="post" action="/promo" style="margin-top:14px"' . ($needVWd && $canWd ? ' class="vfy"' : '') . '>' . csrf_field() . '<input type="hidden" name="act" value="withdraw"><input type="hidden" name="method" value="usdt">';
        echo '<label>提现金额（元）<input type="number" name="amount" step="0.01" min="' . e(money($minWd > 0 ? $minWd : 0.01)) . '"' . ($canWd ? ' max="' . e(money($st['balance'])) . '"' : '') . ' placeholder="输入想提现的金额（可提 ¥' . e(money($st['balance'])) . '）" required></label>';
        echo '<p class="muted small" style="margin:0 0 10px">按 1 USDT = ¥' . e(money(aff_usdt_rate())) . ' 折算，当前可提现约 ' . e(money($usdtBal)) . ' USDT（' . e($curChain) . '）。';
        if (!$canWd) echo ' 当前可提现 ¥' . e(money($st['balance'])) . ($minWd > 0 ? '，最低提现 ¥' . e(money($minWd)) : '') . '，暂不能申请提现。';
        echo '</p>';
        if ($needVWd) { human_hidden_fields(); human_field_shared('wdU', false); }
        echo '<button class="btn" type="submit">申请提现 USDT</button></form>';
        echo '</div>';

        echo '<script>(function(){var btns=document.querySelectorAll("[data-pane]");'
           . 'var panes={alipay:document.getElementById("pane-alipay"),usdt:document.getElementById("pane-usdt")};'
           . 'function show(p){Object.keys(panes).forEach(function(k){if(panes[k])panes[k].style.display=(k===p)?"":"none";});var eta=document.getElementById("affEta");if(eta)eta.textContent=(p==="usdt")?"5分钟内到账":"约24-48小时内到账";var mk=(p==="usdt")?"wdU":"wdA";var fn=window["__verifyMount_"+mk];if(fn){try{fn();}catch(err){}}'
           . 'btns.forEach(function(b){var on=b.getAttribute("data-pane")===p;b.classList.toggle("ghost",!on);});try{localStorage.setItem("affPayout",p);}catch(e){}}'
           . 'btns.forEach(function(b){b.addEventListener("click",function(){show(b.getAttribute("data-pane"));});});'
           . 'var init="alipay";try{init=localStorage.getItem("affPayout")||init;}catch(e){}'
           . 'var hasA=' . ($hasA ? '1' : '0') . ',hasU=' . ($hasU ? '1' : '0') . ';'
           . 'if(!hasA&&hasU)init="usdt";show(init);'
           . 'var sy=null;try{sy=sessionStorage.getItem("promoY");sessionStorage.removeItem("promoY");}catch(e){}function restY(){if(sy!==null){try{window.scrollTo({top:parseInt(sy,10)||0,left:0,behavior:"instant"});}catch(e){}}}'
           . 'var sv=document.getElementById("affSaved")||document.getElementById("affSavedU");if(sv){var pa=document.getElementById(sv.id==="affSavedU"?"ptUsdt":"ptAlipay");if(pa)pa.click();restY();setTimeout(function(){try{sv.scrollIntoView({behavior:"smooth",block:"center"});}catch(e){}setTimeout(function(){try{var r=sv.getBoundingClientRect();if(r.top<0||r.top>innerHeight-100)sv.scrollIntoView({block:"center",behavior:"instant"});}catch(e){}},600);},60);try{history.replaceState(null,"","/promo#payout");}catch(e){}}else{restY();setTimeout(restY,80);setTimeout(restY,320);}'
           . 'document.addEventListener("submit",function(ev){var f=ev.target;if(f&&f.tagName==="FORM"){try{sessionStorage.setItem("promoY",String(Math.round(window.scrollY)));}catch(e){}}},true);'
           . '})();</script>';

        $wds = db()->query("SELECT * FROM aff_withdraws WHERE aff_id=" . (int)$aff['id'] . " ORDER BY id DESC LIMIT 20")->fetchAll();
        if ($wds) {
            echo '<h3>提现记录</h3>';
            foreach ($wds as $w) {
                $ws = (string)$w['status'];
                $wcl = $ws === 'paid' ? 'ok' : ($ws === 'rejected' ? 'bad' : 'warn');
                $wm = (($w['method'] ?? 'alipay') === 'usdt') ? ('USDT ' . money((float)($w['usdt_amount'] ?? 0)) . ' · ' . (string)($w['usdt_chain'] ?? '')) : '支付宝';
                echo '<div class="orderitem"><div><b>¥' . e(money((float)$w['amount'])) . '</b> <span class="muted small">' . e($wm) . '</span> <span class="pill ' . $wcl . '">' . e(aff_withdraw_status_text($ws)) . '</span>';
                echo '<div class="muted small"><span class="nw">' . e((string)$w['created_at']) . '</span></div></div></div>';
            }
        }
        $ords = db()->query("SELECT * FROM aff_orders WHERE aff_id=" . (int)$aff['id'] . " ORDER BY id DESC LIMIT 30")->fetchAll();
        if ($ords) {
            echo '<h3>成交明细</h3>';
            foreach ($ords as $o) {
                echo '<div class="orderitem"><div><b>' . e((string)$o['order_no']) . '</b>';
                echo '<div class="muted small"><span class="nw">' . e((string)$o['created_at']) . '</span> · 订单金额 ¥' . e(money((float)$o['amount'])) . ' · 提成 ' . e($pct((float)$o['rate'])) . '%</div></div>';
                echo '<div><b style="color:#fff">+¥' . e(money((float)$o['commission'])) . '</b></div></div>';
            }
        }
        echo '<script>function affCopy(b){var i=document.getElementById("afflink");i.select();i.setSelectionRange(0,9999);try{navigator.clipboard.writeText(i.value);}catch(e){document.execCommand("copy");}b.innerText="已复制";setTimeout(function(){b.innerText="复制";},1500);}</script>';
        echo '</div>';
    }, ['no_alerts' => true, 'bare' => !$aff]);
}

elseif ($path === '/query') {
    expire_stale_orders();
    $email = strtolower(trim((string)($_GET['email'] ?? '')));
    if ($email !== '' && !is_admin() && !rate_hit('query:' . login_ip(), 30, 10)) {
        flash('查询太频繁，请 10 分钟后再试', 'err');
        $email = '';
    }
    $rows = [];
    if ($email !== '') {
        $st = db()->prepare("SELECT * FROM orders WHERE LOWER(email)=? AND status<>'expired' ORDER BY id DESC LIMIT 50");
        $st->execute([$email]);
        $rows = $st->fetchAll();
    }
    $paidRows = [];
    $unpaidRows = [];
    foreach ($rows as $r) {
        if (in_array($r['status'], ['paid', 'provisioned'], true)) $paidRows[] = $r;
        else $unpaidRows[] = $r;
    }
    page('我的订阅', function () use ($email, $rows, $paidRows, $unpaidRows) {
        echo '<div class="panel narrow"><h2>查询我的订阅</h2>';
        echo '<form method="get" action="/query"><label>购买时填写的邮箱<input type="email" name="email" required value="' . e($email) . '"></label>';
        echo '<button class="btn" type="submit">查询</button></form>';

        $render = function (array $list) {
            $map = [
                'provisioned' => ['已开通', 'ok'],
                'paid'        => ['已付款', 'ok'],
                'pending'     => ['待付款', 'warn'],
                'failed'      => ['支付失败', 'bad'],
                'refunded'    => ['已退款', 'bad'],
            ];
            foreach ($list as $r) {
                $st = (string)$r['status'];
                [$stTxt, $stCls] = $map[$st] ?? [$st, ''];
                // 已开通：先把真实到期状态算出来，列表里直接能看到
                $expTs = 0; $quotaE = 0.0; $usedE = 0.0; $noExpire = false;
                if ($st === 'provisioned') {
                    $subRow = (int)($r['sub_id'] ?? 0) > 0 ? get_sub((int)$r['sub_id']) : null;
                    if ($subRow) {
                        $expTs  = strtotime((string)$subRow['expire_at']) ?: 0;
                        $quotaE = (float)$subRow['quota_gb'];
                        $usedE  = (float)$subRow['used_gb'];
                    } else {
                        $eff    = single_effective($r);
                        $expTs  = (int)$eff['expire'];
                        $quotaE = (float)$eff['quota'];
                        $usedE  = (float)$eff['used'];
                    }
                    $noExpire = is_no_expire((int)($r['days'] ?? 0));
                    if (!$noExpire && $expTs > 0 && $expTs < time()) { $stTxt = '已到期'; $stCls = 'bad'; }
                }
                echo '<div class="orderitem"><div><b>' . e($r['plan_name']) . '</b> <span class="pill ' . $stCls . '">' . e($stTxt) . '</span>';
                echo ' <span class="nw">· ¥' . e(money((float)$r['amount'])) . '</span>';
                if (!empty($r['region'])) echo ' <span class="nw">· 🌍 ' . e($r['region']) . '</span>';
                echo '<div class="muted small"><span class="nw">' . e($r['created_at']) . '</span> <span class="nw">· ' . e($r['order_no']) . '</span>';
                if ($st === 'pending') {
                    $ts = (strtotime((string)$r['created_at']) ?: time()) + ORDER_TTL;
                    echo ' <span class="nw cdwrap">· 剩余 <span class="cd" data-ts="' . (int)$ts . '">--</span></span>';
                }
                if ($st === 'provisioned') {
                    if ($quotaE > 0 && $usedE >= $quotaE) echo ' <span class="nw" style="color:var(--warn)">· 流量已用尽</span>';
                    if ($noExpire) {
                        echo ' <span class="nw" style="color:var(--muted)">· 不限时</span>';
                    } elseif ($expTs > 0 && $expTs < time()) {
                        echo ' <span class="nw" style="color:var(--bad)">· 已于 ' . e(date('Y-m-d', $expTs)) . ' 到期</span>';
                    } elseif ($expTs > 0) {
                        if ($expTs - time() < 86400) {
                            echo ' <span class="nw" style="color:var(--ok)">· 剩 <span class="cd" data-ts="' . (int)$expTs . '" data-dead="已到期" data-reload="0">--</span></span>';
                        } else {
                            echo ' <span class="nw" style="color:var(--ok)">· 剩 ' . (int)ceil(($expTs - time()) / 86400) . ' 天</span>';
                        }
                        echo ' <span class="nw" style="color:var(--muted)">· ' . e(date('Y-m-d', $expTs)) . ' 到期</span>';
                    }
                }
                echo '</div></div>';
                echo '<div style="display:flex;gap:6px;flex-wrap:wrap">';
                if ($st === 'pending') echo '<a class="btn sm" href="/pay/' . e($r['order_no']) . '">去支付</a>';
                echo '<a class="btn sm' . ($st === 'pending' ? ' ghost' : '') . '" href="/order/' . e($r['order_no']) . '">查看</a>';
                if ($st === 'provisioned' && trim((string)($r['sub_token'] ?? '')) !== '') echo '<a class="btn sm" href="/s/' . e((string)$r['sub_token']) . '">订阅页</a>';
                if (is_admin() && $st === 'provisioned') {
                    $eh = (int)($r['sub_id'] ?? 0) > 0 ? '/admin/subs/' . (int)$r['sub_id'] . '/edit' : '/admin/orders/' . e((string)$r['order_no']) . '/edit';
                    echo '<a class="btn sm ghost" href="' . $eh . '">编辑</a>';
                }
                echo '</div></div>';
            }
        };

        if ($paidRows) {
            echo '<h3 class="qvtitle">已付款</h3>';
            $render($paidRows);
        }
        if ($unpaidRows) {
            echo '<h3 class="qvtitle">未付款</h3>';
            $render($unpaidRows);
        }
        if ($email !== '' && !$rows) echo '<p class="muted">没有找到该邮箱的订单。</p>';
        echo '</div>';
    });
}


elseif ($path === '/qr') {
    $d = (string)($_GET['d'] ?? '');
    $u = base64_decode(strtr($d, '-_', '+/'), true);
    if (!is_string($u) || $u === '' || strlen($u) > 512 || !preg_match('#^https?://#i', $u)) { http_response_code(400); exit; }
    $png = qr_png($u);
    if ($png === '') { http_response_code(404); exit; }
    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=604800, immutable');
    header('Content-Length: ' . strlen($png));
    echo $png;
    exit;
}
/* ================= 后台 ================= */
elseif ($path === '/admin/login') {
    if (!has_admin()) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_check();
            $u = trim((string)($_POST['username'] ?? ''));
            $p = (string)($_POST['password'] ?? '');
            if (strlen($p) < 8) { flash('密码至少 8 位', 'err'); redirect('/admin/login'); }
            set_setting('admin_user', $u);
            set_setting('admin_hash', password_hash($p, PASSWORD_DEFAULT));
            set_setting('admin_epoch', (string)time());
            session_regenerate_id(true);
            $_SESSION['admin'] = $u;
            $_SESSION['admin_epoch'] = (string)setting('admin_epoch');
            flash('管理员创建成功', 'ok');
            redirect('/admin/servers');
        }
        page_head('初始化'); echo '<main class="wrap"><div class="panel narrow"><h2>初始化管理员</h2>';
        alerts();
        echo '<form method="post">' . csrf_field();
        echo '<label>管理员账号<input type="text" name="username" required value="admin"></label>';
        echo '<label>管理员密码（至少 8 位）<input type="password" name="password" required></label>';
        echo '<button class="btn wide">创建并进入</button></form>';
        echo '<p class="muted small center">这是管理员初始化页面。普通用户无需注册，购买后用邮箱查询订阅。</p>';
        echo '</div></main>'; page_foot(); exit;
    }
    $ip = login_ip();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        if (login_fails($ip) >= 5) { flash('尝试次数过多，请 10 分钟后再试', 'err'); redirect('/admin/login'); }
        $u = trim((string)($_POST['username'] ?? ''));
        $p = (string)($_POST['password'] ?? '');
        if ($u === setting('admin_user') && password_verify($p, setting('admin_hash'))) {
            session_regenerate_id(true);
            login_record($ip, true);
            db()->prepare("DELETE FROM login_attempts WHERE ip=?")->execute([$ip]);
            $_SESSION['admin'] = $u;
            $_SESSION['admin_epoch'] = (string)setting('admin_epoch');
            redirect('/admin');
        }
        login_record($ip, false);
        flash('账号或密码错误' . (login_fails($ip) >= 3 ? '（再错 ' . (5 - login_fails($ip)) . ' 次将锁定 10 分钟）' : ''), 'err');
    }
    page_head('管理登录'); echo '<main class="wrap"><div class="panel narrow"><h2>管理登录</h2>';
    alerts();
    echo '<form method="post">' . csrf_field();
    echo '<label>账号<input type="text" name="username" required></label>';
    echo '<label>密码<input type="password" name="password" required></label>';
    echo '<button class="btn wide">登录</button></form>';
    echo '<p class="muted small center">管理员后台。普通用户无需注册，购买后在 <a href="/query">我的订阅</a> 输入邮箱即可查询。</p>';
    echo '</div></main>'; page_foot(); exit;
}

elseif ($path === '/admin/logout') {
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'] ?? '/', $p['domain'] ?? '', (bool)($p['secure'] ?? false), (bool)($p['httponly'] ?? true));
        session_destroy();
    }
    redirect('/admin/login');
}

/* ---------- 概览 / 数据大屏 ---------- */
elseif ($path === '/admin') {
    require_admin();
    if (isset($_GET['sync'])) {
        $t0 = microtime(true);
        $r = pool_sync_all();
        $sg = sync_single_orders();
        try { stats_snapshot(); } catch (Throwable $e) {}
        $err = 0; foreach ($r as $x) $err += count($x['errors'] ?? []);
        flash('同步完成：' . count($r) . ' 个共享池、' . count($sg) . ' 个单地区订单，用时 ' . round(microtime(true) - $t0, 1) . ' 秒' . ($err ? "，{$err} 个错误" : ''));
        redirect('/admin');
    }

    $subs = db()->query("SELECT * FROM subs ORDER BY used_gb DESC")->fetchAll();
    $singles = db()->query("SELECT * FROM orders WHERE status='provisioned' AND note='single' ORDER BY id DESC LIMIT 300")->fetchAll();

    $rows = [];
    $nowTs = time();
    // 一次聚合拿到所有池的账号数，避免每个订阅一次 COUNT
    $accCounts = []; $subUuids = [];
    foreach (db()->query("SELECT sub_id, uuid FROM sub_accounts") as $r) {
        $sid0 = (int)$r['sub_id'];
        $accCounts[$sid0] = ($accCounts[$sid0] ?? 0) + 1;
        $uu0 = strtolower(trim((string)$r['uuid']));
        if ($uu0 !== '') $subUuids[$sid0][] = $uu0;
    }
    foreach ($subs as $sb) {
        $exp = strtotime((string)$sb['expire_at']) ?: 0;
        $n = $accCounts[(int)$sb['id']] ?? 0;
        $rows[] = [
            'kind' => 'pool', 'email' => (string)$sb['email'], 'label' => '全地区',
            'used' => (float)$sb['used_gb'], 'quota' => (float)$sb['quota_gb'],
            'expire' => $exp, 'nodes' => $n, 'status' => (string)$sb['status'],
            'token' => (string)$sb['token'], 'seen' => (string)($sb['last_seen'] ?? ''),
            'edit' => '/admin/subs/' . (int)$sb['id'] . '/edit',
            'uuids' => $subUuids[(int)$sb['id']] ?? [],
        ];
    }
    $uuidIdx = [];
    foreach ($singles as $o) {
        $uk = (string)($o['uuid'] ?? '');
        $base = strtotime((string)($o['paid_at'] ?: $o['created_at'])) ?: 0;
        $exp = trim((string)($o['expire_at'] ?? '')) !== '' ? (strtotime((string)$o['expire_at']) ?: 0)
                                                           : ($base + ((int)$o['days']) * 86400);
        // 同一面板账号（续费）合并成一行：额度累加、已用取最大值
        if ($uk !== '' && isset($uuidIdx[$uk])) {
            $i = $uuidIdx[$uk];
            $rows[$i]['quota'] += (float)$o['traffic_gb'];
            $rows[$i]['used']   = max($rows[$i]['used'], (float)$o['used_gb']);
            if ($exp > $rows[$i]['expire']) $rows[$i]['expire'] = $exp;
            $q = $rows[$i]['quota']; $u2 = $rows[$i]['used'];
            $rows[$i]['status'] = $rows[$i]['expire'] < $nowTs ? 'expired' : ($q > 0 && $u2 >= $q ? 'exhausted' : 'active');
            continue;
        }
        $rows[] = [
            'kind' => 'single', 'email' => (string)$o['email'], 'label' => (string)$o['region'],
            'used' => (float)$o['used_gb'], 'quota' => (float)$o['traffic_gb'],
            'expire' => $exp, 'nodes' => 1,
            'status' => $exp < $nowTs ? 'expired' : ((float)$o['traffic_gb'] > 0 && (float)$o['used_gb'] >= (float)$o['traffic_gb'] ? 'exhausted' : 'active'),
            'token' => (string)($o['sub_token'] ?? ''), 'seen' => (string)($o['last_seen'] ?? ''),
            'edit' => '/admin/orders/' . (string)$o['order_no'] . '/edit',
            'uuids' => $uk !== '' ? [$uk] : [],
        ];
        if ($uk !== '') $uuidIdx[$uk] = count($rows) - 1;
    }
    usort($rows, fn($a, $b) => $b['used'] <=> $a['used']);

    // 同一用户多个套餐：折叠成一行（同一面板账号用量不重复累加，额度相加，到期取最晚）
    $folded = [];
    foreach ($rows as $r) {
        $mk = strtolower(trim((string)$r['email']));
        if ($mk === '') { $folded['_row' . count($folded)] = $r; continue; }
        $uu = array_values(array_unique(array_map('strtolower', (array)($r['uuids'] ?? []))));
        if (!isset($folded[$mk])) {
            $r['uuids'] = $uu; $r['plans'] = 1; $r['labels'] = [(string)$r['label']];
            $folded[$mk] = $r;
            continue;
        }
        $f = &$folded[$mk];
        $overlap = $uu && $f['uuids'] && array_intersect($uu, $f['uuids']);
        if ($overlap) {
            $f['used'] = max((float)$f['used'], (float)$r['used']);   // 同一账号：取较大值
        } else {
            $f['used'] += (float)$r['used'];                          // 不同账号：累加
        }
        $f['quota']  += (float)$r['quota'];
        $f['expire']  = max((int)$f['expire'], (int)$r['expire']);
        if ((string)$r['seen'] > (string)$f['seen']) $f['seen'] = (string)$r['seen'];
        $f['uuids']   = array_values(array_unique(array_merge((array)$f['uuids'], $uu)));
        $f['plans']  += 1;
        $f['labels'][] = (string)$r['label'];
        unset($f);
    }
    foreach ($folded as &$f) {
        if ((int)$f['expire'] < $nowTs) $f['status'] = 'expired';
        elseif ((float)$f['quota'] > 0 && (float)$f['used'] >= (float)$f['quota']) $f['status'] = 'exhausted';
        else $f['status'] = 'active';
        $f['label'] = implode(' · ', array_slice(array_values(array_unique($f['labels'] ?? [(string)$f['label']])), 0, 3));
        $f['multi'] = (int)($f['plans'] ?? 1) > 1;
    }
    unset($f);
    $rows = array_values($folded);
    usort($rows, fn($a, $b) => $b['used'] <=> $a['used']);

    $totalQuota = array_sum(array_column($rows, 'quota'));
    $totalUsed  = array_sum(array_column($rows, 'used'));
    // 按邮箱归并：同一用户可能同时有共享池订阅和单地区订单（同一 UUID），不能按行重复计数
    $byMail = [];
    foreach ($rows as $r) {
        $mk = strtolower(trim((string)$r['email']));
        if ($mk === '') $mk = '_row' . count($byMail);
        $byMail[$mk][] = $r;
    }
    $expiring = 0; $abnormal = 0;
    foreach ($byMail as $list) {
        $allBad = true; $soon = false;
        foreach ($list as $r) {
            if (!in_array($r['status'], ['exhausted', 'expired'], true)) $allBad = false;
            if ($r['expire'] > $nowTs && $r['expire'] < $nowTs + 7 * 86400) $soon = true;
        }
        if ($allBad) $abnormal++;
        if ($soon) $expiring++;
    }
    $usageRate  = $totalQuota > 0 ? $totalUsed / $totalQuota * 100 : 0;

    // 在线（5 分钟内活动过，口径同 Hiddify 面板 ONLINE_WINDOW）：直接读面板实时值，按邮箱去重
    $online = 0;
    try {
        $liveMap  = panel_live_map();
        $seenMail = [];
        if ($liveMap) {
            $cutTs = $nowTs - 300;
            foreach (db()->query("SELECT s.email AS email, a.uuid AS uuid FROM sub_accounts a JOIN subs s ON s.id=a.sub_id") as $r) {
                $v = (string)($liveMap[strtolower((string)$r['uuid'])] ?? '');
                if ($v !== '' && (int)strtotime($v) >= $cutTs) $seenMail[strtolower(trim((string)$r['email']))] = 1;
            }
            foreach (db()->query("SELECT o.email AS email, a.uuid AS uuid FROM order_accounts a JOIN orders o ON o.id=a.order_id") as $r) {
                $v = (string)($liveMap[strtolower((string)$r['uuid'])] ?? '');
                if ($v !== '' && (int)strtotime($v) >= $cutTs) $seenMail[strtolower(trim((string)$r['email']))] = 1;
            }
            $online = count($seenMail);
        }
    } catch (Throwable $e) {}

    // 今日 / 累计
    $today = date('Y-m-d');
    $yday  = date('Y-m-d', $nowTs - 86400);
    $snap = []; $snapStart = [];
    foreach (db()->query("SELECT d, used_gb, start_gb FROM stats_daily") as $r) {
        $snap[(string)$r['d']] = (float)$r['used_gb'];
        $snapStart[(string)$r['d']] = (float)($r['start_gb'] ?? 0);
    }
    $todayBase = $snapStart[$today] ?? ($snap[$yday] ?? 0.0);
    // 今日流量 = 快照口径（与趋势图一致）；页面 totalUsed 是折叠后的口径，两者不能混减
    $usedToday = isset($snap[$today]) ? max(0.0, $snap[$today] - $todayBase) : max(0.0, $totalUsed - $todayBase);
    $revToday = (float)db()->query("SELECT COALESCE(SUM(amount),0) FROM orders WHERE status IN ('paid','provisioned') AND paid_at LIKE " . db()->quote($today . '%'))->fetchColumn()
        + (float)db()->query("SELECT COALESCE(SUM(price),0) FROM aff_upgrades WHERE status='paid' AND paid_at LIKE " . db()->quote($today . '%'))->fetchColumn();
    $revTotal = (float)db()->query("SELECT COALESCE(SUM(amount),0) FROM orders WHERE status IN ('paid','provisioned')")->fetchColumn()
        + (float)db()->query("SELECT COALESCE(SUM(price),0) FROM aff_upgrades WHERE status='paid'")->fetchColumn();
    $ordToday = (int)db()->query("SELECT COUNT(*) FROM orders WHERE status IN ('paid','provisioned') AND paid_at LIKE " . db()->quote($today . '%'))->fetchColumn();

    // 近 14 天流量（按累计差值）
    $chart = [];
    for ($i = 13; $i >= 0; $i--) {
        $d = date('Y-m-d', $nowTs - $i * 86400);
        if ($d === $today) {
            $val = max(0.0, $totalUsed - ($snapStart[$today] ?? 0.0));
        } elseif (isset($snap[$d])) {
            $val = max(0.0, $snap[$d] - ($snapStart[$d] ?? 0.0));
        } else {
            $val = 0.0;
        }
        $chart[] = ['d' => $d, 'v' => $val];
    }
    $peak = max(array_column($chart, 'v'));
    if ($peak <= 0) {
        $chartMax = 1.0;
    } else {
        $pp = pow(10, floor(log10($peak)));
        $nn = $peak / $pp;
        $chartMax = ($nn <= 1 ? 1 : ($nn <= 2 ? 2 : ($nn <= 5 ? 5 : 10))) * $pp;
    }

    // 服务器
    $servers = all_servers();
    $srvStats = [];
    foreach ($servers as $sv) {
        $sid = (int)$sv['id'];
        // 同一面板账号可能对应多张续费订单，按 uuid 去重
        $accN = (int)db()->query("SELECT COUNT(DISTINCT uuid) FROM sub_accounts WHERE server_id={$sid} AND uuid<>''")->fetchColumn()
              + (int)db()->query("SELECT COUNT(DISTINCT uuid) FROM order_accounts WHERE server_id={$sid} AND uuid<>''")->fetchColumn();
        $srvStats[] = ['srv' => $sv, 'acc' => $accN];
    }

    expire_stale_orders();
    $rcO = db()->query("SELECT * FROM orders ORDER BY id DESC LIMIT 5")->fetchAll();
    $rcU = db()->query("SELECT u.*, COALESCE(a.email,'') AS email FROM aff_upgrades u LEFT JOIN affiliates a ON a.id=u.aff_id ORDER BY u.id DESC LIMIT 5")->fetchAll();
    $recent = [];
    foreach ($rcO as $o) $recent[] = ['k' => 'o', 'ts' => (string)$o['created_at'], 'o' => $o];
    foreach ($rcU as $u) $recent[] = ['k' => 'u', 'ts' => (string)$u['created_at'], 'u' => $u];
    usort($recent, function ($x, $y) { return strcmp($y['ts'], $x['ts']); });
    $recent = array_slice($recent, 0, 5);

    page('概览', function () use ($rows, $totalQuota, $totalUsed, $expiring, $abnormal, $usageRate, $nowTs,
            $online, $usedToday, $revToday, $revTotal, $ordToday, $chart, $chartMax, $srvStats, $recent, $today) {
        echo '<style>@media(min-width:900px){.dashpage{max-width:1280px}}</style>';
        echo '<div class="actions" style="justify-content:space-between;align-items:center">';
        echo '<h2 style="margin:0">概览</h2>';
        echo '<div class="actions" style="margin:0"><a class="btn sm" href="/admin?sync=1">立即同步</a></div></div>';
        echo '<p class="muted small">每分钟自动同步用量；更新于 ' . date('Y-m-d H:i:s') . '</p>';


        /* KPI */
        echo '<div class="kpis">';
        $tvU  = explode(' ', gb_text($usedToday), 2);
        $tvA  = explode(' ', gb_text($totalUsed), 2);
        $kpis = [
            ['用户总数', count(array_unique(array_column($rows, 'email'))), '人', '', '/admin/users'],
            ['在线用户', $online, '人', $online ? 'ok' : '', '/admin/users?state=online'],
            ['今日流量', $tvU[0], $tvU[1] ?? 'GB', '', '/admin/users'],
            ['累计流量', $tvA[0], $tvA[1] ?? 'GB', '', '/admin/users'],
            ['今日收入', '¥' . number_format($revToday, 2), '', $revToday > 0 ? 'ok' : '', '/admin/orders'],
            ['累计收入', '¥' . number_format($revTotal, 2), '', '', '/admin/orders'],
        ];
        foreach ($kpis as $k) {
            $kcls = trim('kpi ' . $k[3]);
            $kinner = '<div class="lbl">' . e($k[0]) . '</div><div class="big">' . e((string)$k[1]) . '<em>' . e($k[2]) . '</em></div>';
            if (!empty($k[4])) {
                echo '<a class="' . $kcls . '" href="' . e($k[4]) . '">' . $kinner . '</a>';
            } else {
                echo '<div class="' . $kcls . '">' . $kinner . '</div>';
            }
        }
        echo '</div>';

        /* 流量池 */
        echo '<div class="panel dashpanel"><div class="paneltop"><h3>流量池</h3><span class="muted small">' . pct_text($usageRate) . ' 已用</span></div>';
        echo '<div class="progress big"><i class="' . ($usageRate >= 90 ? 'bad' : ($usageRate >= 75 ? 'warn' : '')) . '" style="width:' . pct_width($usageRate) . '"></i></div>';
        $poolItems = [
            ['总配额', gb_html($totalQuota), '', '/admin/users'],
            ['已用', gb_html($totalUsed), '', '/admin/users'],
            ['剩余', gb_html(max(0, $totalQuota - $totalUsed)), '', '/admin/users'],
            ['7 天内到期', $expiring . ' 人', $expiring ? 'warn' : '', '/admin/users?state=expiring'],
            ['异常/停用', $abnormal . ' 人', $abnormal ? 'bad' : '', '/admin/users?state=abnormal'],
        ];
        echo '<div class="poolrow">';
        foreach ($poolItems as $it) {
            echo '<a class="poolitem" href="' . e($it[3]) . '"><span>' . e($it[0]) . '</span><b class="' . $it[2] . '">' . $it[1] . '</b></a>';
        }
        echo '</div></div></div>';

        /* 网站流量（百度统计 API；未接上时显示站内统计兜底） */
        $tj = tj_overview();
        $stToday = stats_day(date('Y-m-d'));
        $stYest  = stats_day(date('Y-m-d', strtotime('-1 day')));
        $fmtAvg = function (int $sec): string {
            if ($sec <= 0) return '--';
            return floor($sec / 60) . '分' . ($sec % 60) . '秒';
        };
        echo '<div class="panel dashpanel" style="padding:10px 16px;margin:0 0 10px">';
        echo '<div style="display:flex;flex-wrap:wrap;gap:4px 18px;align-items:center;font-size:12px;line-height:1.6">';
        if (!empty($tj['ok'])) {
            $td = $tj['data']['today'] ?? null;
            $yd = $tj['data']['yesterday'] ?? null;
            echo '<b style="font-size:13px">网站流量</b><span class="pill ok">百度统计</span>';
            if (is_array($td)) {
                echo '<span>今日 <b>' . (int)$td['pv'] . '</b> PV · <b>' . (int)$td['uv'] . '</b> UV · <b>' . (int)$td['ip'] . '</b> IP · 跳出率 <b>' . ($td['pv'] > 0 ? e((string)round((float)$td['bounce'], 1) . '%') : '--') . '</b> · 平均 <b>' . e($fmtAvg((int)$td['avg'])) . '</b></span>';
            } else {
                echo '<span class="muted">今日暂无数据（百度统计按天延迟，稍后再看）</span>';
            }
            if (is_array($yd)) {
                echo '<span class="muted small">昨日 ' . (int)$yd['pv'] . ' PV · ' . (int)$yd['uv'] . ' UV · ' . (int)$yd['ip'] . ' IP</span>';
            }
            echo '<a class="muted small" href="/admin/settings#tj" style="margin-left:auto">百度统计设置 →</a>';
        } else {
            echo '<b style="font-size:13px">网站流量</b><span class="pill warn">站内统计</span>';
            echo '<span>今日 <b>' . (int)$stToday['pv'] . '</b> PV · <b>' . (int)$stToday['uv'] . '</b> UV · <b>' . (int)$stToday['ip'] . '</b> IP · 跳出率 <b>' . ($stToday['sess'] > 0 ? e((string)$stToday['bounce'] . '%') : '--') . '</b> · 平均 <b>' . e($fmtAvg((int)$stToday['avg'])) . '</b></span>';
            echo '<span class="muted small">昨日 ' . (int)$stYest['pv'] . ' PV · ' . (int)$stYest['uv'] . ' UV · ' . (int)$stYest['ip'] . ' IP</span>';
            echo '<span class="muted small">百度统计：' . e((string)($tj['msg'] ?? '未接上')) . ' · <a href="/admin/settings#tj">去配置百度统计</a></span>';
        }
        echo '</div></div>';

        /* 趋势 */
        echo '<div class="panel dashpanel"><div class="paneltop"><h3>近 14 天流量</h3><span class="muted small">单位 GB</span></div>';
        echo '<div class="chart">';
        foreach ($chart as $c) {
            $h = $c['v'] > 0 ? max(3, round($c['v'] / $chartMax * 100)) : 0;
            $isToday = $c['d'] === $today;
            echo '<div class="cbar' . ($isToday ? ' today' : '') . '" title="' . e($c['d']) . '：' . gb_text($c['v']) . '">';
            if ($c['v'] > 0) {
                $lbl = rtrim(rtrim(number_format($c['v'], 2, '.', ''), '0'), '.');
                echo '<em style="bottom:calc(' . $h . '% + 3px)">' . e($lbl) . '</em>';
            }
            echo '<i style="height:' . $h . '%"></i>';
            echo '<span>' . e(substr($c['d'], 5)) . '</span></div>';
        }
        echo '</div>';
        if ($chartMax <= 0.001) echo '<p class="muted small center" style="margin:6px 0 0">还没有历史数据，同步几天后这里会出现趋势。</p>';
        echo '</div>';

        /* 服务器 + 最近订单 */
        echo '<div class="dash2col' . ($srvStats ? '' : ' solo') . '">';
        if ($srvStats) {
            echo '<div class="panel dashpanel"><div class="paneltop"><h3>服务器</h3><a class="muted small" href="/admin/servers">管理</a></div>';
            foreach ($srvStats as $x) {
                $sv = $x['srv'];
                $st = $sv['last_status'] === 'ok' ? ['正常', 'ok'] : ($sv['last_status'] === 'fail' ? ['异常', 'bad'] : ['未检测', '']);
                echo '<div class="srvline"><div><b>' . e(server_region($sv)) . '</b><div class="muted small">' . e($sv['name']) . '</div></div>';
                echo '<div class="srvmeta"><span class="pill ' . $st[1] . '">' . $st[0] . '</span><span class="muted small">' . $x['acc'] . ' 个账号</span></div></div>';
            }
            echo '</div>';
        }

        echo '<div class="panel dashpanel"><div class="paneltop"><h3>最近订单</h3><a class="muted small" href="/admin/orders">全部</a></div>';
        if (!$recent) echo '<p class="muted small">暂无订单。</p>';
        foreach ($recent as $it) {
            if ($it['k'] === 'u') {
                $u = $it['u'];
                $ust = ['pending' => ['待付款', 'pending'], 'paid' => ['已支付', 'provisioned'], 'cancelled' => ['已取消', 'failed']][$u['status']] ?? [(string)$u['status'], ''];
                echo '<div class="ordline"><div><b>' . e((string)$u['email']) . '</b> <span class="pill">提成升级 → ' . e(rtrim(rtrim(money((float)$u['rate']), '0'), '.')) . '%</span><div class="muted small mono">' . e((string)$u['upgrade_no']) . '</div></div>';
                echo '<div class="srvmeta"><b>¥' . e(money((float)$u['price'])) . '</b><span class="pill ' . e($ust[1]) . '">' . e($ust[0]) . '</span><span class="muted small">' . e(ago_text((string)$u['created_at'])) . '</span><a class="btn xs ghost" href="/admin/promo?aff=' . (int)$u['aff_id'] . '">推广员</a></div></div>';
                continue;
            }
            $o = $it['o'];
            echo '<div class="ordline"><div><b>' . e($o['email']) . '</b><div class="muted small mono">' . e($o['order_no']) . '</div></div>';
            $eh = (int)($o['sub_id'] ?? 0) > 0 ? '/admin/subs/' . (int)$o['sub_id'] . '/edit' : '/admin/orders/' . e((string)$o['order_no']) . '/edit';
            echo '<div class="srvmeta"><b>¥' . e(money((float)$o['amount'])) . '</b><span class="muted small">' . e(ago_text((string)$o['created_at'])) . '</span><a class="btn xs ghost" href="' . $eh . '">编辑</a></div></div>';
        }
        echo '</div></div>';

        /* 用户列表 */
        echo '<div class="panel dashpanel" style="padding:18px"><div class="paneltop"><h3>用户</h3><span class="muted small">按已用流量排序</span></div>';
        echo '<table class="dashtable"><tr><th>用户</th><th>类型</th><th style="min-width:200px">已用 / 总量</th><th>到期</th><th>剩余</th><th>最近使用</th><th>状态</th><th>操作</th></tr>';
        foreach ($rows as $r) {
            $pct = $r['quota'] > 0 ? min(100, $r['used'] / $r['quota'] * 100) : 0;
            $barCls = $pct >= 95 ? 'bad' : ($pct >= 75 ? 'warn' : 'ok');
            $days = (int)floor(($r['expire'] - $nowTs) / 86400);
            $expTxt = expire_label($r['expire']);
            $leftTxt = $expTxt === '不限时' ? '不限时' : ($days >= 0 ? ($days . ' 天') : '已过期');
            $leftCls = $expTxt === '不限时' ? '' : ($days < 0 ? 'bad' : ($days <= 7 ? 'warn' : ''));
            $stMap = ['active' => ['正常', 'ok'], 'exhausted' => ['流量用尽', 'bad'], 'expired' => ['已到期', 'bad']];
            [$stTxt, $stCls] = $stMap[$r['status']] ?? [$r['status'], ''];
            $mailUrl = trim((string)$r['email']) !== '' ? '/admin/users/' . rawurlencode((string)$r['email']) : '/admin/users';
            echo '<tr><td><a href="' . e($mailUrl) . '"><b>' . e($r['email']) . '</b></a></td>';
            echo '<td><span class="pill">' . e($r['label']) . '</span>';
            if (!empty($r['multi'])) echo ' <span class="muted small">' . (int)$r['plans'] . ' 个套餐</span>';
            echo '</td>';
            echo '<td><div class="mrow"><span>' . e(gb_text($r['used'])) . ' / ' . ($r['quota'] > 0 ? e(gb_text($r['quota'])) : '不限量') . '</span><span class="muted small">' . pct_text($pct) . '</span></div>';
            echo '<div class="progress"><i class="' . $barCls . '" style="width:' . pct_width($pct) . '"></i></div></td>';
            echo '<td class="small">' . e($expTxt) . '</td>';
            echo '<td class="small ' . $leftCls . '">' . e($leftTxt) . '</td>';
            echo '<td class="small">' . e(seen_text((string)$r['seen'])) . '</td>';
            echo '<td><span class="pill ' . $stCls . '">' . e($stTxt) . '</span></td>';
            echo '<td><div style="display:flex;gap:6px;flex-wrap:wrap">';
            if (!empty($r['multi'])) {
                echo '<a class="btn xs" href="' . e($mailUrl) . '">详情</a>';
            } else {
                if ($r['token'] !== '') echo '<a class="btn xs ghost" target="_blank" href="/s/' . e($r['token']) . '">查看</a>';
                echo '<a class="btn xs" href="' . e($r['edit']) . '">编辑</a>';
            }
            echo '</div></td></tr>';
        }
        if (!$rows) echo '<tr><td colspan="8" class="center muted">还没有订阅数据，卖出第一单后这里会自动出现</td></tr>';
        echo '</table></div>';
    });
}

elseif ($path === '/admin/dashboard') {
    require_admin();
    redirect('/admin');
}

/* ---------- 服务器管理 ---------- */
elseif (preg_match('#^/admin/servers/(\d+)/edit$#', $path, $m)) {
    require_admin();
    $srv = get_server((int)$m[1]);
    if (!$srv) { http_response_code(404); exit('服务器不存在'); }
    page('编辑服务器', function () use ($srv) {
        echo '<div class="actions" style="justify-content:space-between;align-items:center"><h2 style="margin:0">编辑服务器 #' . (int)$srv['id'] . '</h2><a class="btn ghost sm" href="/admin/servers">返回列表</a></div>';
        server_edit_form($srv, '/admin/servers');
    });
}

elseif ($path === '/admin/servers') {
    require_admin();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $act = (string)($_POST['act'] ?? '');
        if ($act === 'add' || $act === 'edit') {
            $id = (int)($_POST['id'] ?? 0);
            $url = trim((string)($_POST['admin_url'] ?? ''));
            $pw  = (string)($_POST['password'] ?? '');
            $name = trim((string)($_POST['name'] ?? ''));
            $region = trim((string)($_POST['region'] ?? ''));
            $sort = (int)($_POST['sort'] ?? 0);
            $enabled = isset($_POST['enabled']) ? 1 : 0;
            [$b, $p, $u] = HiddifyPanel::parseAdminUrl($url);
            if ($b === '') { flash('管理员地址格式不正确', 'err'); redirect('/admin/servers'); }

            if ($act === 'add') {
                $st = db()->prepare("INSERT INTO servers (name,admin_url,password,region,enabled,sort) VALUES (?,?,?,?,?,?)");
                $st->execute([$name, $url, secret_encrypt($pw), $region, $enabled, $sort]);
                $sid = (int)db()->lastInsertId();
            } else {
                $old = get_server($id);
                if (!$old) { flash('服务器不存在', 'err'); redirect('/admin/servers'); }
                $st = db()->prepare("UPDATE servers SET name=?,admin_url=?,password=?,region=?,enabled=?,sort=? WHERE id=?");
                $st->execute([$name !== '' ? $name : $old['name'], $url, $pw !== '' ? secret_encrypt($pw) : $old['password'], $region, $enabled, $sort, $id]);
                $sid = $id;
            }
            @unlink(DATA_DIR . '/panel_' . $sid . '.cookie');
            // 面板时区：留空自动探测，填了按小时换算
            set_setting('server_tz_h_' . $sid, trim((string)($_POST['tz_offset_h'] ?? '')));
            set_setting('tz_delta_at_' . $sid, '0');
            unset($GLOBALS['__panel_tz'][$sid]);

            // 自动检测地区（未手动填写时）
            if ($region === '') {
                $d = detect_region($url);
                if ($d['ok']) {
                    db()->prepare("UPDATE servers SET region_auto=?, country_code=?, city=? WHERE id=?")
                        ->execute([$d['region'], $d['code'], $d['city'], $sid]);
                    if ($name === '') {
                        $auto = $d['region'] . ($d['city'] !== '' ? '-' . $d['city'] : '');
                        db()->prepare("UPDATE servers SET name=? WHERE id=?")->execute([$auto, $sid]);
                    }
                }
            }
        } elseif ($act === 'del') {
            $id = (int)$_POST['id'];
            db()->prepare("DELETE FROM servers WHERE id=?")->execute([$id]);
            @unlink(DATA_DIR . '/panel_' . $id . '.cookie');
        } elseif ($act === 'toggle') {
            db()->prepare("UPDATE servers SET enabled=1-enabled WHERE id=?")->execute([(int)$_POST['id']]);
        }
        flash('已保存');
        redirect('/admin/servers');
    }

    if (isset($_GET['detect'])) {
        $s = get_server((int)$_GET['detect']);
        if ($s) {
            $d = detect_region($s['admin_url']);
            if ($d['ok']) {
                db()->prepare("UPDATE servers SET region_auto=?, country_code=?, city=? WHERE id=?")
                    ->execute([$d['region'], $d['code'], $d['city'], $s['id']]);
                flash('检测到地区：' . $d['region'] . ($d['city'] !== '' ? ' · ' . $d['city'] : ''));
            } else flash('检测失败：' . ($d['msg'] ?? ''), 'err');
        }
        redirect('/admin/servers');
    }

    if (isset($_GET['test'])) {
        $s = get_server((int)$_GET['test']);
        if ($s) {
            try {
                $r = HiddifyPanel::forServer($s)->test();
                db()->prepare("UPDATE servers SET last_status='ok', last_check=?, last_error='', sub_base=? WHERE id=?")
                    ->execute([now(), $r['sub_base'], $s['id']]);
                flash('连接成功：' . $r['name'] . '（' . $r['mode'] . '）' . "\n" . '订阅路径：' . $r['sub_base']);
            } catch (Throwable $e) {
                db()->prepare("UPDATE servers SET last_status='fail', last_check=?, last_error=? WHERE id=?")
                    ->execute([now(), mb_substr($e->getMessage(), 0, 500), $s['id']]);
                flash('连接失败：' . $e->getMessage(), 'err');
            }
        }
        redirect('/admin/servers');
    }

    $servers = all_servers();
    $sq = trim((string)($_GET['q'] ?? ''));
    $sst = (string)($_GET['st'] ?? '');
    if ($sq !== '' || $sst !== '') {
        $servers = array_values(array_filter($servers, function ($s) use ($sq, $sst) {
            if ($sq !== '') {
                $hay = strtolower(server_region($s) . ' ' . ($s['name'] ?? '') . ' ' . ($s['city'] ?? '') . ' ' . ($s['country_code'] ?? '') . ' ' . ($s['admin_url'] ?? ''));
                if (strpos($hay, strtolower($sq)) === false) return false;
            }
            if ($sst === 'ok')     return ($s['last_status'] ?? '') === 'ok';
            if ($sst === 'fail')   return ($s['last_status'] ?? '') === 'fail';
            if ($sst === 'none')   return ($s['last_status'] ?? '') === '';
            if ($sst === 'off')    return (int)($s['enabled'] ?? 0) === 0;
            return true;
        }));
    }
    if (isset($_GET['edit'])) redirect('/admin/servers/' . (int)$_GET['edit'] . '/edit');
    page('服务器管理', function () use ($servers, $sq, $sst) {
        echo '<h2>服务器管理</h2>';
        echo '<form method="get" action="/admin/servers" class="panel filterbar cols2">';
        echo '<label>关键词<input type="text" name="q" value="' . e($sq) . '" placeholder="地区 / 名称 / 城市 / 域名"></label>';
        echo '<label>状态<select name="st" data-nice><option value="">全部状态</option>';
        foreach (['ok' => '正常', 'fail' => '异常', 'none' => '未检测', 'off' => '已下架'] as $k => $v) {
            echo '<option value="' . $k . '"' . ($sst === $k ? ' selected' : '') . '>' . $v . '</option>';
        }
        echo '</select></label>';
        echo '<div class="actions"><button class="btn">筛选</button><a class="btn ghost" href="/admin/servers">重置</a></div></form>';
        echo '<p class="muted small">共 ' . count($servers) . ' 台服务器。</p>';
        echo '<div class="alert warn small">添加方式：复制 Hiddify 后台完整登录链接（含 UUID）+ 密码，例如 https://域名/后台路径/xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx</div>';
        if ($servers) echo '<table><tr><th>ID</th><th>地区</th><th>名称</th><th>地址</th><th>状态</th><th>操作</th></tr>';
        foreach ($servers as $s) {
            $host = parse_url($s['admin_url'], PHP_URL_HOST) ?: '';
            $statusTxt = $s['last_status'] === 'ok' ? '<span class="tag provisioned">正常</span>'
                : ($s['last_status'] === 'fail' ? '<span class="tag failed">异常</span>' : '<span class="tag">未检测</span>');
            echo '<tr><td>' . (int)$s['id'] . '</td>';
            echo '<td><b>🌍 ' . e(server_region($s)) . '</b>' . (server_city($s) !== '' ? '<div class="small muted">' . e(server_city($s)) . ($s['country_code'] !== '' ? ' · ' . e($s['country_code']) : '') . '</div>' : '') . '</td>';
            echo '<td>' . e($s['name']) . '</td><td class="mono">' . e($host) . '</td>';
            echo '<td>' . $statusTxt . ((int)$s['enabled'] ? '' : ' <span class="tag">已下架</span>') . '</td><td>';
            echo '<a class="btn xs ghost" href="/admin/servers?test=' . (int)$s['id'] . '">测试</a> ';
            echo '<a class="btn xs ghost" href="/admin/servers?detect=' . (int)$s['id'] . '">检测地区</a> ';
            echo '<a class="btn xs ghost" href="/admin/servers/' . (int)$s['id'] . '/edit">编辑</a> ';
            echo '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="' . (int)$s['id'] . '"><button class="btn xs">上/下架</button></form> ';
            echo '<form method="post" class="inline" data-confirm="确定删除这台服务器？">' . csrf_field() . '<input type="hidden" name="act" value="del"><input type="hidden" name="id" value="' . (int)$s['id'] . '"><button class="btn xs danger">删除</button></form>';
            echo '</td></tr>';
        }
        if ($servers) echo '</table>';

        server_edit_form(null);
    });
}

elseif ($path === '/admin/subs') {
    // 旧地址兼容
    redirect('/admin/users');
}

elseif ($path === '/admin/users/live') {
    require_admin();
    header('Content-Type: application/json; charset=utf-8');
    $live = panel_live_map();
    $map  = [];
    foreach (db()->query("SELECT s.email AS email, a.uuid AS uuid FROM sub_accounts a JOIN subs s ON s.id=a.sub_id") as $r) {
        $k = strtolower(trim((string)$r['email']));
        if ($k !== '') $map[$k][] = strtolower((string)$r['uuid']);
    }
    foreach (db()->query("SELECT o.email AS email, a.uuid AS uuid FROM order_accounts a JOIN orders o ON o.id=a.order_id") as $r) {
        $k = strtolower(trim((string)$r['email']));
        if ($k !== '') $map[$k][] = strtolower((string)$r['uuid']);
    }
    $cut = time() - 300;
    $out = [];
    foreach ($map as $email => $uuids) {
        $best = ''; $bestTs = 0;
        foreach (array_unique($uuids) as $uu) {
            $v = (string)($live[$uu] ?? '');
            $t = $v !== '' ? (int)strtotime($v) : 0;
            if ($t > $bestTs) { $bestTs = $t; $best = $v; }
        }
        $out[$email] = ['o' => ($bestTs > 0 && $bestTs >= $cut) ? 1 : 0, 'ago' => $best !== '' ? (($bestTs >= $cut) ? '在线' : ago_text($best)) : '从未'];
    }
    echo json_encode($out, JSON_UNESCAPED_UNICODE);
    exit;
}
elseif ($path === '/admin/users') {
    require_admin();
    expire_stale_orders();
    if (isset($_GET['sync'])) {
        $r = pool_sync((int)$_GET['sync']);
        flash('同步完成：已用 ' . gb_text($r['used'] ?? 0) . ' / ' . gb_text($r['quota'] ?? 0)
            . (empty($r['errors']) ? '' : '；错误：' . implode(' | ', $r['errors'])));
        redirect('/admin/users');
    }
    if (isset($_GET['syncall'])) {
        $all = pool_sync_all();
        $errs = 0; foreach ($all as $x) $errs += count($x['errors'] ?? []);
        flash('已同步 ' . count($all) . ' 个订阅' . ($errs ? "，{$errs} 个错误" : ''));
        redirect('/admin/users');
    }

    // 按邮箱聚合：全地区订阅 + 单地区订单
    $subs   = db()->query("SELECT * FROM subs ORDER BY id DESC")->fetchAll();
    $orders = db()->query("SELECT * FROM orders WHERE status='provisioned' ORDER BY id DESC")->fetchAll();
    $users  = [];
    $keyOf  = function ($email) { return strtolower(trim((string)$email)); };
    foreach ($subs as $sb) {
        $k = $keyOf($sb['email']);
        if (!isset($users[$k])) $users[$k] = ['email' => $sb['email'], 'pools' => [], 'singles' => []];
        $users[$k]['pools'][] = $sb;
    }
    foreach ($orders as $o) {
        if ((string)($o['note'] ?? '') !== 'single') continue;
        $k = $keyOf($o['email']);
        if (!isset($users[$k])) $users[$k] = ['email' => $o['email'], 'pools' => [], 'singles' => []];
        $users[$k]['singles'][] = $o;
    }
    foreach ($users as &$u) {
        $used = 0.0; $quota = 0.0; $exp = ''; $seen = '';
        $seenUuid = [];
        $uuids = [];
        foreach ($u['pools'] as $sb) {
            $used  += (float)$sb['used_gb'];
            $quota += (float)$sb['quota_gb'];
            $exp    = max($exp, (string)$sb['expire_at']);
            $seen   = max($seen, (string)($sb['last_seen'] ?? ''));
            foreach (sub_accounts((int)$sb['id']) as $a) {
                $x = strtolower((string)($a['uuid'] ?? ''));
                if ($x !== '') $uuids[$x] = true;
            }
        }
        foreach ($u['singles'] as $o) {
            $uk = (string)($o['uuid'] ?? '');
            if ($uk !== '') $uuids[strtolower($uk)] = true;
            if ($uk === '' || !isset($seenUuid[$uk])) $used += (float)$o['used_gb'];
            if ($uk !== '') $seenUuid[$uk] = true;
            $quota += (float)$o['traffic_gb'];
            $e = trim((string)($o['expire_at'] ?? ''));
            if ($e === '') {
                $base = strtotime((string)($o['paid_at'] ?: $o['created_at'])) ?: time();
                $e = date('Y-m-d H:i:s', $base + ((int)$o['days']) * 86400);
            }
            $exp  = max($exp, $e);
            $seen = max($seen, (string)($o['last_seen'] ?? ''));
        }
        $u['used'] = $used; $u['quota'] = $quota; $u['expire'] = $exp; $u['seen'] = $seen;
        $u['uuids'] = array_keys($uuids);
    }
    unset($u);
    usort($users, function ($a, $b) { return $b['used'] <=> $a['used']; });

    // 打开页面直接读面板实时在线（先算，筛选「在线」要用）
    try { $liveMap = panel_live_map(); } catch (Throwable $e) { $liveMap = []; }
    $onlineSinceTs = time() - 300;
    foreach ($users as &$u) {
        if ($liveMap) {
            foreach (($u['uuids'] ?? []) as $uu) {
                $lv = (string)($liveMap[$uu] ?? '');
                if ($lv !== '' && $lv > (string)$u['seen']) $u['seen'] = $lv;
            }
        }
        $u['online'] = $u['seen'] !== '' && (strtotime((string)$u['seen']) ?: 0) >= $onlineSinceTs;
    }
    unset($u);

    // 筛选
    $q     = trim((string)($_GET['q'] ?? ''));
    $type  = (string)($_GET['type'] ?? '');
    $state = (string)($_GET['state'] ?? '');
    $nowTs = time();
    $filtered = [];
    foreach ($users as $u) {
        if ($q !== '' && stripos((string)$u['email'], $q) === false) continue;
        $hasPool   = !empty($u['pools']);
        $hasSingle = !empty($u['singles']);
        if ($type === 'pool' && !$hasPool) continue;
        if ($type === 'single' && !$hasSingle) continue;
        $expTs = strtotime((string)$u['expire']) ?: 0;
        $isExp = $expTs > 0 && $expTs < $nowTs;
        $isExh = $u['quota'] > 0 && $u['used'] >= $u['quota'];
        if ($state === 'active' && ($isExp || $isExh)) continue;
        if ($state === 'expired' && !$isExp) continue;
        if ($state === 'exhausted' && !$isExh) continue;
        if ($state === 'online' && empty($u['online'])) continue;
        if ($state === 'expiring' && !($expTs > $nowTs && $expTs < $nowTs + 7 * 86400)) continue;
        if ($state === 'abnormal' && !($isExp || $isExh)) continue;
        $filtered[] = $u;
    }
    $users = $filtered;

    page('用户', function () use ($users, $q, $type, $state) {
        echo '<div class="actions" style="justify-content:space-between;align-items:center">';
        echo '<h2 style="margin:0">用户</h2>';
        echo '<div class="actions" style="margin:0"><a class="btn" href="/admin/subs/new">添加用户</a><a class="btn ghost" href="/admin/users?syncall=1">全部立即同步</a></div></div>';
        echo '<p class="muted small">同一邮箱的全地区订阅和单地区订阅会归到一个用户名下。点「查看」看该用户的全部套餐。</p>';
        echo '<form method="get" action="/admin/users" class="panel filterbar cols3">';
        echo '<label>关键词<input type="text" name="q" value="' . e($q) . '" placeholder="邮箱（支持部分匹配）"></label>';
        echo '<label>类型<select name="type" data-nice><option value="">全部类型</option>';
        echo '<option value="pool"' . ($type === 'pool' ? ' selected' : '') . '>全地区</option>';
        echo '<option value="single"' . ($type === 'single' ? ' selected' : '') . '>单地区</option>';
        echo '</select></label>';
        echo '<label>状态<select name="state" data-nice><option value="">全部状态</option>';
        echo '<option value="active"' . ($state === 'active' ? ' selected' : '') . '>正常</option>';
        echo '<option value="expired"' . ($state === 'expired' ? ' selected' : '') . '>已到期</option>';
        echo '<option value="exhausted"' . ($state === 'exhausted' ? ' selected' : '') . '>流量用尽</option>';
        echo '<option value="online"' . ($state === 'online' ? ' selected' : '') . '>在线</option>';
        echo '<option value="expiring"' . ($state === 'expiring' ? ' selected' : '') . '>7 天内到期</option>';
        echo '<option value="abnormal"' . ($state === 'abnormal' ? ' selected' : '') . '>异常/停用</option>';
        echo '</select></label>';
        echo '<div class="actions"><button class="btn">筛选</button><a class="btn ghost" href="/admin/users">重置</a></div>';
        echo '</form>';
        echo '<p class="muted small">共 ' . count($users) . ' 位用户。</p>';
        if (!$users) { echo '<div class="panel"><p class="muted">没有符合条件的用户。带筛选条件时点「重置」看全部。</p></div>'; return; }
        echo '<table><tr><th>用户</th><th>状态</th><th>类型</th><th>已用 / 总量</th><th>到期</th><th>最近使用</th><th>操作</th></tr>';
        foreach ($users as $u) {
            $pct = $u['quota'] > 0 ? $u['used'] / $u['quota'] * 100 : 0;
            $fresh = $u['expire'] !== '' && strtotime($u['expire']) < time();
            $isOnline = !empty($u['online']);
            echo '<tr data-u="' . e(strtolower((string)$u['email'])) . '"><td><a href="/admin/users/' . rawurlencode((string)$u['email']) . '"><b>' . e($u['email']) . '</b></a></td>';
            echo '<td class="stcell">' . ($isOnline ? '<span class="pill ok">在线</span>' : '<span class="pill">离线</span>') . '</td>';
            echo '<td>';
            if ($u['pools']) echo '<span class="pill t-all">全地区' . (count($u['pools']) > 1 ? '×' . count($u['pools']) : '') . '</span> ';
            if ($u['singles']) echo '<span class="pill t-single">单地区×' . count($u['singles']) . '</span>';
            echo '</td>';
            echo '<td>' . e(gb_text($u['used'])) . ' / ' . ($u['quota'] > 0 ? e(gb_text($u['quota'])) . ' <span class="muted small">(' . pct_text($pct) . ')</span>' : '不限量');
            echo '<div class="progress"><i class="' . ($pct >= 95 ? 'bad' : ($pct >= 75 ? 'warn' : 'ok')) . '" style="width:' . pct_width($pct) . '"></i></div></td>';
            echo '<td class="small">' . e(expire_label(strtotime($u['expire']))) . ($fresh ? ' <span class="pill bad">已过期</span>' : '') . '</td>';
            echo '<td class="small seencell">' . e($isOnline ? '在线' : ago_text($u['seen'])) . '</td>';
            echo '<td><a class="btn xs" href="/admin/users/' . rawurlencode($u['email']) . '">查看</a></td></tr>';
        }
        echo '</table>';
        echo '<script>(function(){var rows=function(){return [].slice.call(document.querySelectorAll("tr[data-u]"));};'
           . 'setInterval(function(){fetch("/admin/users/live",{headers:{"Accept":"application/json"},credentials:"same-origin"})'
           . '.then(function(r){return r.json();}).then(function(d){rows().forEach(function(tr){var v=d[tr.getAttribute("data-u")];if(!v)return;'
           . 'var st=tr.querySelector(".stcell"),sc=tr.querySelector(".seencell");'
           . 'if(st)st.innerHTML=v.o?"<span class=\"pill ok\">在线</span>":"<span class=\"pill\">离线</span>";'
           . 'if(sc)sc.textContent=v.ago;});}).catch(function(){});},15000);})();</script>';
    });
}

elseif (preg_match('#^/admin/users/([^/]+)/add-traffic$#', $path, $m) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_admin();
    csrf_check();
    $email = urldecode($m[1]);
    $r = admin_add_traffic($email, (float)($_POST['gb'] ?? 0));
    flash(!empty($r['ok']) ? $r['msg'] : '加量失败：' . (string)($r['msg'] ?? ''), !empty($r['ok']) ? 'ok' : 'err');
    redirect('/admin/users/' . rawurlencode($email));
}

elseif (preg_match('#^/admin/users/([^/]+)$#', $path, $m)) {
    require_admin();
    $email  = urldecode($m[1]);
    $st = db()->prepare("SELECT * FROM subs WHERE email=? ORDER BY id DESC"); $st->execute([$email]);
    $pools = $st->fetchAll();
    $pool = $pools[0] ?? null;
    $st = db()->prepare("SELECT * FROM orders WHERE email=? AND note='single' AND status='provisioned' ORDER BY id DESC"); $st->execute([$email]);
    $singles = $st->fetchAll();
    if (!$pool && !$singles) { http_response_code(404); exit('用户不存在'); }

    $poolCards = [];
    foreach ($pools as $ps) {
        $st = db()->prepare("SELECT plan_name FROM orders WHERE sub_id=? ORDER BY id DESC LIMIT 1"); $st->execute([(int)$ps['id']]);
        $pn = (string)($st->fetchColumn() ?: '');
        if ($pn === '' && !empty($ps['plan_name'])) $pn = (string)$ps['plan_name'];
        $st = db()->prepare("SELECT COUNT(*) FROM sub_accounts WHERE sub_id=?"); $st->execute([(int)$ps['id']]);
        $poolCards[] = ['sub' => $ps, 'plan' => $pn, 'nodes' => (int)$st->fetchColumn()];
    }

    page('用户 · ' . $email, function () use ($email, $pool, $pools, $singles, $poolCards) {
        echo '<div class="actions" style="justify-content:space-between;align-items:center">';
        echo '<h2 style="margin:0;overflow-wrap:anywhere">' . e($email) . '</h2>';
        echo '<a class="btn ghost" href="/admin/users">返回</a></div>';
        echo '<div class="actions" style="margin:8px 0 14px;gap:8px;flex-wrap:wrap">';
        echo '<a class="btn sm" href="/admin/subs/new?email=' . rawurlencode($email) . '">给该用户加套餐</a>';
        echo '<form method="post" action="/admin/users/' . rawurlencode($email) . '/add-traffic" class="actions" style="margin:0;gap:6px">' . csrf_field();
        echo '<input type="number" name="gb" min="1" step="1" placeholder="加量 GB" style="max-width:120px;padding:10px 12px" required>';
        echo '<button class="btn sm">加流量</button></form>';
        echo '<span class="muted small">只加流量，到期时间不变</span></div>';

        foreach ($poolCards as $card) {
            $ps  = $card['sub'];
            $pct = (float)$ps['quota_gb'] > 0 ? (float)$ps['used_gb'] / (float)$ps['quota_gb'] * 100 : 0;
            echo '<div class="panel" style="margin:0 0 14px">';
            echo '<div class="paneltop"><h3>全地区共享 <span class="pill t-all">全地区</span></h3><span class="muted small">' . (int)$card['nodes'] . ' 个节点</span></div>';
            echo '<div class="kv"><span>套餐</span><b>' . e($card['plan'] !== '' ? $card['plan'] : '全地区') . '</b></div>';
            echo '<div class="kv"><span>流量</span><b>' . e(gb_text($ps['used_gb'])) . ' / ' . ((float)$ps['quota_gb'] > 0 ? e(gb_text($ps['quota_gb'])) : '不限量') . '（' . pct_text($pct) . '）</b></div>';
            echo '<div class="progress big"><i class="' . ($pct >= 95 ? 'bad' : ($pct >= 75 ? 'warn' : '')) . '" style="width:' . pct_width($pct) . '"></i></div>';
            echo '<div class="kv"><span>到期</span><b>' . e(expire_label(strtotime((string)$ps['expire_at']))) . '</b></div>';
            echo '<div class="kv"><span>状态</span><b>' . e((string)$ps['status']) . '</b></div>';
            echo '<div class="actions"><a class="btn sm" href="/admin/subs/' . (int)$ps['id'] . '/edit">编辑</a>';
            echo '<a class="btn sm ghost" target="_blank" href="/s/' . e($ps['token']) . '">订阅页</a>';
            echo '<a class="btn sm ghost" href="/admin/users?sync=' . (int)$ps['id'] . '">同步</a></div></div>';
        }

        foreach ($singles as $o) {
            $pct = (float)$o['traffic_gb'] > 0 ? (float)$o['used_gb'] / (float)$o['traffic_gb'] * 100 : 0;
            $exp = trim((string)($o['expire_at'] ?? ''));
            if ($exp === '') { $base = strtotime((string)($o['paid_at'] ?: $o['created_at'])) ?: time(); $exp = date('Y-m-d H:i:s', $base + ((int)$o['days']) * 86400); }
            echo '<div class="panel" style="margin:0 0 14px">';
            echo '<div class="paneltop"><h3>单地区 <span class="pill t-single">单地区</span></h3><span class="muted small">' . e((string)($o['region'] ?: '未知地区')) . '</span></div>';
            echo '<div class="kv"><span>套餐</span><b>' . e((string)$o['plan_name']) . '</b></div>';
            echo '<div class="kv"><span>流量</span><b>' . e(gb_text($o['used_gb'])) . ' / ' . e(gb_text($o['traffic_gb'])) . '（' . pct_text($pct) . '）</b></div>';
            echo '<div class="progress big"><i class="' . ($pct >= 95 ? 'bad' : ($pct >= 75 ? 'warn' : '')) . '" style="width:' . pct_width($pct) . '"></i></div>';
            echo '<div class="kv"><span>到期</span><b>' . e(expire_label(strtotime($exp), (int)$o['days'])) . '</b></div>';
            echo '<div class="kv"><span>订单号</span><b class="small">' . e((string)$o['order_no']) . '</b></div>';
            echo '<div class="actions"><a class="btn sm" href="/admin/orders/' . e((string)$o['order_no']) . '/edit">编辑</a>';
            echo '<a class="btn sm ghost" href="/order/' . e((string)$o['order_no']) . '">订单详情</a></div></div>';
        }
    });
}

elseif ($path === '/admin/subs/new') {
    require_admin();
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $r = admin_create_order($_POST);
        if (empty($r['ok'])) {
            $err = '开通失败：' . (string)($r['msg'] ?? '未知错误');
        } else {
            $extra = empty($r['errors']) ? '' : '；部分节点失败：' . implode(' | ', $r['errors']);
            flash('已开通：' . (string)($r['sub_url'] ?? '') . $extra, empty($r['errors']) ? 'ok' : 'err');
            redirect('/admin/orders');
        }
    }
    $servers = all_servers(true);
    $prefill = trim((string)($_GET['email'] ?? ''));
    page('添加用户', function () use ($servers, $err, $prefill) {
        echo '<div class="panel narrow"><h2>添加用户</h2>';
        echo '<p class="muted small">管理员手动开通，不经过支付。邮箱已有订阅时（全地区）会自动叠加流量和天数。</p>';
        if ($err !== '') echo '<div class="alert err">' . e($err) . '</div>';
        if ($latePaid) echo '<div class="alert warn">该订单在失效后才完成支付，系统已正常开通。</div>';
        echo '<form method="post">' . csrf_field();
        echo '<label>类型</label>';
        echo '<div class="row2" style="margin-bottom:6px">';
        echo '<label class="row"><input type="radio" name="kind" value="all" checked onchange="document.getElementById(\'srvrow\').style.display=\'none\'"> 全地区共享（每个节点一个账号，共用流量）</label>';
        echo '<label class="row"><input type="radio" name="kind" value="single" onchange="document.getElementById(\'srvrow\').style.display=\'\'"> 单地区</label>';
        echo '</div>';
        echo '<label>邮箱<input type="email" name="email" required placeholder="用户邮箱，用于查询订阅" value="' . e($prefill) . '"></label>';
        echo '<label>套餐名称（选填）<input type="text" name="plan_name" placeholder="如：年付 / VIP / 手动开通"></label>';
        echo '<label class="row" style="margin:6px 0"><input type="checkbox" name="no_expire" value="1" onchange="var w=document.getElementById(\'addDaysWrap\'),d=document.getElementById(\'adddays\');w.style.display=this.checked?\'none\':\'\';w.parentElement.style.gridTemplateColumns=this.checked?\'1fr\':\'\';d.disabled=this.checked;d.required=!this.checked;"> 不限时（纯流量套餐，用完为止）</label>';
        echo '<div class="row2"><label>流量（GB，0=不限）<input type="number" name="gb" min="0" step="1" value="100"></label>';
        echo '<label id="addDaysWrap">天数<input type="number" name="days" id="adddays" min="1" max="3650" step="1" value="30"></label></div>';
        echo '<div id="srvrow" style="display:none"><label>服务器（单地区必选）<select name="server_id" data-nice>';
        foreach ($servers as $sv) {
            echo '<option value="' . (int)$sv['id'] . '">' . e(server_region($sv) . ' · ' . $sv['name']) . '</option>';
        }
        echo '</select></label></div>';
        echo '<div class="actions"><button class="btn">创建并开通</button><a class="btn ghost" href="/admin/orders">返回</a></div>';
        echo '</form></div>';
    });
}

elseif (preg_match('#^/admin/subs/(\d+)/edit$#', $path, $m)) {
    require_admin();
    $sid = (int)$m[1];
    $sub = get_sub($sid);
    if (!$sub) { http_response_code(404); exit('订阅不存在'); }
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $r = admin_update_sub($sid, $_POST);
        if (!$r['ok']) {
            $err = (string)$r['msg'];
        } else {
            flash('已保存：' . (int)$r['updated'] . ' 个面板账号已同步'
                . (empty($r['errors']) ? '' : '；失败：' . implode(' | ', $r['errors'])),
                empty($r['errors']) ? 'ok' : 'err');
            redirect('/admin/subs');
        }
        $sub = get_sub($sid) ?: $sub;
    }
    $accs = sub_accounts($sid);
    page('编辑订阅', function () use ($sub, $accs, $err) {
        echo '<div class="panel narrow"><h2>编辑订阅 #' . (int)$sub['id'] . '</h2>';
        if ($err !== '') echo '<div class="alert err">' . e($err) . '</div>';
        echo '<form method="post">' . csrf_field();
        echo '<label>邮箱<input type="email" name="email" value="' . e((string)$sub['email']) . '" placeholder="用户邮箱"></label>';
        echo '<label>备注<input type="text" name="note" value="' . e((string)($sub['note'] ?? '')) . '" placeholder="内部备注（同步为面板备注）"></label>';
        echo '<div class="row2"><label>流量上限（GB，0=不限）<input type="number" step="0.1" min="0" name="limit_gb" value="' . e((string)(float)$sub['quota_gb']) . '"></label>';
        echo '<label>到期时间<input type="date" data-picker name="expire_at" value="' . e(date('Y-m-d', strtotime((string)$sub['expire_at']) ?: time())) . '"></label></div>';
        echo '<label class="row"><input type="checkbox" name="enabled" value="1"' . ($sub['status'] !== 'disabled' ? ' checked' : '') . '> 启用（取消勾选 = 停用，面板账号同时禁用）</label>';
        echo '<div class="actions"><button class="btn">保存并同步</button><a class="btn ghost" href="/admin/subs">返回</a></div>';
        echo '</form>';
        if ($accs) {
            echo '<div class="muted small" style="margin-top:18px">面板账号（' . count($accs) . ' 台）</div>';
            echo '<table><tr><th>地区</th><th>UUID</th><th>已用</th></tr>';
            foreach ($accs as $a) {
                echo '<tr><td>' . e((string)$a['region']) . '</td><td class="mono small">' . e((string)$a['uuid']) . '</td><td>' . e(gb_text($a['usage_gb'])) . '</td></tr>';
            }
            echo '</table>';
        }
        echo '</div>';
    });
}

elseif (preg_match('#^/admin/templates/([A-Za-z0-9_\-]+)/download$#', $path, $m)) {
    require_admin();
    $tf = tpl_root() . '/' . $m[1] . '/theme.zip';
    if (!is_file($tf)) { http_response_code(404); exit('备份不存在'); }
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="template-' . $m[1] . '.zip"');
    header('Content-Length: ' . (string)filesize($tf));
    header('Cache-Control: no-store');
    readfile($tf); exit;
}
elseif ($path === '/admin/settings') {
    require_admin();
    if (isset($_GET['notify'])) {
        $r = notify_run(false);
        flash('提醒任务：检查 ' . $r['checked'] . ' 个订阅，发送 ' . $r['sent'] . ' 封，跳过 ' . $r['skipped'] . ' 条'
            . ($r['failed'] ? '，失败 ' . $r['failed'] . ' 条' : '')
            . (smtp_configured() ? '' : '（SMTP 未配置）'), $r['failed'] ? 'err' : 'ok');
        redirect('/admin/settings');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $act = (string)($_POST['act'] ?? 'save');

        // 百度统计：授权码换 token / 手动刷新 token
        if ($act === 'tj_auth') {
            $r = tj_exchange_code((string)($_POST['tj_code'] ?? ''));
            flash($r['ok'] ? '百度统计授权成功，已拿到 access_token' : ('授权失败：' . $r['msg']), $r['ok'] ? 'ok' : 'err');
            redirect('/admin/settings#tj');
        }
        if ($act === 'tj_refresh') {
            $r = tj_refresh_token();
            flash($r['ok'] ? '百度统计 access_token 已刷新' : ('刷新失败：' . $r['msg']), $r['ok'] ? 'ok' : 'err');
            redirect('/admin/settings#tj');
        }

        // 安装模板（zip 上传）
        if ($act === 'tpl_install') {
            $uf = $_FILES['tpl_zip'] ?? null;
            $back = '/admin/settings#tpl';
            if (!$uf || ($uf['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string)$uf['tmp_name'])) { flash('请选择要上传的模板 zip', 'err'); redirect($back); }
            if ((int)$uf['size'] > 6 * 1024 * 1024) { flash('模板包不能超过 6MB', 'err'); redirect($back); }
            $zip = new ZipArchive();
            if ($zip->open((string)$uf['tmp_name']) !== true) { flash('无法读取 zip 包', 'err'); redirect($back); }
            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) { $n = $zip->getNameIndex($i); if ($n !== false) $names[] = str_replace('\\', '/', $n); }
            if (count($names) > 200) { $zip->close(); flash('模板包文件过多', 'err'); redirect($back); }
            $base = '';
            if (!in_array('template.json', $names, true)) {
                $tops = [];
                foreach ($names as $n) { $sp = explode('/', $n); if (count($sp) > 1 && $sp[0] !== '') $tops[$sp[0]] = 1; }
                if (count($tops) === 1) { $t = (string)array_key_first($tops); if (in_array($t . '/template.json', $names, true)) $base = $t . '/'; }
            }
            if (!in_array($base . 'template.json', $names, true) || !in_array($base . 'theme.css', $names, true)) {
                $zip->close(); flash('模板包必须包含 template.json 和 theme.css', 'err'); redirect($back);
            }
            foreach ($names as $n) {
                $rel = substr($n, strlen($base));
                if ($rel === '') continue;
                $__isHome = ($rel === 'home.php'); // 模板自带首页允许一个 home.php
                if (strpos($rel, '..') !== false || $rel[0] === '/' || (!$__isHome && preg_match('#\.(php\d?|phtml|phar|pht|cgi|pl|py|sh|htaccess)$#i', $rel))) {
                    $zip->close(); flash('模板包含非法文件：' . $rel, 'err'); redirect($back);
                }
            }
            $meta = json_decode((string)$zip->getFromName($base . 'template.json'), true);
            if (!is_array($meta)) { $zip->close(); flash('template.json 不是合法 JSON', 'err'); redirect($back); }
            $tname = trim((string)($meta['name'] ?? ''));
            if ($tname === '') $tname = '未命名模板';
            $tid = strtolower(trim((string)($meta['id'] ?? '')));
            if ($tid === '' && $base !== '') $tid = rtrim($base, '/');
            if ($tid === '') $tid = preg_replace('/[^a-z0-9]+/', '-', strtolower($tname));
            $tid = trim(preg_replace('/[^a-z0-9_\-]/', '', $tid), '-_');
            if ($tid === '') $tid = 'tpl-' . substr(md5($tname . microtime()), 0, 6);
            $tdir = tpl_root() . '/' . $tid;
            if (!is_dir($tdir)) @mkdir($tdir, 0755, true);
            foreach (['theme.css', 'theme.js', 'home.php', 'admin.css', 'night.css', 'preview.jpg', 'preview.png', 'world.png'] as $f) {
                $c = $zip->getFromName($base . $f);
                if ($c !== false) @file_put_contents($tdir . '/' . $f, $c);
            }
            // 模板自带的字体目录
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $n = str_replace('\\', '/', (string)$zip->getNameIndex($i));
                $rel = $base !== '' ? substr($n, strlen($base)) : $n;
                if (preg_match('#^fonts/[A-Za-z0-9_.\-]+\.woff2$#', $rel)) {
                    if (!is_dir($tdir . '/fonts')) @mkdir($tdir . '/fonts', 0755, true);
                    $c = $zip->getFromName($n);
                    if ($c !== false) @file_put_contents($tdir . '/' . $rel, $c);
                }
            }
            $meta['name'] = $tname;
            $meta['desc'] = (string)($meta['desc'] ?? '');
            $meta['version'] = (string)($meta['version'] ?? '1.0.0');
            @file_put_contents($tdir . '/template.json', json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            @unlink($tdir . '/theme.zip');
            $out = new ZipArchive();
            if ($out->open($tdir . '/theme.zip', ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                foreach (['template.json', 'theme.css', 'theme.js', 'home.php', 'admin.css', 'night.css', 'preview.jpg', 'preview.png', 'world.png'] as $f) if (is_file($tdir . '/' . $f)) $out->addFile($tdir . '/' . $f, $f);
                foreach (glob($tdir . '/fonts/*.woff2') ?: [] as $ff) $out->addFile($ff, 'fonts/' . basename($ff));
                $out->close();
            }
            @chmod($tdir, 0755);
            $zip->close();
            flash('模板已安装：' . $tname . '（' . $tid . '）');
            redirect($back);
        }

        // 切换模板
        if ($act === 'tpl_activate') {
            $tid = preg_replace('/[^A-Za-z0-9_\-]/', '', (string)($_POST['tpl'] ?? ''));
            if ($tid !== '' && is_file(tpl_root() . '/' . $tid . '/template.json')) {
                set_setting('tpl_active', $tid);
                flash('已启用模板：' . $tid);
            } else {
                flash('模板不存在', 'err');
            }
            redirect('/admin/settings#tpl');
        }

        // SEO 主动推送
        if ($act === 'ping') {
            $r = seo_ping_all();
            $parts = [];
            foreach ($r['items'] as $it) {
                $code = (int)$it['code'];
                $parts[] = $it['name'] . ' ' . ($code > 0 ? ('HTTP ' . $code) : (string)$it['body']);
            }
            flash('推送完成 · ' . implode(' ｜ ', $parts));
            redirect('/admin/settings#seo');
        }

        // 系统更新
        if ($act === 'set_channel') {
            $c = (($_POST['channel'] ?? '') === 'beta') ? 'beta' : 'stable';
            set_setting('update_channel', $c);
            upd_clear_cache();
            flash('更新通道已切换为' . ($c === 'beta' ? '测试版（vpn-shop-wzb）' : '稳定版（vpn-shop-）') . '，点「检查更新」获取最新版本', 'ok');
            redirect('/admin/settings');
        }
        if ($act === 'check_update') {
            $info = upd_check(true);
            if (!empty($info['ok'])) {
                $st  = upd_state();
                $new = upd_has_new($st, $info);
                flash('GitHub 最新版本 v' . $info['version']
                    . ($info['sha'] !== '' ? '（' . substr($info['sha'], 0, 7) . '）' : '')
                    . ($new ? '，发现更新' : '，当前已是最新'), 'ok');
            } else {
                flash((string)($info['msg'] ?? '检查失败'), 'err');
            }
            redirect('/admin/settings');
        }
        if ($act === 'do_update') {
            $r = upd_apply();
            flash($r['ok']
                ? '已更新到 v' . $r['version'] . '，写入 ' . $r['files'] . ' 个文件；原代码已备份为 ' . basename($r['backup'])
                : '更新失败：' . $r['msg'], $r['ok'] ? 'ok' : 'err');
            redirect('/admin/settings');
        }
        foreach (['site_name','site_url','contact','epay_url','epay_pid','epay_key','geetest_id','geetest_key','turnstile_site','turnstile_secret','baidu_tj_code','baidu_tj_api_key','baidu_tj_secret_key','baidu_tj_siteid',
                  'smtp_host','smtp_port','smtp_user','smtp_from','smtp_from_name','smtp_secure'] as $k) {
            if (array_key_exists($k, $_POST)) set_setting($k, trim((string)$_POST[$k]));
        }
        // 支付宝：每种方式独立密钥
        foreach (['alipay_page','alipay_wap','alipay_qr'] as $pfx) {
            foreach (['app_id','gateway'] as $f) {
                $k = $pfx . '_' . $f;
                if (array_key_exists($k, $_POST)) set_setting($k, trim((string)$_POST[$k]));
            }
            foreach (['private_key','public_key'] as $f) {
                $k = $pfx . '_' . $f;
                if (!empty($_POST[$k])) set_setting($k, secret_encrypt(trim((string)$_POST[$k])));
            }
        }
        if (array_key_exists('alipay_qr_store_id', $_POST)) set_setting('alipay_qr_store_id', trim((string)$_POST['alipay_qr_store_id']));
        // 微信：每种场景独立配置
        foreach (['wechat_native','wechat_h5','wechat_jsapi'] as $pfx) {
            foreach (['appid','mchid','serial','pubkey_id'] as $f) {
                $k = $pfx . '_' . $f;
                if (array_key_exists($k, $_POST)) set_setting($k, trim((string)$_POST[$k]));
            }
            foreach (['private_key','apiv3_key','pubkey'] as $f) {
                $k = $pfx . '_' . $f;
                if (!empty($_POST[$k])) set_setting($k, secret_encrypt(trim((string)$_POST[$k])));
            }
        }
        if (array_key_exists('wechat_h5_domain', $_POST)) set_setting('wechat_h5_domain', trim((string)$_POST['wechat_h5_domain']));
        if (!empty($_POST['wechat_jsapi_secret'])) set_setting('wechat_jsapi_secret', secret_encrypt(trim((string)$_POST['wechat_jsapi_secret'])));
        // 只有完整表单提交才处理这些"未勾选=关闭"的字段，避免局部 POST 把配置清空
        $fullForm = isset($_POST['settings_form']) && array_key_exists('site_name', $_POST);
        if ($fullForm) {
            set_setting('verify_order', isset($_POST['verify_order']) ? '1' : '0');
            set_setting('verify_withdraw', isset($_POST['verify_withdraw']) ? '1' : '0');
            set_setting('verify_promo', isset($_POST['verify_promo']) ? '1' : '0');
            set_setting('verify_upgrade', isset($_POST['verify_upgrade']) ? '1' : '0');
            if (isset($_POST['geetest_form'])) set_setting('geetest_on', isset($_POST['geetest_on']) ? '1' : '0');
            if (isset($_POST['turnstile_form'])) set_setting('turnstile_on', isset($_POST['turnstile_on']) ? '1' : '0');
            if (isset($_POST['turnstile_on']) && isset($_POST['geetest_on'])) {
                // 同时勾选时以 Turnstile 为准，只保留一个
                set_setting('geetest_on', '0');
            } elseif (isset($_POST['turnstile_on'])) {
                set_setting('geetest_on', '0');
            } elseif (isset($_POST['geetest_on'])) {
                set_setting('turnstile_on', '0');
            }
            if (isset($_POST['baidu_form'])) set_setting('baidu_tj_on', isset($_POST['baidu_tj_on']) ? '1' : '0');
            set_setting('test_mode', isset($_POST['test_mode']) ? '1' : '0');
            set_setting('notify_enabled', isset($_POST['notify_enabled']) ? '1' : '0');
            // 支付渠道开关：只有当前版本的表单（带 pay_form 标记）才允许改动，
            // 防止浏览器缓存的旧设置页保存时把开关清空。
            if (isset($_POST['pay_form'])) {
                $chs = array_values(array_intersect((array)($_POST['pay_channels'] ?? []),
                    ['epay','epay_alipay','epay_wxpay','alipay_page','alipay_wap','alipay_qr','wechat_native','wechat_h5','wechat_jsapi']));
                if (in_array('epay_alipay', $chs, true) || in_array('epay_wxpay', $chs, true)) $chs[] = 'epay';
                $chs = array_values(array_unique(array_diff($chs, ['epay_alipay', 'epay_wxpay'])));
                $oldCh = setting('pay_channels');
                $newCh = implode(',', $chs);
                set_setting('pay_channels', $newCh);
                set_setting('pay_channels_set', '1');
                if ($oldCh !== $newCh) {
                    slog('warn', 'pay_channels [' . $oldCh . '] -> [' . $newCh . '] ip=' . (string)($_SERVER['REMOTE_ADDR'] ?? '')
                        . ' ua=' . substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 70));
                }
            }

            // 首页抽屉自定义菜单
            $nt = (array)($_POST['nav_title'] ?? []);
            $nu = (array)($_POST['nav_url'] ?? []);
            $nl = [];
            foreach ($nt as $i => $t) {
                $t = trim((string)$t);
                $u = trim((string)($nu[$i] ?? ''));
                if ($t === '' || $u === '') continue;
                if (!preg_match('#^(https?://|/)#i', $u)) continue;
                $nl[] = ['title' => mb_substr($t, 0, 20), 'url' => mb_substr($u, 0, 300)];
                if (count($nl) >= 12) break;
            }
            set_setting('nav_links', json_encode($nl, JSON_UNESCAPED_UNICODE));
        }
        // 密钥类：留空表示不修改
        if (!empty($_POST['smtp_pass'])) set_setting('smtp_pass', secret_encrypt(trim((string)$_POST['smtp_pass'])));
        $adminUserChanged = false;
        if (isset($_POST['new_admin_user']) && trim((string)$_POST['new_admin_user']) !== '') {
            $nu = trim((string)$_POST['new_admin_user']);
            if (!preg_match('/^[A-Za-z0-9_.@-]{3,32}$/', $nu)) {
                flash('管理员账号需 3–32 位，只能用字母、数字、_ . @ -', 'err');
                redirect('/admin/settings');
            }
            if ($nu !== (string)setting('admin_user')) {
                set_setting('admin_user', $nu);
                $_SESSION['admin'] = $nu;
                $adminUserChanged = true;
            }
        }
        if (isset($_POST['new_admin_pass']) && (string)$_POST['new_admin_pass'] !== '') {
            $p1 = (string)$_POST['new_admin_pass'];
            $p2 = (string)($_POST['new_admin_pass2'] ?? '');
            if (mb_strlen($p1) < 8) {
                flash('新密码至少 8 位', 'err');
                redirect('/admin/settings');
            }
            if ($p2 !== $p1) {
                flash('两次输入的新密码不一致', 'err');
                redirect('/admin/settings');
            }
            set_setting('admin_hash', password_hash($p1, PASSWORD_DEFAULT));
            // 换密码 = 所有已登录会话立即失效
            set_setting('admin_epoch', (string)time());
            $_SESSION = [];
            flash('管理员密码已修改，请用新密码重新登录', 'ok');
            redirect('/admin/login');
        }
        if ($adminUserChanged) {
            flash('管理员账号已修改为 ' . setting('admin_user'), 'ok');
            redirect('/admin/settings');
        }
        if ($act === 'test_mail') {
            $to = trim((string)($_POST['to'] ?? ''));
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
                flash('请填写正确的测试收件邮箱', 'err');
                redirect('/admin/settings');
            }
            $html = notify_mail_html([
                'title' => '这是一封测试邮件',
                'intro' => '如果你收到这封邮件，说明 SMTP 配置正确，到期与流量提醒可以正常发送。',
                'rows' => ['站点名称' => cfg('site_name', '云商城'), '发送时间' => now()],
                'url' => rtrim(cfg('site_url'), '/'), 'foot' => '',
            ]);
            $r = smtp_send($to, cfg('site_name', '云商城') . ' - SMTP 测试', $html);
            flash(($r['ok'] ? '测试邮件已发送：' : '发送失败：') . $r['msg'], $r['ok'] ? 'ok' : 'err');
            redirect('/admin/settings');
        }
        $upErr = '';
        if (isset($_POST['seo_section'])) {
            $seoErr = '';
            seo_save($_POST, $_FILES, $seoErr);
            if ($seoErr !== '') $upErr = $upErr !== '' ? $upErr . '；' . $seoErr : $seoErr;
        }

        flash($upErr !== '' ? $upErr : '设置已保存', $upErr !== '' ? 'err' : 'ok');
        redirect('/admin/settings');
    }
    page('系统设置', function () {
        $chs = pay_channels();
        echo '<h2>系统设置</h2>';
        $tpls = tpl_list(); $tplCur = tpl_active();
        echo '<details class="fold" id="tpl"><summary>模板</summary><div class="foldbody">';
        echo '<p class="muted small" style="margin:0 0 16px">站点外观由模板决定，切换后前台立即生效。下载得到该模板的完整备份；也可以上传新的模板 zip 直接安装。</p>';
        echo '<form method="post" enctype="multipart/form-data" class="tplup">' . csrf_field()
           . '<input type="hidden" name="act" value="tpl_install">'
           . '<input type="file" name="tpl_zip" accept=".zip,application/zip" required>'
           . '<button class="btn sm">上传安装</button>'
           . '<span class="muted small">zip 包内需包含 template.json 与 theme.css，可选 theme.js / preview.jpg，最大 6MB</span></form>';
        echo '<div class="tplgrid">';
        foreach ($tpls as $t) {
            $on = $t['id'] === $tplCur;
            echo '<div class="tplcard' . ($on ? ' on' : '') . '">';
            echo $t['preview'] !== ''
                ? '<div class="tplprev"><img src="' . e($t['preview']) . '" alt="' . e($t['name']) . '"></div>'
                : '<div class="tplprev empty">NO PREVIEW</div>';
            echo '<div class="tplhead"><b>' . e($t['name']) . '</b><span class="tplver">v' . e($t['version']) . '</span></div>';
            if ($t['desc'] !== '') echo '<p class="tpldesc">' . e($t['desc']) . '</p>';
            echo '<div class="tplacts">';
            if ($on) echo '<span class="pill ok">使用中</span>';
            else echo '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="act" value="tpl_activate"><input type="hidden" name="tpl" value="' . e($t['id']) . '"><button class="btn xs">启用</button></form>';
            if ($t['zip']) echo '<a class="btn xs ghost" href="/admin/templates/' . e($t['id']) . '/download">下载备份</a>';
            echo '</div></div>';
        }
        echo '</div>';
        if (!$tpls) echo '<p class="muted small">还没有安装模板。</p>';
        echo '</div></details>';

        echo '<form method="post" enctype="multipart/form-data">' . csrf_field() . '<input type="hidden" name="settings_form" value="1">';

        echo '<details class="fold" open><summary>站点设置</summary><div class="foldbody">';
        echo '<label>站点名称<input type="text" name="site_name" value="' . e(cfg('site_name', '云商城')) . '"></label>';
        echo '<label>站点地址（支付回调需要）<input type="text" name="site_url" value="' . e(cfg('site_url')) . '" placeholder="https://你的域名"></label>';
        echo '<label>客服联系方式<input type="text" name="contact" value="' . e(cfg('contact')) . '"></label>';
        echo '</div></details>';

        
        $navLinks = nav_links();
        echo '<details class="fold"><summary>导航菜单</summary><div class="foldbody">';
        echo '<p class="muted small" style="margin:0 0 14px">首页左上角三条杠里的自定义入口。链接支持 <code>https://</code> 开头的外部地址，或 <code>/</code> 开头的站内路径；最多 12 条。</p>';
        echo '<div id="navrows">';
        if (!$navLinks) $navLinks = [['title' => '', 'url' => '']];
        foreach ($navLinks as $l) {
            echo '<div class="navrow"><input type="text" class="navt" name="nav_title[]" value="' . e($l['title']) . '" placeholder="标题，如 使用教程" maxlength="20">'
               . '<input type="text" class="navu" name="nav_url[]" value="' . e($l['url']) . '" placeholder="https://example.com 或 /query" maxlength="300">'
               . '<button type="button" class="btn ghost sm navdel" aria-label="删除"><span>×</span></button></div>';
        }
        echo '</div>';
        echo '<button type="button" class="btn ghost sm" id="navadd" style="margin-top:4px">+ 添加一项</button>';
        echo '</div></details>';
        echo '<script>(function(){var box=document.getElementById("navrows"),add=document.getElementById("navadd");'
           . 'if(!box||!add)return;'
           . 'function lock(){add.disabled=box.children.length>=12;add.style.opacity=add.disabled?".45":"1";}'
           . 'function row(){var d=document.createElement("div");d.className="navrow";'
           . 'd.innerHTML="<input type=\\"text\\" class=\\"navt\\" name=\\"nav_title[]\\" placeholder=\\"标题，如 使用教程\\" maxlength=\\"20\\"><input type=\\"text\\" class=\\"navu\\" name=\\"nav_url[]\\" placeholder=\\"https://example.com 或 /query\\" maxlength=\\"300\\"><button type=\\"button\\" class=\\"btn ghost sm navdel\\" aria-label=\\"删除\\"><span>×</span></button>";'
           . 'return d;}'
           . 'add.addEventListener("click",function(){if(box.children.length>=12)return;box.appendChild(row());lock();});'
           . 'box.addEventListener("click",function(e){var b=e.target.closest(".navdel");if(!b)return;var r=b.closest(".navrow");'
           . 'if(box.children.length>1){r.remove();}else{r.querySelectorAll("input").forEach(function(i){i.value="";});}lock();});'
           . 'lock();})();</script>';

        echo '<details class="fold"' . (setting('pay_channels') === '' ? ' open' : '') . '><summary>支付设置</summary><div class="foldbody">';
        echo '<input type="hidden" name="pay_form" value="1">';
        echo '<label class="row"><input type="checkbox" name="test_mode" value="1" ' . (test_mode() ? 'checked' : '') . '> 测试模式（收银台多出「模拟支付成功」选项，仅管理员可见，不扣款）</label>';
        echo '<p class="muted small" style="margin:10px 0 2px">点开每一行可展开该方式的配置；只显示「已启用 + 配置完整」的方式。</p>';
        $enabledIds = pay_enabled_ids();
        $aliOn = in_array('alipay_page', $enabledIds, true) || in_array('alipay_wap', $enabledIds, true) || in_array('alipay_qr', $enabledIds, true);
        $wxOn  = in_array('wechat_native', $enabledIds, true) || in_array('wechat_h5', $enabledIds, true) || in_array('wechat_jsapi', $enabledIds, true);

        /* ---------- 易支付 ---------- */
        $epayOn = in_array('epay', $enabledIds, true) || in_array('epay_alipay', $enabledIds, true) || in_array('epay_wxpay', $enabledIds, true);
        echo '<details class="fold sub"><summary>易支付 '
           . ($epayOn ? '<span class="pill ok">已启用</span>' : '<span class="pill warn">未配置</span>') . '</summary><div class="foldbody">';
        echo '<p class="muted small" style="margin:0 0 10px">一套配置，启用后收银台同时出现支付宝和微信。</p>';
        echo '<label class="row" style="margin:6px 0"><input type="checkbox" name="pay_channels[]" value="epay"' . ($epayOn ? ' checked' : '') . '> 启用易支付（收银台同时出现支付宝 / 微信）</label>';
        echo '<label>接口地址<input type="text" name="epay_url" value="' . e(cfg('epay_url')) . '" placeholder="https://pay.example.com"></label>';
        echo '<div class="row2"><label>商户 PID<input type="text" name="epay_pid" value="' . e(cfg('epay_pid')) . '"></label>';
        echo '<label>商户密钥<input type="text" name="epay_key" value="' . e(cfg('epay_key')) . '"></label></div>';
        echo '<p class="muted small">回调地址：<code>' . e(site_base()) . '/notify</code></p>';
        echo '</div></details>';

        /* ---------- 支付宝官方 ---------- */
        echo '<details class="fold sub"><summary>支付宝官方 '
           . ($aliOn ? '<span class="pill ok">已启用</span>' : '<span class="pill warn">未配置</span>') . '</summary><div class="foldbody">';
        echo '<p class="muted small" style="margin:0 0 10px">三种方式各自填写，互不影响。</p>';
        $retUrl = site_base() . '/return';
        $aliMethods = [
            'alipay_page' => [
                'name' => '电脑网站支付',
                'need' => ['开放平台应用签约「电脑网站支付」', '应用「授权回调地址」填 ' . $retUrl, '本方式用 alipay.trade.page.pay 下单'],
                'store' => false,
            ],
            'alipay_wap' => [
                'name' => '手机网站支付',
                'need' => ['开放平台应用签约「手机网站支付」', '应用「授权回调地址」填 ' . $retUrl, '本方式用 alipay.trade.wap.pay 下单'],
                'store' => false,
            ],
            'alipay_qr' => [
                'name' => '当面付',
                'need' => ['开放平台应用签约「当面付」', '不需要授权回调地址', '本方式用 alipay.trade.precreate 预下单，接口直接返回二维码'],
                'store' => true,
            ],
        ];
        $soonIds = pay_coming_soon();
        foreach ($aliMethods as $id => $m) {
            $isSoon = in_array($id, $soonIds, true);
            $on = in_array($id, $enabledIds, true);
            $rd = alipay_configured($id);
            echo '<details class="method"><summary>' . e($m['name']) . ' '
               . ($isSoon ? '<span class="pill dev">开发中</span>' : ($rd ? '<span class="pill ok">已配置</span>' : '<span class="pill warn">未配置</span>'))
               . ' <span class="muted small">' . ($isSoon ? '暂未开放' : ('点击' . ($rd ? '设置' : '填写'))) . '</span></summary><div class="methodbody">';
            echo '<label class="row"><input type="checkbox" name="pay_channels[]" value="' . e($id) . '"' . ($on ? ' checked' : '') . ($isSoon ? ' disabled' : '') . '> 启用' . e($m['name']) . ($isSoon ? '<span class="muted small">（开发中，暂不上线）</span>' : '') . '</label>';
            echo '<div class="needbox"><b>这个方式需要：</b><ul>';
            foreach ($m['need'] as $n) echo '<li>' . e($n) . '</li>';
            echo '</ul></div>';
            echo '<label>App ID（该方式对应的开放平台应用）<input type="text" name="' . e($id) . '_app_id" value="' . e(cfg($id . '_app_id')) . '" placeholder="2021000000000000"></label>';
            echo '<label>应用私钥 PKCS8（支持裸 base64）<textarea name="' . e($id) . '_private_key" rows="3" placeholder="' . (cfg($id . '_private_key') !== '' ? '已设置，留空不修改' : 'MIIEvQIBADANBgkq...') . '"></textarea></label>';
            echo '<label>支付宝公钥（开放平台获取，支持裸 base64）<textarea name="' . e($id) . '_public_key" rows="3" placeholder="' . (cfg($id . '_public_key') !== '' ? '已设置，留空不修改' : 'MIIBIjANBgkq...') . '"></textarea></label>';
            echo '<label>网关地址<input type="text" name="' . e($id) . '_gateway" value="' . e(cfg($id . '_gateway', 'https://openapi.alipay.com/gateway.do')) . '"></label>';
            if ($m['store']) {
                echo '<label>门店 ID（选填，连锁门店区分收款用）<input type="text" name="alipay_qr_store_id" value="' . e(cfg('alipay_qr_store_id')) . '"></label>';
            }
            echo '</div></details>';
        }
        echo '</div></details>';

        /* ---------- 微信官方 ---------- */
        echo '<details class="fold sub"><summary>微信支付官方 '
           . '<span class="pill dev">开发中</span></summary><div class="foldbody">';
        echo '<p class="muted small" style="margin:0 0 10px">三种场景各自填写，互不影响。<b>当前未开放，收银台不会显示。</b></p>';
        $host = parse_url(site_base(), PHP_URL_HOST) ?: '';
        $wxMethods = [
            'wechat_native' => [
                'name' => 'Native 扫码',
                'need' => ['商户平台开通「Native 支付」', '填写与商户号绑定的 AppID', '不需要域名或公众号'],
                'h5' => false, 'jsapi' => false,
            ],
            'wechat_h5' => [
                'name' => 'H5 支付',
                'need' => ['商户平台开通「H5 支付」', '商户平台配置 H5 支付域名：' . $host, '只能在手机浏览器里打开'],
                'h5' => true, 'jsapi' => false,
            ],
            'wechat_jsapi' => [
                'name' => 'JSAPI 支付',
                'need' => ['已认证服务号 + 微信支付商户号', '公众号「网页授权域名」填 ' . $host, '商户平台「支付授权目录」填 ' . site_base() . '/pay/', '需要 AppSecret 换取 openid（不是商户 API 密钥）'],
                'h5' => false, 'jsapi' => true,
            ],
        ];
        foreach ($wxMethods as $id => $m) {
            $on = in_array($id, $enabledIds, true);
            $rd = wechat_configured($id);
            echo '<details class="method"><summary>' . e($m['name']) . ' '
               . '<span class="pill dev">开发中</span>'
               . ' <span class="muted small">暂未开放</span></summary><div class="methodbody">';
            echo '<label class="row"><input type="checkbox" name="pay_channels[]" value="' . e($id) . '"' . ($on ? ' checked' : '') . ' disabled> 启用' . e($m['name']) . '<span class="muted small">（开发中，暂不上线）</span></label>';
            echo '<div class="needbox"><b>这个方式需要：</b><ul>';
            foreach ($m['need'] as $n) echo '<li>' . e($n) . '</li>';
            echo '</ul></div>';
            if ($m['jsapi']) {
                echo '<div class="row2"><label>公众号 AppID<input type="text" name="' . e($id) . '_appid" value="' . e(cfg($id . '_appid')) . '"></label>';
                echo '<label>公众号 AppSecret<input type="password" name="wechat_jsapi_secret" placeholder="' . (cfg('wechat_jsapi_secret') !== '' ? '已设置，留空不修改' : 'AppSecret') . '"></label></div>';
            } else {
                echo '<label>AppID<input type="text" name="' . e($id) . '_appid" value="' . e(cfg($id . '_appid')) . '" placeholder="wx0000000000000000"></label>';
            }
            echo '<div class="row2"><label>商户号 MchID<input type="text" name="' . e($id) . '_mchid" value="' . e(cfg($id . '_mchid')) . '" placeholder="1600000000"></label>';
            echo '<label>证书序列号<input type="text" name="' . e($id) . '_serial" value="' . e(cfg($id . '_serial')) . '"></label></div>';
            echo '<label>商户私钥 apiclient_key.pem<textarea name="' . e($id) . '_private_key" rows="3" placeholder="' . (cfg($id . '_private_key') !== '' ? '已设置，留空不修改' : '-----BEGIN PRIVATE KEY-----') . '"></textarea></label>';
            echo '<label>APIv3 密钥（32 位）<input type="password" name="' . e($id) . '_apiv3_key" placeholder="' . (cfg($id . '_apiv3_key') !== '' ? '已设置，留空不修改' : '32 位字符') . '"></label>';
            echo '<div class="row2"><label>微信支付公钥ID（新版商户，选填）<input type="text" name="' . e($id) . '_pubkey_id" value="' . e(cfg($id . '_pubkey_id')) . '" placeholder="PUB_KEY_ID_..."></label>';
            echo '<label>微信支付公钥（选填）<input type="text" name="' . e($id) . '_pubkey" placeholder="' . (cfg($id . '_pubkey') !== '' ? '已设置，留空不修改' : '-----BEGIN PUBLIC KEY-----') . '"></label></div>';
            if ($m['h5']) {
                echo '<label>H5 支付域名（与商户平台填的一致）<input type="text" name="wechat_h5_domain" value="' . e(cfg('wechat_h5_domain')) . '" placeholder="' . e(site_base()) . '"></label>';
            }
            echo '</div></details>';
        }
        echo '</div></details>';
        echo '</div></details>';

        echo '<details class="fold"><summary>邮件通知</summary><div class="foldbody">';
        echo '<label class="row"><input type="checkbox" name="notify_enabled" value="1" ' . (cfg('notify_enabled') === '1' ? 'checked' : '') . '> 启用到期 / 流量提醒邮件</label>';
        echo '<div class="row2"><label>SMTP 服务器<input type="text" name="smtp_host" value="' . e(cfg('smtp_host')) . '" placeholder="smtp.qq.com"></label>';
        echo '<label>端口<input type="number" name="smtp_port" value="' . e(cfg('smtp_port', '465')) . '"></label></div>';
        echo '<label>加密方式<select name="smtp_secure" data-nice>';
        foreach (['ssl' => 'SSL（465，推荐）', 'tls' => 'STARTTLS（587）', 'none' => '不加密（25）'] as $v => $t) {
            echo '<option value="' . $v . '" ' . (cfg('smtp_secure', 'ssl') === $v ? 'selected' : '') . '>' . e($t) . '</option>';
        }
        echo '</select></label>';
        echo '<div class="row2"><label>邮箱账号<input type="text" name="smtp_user" value="' . e(cfg('smtp_user')) . '" placeholder="you@qq.com"></label>';
        echo '<label>授权码<input type="password" name="smtp_pass" placeholder="' . (cfg('smtp_pass') !== '' ? '已设置，留空不修改' : 'QQ 邮箱授权码') . '"></label></div>';
        echo '<div class="row2"><label>发件人地址<input type="text" name="smtp_from" value="' . e(cfg('smtp_from')) . '" placeholder="留空=邮箱账号"></label>';
        echo '<label>发件人名称<input type="text" name="smtp_from_name" value="' . e(cfg('smtp_from_name')) . '"></label></div>';
        echo '<div style="height:1px;background:rgba(255,255,255,.08);margin:16px 0"></div>';
        echo '<label>测试收件邮箱<input type="email" name="to" placeholder="you@example.com"></label>';
        echo '<div class="actions"><button class="btn ghost" type="submit" name="act" value="test_mail">发送测试邮件</button>';
        echo '<a class="btn ghost" href="/admin/settings?notify=1">立即检查并发送提醒</a></div>';
        echo '<p class="muted small">提醒任务：<code>php 站点目录/bin/notify.php</code>，建议每 30 分钟一次。</p>';
        echo '</div></details>';

        echo '<details class="fold"><summary>管理员密码</summary><div class="foldbody">';
        echo '<label>管理员账号<input type="text" name="new_admin_user" value="' . e(setting('admin_user')) . '" autocomplete="username" maxlength="32"></label>';
        echo '<label>新密码（至少 8 位，留空不修改）<input type="password" name="new_admin_pass" autocomplete="new-password" minlength="8"></label>';
        echo '<label>确认新密码<input type="password" name="new_admin_pass2" autocomplete="new-password" minlength="8"></label>';
        echo '</div></details>';

$gtOn = geetest_enabled();
        $tsOn = turnstile_enabled();
        $tjOn = setting('baidu_tj_on') === '1' && trim((string)cfg('baidu_tj_code')) !== '';
        echo '<details class="fold"><summary>其他配置 ' . (($gtOn || $tsOn || $tjOn) ? '<span class="pill ok">已启用</span>' : '<span class="pill warn">未启用</span>') . '</summary><div class="foldbody">';
        echo '<details class="fold sub" open><summary>验证设置（人机验证生效范围）</summary><div class="foldbody">';
        echo '<label class="row"><input type="checkbox" name="verify_order" value="1"' . (verify_order_enabled() ? ' checked' : '') . '> 订单提交验证（提交订单前必须完成人机验证）</label>';
        echo '<label class="row"><input type="checkbox" name="verify_withdraw" value="1"' . (verify_withdraw_enabled() ? ' checked' : '') . '> 提现验证（推广返佣申请提现时必须完成人机验证）</label>';
        echo '<label class="row"><input type="checkbox" name="verify_promo" value="1"' . (verify_promo_enabled() ? ' checked' : '') . '> 推广验证（生成/查询推广链接时必须完成人机验证）</label>';
        echo '<label class="row"><input type="checkbox" name="verify_upgrade" value="1"' . (verify_upgrade_enabled() ? ' checked' : '') . '> 升级验证（推广中心升级提成时必须完成人机验证）</label>';
        echo '<p class="muted small">先在下面启用极验或 Cloudflare Turnstile 其中一种，再在这里勾选哪些场景需要验证，可随时取消。</p>';
        echo '</div></details>';
        echo '<details class="fold sub"><summary>人机验证（极验 v4） ' . ($gtOn ? '<span class="pill ok">已启用</span>' : '<span class="pill warn">未启用</span>') . '</summary><div class="foldbody">';
        echo '<input type="hidden" name="geetest_form" value="1">';
        echo '<label class="row"><input type="checkbox" name="geetest_on" value="1"' . (setting('geetest_on') === '1' ? ' checked' : '') . '> 购买页启用极验人机验证（提交订单前必须验证通过）</label>';
        echo '<label>Captcha ID<input type="text" name="geetest_id" value="' . e(cfg('geetest_id')) . '" placeholder="极验后台的 captcha_id"></label>';
        echo '<label>Captcha Key<input type="text" name="geetest_key" value="' . e(cfg('geetest_key')) . '" placeholder="极验后台的 captcha_key"></label>';
        echo '<p class="muted small" style="margin-top:8px">极验与 Cloudflare Turnstile 只能启用一种，勾选其中一个会自动取消另一个。</p>';
        echo '<p class="muted small" style="margin-top:8px">在极验官网「行为验证 4.0」应用里获取；配置并启用后，购买页邮箱输入框下方会出现验证，服务端会二次校验。</p>';
        echo '</div></details>';

        echo '<details class="fold sub"><summary>人机验证（Cloudflare Turnstile） ' . ($tsOn ? '<span class="pill ok">已启用</span>' : '<span class="pill warn">未启用</span>') . '</summary><div class="foldbody">';
        echo '<input type="hidden" name="turnstile_form" value="1">';
        echo '<label class="row"><input type="checkbox" name="turnstile_on" value="1"' . (setting('turnstile_on') === '1' ? ' checked' : '') . '> 购买页启用 Turnstile 人机验证（开启后替代极验）</label>';
        echo '<label>Site Key<input type="text" name="turnstile_site" value="' . e(cfg('turnstile_site')) . '" placeholder="Turnstile 站点的 sitekey"></label>';
        echo '<label>Secret Key<input type="text" name="turnstile_secret" value="' . e(cfg('turnstile_secret')) . '" placeholder="Turnstile 站点的 secret"></label>';
        echo '<p class="muted small" style="margin-top:8px">Cloudflare 后台 → Turnstile → 添加站点（域名填 hidc.hidcc.bid）获取；极验与 Turnstile 只能启用一种。</p>';
        echo '</div></details>';

        echo '<details class="fold sub" id="tj"><summary>网站统计（百度统计） ' . ($tjOn ? '<span class="pill ok">已启用</span>' : '<span class="pill warn">未启用</span>') . '</summary><div class="foldbody">';
        echo '<input type="hidden" name="baidu_form" value="1">';
        echo '<label class="row"><input type="checkbox" name="baidu_tj_on" value="1"' . (setting('baidu_tj_on') === '1' ? ' checked' : '') . '> 前台页面加载百度统计代码（后台页面不加载）</label>';
        echo '<label>统计代码<textarea name="baidu_tj_code" rows="9" style="font-family:ui-monospace,Menlo,Consolas,monospace;font-size:12px" placeholder="把百度统计后台「代码获取」里的整段 &lt;script&gt; 代码粘贴进来">' . e(cfg('baidu_tj_code')) . '</textarea></label>';
        echo '<p class="muted small" style="margin-top:8px">百度统计后台 → 管理 → 代码管理 → 代码获取，整段复制粘贴即可，系统会自动识别里面的 hm.js ID；只填 32 位 ID 也能用。</p>';
        echo '<hr style="border:0;border-top:1px solid var(--line-soft);margin:16px 0">';
        echo '<p class="muted small" style="margin:0 0 8px"><b>数据导出 API（概览页「网站流量」接入百度统计数据）</b><br>百度统计后台 → 管理 → 数据导出服务 → 开通后获得 API Key 与 Secret Key，填在下面；保存后再点「去百度授权」登录一次即可。</p>';
        echo '<label>API Key（API 密钥）<input type="text" name="baidu_tj_api_key" value="' . e(cfg('baidu_tj_api_key')) . '" placeholder="百度统计数据导出服务的 API Key" autocomplete="off" spellcheck="false"></label>';
        echo '<label>Secret Key（密钥）<input type="text" name="baidu_tj_secret_key" value="' . e(cfg('baidu_tj_secret_key')) . '" placeholder="百度统计数据导出服务的 Secret Key" autocomplete="off" spellcheck="false"></label>';
        echo '<label>站点 ID（可留空，自动按域名匹配）<input type="text" name="baidu_tj_siteid" value="' . e(cfg('baidu_tj_siteid')) . '" placeholder="例如 12345678" autocomplete="off"></label>';
        if (tj_authorized()) {
            $tjExp = (int)cfg('baidu_tj_token_exp');
            echo '<p class="muted small" style="margin-top:8px">授权状态：<span class="pill ok">已授权</span>'
                . ($tjExp > 0 ? ' · access_token 到期 ' . e(date('Y-m-d H:i', $tjExp)) . '（过期自动用 refresh_token 续期）' : '') . '</p>';
        } else {
            echo '<p class="muted small" style="margin-top:8px">授权状态：<span class="pill warn">未授权</span>。先保存上面的 API Key / Secret Key，然后点下方授权链接登录百度。</p>';
        }
        if (tj_configured()) {
            echo '<p style="margin-top:10px"><a class="btn sm ghost" href="' . e(tj_authorize_url()) . '" target="_blank" rel="noopener">① 去百度授权</a></p>';
            echo '<p class="muted small" style="margin:2px 0 0;line-height:1.6">新窗口打开 → 登录百度账号 → 同意授权 → 把页面上的 code 复制下来，贴到下面输入框。</p>';
            echo '<label>② 授权码（code）<input type="text" name="tj_code" autocomplete="off" spellcheck="false" placeholder="百度授权后页面上显示的 code=..."></label>';
            echo '<p style="margin-top:8px"><button type="button" class="btn sm" id="tjAuthBtn">③ 提交授权码</button></p>';
            echo '<script>(function(){var b=document.getElementById("tjAuthBtn");if(!b)return;b.addEventListener("click",function(){var el=document.getElementsByName("tj_code")[0];var c=el?String(el.value||"").trim():"";if(!c){alert("请先粘贴百度返回的授权码");return;}var f=document.createElement("form");f.method="post";f.action="/admin/settings";function add(n,v){var i=document.createElement("input");i.type="hidden";i.name=n;i.value=v;f.appendChild(i);}add("act","tj_auth");add("tj_code",c);var cs=document.getElementsByName("_csrf")[0];add("_csrf",cs?cs.value:"");document.body.appendChild(f);f.submit();});})();</script>';
        } else {
            echo '<p class="muted small" style="margin-top:8px">保存 API Key / Secret Key 后，这里会出现「去百度授权」的入口。</p>';
        }
        echo '</div></details>';
        seo_fields();
        echo '</div></details>';

        echo '<button class="btn wide" style="margin-top:16px">保存设置</button></form>';
        echo '<script>(function(){function openHash(){var h=decodeURIComponent(location.hash||"");if(!h||h.length<2)return;var el=document.getElementById(h.slice(1));if(!el)return;var p=el;while(p){if(p.tagName==="DETAILS")p.open=true;p=p.parentElement;}function go(){var y=el.getBoundingClientRect().top+window.scrollY-130;if(y<0)y=0;var de=document.documentElement,prev=de.style.scrollBehavior;de.style.scrollBehavior="auto";window.scrollTo(0,y);setTimeout(function(){if(Math.abs(window.scrollY-y)>6)window.scrollTo(0,y);de.style.scrollBehavior=prev;},220);}setTimeout(go,90);setTimeout(go,360);}openHash();window.addEventListener("hashchange",openHash);})();</script>';
        echo '<script>(function(){var a=document.querySelector(\'input[name="geetest_on"]\'),b=document.querySelector(\'input[name="turnstile_on"]\');if(!a||!b)return;function one(src,dst){src.addEventListener("change",function(){if(src.checked)dst.checked=false;});}one(a,b);one(b,a);})();</script>';

        echo '<script>(function(){'
            . 'var root=document.documentElement,hex=document.getElementById("themeHex"),acc=document.getElementById("themeAccent"),'
            . 'rng=document.getElementById("alphaRange"),out=document.getElementById("alphaOut"),chip=document.getElementById("colorChip");'
            . 'if(!hex||!rng)return;'
            . 'function rgb(h){h=h.replace("#","");return [parseInt(h.substr(0,2),16),parseInt(h.substr(2,2),16),parseInt(h.substr(4,2),16)];}'
            . 'function hx(a){return "#"+a.map(function(v){v=Math.max(0,Math.min(255,Math.round(v)));return ("0"+v.toString(16)).slice(-2);}).join("");}'
            . 'function mix(a,b,t){var x=rgb(a),y=rgb(b);return hx([x[0]+(y[0]-x[0])*t,x[1]+(y[1]-x[1])*t,x[2]+(y[2]-x[2])*t]);}'
            . 'function rgbs(h,al){var c=rgb(h);return "rgba("+c[0]+","+c[1]+","+c[2]+","+al+")";}'
            . 'function apply(p,a,al){var base=mix(p,"#0b1410",0.8);'
            . 'root.style.setProperty("--primary",p);root.style.setProperty("--primary-hover",mix(p,"#ffffff",0.1));'
            . 'root.style.setProperty("--accent",a);root.style.setProperty("--accent-soft",rgbs(a,0.18));'
            . 'root.style.setProperty("--card",rgbs(base,al));root.style.setProperty("--card-hover",rgbs(base,Math.min(1,al+0.08)));'
            . 'root.style.setProperty("--card-border",rgbs(a,0.18));root.style.setProperty("--field-border",rgbs(a,0.24));'
            . 'root.style.setProperty("--line",rgbs(a,0.14));}'
            . 'function mark(p){document.querySelectorAll(".sw").forEach(function(b){b.classList.toggle("on",b.dataset.p.toLowerCase()===p.toLowerCase());});}'
            . 'function sync(){var v=hex.value.trim();if(!/^#[0-9a-fA-F]{6}$/.test(v))return;var a=mix(v,"#ffffff",0.5);acc.value=a;'
            . 'chip.style.background=v;apply(v,a,rng.value/100);mark(v);}'
            . 'hex.addEventListener("input",sync);'
            . 'rng.addEventListener("input",function(){out.textContent=rng.value+"%";apply(hex.value,acc.value,rng.value/100);});'
            . 'document.querySelectorAll(".sw").forEach(function(b){b.addEventListener("click",function(){hex.value=b.dataset.p;acc.value=b.dataset.a;'
            . 'chip.style.background=b.dataset.p;apply(b.dataset.p,b.dataset.a,rng.value/100);mark(b.dataset.p);});});'
            . '})();</script>';

        $ust  = upd_state();
        $uchk = upd_cached();
        $uNew = $uchk ? upd_has_new($ust, $uchk) : false;
        echo '<div class="panel" style="margin-top:16px">';
        echo '<h3>系统更新</h3>';
        $uch = upd_channel();
        echo '<form method="post" class="updch">' . csrf_field()
            . '<input type="hidden" name="act" value="set_channel">'
            . '<p class="updch-t">更新通道</p>'
            . '<div class="updch-opts">'
            . '<label class="updch-opt"><input type="radio" name="channel" value="stable"' . ($uch === 'stable' ? ' checked' : '') . '>'
            . '<span class="updch-n">稳定版</span><span class="updch-r">' . e(basename(UPDATE_REPO_STABLE)) . '</span></label>'
            . '<label class="updch-opt"><input type="radio" name="channel" value="beta"' . ($uch === 'beta' ? ' checked' : '') . '>'
            . '<span class="updch-n">测试版</span><span class="updch-r">' . e(basename(UPDATE_REPO_BETA)) . '</span></label>'
            . '</div>'
            . '<button class="btn ghost updch-btn" type="submit">切换通道</button>'
            . '<p class="updch-note">稳定版只收验证过的改动；测试版功能最新，可能带尚未验证的改动。切换后需重新检查更新。</p>'
            . '</form>';
        echo '<p class="muted small" style="margin:0 0 10px">当前版本 v' . e($ust['version'])
            . ($ust['sha'] !== '' ? ' · ' . e(substr($ust['sha'], 0, 7)) : '')
            . ($ust['time'] !== '' ? ' · 更新于 ' . e($ust['time']) : '') . '</p>';
        if ($uchk) {
            echo '<p class="small" style="margin:0 0 8px">GitHub 最新（' . e(upd_channel_name()) . '）：<b>v' . e($uchk['version']) . '</b>'
                . ($uchk['sha'] !== '' ? ' · ' . e(substr($uchk['sha'], 0, 7)) : '')
                . ($uchk['date'] !== '' ? ' · ' . e(substr(str_replace('T', ' ', (string)$uchk['date']), 0, 16)) : '') . '</p>';
            if (!empty($uchk['note'])) {
                echo '<p class="muted small" style="margin:0 0 8px">' . e((string)$uchk['note']) . '</p>';
            }
            echo '<p class="small" style="margin:0 0 10px;color:' . ($uNew ? '#7fbf95' : '#9fb0a6') . '">'
                . ($uNew ? '发现新版本，可以更新' : '当前已是最新版本') . '</p>';
        } else {
            echo '<p class="muted small" style="margin:0 0 10px">还没有检查过，点下面的按钮获取 GitHub 最新版本。</p>';
        }
        if (!is_writable(APP_ROOT)) {
            $u = 'www';
            if (function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
                $pw = @posix_getpwuid(posix_geteuid());
                if (is_array($pw) && !empty($pw['name'])) $u = (string)$pw['name'];
            }
            echo '<div class="alert warn small">站点目录当前不可写，一键更新会失败。请在服务器执行：<code>chown -R ' . e($u . ':' . $u . ' ' . APP_ROOT) . '</code></div>';
        }
        echo '<div class="actions" style="margin:0">';
        echo '<form method="post" style="margin:0"><input type="hidden" name="act" value="check_update">'
            . csrf_field() . '<button class="btn ghost">检查更新</button></form>';
        if ($uNew) {
            echo '<form method="post" style="margin:0" data-confirm="将从 GitHub 拉取最新代码，更新前会自动备份当前代码。站点配置和数据库不受影响，确定继续？">'
                . '<input type="hidden" name="act" value="do_update">' . csrf_field()
                . '<button class="btn">立即更新到最新版</button></form>';
        }
        echo '</div>';
        echo '<p class="muted small" style="margin:12px 0 0">更新只覆盖程序代码，不会动 <code>app/config.php</code>、数据库和已上传文件；更新前的代码备份在 <code>data/backups/</code>。</p>';
        echo '</div>';

        echo '<div class="panel" style="margin-top:16px">';
        echo '<h3>账号</h3>';
        echo '<p class="muted small" style="margin:0 0 12px">退出后需要重新输入管理员密码才能进入后台。</p>';
        echo '<a class="btn ghost" href="/admin/logout" style="border-color:rgba(239,68,68,.4);color:#f2c9c4">退出登录</a>';
        echo '</div>';

        echo '<div class="alert warn small">服务器（Hiddify 面板）在 <a href="/admin/servers">服务器管理</a> 中添加，可无限添加多台。</div>';
    });
}

elseif ($path === '/admin/promo') {
    require_admin();
    aff_ready();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $act = (string)($_POST['act'] ?? '');
        if ($act === 'settings') {
            set_setting('aff_on', isset($_POST['aff_on']) ? '1' : '0');
            $dr = max(0, min(100, (float)($_POST['aff_default_rate'] ?? 10)));
            set_setting('aff_default_rate', (string)$dr);
            $mw = max(0, (float)($_POST['aff_min_withdraw'] ?? 1));
            set_setting('aff_min_withdraw', (string)$mw);
            $ur = (float)($_POST['aff_usdt_rate'] ?? 7.2);
            if ($ur <= 0) $ur = 7.2;
            set_setting('aff_usdt_rate', (string)$ur);
            set_setting('aff_packages', trim((string)($_POST['aff_packages'] ?? '')));
            set_setting('aff_usdt_auto', isset($_POST['aff_usdt_auto']) ? '1' : '0');
            set_setting('verify_withdraw', isset($_POST['verify_withdraw']) ? '1' : '0');
            set_setting('verify_promo', isset($_POST['verify_promo']) ? '1' : '0');
            set_setting('verify_upgrade', isset($_POST['verify_upgrade']) ? '1' : '0');
            if (array_key_exists('aff_okx_key', $_POST)) set_setting('aff_okx_key', trim((string)$_POST['aff_okx_key']));
            if (!empty($_POST['aff_okx_secret'])) set_setting('aff_okx_secret', secret_encrypt(trim((string)$_POST['aff_okx_secret'])));
            if (!empty($_POST['aff_okx_pass'])) set_setting('aff_okx_pass', secret_encrypt(trim((string)$_POST['aff_okx_pass'])));
            $okMsg = '';
            if (aff_okx_configured()) {
                $ci = aff_okx_chain_info('TRC20');
                $okMsg = !empty($ci['ok'])
                    ? '；OKX 连接正常（' . (string)$ci['chain'] . ' 手续费 ' . money((float)$ci['minFee']) . ' USDT，最低提币 ' . money((float)$ci['minWd']) . ' USDT）'
                    : '；但 OKX 连接失败：' . (string)($ci['msg'] ?? '未知错误');
            }
            flash('推广设置已保存' . $okMsg, $okMsg === '' || str_contains($okMsg, '正常') ? 'ok' : 'err');
            redirect('/admin/promo');
        }
        if ($act === 'okx_test') {
            if (!aff_okx_configured()) { flash('请先填写 OKX API Key / Secret / Passphrase 并保存', 'err'); redirect('/admin/promo'); }
            $ci = aff_okx_chain_info('TRC20');
            flash(!empty($ci['ok'])
                ? ('OKX 连接成功：' . (string)$ci['chain'] . '，手续费 ' . money((float)$ci['minFee']) . ' USDT，最低提币 ' . money((float)$ci['minWd']) . ' USDT')
                : ('OKX 连接失败：' . (string)($ci['msg'] ?? '未知错误')), !empty($ci['ok']) ? 'ok' : 'err');
            redirect('/admin/promo');
        }
        if ($act === 'wd_auto') {
            $id = (int)($_POST['id'] ?? 0);
            $w = aff_withdraw_by_id($id);
            if (!$w || ($w['status'] ?? '') !== 'pending') { flash('提现单不存在或已处理', 'err'); redirect('/admin/promo'); }
            $r = aff_okx_withdraw($w);
            if (!empty($r['ok'])) {
                db()->prepare("UPDATE aff_withdraws SET status='paid', done_at=?, note=? WHERE id=?")
                    ->execute([now(), '自动提币 wdId=' . (string)($r['wd_id'] ?? ''), $id]);
                flash('已自动提币 ' . money((float)($r['amt'] ?? 0)) . ' USDT（wdId ' . (string)($r['wd_id'] ?? '') . '）', 'ok');
            } else {
                db()->prepare("UPDATE aff_withdraws SET note=? WHERE id=?")
                    ->execute(['自动提币失败：' . mb_substr((string)($r['msg'] ?? ''), 0, 180), $id]);
                flash('自动提币失败：' . (string)($r['msg'] ?? ''), 'err');
            }
            redirect('/admin/promo');
        }
        if ($act === 'rate') {
            $id = (int)($_POST['id'] ?? 0);
            $r = max(0, min(100, (float)($_POST['rate'] ?? 0)));
            db()->prepare("UPDATE affiliates SET rate=? WHERE id=?")->execute([$r, $id]);
            flash('已修改提成比例为 ' . $r . '%', 'ok');
            redirect('/admin/promo' . (!empty($_POST['back']) ? '?aff=' . $id : ''));
        }
        if ($act === 'wd_paid' || $act === 'wd_reject') {
            $id = (int)($_POST['id'] ?? 0);
            $st = $act === 'wd_paid' ? 'paid' : 'rejected';
            db()->prepare("UPDATE aff_withdraws SET status=?, done_at=?, note=? WHERE id=? AND status='pending'")
                ->execute([$st, now(), trim((string)($_POST['note'] ?? '')), $id]);
            flash($act === 'wd_paid' ? '已标记打款' : '已拒绝该提现申请（金额退回余额）', 'ok');
            redirect('/admin/promo');
        }
        redirect('/admin/promo');
    }

    $affId = (int)($_GET['aff'] ?? 0);
    if ($affId > 0) {
        $a = aff_row_by_id($affId);
        if (!$a) { flash('推广员不存在', 'err'); redirect('/admin/promo'); }
        $st = aff_stats($affId);
        $clicks = db()->query("SELECT * FROM aff_clicks WHERE aff_id=$affId ORDER BY id DESC LIMIT 100")->fetchAll();
        $ords = db()->query("SELECT * FROM aff_orders WHERE aff_id=$affId ORDER BY id DESC LIMIT 100")->fetchAll();
        $ups = db()->query("SELECT * FROM aff_upgrades WHERE aff_id=$affId ORDER BY id DESC LIMIT 30")->fetchAll();
        $wds = db()->query("SELECT * FROM aff_withdraws WHERE aff_id=$affId ORDER BY id DESC LIMIT 50")->fetchAll();
        page('推广详情', function () use ($a, $st, $clicks, $ords, $ups, $wds) {
            echo '<div class="actions" style="justify-content:space-between;align-items:center"><h2 style="margin:0">推广员：' . e($a['email']) . '</h2><a class="btn ghost" href="/admin/promo">返回推广列表</a></div>';
            echo '<div class="panel">';
            $aLink = aff_link_url((string)$a['code']);
            echo '<p class="muted small" style="margin-top:0">推广码 <b class="mono">' . e($a['code']) . '</b> · 注册时间 ' . e($a['created_at']) . ' · 推广链接 <a class="mono" href="' . e($aLink) . '" target="_blank" rel="noopener">' . e($aLink) . '</a></p>';
            echo '<div class="actions" style="gap:8px;flex-wrap:wrap;margin-bottom:4px"><a class="btn sm" href="/promo?as=' . (int)$a['id'] . '" target="_blank" rel="noopener">查看他的推广页面</a><a class="btn sm ghost" href="' . e($aLink) . '" target="_blank" rel="noopener">打开专属链接</a></div>';
            echo '<div class="actions" style="gap:10px;flex-wrap:wrap">';
            foreach ([['点击量', (string)$st['clicks'] . '（今日 ' . (int)$st['clicks_today'] . '）'], ['成交订单', (int)$st['orders'] . ' 笔'],
                      ['成交总额', '¥' . money($st['amount'])], ['累计提成', '¥' . money($st['commission'])],
                      ['已打款', '¥' . money($st['paid_out'])], ['待处理提现', '¥' . money($st['pending_out'])], ['可提现余额', '¥' . money($st['balance'])]] as $c) {
                echo '<div class="orderitem" style="padding:10px 14px"><div class="muted small">' . $c[0] . '</div><b style="font-size:18px;font-weight:400">' . $c[1] . '</b></div>';
            }
            echo '</div>';
            echo '<form method="post" action="/admin/promo" style="margin-top:14px;display:flex;gap:8px;align-items:flex-end;flex-wrap:wrap">' . csrf_field()
               . '<input type="hidden" name="act" value="rate"><input type="hidden" name="id" value="' . (int)$a['id'] . '"><input type="hidden" name="back" value="1">'
               . '<label style="margin:0">当前提成比例 %<input type="number" name="rate" step="0.1" min="0" max="100" value="' . e((string)$a['rate']) . '" style="width:110px"></label>'
               . '<button class="btn sm" type="submit">修改提成</button></form>';
            echo '</div>';

            echo '<div class="panel"><h3 style="margin-top:0">提现申请</h3>';
            if (!$wds) echo '<p class="muted">暂无提现记录。</p>';
            foreach ($wds as $w) {
                $ws = (string)$w['status'];
                $wcl = $ws === 'paid' ? 'ok' : ($ws === 'rejected' ? 'bad' : 'warn');
                echo '<div class="orderitem" style="display:block"><div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap">';
                $isU = (($w['method'] ?? 'alipay') === 'usdt');
                echo '<div><b>¥' . e(money((float)$w['amount'])) . '</b> <span class="pill ' . $wcl . '">' . e(aff_withdraw_status_text($ws)) . '</span>';
                if ($isU) {
                    echo '<div class="muted small">' . e($w['created_at']) . ' · USDT ' . e(money((float)($w['usdt_amount'] ?? 0))) . ' USDT · ' . e((string)($w['usdt_chain'] ?? '')) . '</div>';
                    echo '<div class="small mono">' . e((string)($w['usdt_addr'] ?? '')) . '</div>';
                } else {
                    echo '<div class="muted small">' . e($w['created_at']) . ' · 支付宝 ' . e((string)$w['alipay_account']) . ' ' . e((string)$w['alipay_name']) . '</div>';
                    if (!empty($w['qr_file'])) echo '<div class="small"><a href="/' . e((string)$w['qr_file']) . '" target="_blank" rel="noopener">查看收款码</a></div>';
                }
                echo '</div><div class="actions" style="align-items:center">';
                if ($ws === 'pending') {
                    echo '<form method="post" action="/admin/promo" class="inline">' . csrf_field() . '<input type="hidden" name="act" value="wd_paid"><input type="hidden" name="id" value="' . (int)$w['id'] . '"><button class="btn xs">标记已打款</button></form>';
                    echo '<form method="post" action="/admin/promo" class="inline" data-confirm="拒绝这笔提现？金额会退回推广员余额。">' . csrf_field() . '<input type="hidden" name="act" value="wd_reject"><input type="hidden" name="id" value="' . (int)$w['id'] . '"><button class="btn xs danger">拒绝</button></form>';
                }
                echo '</div></div></div>';
            }
            echo '</div>';

            echo '<div class="panel"><h3 style="margin-top:0">成交订单</h3>';
            if (!$ords) echo '<p class="muted">暂无成交订单。</p>';
            elseif ($ords) {
                echo '<table><tr><th>订单号</th><th>买家邮箱</th><th>金额</th><th>提成比例</th><th>佣金</th><th>时间</th></tr>';
                foreach ($ords as $o) {
                    echo '<tr><td class="mono">' . e((string)$o['order_no']) . '</td><td>' . e((string)$o['buyer_email']) . '</td><td>¥' . e(money((float)$o['amount'])) . '</td><td>' . e((string)$o['rate']) . '%</td><td>¥' . e(money((float)$o['commission'])) . '</td><td class="small">' . e((string)$o['created_at']) . '</td></tr>';
                }
                echo '</table>';
            }
            echo '</div>';

            if ($ups) {
                echo '<div class="panel"><h3 style="margin-top:0">升级记录</h3><table><tr><th>升级单号</th><th>金额</th><th>目标提成</th><th>状态</th><th>时间</th></tr>';
                foreach ($ups as $u) {
                    echo '<tr><td class="mono">' . e((string)$u['upgrade_no']) . '</td><td>¥' . e(money((float)$u['price'])) . '</td><td>' . e((string)$u['rate']) . '%</td><td>' . e(aff_upgrade_status_text((string)$u['status'])) . '</td><td class="small">' . e((string)$u['created_at']) . '</td></tr>';
                }
                echo '</table></div>';
            }

            echo '<div class="panel"><h3 style="margin-top:0">最近点击（' . count($clicks) . '）</h3>';
            if (!$clicks) echo '<p class="muted">暂无点击记录。</p>';
            else {
                echo '<table><tr><th>时间</th><th>IP</th><th>落地页</th><th>来源</th></tr>';
                foreach ($clicks as $c) {
                    echo '<tr><td class="small">' . e(date('Y-m-d H:i:s', (int)$c['ts'])) . '</td><td class="mono small">' . e((string)$c['ip']) . '</td><td class="small">' . e((string)$c['path']) . '</td><td class="small">' . e(mb_substr((string)$c['referer'], 0, 60)) . '</td></tr>';
                }
                echo '</table>';
            }
            echo '</div>';
        });
        exit;
    }

    $rows = db()->query("SELECT * FROM affiliates ORDER BY id DESC LIMIT 500")->fetchAll();
    $wds = db()->query("SELECT * FROM aff_withdraws WHERE status='pending' ORDER BY id DESC LIMIT 100")->fetchAll();
    $clicksTotal = (int)db()->query("SELECT COUNT(*) FROM aff_clicks")->fetchColumn();
    $commTotal = (float)db()->query("SELECT COALESCE(SUM(commission),0) FROM aff_orders")->fetchColumn();

    page('推广返佣', function () use ($rows, $wds, $clicksTotal, $commTotal) {
        $pct = function (float $v): string { return rtrim(rtrim(money($v), '0'), '.'); };
        echo '<div class="actions" style="justify-content:space-between;align-items:center;flex-wrap:wrap"><h2 style="margin:0">推广返佣</h2>';
        echo '<span class="muted small">推广员 ' . count($rows) . ' 人 · 总点击 ' . $clicksTotal . ' · 累计佣金 ¥' . money($commTotal) . '</span></div>';

        echo '<div class="panel" id="affset"><h3 style="margin-top:0">推广设置</h3>';
        echo '<form method="post" action="/admin/promo">' . csrf_field() . '<input type="hidden" name="act" value="settings">';
        echo '<label class="row"><input type="checkbox" name="aff_on" value="1"' . (aff_enabled() ? ' checked' : '') . '> 开启推广返佣功能（关闭后前台入口隐藏、不再计新佣金）</label>';
        echo '<div class="row2"><label>默认提成百分比<span style="display:flex;align-items:center;gap:8px"><input type="number" name="aff_default_rate" step="0.1" min="0" max="100" style="flex:1;min-width:0" value="' . e($pct(aff_default_rate())) . '"><span style="font-size:13px;color:#c9c9c9">%</span></span></label>';
        echo '<label>最低提现金额（元）<input type="number" name="aff_min_withdraw" step="0.01" min="0" value="' . e((string)(float)setting('aff_min_withdraw', '1')) . '"></label></div>';
        echo '<label>USDT 提现汇率（1 USDT 折合人民币，如 7.2）<input type="number" name="aff_usdt_rate" step="0.0001" min="0.01" value="' . e((string)aff_usdt_rate()) . '"></label>';
        echo '<label class="row"><input type="checkbox" name="aff_usdt_auto" value="1"' . (aff_okx_auto_enabled() ? ' checked' : '') . '> 开启 USDT 自动提现（用户申请 USDT 提现时自动通过 OKX 提币，无需人工处理）</label>';
        echo '<label class="row"><input type="checkbox" name="verify_withdraw" value="1"' . (verify_withdraw_enabled() ? ' checked' : '') . '> 提现时启用 Cloudflare 人机验证（用户申请提现前需通过验证）</label>';
        echo '<label class="row"><input type="checkbox" name="verify_promo" value="1"' . (verify_promo_enabled() ? ' checked' : '') . '> 生成/查询推广链接时启用 Cloudflare 人机验证</label>';
        echo '<label class="row"><input type="checkbox" name="verify_upgrade" value="1"' . (verify_upgrade_enabled() ? ' checked' : '') . '> 升级提成时启用 Cloudflare 人机验证</label>';
        echo '<div class="row2"><label>欧易 API Key<input type="text" name="aff_okx_key" value="' . e((string)setting('aff_okx_key', '')) . '" placeholder="OKX 的 API Key"></label>';
        echo '<label>欧易 Secret Key<input type="password" name="aff_okx_secret" placeholder="' . (setting('aff_okx_secret', '') !== '' ? '已保存，留空不修改' : 'OKX 的 Secret Key') . '"></label></div>';
        echo '<label>欧易 Passphrase<input type="password" name="aff_okx_pass" placeholder="' . (setting('aff_okx_pass', '') !== '' ? '已保存，留空不修改' : '创建 API Key 时设置的 Passphrase') . '"></label>';
        $sip = aff_server_ip();
        echo '<p class="muted small">需在欧易 API 管理里给这个 Key 绑定服务器出口 IP 白名单' . ($sip !== '' ? '（当前服务器出口 IP：' . e($sip) . '，自动检测）' : '') . '并勾选「提现」权限；保存时会自动测试连接。自动提币会扣除链上手续费（TRC20 约 1 USDT），金额不够会自动转人工。</p>';
        echo '<label>付费升级套餐（每行一条：价格:提成%，例如 30:30 表示 ¥30 升级到 30%）<textarea name="aff_packages" rows="3" placeholder="30:30&#10;100:40">' . e((string)setting('aff_packages', "30:30")) . '</textarea></label>';
        echo '<p class="muted small">升级是一次性付费、永久生效；修改只影响之后的新升级。</p>';
        echo '<button class="btn" type="submit">保存推广设置</button></form></div>';

        echo '<h3>提现申请（待处理 ' . count($wds) . '）</h3>';
        if (!$wds) echo '<div class="panel"><p class="muted">暂无待处理的提现申请。</p></div>';
        if ($wds) {
            echo '<table><tr><th>ID</th><th>推广员</th><th>金额</th><th>方式</th><th>收款信息</th><th>时间</th><th>操作</th></tr>';
            foreach ($wds as $w) {
                $isU = (($w['method'] ?? 'alipay') === 'usdt');
                echo '<tr><td>' . (int)$w['id'] . '</td><td>' . e((string)$w['email']) . '</td><td>¥' . e(money((float)$w['amount'])) . '</td>';
                echo '<td>' . ($isU ? '<span class="tag">USDT</span>' : '<span class="tag">支付宝</span>') . '</td><td>';
                if ($isU) {
                    echo '<span class="mono small">' . e((string)($w['usdt_addr'] ?? '')) . '</span> <span class="pill">' . e((string)($w['usdt_chain'] ?? '')) . '</span> <div class="small">应付 ' . e(money((float)($w['usdt_amount'] ?? 0))) . ' USDT</div>';
                } else {
                    echo e((string)$w['alipay_account']) . ' ' . e((string)$w['alipay_name']);
                    if (!empty($w['qr_file'])) echo ' <a href="/' . e((string)$w['qr_file']) . '" target="_blank" rel="noopener">收款码</a>';
                }
                echo '</td><td class="small">' . e((string)$w['created_at']) . ((string)($w['note'] ?? '') !== '' ? '<div class="small muted">' . e(mb_substr((string)$w['note'], 0, 60)) . '</div>' : '') . '</td><td>';
                if ($isU && aff_okx_configured()) {
                    echo '<form method="post" action="/admin/promo" class="inline">' . csrf_field() . '<input type="hidden" name="act" value="wd_auto"><input type="hidden" name="id" value="' . (int)$w['id'] . '"><button class="btn xs">自动提币</button></form> ';
                }
                echo '<form method="post" action="/admin/promo" class="inline">' . csrf_field() . '<input type="hidden" name="act" value="wd_paid"><input type="hidden" name="id" value="' . (int)$w['id'] . '"><button class="btn xs">已打款</button></form> ';
                echo '<form method="post" action="/admin/promo" class="inline" data-confirm="拒绝这笔提现？">' . csrf_field() . '<input type="hidden" name="act" value="wd_reject"><input type="hidden" name="id" value="' . (int)$w['id'] . '"><button class="btn xs danger">拒绝</button></form>';
                echo '</td></tr>';
            }
            echo '</table>';
        }

        $allWds = db()->query("SELECT * FROM aff_withdraws ORDER BY id DESC LIMIT 50")->fetchAll();
        if ($allWds) {
            echo '<details class="fold"><summary>全部提现记录（最近 50 条）</summary><div class="foldbody"><table><tr><th>ID</th><th>推广员</th><th>金额</th><th>方式/收款信息</th><th>状态</th><th>时间</th><th>处理时间</th></tr>';
            foreach ($allWds as $w) {
                $ws = (string)$w['status'];
                $wcl = $ws === 'paid' ? 'ok' : ($ws === 'rejected' ? 'bad' : 'warn');
                $isU = (($w['method'] ?? 'alipay') === 'usdt');
                $recv = $isU ? ('USDT ' . money((float)($w['usdt_amount'] ?? 0)) . ' → ' . (string)($w['usdt_addr'] ?? '') . ' (' . (string)($w['usdt_chain'] ?? '') . ')') : ((string)$w['alipay_account'] . ' ' . (string)$w['alipay_name']);
                echo '<tr><td>' . (int)$w['id'] . '</td><td>' . e((string)$w['email']) . '</td><td>¥' . e(money((float)$w['amount'])) . '</td><td class="small">' . ($isU ? '<span class="tag">USDT</span> ' : '<span class="tag">支付宝</span> ') . e($recv) . '</td><td><span class="pill ' . $wcl . '">' . e(aff_withdraw_status_text($ws)) . '</span></td><td class="small">' . e((string)$w['created_at']) . '</td><td class="small">' . e((string)$w['done_at']) . '</td></tr>';
            }
            echo '</table></div></details>';
        }

        echo '<h3>推广员列表</h3>';
        if (!$rows) { echo '<div class="panel"><p class="muted">还没有推广员。用户在前台「推广返佣」输入邮箱后会自动出现在这里。</p></div>'; }
        if ($rows) {
            echo '<table><tr><th>邮箱</th><th>推广码</th><th>提成</th><th>点击</th><th>成交</th><th>累计提成</th><th>可提现</th><th>已打款</th><th>操作</th></tr>';
            foreach ($rows as $a) {
                $s = aff_stats((int)$a['id']);
                $aLink = aff_link_url((string)$a['code']);
                echo '<tr><td>' . e((string)$a['email']) . '</td><td class="mono"><a href="' . e($aLink) . '" target="_blank" rel="noopener">' . e((string)$a['code']) . '</a></td><td>' . e($pct((float)$a['rate'])) . '%</td>';
                echo '<td>' . (int)$s['clicks'] . '</td><td>' . (int)$s['orders'] . '</td><td>¥' . e(money($s['commission'])) . '</td><td>¥' . e(money($s['balance'])) . '</td><td>¥' . e(money($s['paid_out'])) . '</td>';
                echo '<td><a class="btn xs ghost" href="/admin/promo?aff=' . (int)$a['id'] . '">详情</a> <a class="btn xs ghost" href="/promo?as=' . (int)$a['id'] . '" target="_blank" rel="noopener">推广页</a></td></tr>';
            }
            echo '</table>';
        }
    });
    exit;
}

elseif ($path === '/admin/plans') {
    require_admin();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $act = (string)($_POST['act'] ?? '');
        if ($act === 'del') {
            db()->prepare("DELETE FROM plans WHERE id=?")->execute([(int)$_POST['id']]);
        } elseif ($act === 'toggle') {
            db()->prepare("UPDATE plans SET enabled=1-enabled WHERE id=?")->execute([(int)$_POST['id']]);
        }
        flash('已保存'); redirect('/admin/plans');
    }
    $plans = db()->query("SELECT * FROM plans ORDER BY sort,id")->fetchAll();
    page('套餐管理', function () use ($plans) {
        echo '<div class="actions" style="justify-content:space-between;align-items:center">';
        echo '<h2 style="margin:0">套餐管理</h2>';
        echo '<a class="btn" href="/admin/plans/new">新增套餐</a></div>';
        if (!$plans) { echo '<div class="panel"><p class="muted">还没有套餐，点右上角「新增套餐」。</p></div>'; return; }
        echo '<table><tr><th>ID</th><th>名称</th><th>范围</th><th>天数</th><th>流量</th><th>价格</th><th>状态</th><th></th></tr>';
        foreach ($plans as $p) {
            $isTop = (($p['kind'] ?? 'normal') === 'topup');
            $sc = $isTop ? '<span class="tag">加量包</span>'
                         : (($p['scope'] ?? 'single') === 'all' ? '<span class="tag provisioned">全地区</span>' : '<span class="tag">单地区</span>');
            echo '<tr><td>' . (int)$p['id'] . '</td><td>' . e($p['name']) . '</td><td>' . $sc . '</td><td>' . ($isTop ? '—' : e(days_label($p['days']))) . '</td>';
            echo '<td>' . e(gb_text($p['traffic_gb'])) . '</td><td>¥' . e(money((float)$p['price'])) . '</td>';
            echo '<td>' . ((int)$p['enabled'] ? '上架' : '下架') . '</td><td>';
            echo '<a class="btn xs ghost" href="/admin/plans/' . (int)$p['id'] . '/edit">编辑</a> ';
            echo '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="' . (int)$p['id'] . '"><button class="btn xs">切换</button></form> ';
            echo '<form method="post" class="inline" data-confirm="确定删除这个套餐？">' . csrf_field() . '<input type="hidden" name="act" value="del"><input type="hidden" name="id" value="' . (int)$p['id'] . '"><button class="btn xs danger">删除</button></form>';
            echo '</td></tr>';
        }
        echo '</table>';
    });
}

elseif ($path === '/admin/plans/new') {
    require_admin();
    $err = '';
    $src = ['kind' => 'normal', 'days' => '30', 'traffic_gb' => '100', 'traffic_unit' => 'gb',
            'price' => '9.90', 'scope' => 'single', 'sort' => '0', 'enabled' => 1];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        [$vals, $err] = plan_post_values($_POST);
        if ($err === '') {
            $st = db()->prepare("INSERT INTO plans (name,days,traffic_gb,price,enabled,sort,badge,descr,scope,kind,reset_mode) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $st->execute([$vals['name'], $vals['days'], $vals['traffic_gb'], $vals['price'], $vals['enabled'], $vals['sort'],
                          $vals['badge'], $vals['descr'], $vals['scope'], $vals['kind'], $vals['reset_mode']]);
            flash('套餐已添加：' . $vals['name']);
            redirect('/admin/plans');
        }
        $src = $_POST; $src['enabled'] = isset($_POST['enabled']) ? 1 : 0;
    }
    page('新增套餐', function () use ($src, $err) { plan_form($src, '', $err, '新增套餐'); });
}

elseif (preg_match('#^/admin/plans/(\d+)/edit$#', $path, $m)) {
    require_admin();
    $id = (int)$m[1];
    $st = db()->prepare("SELECT * FROM plans WHERE id=?");
    $st->execute([$id]);
    $plan = $st->fetch();
    if (!$plan) { http_response_code(404); exit('套餐不存在'); }
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        [$vals, $err] = plan_post_values($_POST);
        if ($err === '') {
            $st = db()->prepare("UPDATE plans SET name=?,days=?,traffic_gb=?,price=?,enabled=?,sort=?,badge=?,descr=?,scope=?,kind=?,reset_mode=? WHERE id=?");
            $st->execute([$vals['name'], $vals['days'], $vals['traffic_gb'], $vals['price'], $vals['enabled'], $vals['sort'],
                          $vals['badge'], $vals['descr'], $vals['scope'], $vals['kind'], $vals['reset_mode'], $id]);
            flash('套餐已保存：' . $vals['name']);
            redirect('/admin/plans');
        }
        $src = $_POST; $src['enabled'] = isset($_POST['enabled']) ? 1 : 0;
    } else {
        $gb = (float)$plan['traffic_gb'];
        $src = $plan;
        if ($gb >= 1024 && abs($gb / 1024 - round($gb / 1024, 3)) < 0.0005) {
            $src['traffic_gb'] = rtrim(rtrim(number_format($gb / 1024, 3, '.', ''), '0'), '.');
            $src['traffic_unit'] = 'tb';
        } elseif ($gb > 0 && $gb < 1) {
            $mb = round($gb * 1024, 3);
            if (abs($mb - round($mb)) < 0.05) $mb = (int)round($mb); // 500.019 还原成 500
            $src['traffic_gb'] = rtrim(rtrim(number_format($mb, 3, '.', ''), '0'), '.');
            $src['traffic_unit'] = 'mb';
        } else {
            $src['traffic_gb'] = rtrim(rtrim(number_format($gb, 3, '.', ''), '0'), '.');
            $src['traffic_unit'] = 'gb';
        }
    }
    page('编辑套餐', function () use ($src, $err, $id) { plan_form($src, '/admin/plans/' . $id . '/edit', $err, '编辑套餐'); });
}

elseif (preg_match('#^/admin/orders/([A-Za-z0-9]+)/edit$#', $path, $m)) {
    require_admin();
    $o = get_order($m[1]);
    if (!$o) { http_response_code(404); exit('订单不存在'); }
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $r = admin_update_order($o, $_POST);
        if (!$r['ok']) {
            $err = (string)$r['msg'];
        } else {
            flash('已保存：' . (int)$r['updated'] . ' 个面板账号已同步'
                . (empty($r['errors']) ? '' : '；失败：' . implode(' | ', $r['errors'])),
                empty($r['errors']) ? 'ok' : 'err');
            redirect('/admin/orders');
        }
        $o = get_order($m[1]) ?: $o;
    }
    $expDefault = trim((string)($o['expire_at'] ?? '')) !== ''
        ? date('Y-m-d', strtotime((string)$o['expire_at']))
        : date('Y-m-d', (strtotime((string)$o['paid_at']) ?: time()) + (int)$o['days'] * 86400);
    $accs = order_accounts((int)$o['id']);
    $latePaid = ($o['paid_at'] ?? '') !== '' && ($o['created_at'] ?? '') !== ''
        && (strtotime((string)$o['paid_at']) - strtotime((string)$o['created_at'])) > 86400;
    page('编辑用户', function () use ($o, $accs, $err, $expDefault, $latePaid) {
        echo '<div class="panel narrow"><h2>编辑用户 · ' . e((string)$o['order_no']) . '</h2>';
        echo '<p class="muted small">' . e((string)$o['plan_name']) . ' · ' . e((string)($o['region'] ?? '')) . '</p>';
        if ($err !== '') echo '<div class="alert err">' . e($err) . '</div>';
        echo '<form method="post">' . csrf_field();
        echo '<label>邮箱<input type="email" name="email" value="' . e((string)$o['email']) . '"></label>';
        echo '<label>备注<input type="text" name="note" value="' . e((string)($o['admin_note'] ?? '')) . '" placeholder="内部备注（同步为面板备注）"></label>';
        echo '<div class="row2"><label>流量上限（GB，0=不限）<input type="number" step="0.1" min="0" name="limit_gb" value="' . e((string)(float)$o['traffic_gb']) . '"></label>';
        echo '<label>到期时间<input type="date" data-picker name="expire_at" value="' . e($expDefault) . '"></label></div>';
        echo '<label class="row"><input type="checkbox" name="enabled" value="1"' . ((int)($o['panel_enable'] ?? 1) ? ' checked' : '') . '> 启用（取消勾选 = 停用，面板账号同时禁用）</label>';
        echo '<div class="actions"><button class="btn">保存并同步</button><a class="btn ghost" href="/admin/orders">返回</a></div>';
        echo '</form>';
        if ($accs) {
            echo '<div class="muted small" style="margin-top:18px">面板账号</div>';
            echo '<table><tr><th>地区</th><th>UUID</th><th>已用</th></tr>';
            foreach ($accs as $a) {
                echo '<tr><td>' . e((string)$a['region']) . '</td><td class="mono small">' . e((string)$a['uuid']) . '</td><td>' . e(gb_text($a['usage_gb'])) . '</td></tr>';
            }
            echo '</table>';
        }
        echo '</div>';
    });
}

elseif ($path === '/admin/orders') {
    require_admin();
    expire_stale_orders();

    $q  = trim((string)($_GET['q'] ?? ''));
    $st = (string)($_GET['st'] ?? '');
    $d1 = (string)($_GET['d1'] ?? '');
    $d2 = (string)($_GET['d2'] ?? '');
    $w = []; $args = [];
    if ($q !== '') {
        $w[] = "(order_no LIKE ? OR email LIKE ? OR plan_name LIKE ?)";
        $like = '%' . $q . '%';
        $args[] = $like; $args[] = $like; $args[] = $like;
    }
    if (in_array($st, ['pending', 'paid', 'provisioned', 'failed', 'expired'], true)) { $w[] = "status=?"; $args[] = $st; }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d1)) { $w[] = "created_at >= ?"; $args[] = $d1 . ' 00:00:00'; }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d2)) { $w[] = "created_at <= ?"; $args[] = $d2 . ' 23:59:59'; }
    $where = $w ? (' WHERE ' . implode(' AND ', $w)) : '';

    $cntSt = db()->prepare("SELECT COUNT(*) FROM orders" . $where);
    $cntSt->execute($args);
    $total = (int)$cntSt->fetchColumn();

    $stq = db()->prepare("SELECT * FROM orders" . $where . " ORDER BY id DESC LIMIT 200");
    $stq->execute($args);
    $rows = $stq->fetchAll();

    $qs = http_build_query(array_filter(['q' => $q, 'st' => $st, 'd1' => $d1, 'd2' => $d2], fn($v) => $v !== ''));

    page('订单管理', function () use ($rows, $total, $q, $st, $d1, $d2, $qs) {
        // 提成升级订单（aff_upgrades）也并进同一张订单表
        $ups = db()->query("SELECT u.*, COALESCE(a.email,'') AS email FROM aff_upgrades u LEFT JOIN affiliates a ON a.id=u.aff_id ORDER BY u.id DESC LIMIT 200")->fetchAll();
        $upRows = [];
        foreach ($ups as $u) {
            if ($q !== '') {
                $hit = (stripos((string)$u['upgrade_no'], $q) !== false) || (stripos((string)$u['email'], $q) !== false) || (mb_strpos('提成升级', $q) !== false);
                if (!$hit) continue;
            }
            if ($st !== '') {
                if ($st === 'pending') { if ((string)$u['status'] !== 'pending') continue; }
                elseif (in_array($st, ['paid', 'provisioned'], true)) { if ((string)$u['status'] !== 'paid') continue; }
                else { continue; }
            }
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d1) && (string)$u['created_at'] < $d1 . ' 00:00:00') continue;
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d2) && (string)$u['created_at'] > $d2 . ' 23:59:59') continue;
            $upRows[] = $u;
        }
        $items = [];
        foreach ($rows as $o) $items[] = ['kind' => 'order', 'ts' => (string)$o['created_at'], 'id' => (int)$o['id'], 'o' => $o];
        foreach ($upRows as $u) $items[] = ['kind' => 'up', 'ts' => (string)$u['created_at'], 'id' => (int)$u['id'], 'u' => $u];
        usort($items, function ($x, $y) { $c = strcmp($y['ts'], $x['ts']); return $c !== 0 ? $c : ($y['id'] <=> $x['id']); });

        echo '<div class="actions" style="justify-content:space-between;align-items:center"><h2 style="margin:0">订单管理</h2>';
        echo '<span class="muted small">共 ' . (int)$total . ' 条' . ($upRows ? ' + 提成升级 ' . count($upRows) . ' 条' : '') . ($total > 200 ? '（最新 200 条）' : '') . '</span></div>';

        echo '<form method="get" action="/admin/orders" class="panel filterbar">';
        echo '<label>关键词<input type="text" name="q" value="' . e($q) . '" placeholder="订单号 / 邮箱 / 套餐"></label>';
        echo '<label>状态<select name="st" data-nice><option value="">全部状态</option>';
        foreach (['pending' => '待付款', 'paid' => '已付款', 'provisioned' => '已开通', 'failed' => '支付失败', 'expired' => '已失效'] as $k => $v) {
            echo '<option value="' . $k . '"' . ($st === $k ? ' selected' : '') . '>' . $v . '</option>';
        }
        echo '</select></label>';
        echo '<label>开始日期<input type="date" name="d1" data-picker value="' . e($d1) . '"></label>';
        echo '<label>结束日期<input type="date" name="d2" data-picker value="' . e($d2) . '"></label>';
        echo '<div class="actions" style="margin:6px 0 0"><button class="btn">筛选</button><a class="btn ghost" href="/admin/orders">重置</a></div>';
        echo '</form>';

        if (!$items) { echo '<div class="panel"><p class="muted">没有符合条件的订单。</p></div>'; return; }

        echo '<table><tr><th>订单号</th><th>套餐</th><th>地区</th><th>金额</th><th>邮箱</th><th>状态</th><th>最近使用</th><th>时间</th><th>操作</th></tr>';
        $stMap = ['pending' => '待付款', 'paid' => '已付款', 'provisioned' => '已开通', 'failed' => '支付失败', 'expired' => '已失效', 'refunded' => '已退款'];
        $uStMap = ['pending' => ['待付款', 'pending'], 'paid' => ['已支付', 'provisioned'], 'cancelled' => ['已取消', 'failed']];
        foreach ($items as $it) {
            if ($it['kind'] === 'up') {
                $u = $it['u'];
                $ust = (string)$u['status'];
                [$utxt, $ucl] = $uStMap[$ust] ?? [$ust, ''];
                echo '<tr><td class="mono">' . e((string)$u['upgrade_no']) . '</td>';
                echo '<td>提成升级 <span class="muted small">→ ' . e(rtrim(rtrim(money((float)$u['rate']), '0'), '.')) . '%</span></td>';
                echo '<td>—</td><td>¥' . e(money((float)$u['price'])) . '</td><td>' . e((string)$u['email']) . '</td>';
                echo '<td><span class="tag ' . e($ucl) . '">' . e($utxt) . '</span></td>';
                echo '<td class="small">—</td>';
                echo '<td class="small">' . e((string)$u['created_at']) . '</td>';
                echo '<td><a class="btn xs ghost" href="/admin/promo?aff=' . (int)$u['aff_id'] . '">查看推广员</a></td></tr>';
                continue;
            }
            $o = $it['o'];
            echo '<tr><td class="mono">' . e($o['order_no']) . '</td><td>' . e($o['plan_name']) . '</td>';
            echo '<td>' . e($o['region'] ?? '') . '</td>';
            echo '<td>¥' . e(money((float)$o['amount'])) . '</td><td>' . e($o['email']) . '</td>';
            echo '<td><span class="tag ' . e($o['status']) . '">' . e($stMap[$o['status']] ?? $o['status']) . '</span>';
            if ($o['status'] === 'pending') {
                $ts = (strtotime((string)$o['created_at']) ?: time()) + ORDER_TTL;
                echo '<div class="small cdwrap">剩余 <span class="cd" data-ts="' . (int)$ts . '">--</span></div>';
            }
            echo '</td>';
            echo '<td class="small">' . e(seen_text((string)($o['last_seen'] ?? ''))) . '</td>';
            echo '<td class="small">' . e($o['created_at']) . '</td><td>';
            if (in_array($o['status'], ['pending', 'expired'], true)) {
                echo '<form method="post" action="/admin/order/' . (int)$o['id'] . '" class="inline">' . csrf_field();
                echo '<input type="hidden" name="act" value="paid"><button class="btn xs">标记已付</button></form> ';
            }
            if ($o['status'] === 'provisioned') {
                $subHref = trim((string)($o['sub_token'] ?? '')) !== '' ? '/s/' . $o['sub_token'] : '/order/' . $o['order_no'];
                echo '<a class="btn xs ghost" target="_blank" href="' . e($subHref) . '">查看</a>';
                if ((int)($o['sub_id'] ?? 0) > 0) {
                    echo ' <a class="btn xs ghost" href="/admin/subs/' . (int)$o['sub_id'] . '/edit">编辑</a>';
                } else {
                    echo ' <a class="btn xs ghost" href="/admin/orders/' . e((string)$o['order_no']) . '/edit">编辑</a>';
                }
                echo ' ';
            }
            if (in_array($o['status'], ['paid','failed'], true)) {
                echo '<form method="post" action="/admin/order/' . (int)$o['id'] . '" class="inline">' . csrf_field();
                echo '<input type="hidden" name="act" value="retry"><button class="btn xs">重试开通</button></form> ';
            }
            echo '<form method="post" action="/admin/order/' . (int)$o['id'] . '" class="inline" data-confirm="删除这条订单记录？面板账号和订阅不受影响。">' . csrf_field();
            echo '<input type="hidden" name="act" value="del"><input type="hidden" name="back" value="' . e($qs) . '">';
            echo '<button class="btn xs danger">删除</button></form>';
            echo '</td></tr>';
        }
        echo '</table>';
    });
}

elseif (preg_match('#^/admin/order/(\d+)$#', $path, $m)) {
    require_admin();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $id = (int)$m[1];
        $act = (string)($_POST['act'] ?? '');
        if ($act === 'paid') {
            $o = get_order_by_id($id);
            if ($o) mark_paid($o['order_no'], 'MANUAL', 'manual');
        } elseif ($act === 'retry') {
            db()->prepare("UPDATE orders SET status='paid' WHERE id=?")->execute([$id]);
            provision_order($id);
            $o2 = get_order_by_id($id);
            if ($o2) aff_commission_for_order($o2);
        } elseif ($act === 'del') {
            db()->prepare("DELETE FROM order_accounts WHERE order_id=?")->execute([$id]);
            db()->prepare("DELETE FROM orders WHERE id=?")->execute([$id]);
        }
        flash($act === 'del' ? '订单已删除' : '操作完成');
    }
    $back = trim((string)($_POST['back'] ?? ''));
    redirect('/admin/orders' . ($back !== '' ? '?' . $back : ''));
}

elseif ($path === '/tutorial') {
    page('使用教程', function () {
        echo '<section class="hero" style="padding-bottom:4px"><h1>使用教程</h1>';
        echo '<p class="sub">三步搞定：下载客户端 → 导入订阅 → 一键连接</p></section>';

        $dlWin  = tut_dl('Hiddify-Windows-Setup-x64.exe', 'https://github.com/hiddify/hiddify-app/releases/latest/download/Hiddify-Windows-Setup-x64.exe');
        $dlApk  = tut_dl('Hiddify-Android-universal.apk', 'https://github.com/hiddify/hiddify-app/releases/latest/download/Hiddify-Android-universal.apk');
        $dlMac  = tut_dl('Hiddify-MacOS.dmg', 'https://github.com/hiddify/hiddify-app/releases/latest/download/Hiddify-MacOS.dmg');
        $local  = tut_dl_local('Hiddify-Windows-Setup-x64.exe');
        echo '<section class="panel" style="margin-top:26px">';
        echo '<h2 class="tut-h2"><span class="num">1</span> 下载客户端</h2>';
        echo '<p class="muted small" style="margin:6px 0 0">选择你正在使用的设备下载安装，装好后看第 3 步导入订阅。</p>';
        echo '<div class="tutdl">';
        echo '<div class="dlcard"><div class="os">🪟 Windows</div><div class="meta">安装版 · x64 · 约 49 MB</div>'
           . '<div class="dlbtns"><a class="btn" href="' . e($dlWin) . '"' . ($local ? ' download' : ' target="_blank" rel="noopener"') . '>下载 Windows 版</a>'
           . '<a class="btn ghost" href="https://www.transfernow.net/dl/20261221slu8FWJO" target="_blank" rel="noopener">备用下载</a></div></div>';
        echo '<div class="dlcard"><div class="os">🤖 Android</div><div class="meta">通用版 · Android 7.0+ · 约 180 MB</div>'
           . '<div class="dlbtns"><a class="btn" href="' . e($dlApk) . '"' . ($local ? ' download' : ' target="_blank" rel="noopener"') . '>下载安卓版</a>'
           . '<a class="btn ghost" href="https://www.transfernow.net/dl/202612217E4S2wzc" target="_blank" rel="noopener">备用下载</a></div></div>';
        echo '<div class="dlcard"><div class="os">🍎 macOS</div><div class="meta">DMG · Intel / Apple 芯片 · 约 120 MB</div>'
           . '<div class="dlbtns"><a class="btn" href="' . e($dlMac) . '"' . ($local ? ' download' : ' target="_blank" rel="noopener"') . '>下载 Mac 版</a>'
           . '<a class="btn ghost" href="https://www.transfernow.net/dl/20261221UQ3qU7vG" target="_blank" rel="noopener">备用下载</a></div></div>';
        echo '<div class="dlcard"><div class="os">📱 iPhone / iPad</div><div class="meta">App Store · 需要 iOS 15 或更高</div>'
           . '<a class="btn" href="https://apps.apple.com/us/app/hiddify-proxy-vpn/id6596777532" target="_blank" rel="noopener">前往 App Store</a></div>';
        echo '</div></section>';

        echo '<section class="panel" style="margin-top:18px">';
        echo '<h2 class="tut-h2"><span class="num">2</span> 拿到你的订阅链接</h2>';
        echo '<p>付款成功后，订阅链接会自动发到你下单时填写的邮箱，点开邮件里的链接即可复制。</p>';
        echo '<p>忘了也没关系，点这里随时查：<a class="btn ghost sm" href="/query" style="margin-left:6px">我的订阅</a></p>';
        echo '<p class="muted small">订阅链接相当于你的账号密码，不要发给别人，泄露了请联系客服重置。</p>';
        echo '</section>';

        echo '<section class="panel" style="margin-top:18px">';
        echo '<h2 class="tut-h2"><span class="num">3</span> 导入订阅</h2>';

        echo '<div class="tut-os">Windows</div><ol class="tut-ol">';
        echo '<li>双击安装包，按提示完成安装，打开 Hiddify。</li>';
        echo '<li>点左上角的 <b>+</b>，选择「从剪贴板添加」。</li>';
        echo '<li>粘贴订阅链接，点「添加 / 保存」。</li></ol>';

        echo '<div class="tut-os">macOS</div><ol class="tut-ol">';
        echo '<li>打开下载的 DMG，把 Hiddify 图标拖进「应用程序」文件夹。</li>';
        echo '<li>第一次打开如果提示「无法验证开发者」，在应用上点右键 → 打开 → 再点「打开」。</li>';
        echo '<li>点左上角的 <b>+</b> →「从剪贴板添加」，粘贴订阅链接后保存。</li></ol>';

        echo '<div class="tut-os">Android</div><ol class="tut-ol">';
        echo '<li>点上面的「下载安卓版」，安装时如果提示「未知来源」，允许本次安装即可。</li>';
        echo '<li>打开 App，点右下角的 <b>+</b> →「从剪贴板导入」。</li>';
        echo '<li>粘贴订阅链接，点保存，配置会出现在首页列表。</li></ol>';

        echo '<div class="tut-os">iPhone / iPad</div><ol class="tut-ol">';
        echo '<li>点「前往 App Store」，搜索 <b>Hiddify</b> 下载安装（需要 iOS 15 或更高）。中国区商店搜不到的话，换美区 / 港区 Apple ID 登录后再搜。</li>';
        echo '<li>打开 App，点右上角或列表下方的 <b>+</b> →「从剪贴板添加」，粘贴订阅链接后保存。</li>';
        echo '<li>点连接时系统会弹出「Hiddify 想要添加 VPN 配置」，点「允许」，验证 Face ID 或锁屏密码即可。</li></ol>';
        echo '</section>';

        echo '<section class="panel" style="margin-top:18px">';
        echo '<h2 class="tut-h2"><span class="num">4</span> 选择节点并连接</h2><ol class="tut-ol">';
        echo '<li>在列表里挑一个延迟低的节点（点节点右边的闪电图标可以测速，数字越小越快）。</li>';
        echo '<li>点中间的圆形大按钮开始连接，第一次会弹出「VPN 连接请求」，点「允许 / 确定」。</li>';
        echo '<li>按钮变成已连接状态后，打开浏览器试试能不能访问 Google、YouTube。</li></ol>';
        echo '<p class="muted small">电脑端建议开启「系统代理 / TUN 模式」，手机端直接用即可。</p>';
        echo '</section>';

        echo '<section class="panel tut-faq" style="margin-top:18px">';
        echo '<h2>常见问题</h2>';
        echo '<details><summary>连不上或一直转圈？</summary><p>先换一个节点再试；确认订阅还有流量、没有到期；公司或学校网络可能封锁，换手机热点试试。</p></details>';
        echo '<details><summary>换了新节点，列表没更新？</summary><p>在首页下拉刷新，或点配置右边的刷新按钮重新拉取订阅。</p></details>';
        echo '<details><summary>一个订阅能同时几台设备？</summary><p>以你购买的套餐说明为准。同一时间设备过多可能触发限速。</p></details>';
        echo '<details><summary>速度慢怎么办？</summary><p>优先选延迟低的节点；晚高峰可以多试几个地区；下载大文件建议用电脑端。</p></details>';
        echo '<details><summary>订阅链接能发朋友吗？</summary><p>不建议。链接就是账号凭证，发给别人会占用你的流量，也可能导致账号被封。</p></details>';
        echo '</section>';

        echo '<p style="text-align:center;margin:28px 0 8px"><a class="btn" href="/">返回首页选购套餐</a></p>';
    });
}
/* ================= SEO / 搜索引擎 ================= */
elseif ($path === '/robots.txt') {
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    echo seo_robots();
    exit;
}
elseif ($path === '/sitemap.xml') {
    if (seo_get('sitemap_on') !== '1') { http_response_code(404); exit; }
    header('Content-Type: application/xml; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    echo seo_sitemap();
    exit;
}
elseif (preg_match('#^/([A-Za-z0-9\-]{8,128})\.txt$#', $path, $sm)
        && trim((string)seo_get('indexnow_key')) !== '' && $sm[1] === trim((string)seo_get('indexnow_key'))) {
    header('Content-Type: text/plain; charset=utf-8');
    echo $sm[1];
    exit;
}
elseif ($path === '/admin/seo') {
    require_admin();
    redirect('/admin/settings#seo');
}
else {
    http_response_code(404);
    page('404', function () { echo '<div class="panel"><h2>页面不存在</h2><p><a href="/">返回首页</a></p></div>'; });
}
