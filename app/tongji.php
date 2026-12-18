<?php
/* 百度统计 API（百度账号 OpenAPI，OAuth 2.0）
 * 文档：https://tongji.baidu.com/api/manual/Chapter2/openapi.html
 * 流程：在百度统计「数据导出服务」拿到 API Key / Secret Key →
 *       去授权页登录并同意 → 得到 code → 用 code 换 access_token（30 天）+ refresh_token（10 年，自动续期）
 */

function tj_api_key(): string { return trim((string)cfg('baidu_tj_api_key')); }
function tj_secret_key(): string { return trim((string)cfg('baidu_tj_secret_key')); }

/** 配好了 API Key + Secret（可发起授权） */
function tj_configured(): bool {
    return tj_api_key() !== '' && tj_secret_key() !== '';
}

/** 已授权（有 access_token 或 refresh_token） */
function tj_authorized(): bool {
    return trim((string)cfg('baidu_tj_access_token')) !== '' || trim((string)cfg('baidu_tj_refresh_token')) !== '';
}

function tj_authorize_url(): string {
    $key = tj_api_key();
    if ($key === '') return '';
    return 'http://openapi.baidu.com/oauth/2.0/authorize?response_type=code&client_id=' . rawurlencode($key)
        . '&redirect_uri=oob&scope=basic&display=popup';
}

function tj_http(string $url, array $params = [], string $method = 'GET'): array {
    if (!function_exists('curl_init')) return ['ok' => false, 'msg' => '缺少 curl', 'json' => null];
    $ch = curl_init();
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    } else {
        curl_setopt($ch, CURLOPT_URL, $url . ($params ? ('?' . http_build_query($params)) : ''));
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER     => ['Accept: application/json'],
    ]);
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    if (!is_string($resp) || $resp === '') {
        return ['ok' => false, 'msg' => $err !== '' ? $err : '接口无响应', 'json' => null, 'code' => $code];
    }
    $j = json_decode($resp, true);
    return ['ok' => is_array($j), 'msg' => '', 'json' => is_array($j) ? $j : null, 'code' => $code];
}

/** 用授权 code 换 token（授权码只能用一次，10 分钟内有效） */
function tj_exchange_code(string $code): array {
    $code = trim($code);
    if ($code === '') return ['ok' => false, 'msg' => '授权码为空'];
    if (!tj_configured()) return ['ok' => false, 'msg' => '请先填写并保存 API Key / Secret Key'];
    $r = tj_http('https://openapi.baidu.com/oauth/2.0/token', [
        'grant_type'    => 'authorization_code',
        'code'          => $code,
        'client_id'     => tj_api_key(),
        'client_secret' => tj_secret_key(),
        'redirect_uri'  => 'oob',
    ]);
    return tj_save_token($r['json'], $r['msg']);
}

/** 用 refresh_token 换新 token */
function tj_refresh_token(): array {
    $rt = trim((string)cfg('baidu_tj_refresh_token'));
    if ($rt === '') return ['ok' => false, 'msg' => '没有 refresh_token，需要重新授权'];
    if (!tj_configured()) return ['ok' => false, 'msg' => '请先填写 API Key / Secret Key'];
    $r = tj_http('https://openapi.baidu.com/oauth/2.0/token', [
        'grant_type'    => 'refresh_token',
        'refresh_token' => $rt,
        'client_id'     => tj_api_key(),
        'client_secret' => tj_secret_key(),
    ]);
    $res = tj_save_token($r['json'], $r['msg']);
    if ($res['ok']) tj_cache_clear();
    return $res;
}

function tj_save_token($j, string $err = ''): array {
    if (!is_array($j)) return ['ok' => false, 'msg' => $err !== '' ? $err : '返回不是 JSON'];
    if (!empty($j['access_token'])) {
        $exp = time() + max(60, (int)($j['expires_in'] ?? 2592000)) - 300;
        set_setting('baidu_tj_access_token', (string)$j['access_token']);
        if (!empty($j['refresh_token'])) set_setting('baidu_tj_refresh_token', (string)$j['refresh_token']);
        set_setting('baidu_tj_token_exp', (string)$exp);
        tj_cache_clear();
        return ['ok' => true, 'msg' => '已保存 token', 'exp' => $exp];
    }
    $msg = (string)($j['error_description'] ?? $j['error'] ?? $j['error_msg'] ?? $j['msg'] ?? '未知错误');
    return ['ok' => false, 'msg' => $msg];
}

/** 拿一个可用的 access_token（快过期就自动 refresh） */
function tj_token(bool $force = false): string {
    $t   = trim((string)cfg('baidu_tj_access_token'));
    $exp = (int)cfg('baidu_tj_token_exp');
    if (!$force && $t !== '' && ($exp === 0 || $exp > time() + 120)) return $t;
    if (trim((string)cfg('baidu_tj_refresh_token')) !== '') {
        $r = tj_refresh_token();
        if ($r['ok']) return trim((string)cfg('baidu_tj_access_token'));
    }
    return $t;
}

function tj_cache_file(): string { return DATA_DIR . '/tongji_cache.json'; }
function tj_cache_clear(): void { $f = tj_cache_file(); if (is_file($f)) @unlink($f); }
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

