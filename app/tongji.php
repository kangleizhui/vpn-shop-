<?php
/* 百度统计 API（后台概览页展示 PV/UV 等数据）
 * 文档：https://tongji.baidu.com/api/manual/
 * 需要：管理 → 其他设置 → 数据导出服务 开通后拿到的 Token + 百度账号用户名
 */

function tj_configured(): bool {
    return trim((string)cfg('baidu_tj_user')) !== '' && trim((string)cfg('baidu_tj_token')) !== '';
}

function tj_header(): array {
    return [
        'userName'    => trim((string)cfg('baidu_tj_user')),
        'accessToken' => trim((string)cfg('baidu_tj_token')),
    ];
}

function tj_http(string $endpoint, array $payload): ?array {
    if (!function_exists('curl_init')) return null;
    $ch = curl_init('https://api.baidu.com/json/tongji/v1/ReportService/' . $endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    ]);
    $resp = curl_exec($ch);
    curl_close($ch);
    if (!is_string($resp) || $resp === '') return null;
    $j = json_decode($resp, true);
    return is_array($j) ? $j : null;
}

function tj_cache_file(): string {
    return DATA_DIR . '/tongji_cache.json';
}

function tj_cache_get(): ?array {
    $f = tj_cache_file();
    if (!is_file($f)) return null;
    $j = json_decode((string)@file_get_contents($f), true);
    if (!is_array($j) || empty($j['ts'])) return null;
    $ttl = !empty($j['ok']) ? 300 : 60;
    if (time() - (int)$j['ts'] > $ttl) return null;
    return $j;
}

function tj_cache_set(array $v): void {
    @file_put_contents(tj_cache_file(), json_encode($v, JSON_UNESCAPED_UNICODE), LOCK_EX);
    @chmod(tj_cache_file(), 0664);
}

/** 站点 ID：优先用设置里填的，没填就调 getSiteList 按域名匹配 */
function tj_site_id(): string {
    $id = trim((string)cfg('baidu_tj_siteid'));
    if ($id !== '') return $id;
    $cache = tj_cache_get();
    if (!empty($cache['site_id'])) return (string)$cache['site_id'];
    $host = '';
    $su = (string)cfg('site_url');
    if ($su !== '') $host = (string)parse_url($su, PHP_URL_HOST);
    if ($host === '') $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    $host = strtolower(preg_replace('/^www\./', '', $host));
    $j = tj_http('getSiteList', ['header' => tj_header()]);
    if (!$j || (int)($j['header']['status'] ?? 1) !== 0) return '';
    $list = $j['body']['data'][0]['list'] ?? [];
    $found = '';
    foreach ($list as $it) {
        if (!is_array($it)) continue;
        $d = strtolower(preg_replace('/^www\./', '', (string)($it['domain'] ?? '')));
        if ($d !== '' && $host !== '' && $d === $host) {
            $found = (string)($it['site_id'] ?? $it['siteId'] ?? '');
            break;
        }
    }
    if ($found === '' && $list && is_array($list[0])) {
        $found = (string)($list[0]['site_id'] ?? $list[0]['siteId'] ?? '');
    }
    if ($found !== '') {
        tj_cache_set(['ts' => time(), 'ok' => true, 'site_id' => $found, 'data' => []]);
    }
    return $found;
}

/** 查今天 + 昨天的网站概况（PV/UV/IP/跳出率/平均访问时长/转化次数） */
function tj_overview(): array {
    $cache = tj_cache_get();
    if ($cache && isset($cache['data']) && !empty($cache['ok'])) {
        return ['ok' => true, 'data' => $cache['data'], 'ts' => (int)$cache['ts']];
    }
    if (!tj_configured()) return ['ok' => false, 'msg' => '未配置', 'data' => []];

    $sid = tj_site_id();
    if ($sid === '') {
        $r = ['ok' => false, 'msg' => '未找到站点 ID，请在设置里填写', 'data' => []];
        tj_cache_set(['ts' => time()] + $r);
        return $r;
    }

    $y = date('Ymd', strtotime('-1 day'));
    $t = date('Ymd');
    $j = tj_http('getData', [
        'header' => tj_header(),
        'body'   => [
            'site_id'    => $sid,
            'start_date' => $y,
            'end_date'   => $t,
            'metrics'    => 'pv_count,visitor_count,ip_count,bounce_ratio,avg_visit_time,trans_count',
            'method'     => 'overview/getTimeTrendRpt',
            'max_results' => 0,
        ],
    ]);
    if (!$j) {
        $r = ['ok' => false, 'msg' => '接口无响应', 'data' => []];
        tj_cache_set(['ts' => time()] + $r);
        return $r;
    }
    if ((int)($j['header']['status'] ?? 1) !== 0) {
        $r = ['ok' => false, 'msg' => (string)($j['header']['desc'] ?? '接口错误'), 'data' => []];
        tj_cache_set(['ts' => time()] + $r);
        return $r;
    }

    $res   = $j['body']['data'][0]['result'] ?? [];
    $fields = $res['fields'] ?? [];
    $items  = $res['items'] ?? [];
    $out = [];
    foreach ($items as $it) {
        if (!is_array($it) || !isset($it[1])) continue;
        $dim = $it[0][0] ?? '';
        $vals = $it[1];
        $map = [];
        foreach ($fields as $i => $f) $map[$f] = $vals[$i] ?? null;
        $out[substr((string)$dim, 0, 10)] = $map;
    }
    $find = function (string $date) use ($out) {
        $key = substr($date, 0, 10);
        if (isset($out[$key])) return $out[$key];
        $k2 = substr($date, 0, 4) . '-' . substr($date, 4, 2) . '-' . substr($date, 6, 2);
        if (isset($out[$k2])) return $out[$k2];
        return null;
    };
    $data = ['today' => $find($t), 'yesterday' => $find($y)];
    $r = ['ok' => true, 'data' => $data, 'site_id' => $sid];
    tj_cache_set(['ts' => time()] + $r);
    return $r;
}
