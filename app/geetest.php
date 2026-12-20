<?php
/* 极验 v4 行为验证（购买页提交订单前） */

function geetest_enabled(): bool {
    return setting('geetest_on') === '1'
        && trim(cfg('geetest_id')) !== ''
        && trim(cfg('geetest_key')) !== '';
}

/** 购买页表单里的验证组件（放在邮箱输入框下面） */
function geetest_field(string $key = '', bool $autoload = true, bool $shared = false): void {
    if (!geetest_enabled()) return;
    $id = trim(cfg('geetest_id'));
    $sfx = $key === '' ? '' : ('_' . preg_replace('/[^A-Za-z0-9]/', '', $key));
    $box = 'gtBox' . $sfx; $tip = 'gtTip' . $sfx;
    echo '<link rel="dns-prefetch" href="//static.geetest.com">'
       . '<link rel="preconnect" href="https://static.geetest.com" crossorigin>';
    echo '<div class="gt-box" id="' . e($box) . '" style="margin:12px 0 4px;min-height:44px">'
       . '<div class="gt-tip" id="' . e($tip) . '" style="font-size:12px;opacity:.7">正在加载人机验证…</div></div>';
    if (!$shared) {
        echo '<input type="hidden" name="lot_number" value="">'
           . '<input type="hidden" name="captcha_output" value="">'
           . '<input type="hidden" name="pass_token" value="">'
           . '<input type="hidden" name="gen_time" value="">';
    }
    $js = <<<'JS'
<script>(function(){
var box=document.getElementById("__GT_BOX__");if(!box)return;
var form=box.closest("form"),tip=document.getElementById("__GT_TIP__");
var SHARED=__GT_SHARED__;
function getVfs(){if(!SHARED)return form?[form]:[];var sc=box.closest(".affpane")||document;var a=Array.prototype.slice.call(sc.querySelectorAll("form.vfy"));var up=document.getElementById("pane-upgrade");if(up&&up!==sc){var b=up.querySelectorAll("form.vfy");for(var i=0;i<b.length;i++){if(a.indexOf(b[i])<0)a.push(b[i]);}}return a;}
var ready=false,ok=false,inited=false,tries=0,ID=__GT_ID__,lastVal=null;
function fillV(f,o){["lot_number","captcha_output","pass_token","gen_time"].forEach(function(k){var el=f.querySelector('input[name="'+k+'"]');if(el)el.value=(o&&o[k])||"";});}
function fill(o){lastVal=o||null;getVfs().forEach(function(f){fillV(f,lastVal);});}
function setTip(msg,color){
  if(!tip)return;
  tip.textContent=msg;tip.className="gt-tip"+(color?" err":"");
  tip.style.cssText="font-size:12px;display:block;opacity:.8"+(color?";color:"+color:"");
}
function hideTip(){if(tip)tip.style.display="none";}
function actionTip(msg,btnText,fn){
  if(!tip)return;
  tip.textContent="";tip.className="gt-tip err";
  tip.style.cssText="font-size:12px;display:block;opacity:1";
  tip.appendChild(document.createTextNode(msg+" "));
  var b=document.createElement("button");b.type="button";b.textContent=btnText;
  b.style.cssText="margin-left:2px;padding:2px 10px;border:1px solid currentColor;border-radius:999px;background:none;color:inherit;font-size:12px;cursor:pointer";
  b.onclick=function(e){e.preventDefault();fn();};
  tip.appendChild(b);
}
function reloadGT(){
  if(typeof initGeetest4==="function"){inited=false;initGT();return;}
  tries=0;setTip("正在加载人机验证…");load();
}
function initGT(){
  if(inited||ready)return;inited=true;
  try{
    initGeetest4({captchaId:ID,product:"float",language:"zho",nativeButton:{width:"100%",height:"44px"}},function(cap){
      cap.appendTo("#__GT_BOX__");
      cap.onReady(function(){ready=true;hideTip();});
      cap.onSuccess(function(){var r=cap.getValidate()||{};ok=true;fill(r);
        setTip("验证通过","#5fd18d");
        if(!SHARED){var bt=form.querySelector('button[type="submit"]');if(bt)bt.textContent="验证通过";}});
      cap.onError(function(){inited=false;actionTip("人机验证加载失败","重新加载",reloadGT);});
    });
  }catch(e){inited=false;actionTip("人机验证加载失败","重新加载",reloadGT);}
}
function load(){
  if(inited||ready)return;
  if(typeof window.initGeetest4==="function"){initGT();return;}
  tries++;
  var done=false;
  var s=document.createElement("script");
  s.src="https://static.geetest.com/v4/gt4.js?t="+Date.now();
  var timer=setTimeout(function(){if(done)return;done=true;cleanup();next();},6000);
  function cleanup(){s.onload=s.onerror=null;if(s.parentNode)s.parentNode.removeChild(s);}
  s.onload=function(){if(done)return;done=true;clearTimeout(timer);
    if(typeof window.initGeetest4==="function"){initGT();}else{cleanup();next();}};
  s.onerror=function(){if(done)return;done=true;clearTimeout(timer);cleanup();next();};
  document.head.appendChild(s);
  function next(){
    if(ready||inited)return;
    if(tries<4){setTimeout(load,300+tries*400);}
    else{actionTip("人机验证脚本加载失败","点此重试",reloadGT);}
  }
}
function goVfy(){try{box.scrollIntoView({behavior:"smooth",block:"center"});}catch(err){try{box.scrollIntoView();}catch(e){}}setTimeout(function(){try{var r=box.getBoundingClientRect();if(r.top<0||r.top>innerHeight-100)box.scrollIntoView({block:"center",behavior:"instant"});}catch(e){}},700);}
window.__vfyW=window.__vfyW||[];
window.__vfyW.push({box:box,tip:tip,ok:function(){return ok;},apply:function(f){fillV(f,lastVal);},tipfn:setTip,ready:function(){return ready;}});
function pickW(){var ws=window.__vfyW||[],i;for(i=0;i<ws.length;i++){if(ws[i].ok()&&ws[i].box.offsetParent!==null)return ws[i];}for(i=0;i<ws.length;i++){if(ws[i].ok())return ws[i];}return null;}
function visW(){var ws=window.__vfyW||[],i;for(i=0;i<ws.length;i++){if(ws[i].box.offsetParent!==null)return ws[i];}return ws[0]||null;}
function attachGuards(){getVfs().forEach(function(f){if(f.getAttribute("data-vfy")==="1")return;f.setAttribute("data-vfy","1");f.addEventListener("submit",function(e){
  var w=pickW();if(w){w.apply(f);return;}
  e.preventDefault();
  setTimeout(function(){try{f.querySelectorAll(".is-loading").forEach(function(b){b.classList.remove("is-loading");});}catch(err){}},0);
  var em=f.querySelector('input[name="email"]');
  if(em&&em.type==="email"&&!em.value.trim()){if(em.reportValidity)em.reportValidity();em.focus();return;}
  var vw=visW();if(!vw)return;
  if(!vw.ready()){vw.tipfn("人机验证还在加载，请稍候");}else{vw.tipfn("请先完成上方的人机验证再提交","#ff6b6b");}
  try{vw.box.scrollIntoView({behavior:"smooth",block:"center"});}catch(err){try{vw.box.scrollIntoView();}catch(e2){}}
  setTimeout(function(){try{var r=vw.box.getBoundingClientRect();if(r.top<0||r.top>innerHeight-100)vw.box.scrollIntoView({block:"center",behavior:"instant"});}catch(e3){}},700);
});});}
if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",attachGuards);else attachGuards();
window.addEventListener("online",function(){if(!ready&&!inited){tries=0;setTip("正在加载人机验证…");load();}});
if(__GT_AUTO__){load();}else{window["__verifyMount_"+__GT_KEY__]=function(){if(!inited&&!ready)load();};}
})();</script>
JS;
    $js = str_replace(['__GT_ID__', '__GT_BOX__', '__GT_TIP__', '__GT_AUTO__', '__GT_KEY__', '__GT_SHARED__'],
        [json_encode($id), $box, $tip, $autoload ? 'true' : 'false', json_encode($key), $shared ? 'true' : 'false'], $js);
    echo $js;
}