/** 站点 ID：设置里填了就用，否则用 getSiteList 按域名匹配 */
function tj_site_id(): string {
    $sid = trim((string)cfg('baidu_tj_siteid'));
    if ($sid !== '') return $sid;
    $cache = tj_cache_get();
    if (!empty($cache['site_id'])) return (string)$cache['site_id'];

    $tk = tj_token();
    if ($tk === '') return '';
    $r = tj_http('https://openapi.baidu.com/rest/2.0/tongji/config/getSiteList', ['access_token' => $tk]);
    $j = $r['json'];
    if (!is_array($j)) return '';
    if (isset($j['error_code'])) return '';
    $list = $j['list'] ?? ($j['result']['list'] ?? []);
    if (!is_array($list) || !$list) return '';

    $host = '';
    $su = (string)cfg('site_url');
    if ($su !== '') $host = (string)parse_url($su, PHP_URL_HOST);
    if ($host === '') $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    $host = strtolower(preg_replace('/^www\./', '', $host));

    $found = '';
    foreach ($list as $it) {
        if (!is_array($it)) continue;
        $d = strtolower(preg_replace('/^www\./', '', (string)($it['domain'] ?? '')));
        if ($d !== '' && $host !== '' && $d === $host) { $found = (string)($it['site_id'] ?? ''); break; }
    }
    if ($found === '' && is_array($list[0] ?? null)) $found = (string)($list[0]['site_id'] ?? '');
    if ($found !== '') {
        set_setting('baidu_tj_siteid', $found);
        tj_cache_clear();
    }
    return $found;
}

/** 解析 getData 的 items（百度账号版与商业账号版结构不同，两种都兼容） */
function tj_parse_items(array $res): array {
    $fields = array_values($res['fields'] ?? []);
    $items  = $res['items'] ?? [];
    $out = [];
    if (!$items || !is_array($items)) return $out;

    // 结构 B：每项 = [ [维度], [指标...] ]
    if (isset($items[0][1]) && is_array($items[0][1]) && count($fields) > 1 && count($items[0][1]) === count($fields) - 1) {
        foreach ($items as $it) {
            if (!is_array($it) || !isset($it[1])) continue;
            $dim  = (string)($it[0][0] ?? '');
            $vals = $it[1];
            $map = [];
            foreach ($fields as $i => $f) {
                if ($i === 0) continue;
                $map[$f] = $vals[$i - 1] ?? null;
            }
            $out[$dim] = $map;
        }
        return $out;
    }

    // 结构 A：items[0] = 日期列表，items[1] = 指标列表
    $dates = $items[0] ?? [];
    $vals  = $items[1] ?? [];
    foreach ($dates as $i => $d) {
        $dim = (string)(is_array($d) ? ($d[0] ?? '') : $d);
        $row = $vals[$i] ?? [];
        $map = [];
        foreach ($fields as $k => $f) {
            if ($k === 0) continue;
            $map[$f] = $row[$k - 1] ?? null;
        }
        $out[$dim] = $map;
    }
    return $out;
}

function tj_num($v): float {
    if ($v === null || $v === '' || $v === '--') return 0.0;
    return (float)$v;
}

/** 今日 + 昨日 网站概况（百度统计） */
function tj_overview(): array {
    $cache = tj_cache_get();
    if ($cache && (!empty($cache['ok']) || isset($cache['msg']))) {
        return $cache;
    }
    if (!tj_authorized()) {
        $r = ['ts' => time(), 'ok' => false, 'msg' => tj_configured() ? '尚未授权百度统计' : '未配置 API Key', 'data' => []];
        tj_cache_set($r);
        return $r;
    }
    $sid = tj_site_id();
    if ($sid === '') {
        $r = ['ts' => time(), 'ok' => false, 'msg' => '未找到站点 ID（可在设置里手动填写）', 'data' => []];
        tj_cache_set($r);
        return $r;
    }
    $tk = tj_token();
    if ($tk === '') {
        $r = ['ts' => time(), 'ok' => false, 'msg' => 'access_token 不可用，请重新授权', 'data' => []];
        tj_cache_set($r);
        return $r;
    }
    $y = date('Ymd', strtotime('-1 day'));
    $t = date('Ymd');
    $r = tj_http('https://openapi.baidu.com/rest/2.0/tongji/report/getData', [
        'access_token' => $tk,
        'site_id'      => $sid,
        'method'       => 'overview/getTimeTrendRpt',
        'start_date'   => $y,
        'end_date'     => $t,
        'metrics'      => 'pv_count,visitor_count,ip_count,bounce_ratio,avg_visit_time',
    ]);
    $j = $r['json'];
    if (!is_array($j)) {
        $out = ['ts' => time(), 'ok' => false, 'msg' => '接口无响应', 'data' => []];
        tj_cache_set($out);
        return $out;
    }
    if (isset($j['error_code'])) {
        $out = ['ts' => time(), 'ok' => false, 'msg' => (string)($j['error_msg'] ?? ('错误 ' . $j['error_code'])), 'data' => []];
        tj_cache_set($out);
        return $out;
    }
    $res = $j['result'] ?? ($j['body']['data'][0]['result'] ?? []);
    $rows = tj_parse_items((array)$res);
    // 日期键形如 2019/01/01
    $norm = [];
    foreach ($rows as $k => $v) {
        $d = str_replace('/', '', substr((string)$k, 0, 10));
        $norm[$d] = $v;
    }
    $pick = function (string $d) use ($norm) {
        if (!isset($norm[$d])) return null;
        $x = $norm[$d];
        return [
            'pv'     => (int)tj_num($x['pv_count'] ?? 0),
            'uv'     => (int)tj_num($x['visitor_count'] ?? 0),
            'ip'     => (int)tj_num($x['ip_count'] ?? 0),
            'bounce' => tj_num($x['bounce_ratio'] ?? 0),
            'avg'    => (int)tj_num($x['avg_visit_time'] ?? 0),
        ];
    };
    $out = ['ts' => time(), 'ok' => true, 'msg' => '', 'site_id' => $sid,
            'data' => ['today' => $pick($t), 'yesterday' => $pick($y)]];
    tj_cache_set($out);
    return $out;
}
