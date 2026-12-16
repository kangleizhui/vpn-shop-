<?php
/* 站内统计（自建，不依赖第三方 API）：PV / UV / IP / 跳出率 / 平均访问时长 */

function stats_init(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    $pdo = db();
    $drv = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($drv === 'mysql') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS site_hits (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            day CHAR(10) NOT NULL,
            ts INT UNSIGNED NOT NULL,
            sid VARCHAR(40) NOT NULL,
            ip VARCHAR(64) NOT NULL,
            path VARCHAR(255) NOT NULL DEFAULT '',
            ref VARCHAR(255) NOT NULL DEFAULT '',
            dwell INT UNSIGNED NOT NULL DEFAULT 0,
            KEY idx_hits_day (day),
            KEY idx_hits_sid (sid)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS site_hits (id INTEGER PRIMARY KEY AUTOINCREMENT, day TEXT NOT NULL, ts INTEGER NOT NULL, sid TEXT NOT NULL, ip TEXT NOT NULL, path TEXT NOT NULL DEFAULT '', ref TEXT NOT NULL DEFAULT '', dwell INTEGER NOT NULL DEFAULT 0)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_hits_day ON site_hits(day)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_hits_sid ON site_hits(sid)");
    }
}

function stats_hit(string $sid, string $path, int $dwell, string $ref): void {
    stats_init();
    $pdo = db();
    $ip  = (string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '');
    if (filter_var($ip, FILTER_VALIDATE_IP) === false) $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $day = date('Y-m-d');
    if ($dwell > 0) {
        $st = $pdo->prepare("UPDATE site_hits SET dwell = ? WHERE id = (SELECT id FROM (SELECT id FROM site_hits WHERE sid = ? AND day = ? ORDER BY id DESC LIMIT 1) t)");
        $st->execute([min($dwell, 1800), $sid, $day]);
        return;
    }
    $st = $pdo->prepare("INSERT INTO site_hits(day, ts, sid, ip, path, ref, dwell) VALUES(?,?,?,?,?,?,0)");
    $st->execute([$day, time(), $sid, $ip, substr($path, 0, 255), substr($ref, 0, 255)]);
}

function stats_day(string $day): array {
    stats_init();
    $pdo = db();
    $st = $pdo->prepare("SELECT COUNT(*) pv, COUNT(DISTINCT sid) uv, COUNT(DISTINCT ip) ipc FROM site_hits WHERE day = ?");
    $st->execute([$day]);
    $r = $st->fetch(PDO::FETCH_ASSOC) ?: [];
    $st = $pdo->prepare("SELECT sid, COUNT(*) c, SUM(dwell) t FROM site_hits WHERE day = ? GROUP BY sid");
    $st->execute([$day]);
    $sess = $st->fetchAll(PDO::FETCH_ASSOC);
    $bounce = 0; $totalT = 0;
    foreach ($sess as $s) {
        if ((int)$s['c'] <= 1) $bounce++;
        $totalT += (int)$s['t'];
    }
    $n = count($sess);
    return [
        'pv'     => (int)($r['pv'] ?? 0),
        'uv'     => (int)($r['uv'] ?? 0),
        'ip'     => (int)($r['ipc'] ?? 0),
        'bounce' => $n > 0 ? round($bounce / $n * 100, 1) : 0.0,
        'avg'    => $n > 0 ? (int)round($totalT / $n) : 0,
        'sess'   => $n,
    ];
}

/** 前台埋点脚本（不统计后台页面） */
function stats_snippet(): void {
    echo <<<'JS'
<script>(function(){try{
var s=sessionStorage.getItem("st_sid");
if(!s){s=Date.now().toString(36)+Math.random().toString(36).slice(2,8);sessionStorage.setItem("st_sid",s);}
var t0=Date.now(),done=false;
function send(d){var b=JSON.stringify({sid:s,path:location.pathname,dwell:d,ref:document.referrer||""});
if(navigator.sendBeacon){navigator.sendBeacon("/api/hit",new Blob([b],{type:"application/json"}));}
else{var x=new XMLHttpRequest();x.open("POST","/api/hit",true);x.setRequestHeader("Content-Type","application/json");x.send(b);}}
send(0);
function leave(){if(done)return;done=true;send(Math.max(1,Date.now()-t0));}
document.addEventListener("visibilitychange",function(){if(document.visibilityState==="hidden")leave();});
window.addEventListener("pagehide",leave);
}catch(e){}})();</script>
JS;
    echo "\n";
}