/** 服务端二次校验；极验接口异常时放行（官方建议，避免验证服务故障阻断下单） */
function geetest_check(): array {
    if (!geetest_enabled()) return ['ok' => true, 'skip' => true];
    $lot = trim((string)($_POST['lot_number'] ?? ''));
    $out = trim((string)($_POST['captcha_output'] ?? ''));
    $tok = trim((string)($_POST['pass_token'] ?? ''));
    $gen = trim((string)($_POST['gen_time'] ?? ''));
    if ($lot === '' || $out === '' || $tok === '' || $gen === '') {
        return ['ok' => false, 'msg' => '请先完成人机验证再提交订单'];
    }
    $key  = trim(cfg('geetest_key'));
    $id   = trim(cfg('geetest_id'));
    $sign = hash_hmac('sha256', $lot, $key);
    $body = http_build_query([
        'lot_number'     => $lot,
        'captcha_output' => $out,
        'pass_token'     => $tok,
        'gen_time'       => $gen,
        'sign_token'     => $sign,
    ]);
    $url = 'https://gcaptcha4.geetest.com/validate?captcha_id=' . rawurlencode($id);
    $resp = ''; $code = 0;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
        ]);
        $resp = (string)curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    }
    if ($code !== 200 || $resp === '') {
        slog('warn', 'geetest_validate_error http=' . $code);
        return ['ok' => true, 'failopen' => true];
    }
    $j = json_decode($resp, true);
    if (!is_array($j)) {
        slog('warn', 'geetest_validate_badjson');
        return ['ok' => true, 'failopen' => true];
    }
    if (($j['result'] ?? '') === 'success') return ['ok' => true];
    slog('warn', 'geetest_fail reason=' . (string)($j['reason'] ?? '') . ' ip=' . (string)($_SERVER['REMOTE_ADDR'] ?? ''));
    return ['ok' => false, 'msg' => '人机验证未通过，请重新验证后再提交'];
}
