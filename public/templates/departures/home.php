<?php
/* DEPARTURES — 模板自带首页：登机牌 / 出发board */
$ready = shop_ready();
$nodeN = count($servers);
$minP  = $plans ? min(array_map(fn($p) => (float)$p['price'], $plans)) : 0;
$arw   = '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8h10M9 4l4 4-4 4"/></svg>';
?>
<section class="dp-hero">
  <div class="dp-mast">
    <span class="dp-mark">DEPARTURES</span>
    <span class="dp-live"><i></i><?= $ready ? '全部航线在线' : '航线准备中' ?></span>
    <span class="dp-clock"><b id="dpClock">--:--:--</b><em>UTC+8</em></span>
  </div>

  <div class="dp-headline">
    <h1>下一班，<br><em>随时出发。</em></h1>
    <p class="dp-lede">全球节点，落地即用。<br>买票、登机、起飞——三步之内连上世界。</p>
  </div>

  <div class="dp-actions">
    <a class="dp-btn" href="#fares">查看票价 <?= $arw ?></a>
    <a class="dp-btn ghost" href="/query">查询行程</a>
  </div>

  <div class="dp-board">
    <div class="dp-board-hd">
      <span>航班</span><span>目的地</span><span>状态</span><span>登机口</span>
    </div>
    <?php if ($servers): $i = 0; foreach ($servers as $sv): $i++; ?>
      <div class="dp-row">
        <span class="code">NV-<?= str_pad((string)(100 + $i), 3, '0', STR_PAD_LEFT) ?></span>
        <span class="dest"><?= e(server_region($sv)) ?><?php $c = server_city($sv); if ($c !== ''): ?><i><?= e($c) ?></i><?php endif; ?></span>
        <span class="st"><i></i>ON TIME</span>
        <span class="gate">A<?= $i ?></span>
      </div>
    <?php endforeach; else: ?>
      <div class="dp-row empty"><span class="code">—</span><span class="dest">航线配置中</span><span class="st">待定</span><span class="gate">—</span></div>
    <?php endif; ?>
  </div>
</section>

<section class="dp-sec" id="routes">
  <div class="dp-sec-hd">
    <span class="no">01</span>
    <h2>航线 / ROUTES</h2>
    <p>从链路到客户端，每一段都为稳定让路。没有花哨的开关，只有一直在线的连接。</p>
  </div>
  <div class="dp-routes">
    <article class="dp-route">
      <span class="no">RA-01</span>
      <h3>智能选路</h3>
      <p>客户端自动挑选延迟最低的航线，航线变化无需手动切换。</p>
    </article>
    <article class="dp-route">
      <span class="no">RA-02</span>
      <h3>多协议直挂</h3>
      <p>Clash、sing-box、v2rayN 一次导入，不锁设备、不限终端。</p>
    </article>
    <article class="dp-route">
      <span class="no">RA-03</span>
      <h3>秒级出票</h3>
      <p>支付完成即下发订阅，无需等待人工审核，扫码后立刻登机。</p>
    </article>
  </div>
</section>

<span id="plans" class="dp-anchor" aria-hidden="true"></span>
<section class="dp-sec" id="fares">
  <div class="dp-sec-hd">
    <span class="no">02</span>
    <h2>票价 / FARES</h2>
    <p>一张票，一段旅程。按行李额与有效期选择，付款后即刻出票。</p>
  </div>
  <div class="dp-tickets">
    <?php $k = 0; foreach ($plans as $pl): $k++;
      $isTop = (($pl['kind'] ?? 'normal') === 'topup');
      $days  = (int)$pl['days'];
      $dur   = $isTop ? '叠加' : ($days > 0 ? ($days >= 36500 ? '长期' : $days . ' 天') : '不限时');
      $hot   = (($pl['badge'] ?? '') === '推荐');
      $cls   = 'dp-ticket' . ($hot ? ' hot' : '');
    ?>
    <a class="<?= $cls ?>" href="/buy?plan=<?= (int)$pl['id'] ?>">
      <div class="tk-head"><span>BOARDING PASS</span><span>NO.<?= str_pad((string)$k, 2, '0', STR_PAD_LEFT) ?></span></div>
      <div class="tk-title"><?= e($pl['name']) ?><?php if (($pl['badge'] ?? '') !== ''): ?><i><?= e($pl['badge']) ?></i><?php endif; ?></div>
      <div class="tk-body">
        <div class="tk-cell"><span><?= $isTop ? '加量' : '行李额' ?></span><b><?= e(gb_text((float)$pl['traffic_gb'])) ?></b></div>
        <div class="tk-cell"><span><?= $isTop ? '到期' : '有效期' ?></span><b><?= $isTop ? '不延长' : e($dur) ?></b></div>
      </div>
      <div class="tk-foot"><b class="price"><em>¥</em><?= e(money((float)$pl['price'])) ?></b><span class="go"><?= $arw ?></span></div>
      <div class="tk-code" aria-hidden="true"></div>
    </a>
    <?php endforeach; ?>
  </div>
  <p class="dp-fine">同一张票支持多端同时登机，具体设备数以客户端为准。</p>
</section>

<section class="dp-sec" id="boarding">
  <div class="dp-sec-hd">
    <span class="no">03</span>
    <h2>登机 / BOARDING</h2>
    <p>三步之内完成。全程自动，不需要等人工。</p>
  </div>
  <div class="dp-steps">
    <div class="dp-step"><span class="g">GATE 01</span><b>选票</b><p>挑一个行李额与有效期合适的套餐，点进去。</p></div>
    <div class="dp-step"><span class="g">GATE 02</span><b>支付</b><p>在线支付，自动出票，订单页立即显示订阅。</p></div>
    <div class="dp-step"><span class="g">GATE 03</span><b>登机</b><p>复制订阅链接导入客户端，扫码或一键导入即可。</p><a class="dp-step-link" href="/tutorial">查看使用教程 <?= $arw ?></a></div>
  </div>
</section>

<section class="dp-info">
  <div class="dp-info-row">
    <div><b><?= $nodeN > 0 ? $nodeN : '—' ?></b><span>可用航线</span></div>
    <div><b>¥<?= e(money($minP)) ?></b><span>起售票价</span></div>
    <div><b>4</b><span>全平台</span></div>
    <div><b>24/7</b><span>自动出票</span></div>
  </div>
</section>

<section class="dp-cta">
  <span class="dp-cta-k">FINAL CALL</span>
  <h2>现在，出发。</h2>
  <p>选一张票，三十秒后你就在路上了。</p>
  <a class="dp-btn dark" href="#fares">选择票价 <?= $arw ?></a>
</section>
