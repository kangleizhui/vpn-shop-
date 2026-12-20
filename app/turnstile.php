<?php
/* Cloudflare Turnstile 人机验证（购买页提交订单前）。开启后替代极验。 */

function turnstile_enabled(): bool {
    return setting('turnstile_on') === '1'
        && trim((string)cfg('turnstile_site')) !== ''
        && trim((string)cfg('turnstile_secret')) !== '';
}

/** 购买页表单里的验证组件（放在邮箱输入框下面） */
function turnstile_field(string $key = '', bool $autoload = true, bool $shared = false): void {
    if (!turnstile_enabled()) return;
    $site = trim((string)cfg('turnstile_site'));
    $sfx = $key === '' ? '' : ('_' . preg_replace('/[^A-Za-z0-9]/', '', $key));
    $box = 'tsBox' . $sfx; $wg = 'tsWidget' . $sfx; $tip = 'tsTip' . $sfx;
    echo '<link rel="preconnect" href="https://challenges.cloudflare.com" crossorigin>';
    echo '<div class="ts-box" id="' . e($box) . '" style="margin:12px 0 4px;min-height:74px">'
       . '<div class="ts-widget" id="' . e($wg) . '"></div>'
       . '<div class="ts-tip" id="' . e($tip) . '" style="font-size:12px;opacity:.7">正在加载人机验证…</div>'
       . '</div>';
    if (!$shared) echo '<input type="hidden" name="cf-turnstile-response" value="">';
    $js = <<<'JS'
<script>(function(){
var box=document.getElementById("__TS_BOX__");if(!box)return;
var form=box.closest("form"),tip=document.getElementById("__TS_TIP__");
var SHARED=__TS_SHARED__;
function getVfs(){if(!SHARED)return form?[form]:[];var sc=box.closest(".affpane")||document;var a=Array.prototype.slice.call(sc.querySelectorAll("form.vfy"));var up=document.getElementById("pane-upgrade");if(up&&up!==sc){var b=up.querySelectorAll("form.vfy");for(var i=0;i<b.length;i++){if(a.indexOf(b[i])<0)a.push(b[i]);}}return a;}
var SITE=__TS_SITE__,tries=0,inited=false,ok=false,lastTok="";
function tok(v){lastTok=v||"";getVfs().forEach(function(f){var els=f.querySelectorAll('input[name="cf-turnstile-response"]');for(var i=0;i<els.length;i++)els[i].value=lastTok;});ok=!!v;}
function setTip(m,c){if(!tip)return;tip.style.display="block";tip.textContent=m;tip.style.color=c||"";}
function hideTip(){if(tip)tip.style.display="none";}
function actionTip(msg,btn,fn){if(!tip)return;tip.style.display="block";tip.style.color="#ff6b6b";tip.textContent=msg+" ";
  var b=document.createElement("button");b.type="button";b.textContent=btn;
  b.style.cssText="margin-left:2px;padding:2px 10px;border:1px solid currentColor;border-radius:999px;background:none;color:inherit;font-size:12px;cursor:pointer";
  b.onclick=function(e){e.preventDefault();fn();};tip.appendChild(b);}
function render(){
  if(typeof window.turnstile==="undefined"||typeof window.turnstile.render!=="function")return false;
  if(inited)return true;
  try{
    window.turnstile.render("#__TS_WIDGET__",{sitekey:SITE,theme:"dark",language:"zh-cn","response-field":false,
      callback:function(t){tok(t);hideTip();},
      "expired-callback":function(){tok("");setTip("验证已过期，请重新验证","#ff6b6b");},
      "error-callback":function(){tok("");actionTip("人机验证加载失败","点此重试",reload);return true;}
    });
    inited=true;
    var tick=0,iv=setInterval(function(){
      tick++;
      var w=document.getElementById("__TS_WIDGET__");
      if(w&&w.childElementCount>0){hideTip();clearInterval(iv);}
      else if(tick>50){clearInterval(iv);}
    },200);
    return true;
  }catch(e){return false;}
}
function reload(){inited=false;var w=document.getElementById("__TS_WIDGET__");if(w)w.innerHTML="";tok("");tries=0;setTip("正在加载人机验证…");load();}
function next(){
  if(inited)return;
  if(tries<4){setTimeout(load,300+tries*400);}
  else{actionTip("人机验证脚本加载失败","点此重试",reload);}
}
function load(){
  if(inited)return;
  if(render())return;
  tries++;
  var done=false,s=document.createElement("script");
  s.src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&t="+Date.now();
  var timer=setTimeout(function(){if(done)return;done=true;cleanup();next();},6000);
  function cleanup(){s.onload=s.onerror=null;if(s.parentNode)s.parentNode.removeChild(s);}
  s.onload=function(){if(done)return;done=true;clearTimeout(timer);if(!render()){cleanup();next();}};
  s.onerror=function(){if(done)return;done=true;clearTimeout(timer);cleanup();next();};
  document.head.appendChild(s);
}
function goVfy(){try{box.scrollIntoView({behavior:"smooth",block:"center"});}catch(err){try{box.scrollIntoView();}catch(e){}}setTimeout(function(){try{var r=box.getBoundingClientRect();if(r.top<0||r.top>innerHeight-100)box.scrollIntoView({block:"center",behavior:"instant"});}catch(e){}},700);}
window.__vfyW=window.__vfyW||[];
window.__vfyW.push({box:box,tip:tip,ok:function(){return ok;},apply:function(f){var el=f.querySelector('input[name="cf-turnstile-response"]');if(el)el.value=lastTok;},tipfn:setTip,ready:function(){return inited;}});
function pickW(){var ws=window.__vfyW||[],i;for(i=0;i<ws.length;i++){if(ws[i].ok()&&ws[i].box.offsetParent!==null)return ws[i];}for(i=0;i<ws.length;i++){if(ws[i].ok())return ws[i];}return null;}
function visW(){var ws=window.__vfyW||[],i;for(i=0;i<ws.length;i++){if(ws[i].box.offsetParent!==null)return ws[i];}return ws[0]||null;}
function attachGuards(){getVfs().forEach(function(f){if(f.getAttribute("data-vfy")==="1")return;f.setAttribute("data-vfy","1");f.addEventListener("submit",function(e){
  var w=pickW();if(w){w.apply(f);return;}
  e.preventDefault();
  setTimeout(function(){try{f.querySelectorAll(".is-loading").forEach(function(b){b.classList.remove("is-loading");});}catch(err){}},0);
  var em=f.querySelector('input[name="email"]');
  if(em&&em.type==="email"&&!em.value.trim()){if(em.reportValidity)em.reportValidity();em.focus();return;}
  var vw=visW();if(!vw)return;
  if(!vw.ready()){vw.tipfn("人机验证还在加载，请稍候","#ff6b6b");}else{vw.tipfn("请先完成上方的人机验证再提交","#ff6b6b");}
  try{vw.box.scrollIntoView({behavior:"smooth",block:"center"});}catch(err){try{vw.box.scrollIntoView();}catch(e2){}}
  setTimeout(function(){try{var r=vw.box.getBoundingClientRect();if(r.top<0||r.top>innerHeight-100)vw.box.scrollIntoView({block:"center",behavior:"instant"});}catch(e3){}},700);
});});}
if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",attachGuards);else attachGuards();
window.addEventListener("online",function(){if(!ok)reload();});
if(__TS_AUTO__){load();}else{window["__verifyMount_"+__TS_KEY__]=function(){if(!inited)load();};}
})();</script>
JS;
    $js = str_replace(
        ['__TS_SITE__', '__TS_BOX__', '__TS_WIDGET__', '__TS_TIP__', '__TS_AUTO__', '__TS_KEY__', '__TS_SHARED__'],
        [json_encode($site), $box, $wg, $tip, $autoload ? 'true' : 'false', json_encode($key), $shared ? 'true' : 'false'],
        $js
    );
    echo $js;
}

