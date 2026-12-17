<?php
/* Cloudflare Turnstile 人机验证（购买页提交订单前）。开启后替代极验。 */

function turnstile_enabled(): bool {
    return setting('turnstile_on') === '1'
        && trim((string)cfg('turnstile_site')) !== ''
        && trim((string)cfg('turnstile_secret')) !== '';
}

/** 购买页表单里的验证组件（放在邮箱输入框下面） */
function turnstile_field(): void {
    if (!turnstile_enabled()) return;
    $site = trim((string)cfg('turnstile_site'));
    echo '<link rel="preconnect" href="https://challenges.cloudflare.com" crossorigin>';
    echo '<div class="ts-box" id="tsBox" style="margin:12px 0 4px;min-height:74px">'
       . '<div class="ts-widget" id="tsWidget"></div>'
       . '<div class="ts-tip" id="tsTip" style="font-size:12px;opacity:.7">正在加载人机验证…</div>'
       . '</div>'
       . '<input type="hidden" name="cf-turnstile-response" value="">';
    $js = <<<'JS'
<script>(function(){
var box=document.getElementById("tsBox");if(!box)return;
var form=box.closest("form"),tip=document.getElementById("tsTip");
var SITE=__TS_SITE__,tries=0,inited=false,ok=false;
function tok(v){var el=form?form.querySelector('input[name="cf-turnstile-response"]'):null;if(el)el.value=v||"";ok=!!v;}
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
    window.turnstile.render("#tsWidget",{sitekey:SITE,theme:"dark",language:"zh-cn","response-field":false,
      callback:function(t){tok(t);hideTip();},
      "expired-callback":function(){tok("");setTip("验证已过期，请重新验证","#ff6b6b");},
      "error-callback":function(){tok("");actionTip("人机验证加载失败","点此重试",reload);return true;}
    });
    inited=true;
    var tick=0,iv=setInterval(function(){
      tick++;
      var w=document.getElementById("tsWidget");
      if(w&&w.childElementCount>0){hideTip();clearInterval(iv);}
      else if(tick>50){clearInterval(iv);}
    },200);
    return true;
  }catch(e){return false;}
}
function reload(){inited=false;var w=document.getElementById("tsWidget");if(w)w.innerHTML="";tok("");tries=0;setTip("正在加载人机验证…");load();}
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
if(form)form.addEventListener("submit",function(e){
  if(ok)return;e.preventDefault();
  var em=form.querySelector('input[name="email"]');
  if(em&&em.type==="email"&&!em.value.trim()){if(em.reportValidity)em.reportValidity();em.focus();return;}
  if(!inited){setTip("人机验证还在加载，请稍候","#ff6b6b");return;}
  setTip("请先完成上方的人机验证再提交订单","#ff6b6b");
});
window.addEventListener("online",function(){if(!ok)reload();});
load();
})();</script>
JS;
    echo str_replace('__TS_SITE__', json_encode($site), $js);
}

/** 服务端二次校验；Turnstile 接口异常时放行，避免验证服务故障阻断下单 */
function turnstile_check(): array {
    if (!turnstile_enabled()) return ['ok' => true, 'skip' => true];
    $tok = trim((string)($_POST['cf-turnstile-response'] ?? ''));
    if ($tok === '') return ['ok' => false, 'msg' => '请先完成人机验证再提交订单'];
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
function human_field(): void {
    if (turnstile_enabled()) turnstile_field();
    else geetest_field();
}

function human_check(): array {
    if (turnstile_enabled()) return turnstile_check();
    return geetest_check();
}