/** 服务端二次校验；Turnstile 接口异常时放行，避免验证服务故障阻断下单 */
function turnstile_check(): array {
    if (!turnstile_enabled()) return ['ok' => true, 'skip' => true];
    $tok = trim((string)($_POST['cf-turnstile-response'] ?? ''));
    if ($tok === '') return ['ok' => false, 'msg' => '请先完成人机验证再提交'];
    $resp = '';
    if (function_exists('curl_init')) {
        $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'secret'   => trim((string)cfg('turnstile_secret')),
                'response' => $tok,
                'remoteip' => (string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? ''),
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT        => 8,
        ]);
        $resp = (string)curl_exec($ch);
        curl_close($ch);
    }
    $j = json_decode($resp, true);
    if (!is_array($j)) return ['ok' => true, 'skip' => true];
    if (!empty($j['success'])) return ['ok' => true];
    return ['ok' => false, 'msg' => '人机验证未通过，请重新验证后再提交'];
}

/** 购买页调用：Turnstile 优先，否则极验 */
function verify_order_enabled(): bool { return setting('verify_order', '1') !== '0'; }
function verify_withdraw_enabled(): bool { return setting('verify_withdraw', '1') === '1'; }
function verify_promo_enabled(): bool { return setting('verify_promo', '1') === '1'; }
function verify_upgrade_enabled(): bool { return setting('verify_upgrade', '1') === '1'; }

/** 当前场景是否需要人机验证（引擎已启用 + 该场景被勾选） */
function human_required(string $ctx = 'order'): bool {
    if (!turnstile_enabled() && !geetest_enabled()) return false;
    if ($ctx === 'withdraw') return verify_withdraw_enabled();
    if ($ctx === 'promo') return verify_promo_enabled();
    if ($ctx === 'upgrade') return verify_upgrade_enabled();
    return verify_order_enabled();
}

function human_field(string $key = '', string $ctx = 'order', bool $autoload = true): void {
    if (!human_required($ctx)) return;
    if (turnstile_enabled()) turnstile_field($key, $autoload, false);
    else geetest_field($key, $autoload, false);
}

/** 同一面板内多个表单共用一个验证组件 */
function human_field_shared(string $key = 'shared', bool $autoload = true): void {
    if (!turnstile_enabled() && !geetest_enabled()) return;
    if (turnstile_enabled()) turnstile_field($key, $autoload, true);
    else geetest_field($key, $autoload, true);
}

/** 共享验证时表单内需要放的隐藏字段 */
function human_hidden_fields(): void {
    if (turnstile_enabled()) {
        echo '<input type="hidden" name="cf-turnstile-response" value="">';
    } elseif (geetest_enabled()) {
        echo '<input type="hidden" name="lot_number" value=""><input type="hidden" name="captcha_output" value="">'
           . '<input type="hidden" name="pass_token" value=""><input type="hidden" name="gen_time" value="">';
    }
}

function human_check(string $ctx = 'order'): array {
    if (!human_required($ctx)) return ['ok' => true, 'skip' => true];
    if (turnstile_enabled()) return turnstile_check();
    return geetest_check();
}
