<?php
declare(strict_types=1);

/* ================= 推广返佣 ================= */

/** 建表（幂等）：affiliates / aff_clicks / aff_orders / aff_upgrades / aff_withdraws，并给 orders 加 aff_code */
function aff_ready(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    $pdo = db();
    if (db_driver() === 'mysql') {
        $ddl = [
            "CREATE TABLE IF NOT EXISTS affiliates (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(190) NOT NULL,
                code VARCHAR(32) NOT NULL,
                rate DOUBLE NOT NULL DEFAULT 10,
                alipay_account VARCHAR(190) NOT NULL DEFAULT '',
                alipay_name VARCHAR(120) NOT NULL DEFAULT '',
                qr_file VARCHAR(255) NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL,
                UNIQUE KEY uq_aff_email (email),
                UNIQUE KEY uq_aff_code (code)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS aff_clicks (
                id INT AUTO_INCREMENT PRIMARY KEY,
                aff_id INT NOT NULL,
                code VARCHAR(32) NOT NULL,
                ip VARCHAR(60) NOT NULL DEFAULT '',
                ua VARCHAR(255) NOT NULL DEFAULT '',
                path VARCHAR(255) NOT NULL DEFAULT '',
                referer VARCHAR(255) NOT NULL DEFAULT '',
                ts BIGINT NOT NULL DEFAULT 0,
                day VARCHAR(10) NOT NULL DEFAULT '',
                KEY idx_aff_clicks_code (code),
                KEY idx_aff_clicks_aff (aff_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS aff_orders (
                id INT AUTO_INCREMENT PRIMARY KEY,
                order_no VARCHAR(64) NOT NULL,
                aff_id INT NOT NULL,
                code VARCHAR(32) NOT NULL DEFAULT '',
                buyer_email VARCHAR(190) NOT NULL DEFAULT '',
                amount DOUBLE NOT NULL DEFAULT 0,
                rate DOUBLE NOT NULL DEFAULT 0,
                commission DOUBLE NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                UNIQUE KEY uq_aff_orders_no (order_no),
                KEY idx_aff_orders_aff (aff_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS aff_upgrades (
                id INT AUTO_INCREMENT PRIMARY KEY,
                upgrade_no VARCHAR(64) NOT NULL,
                aff_id INT NOT NULL,
                price DOUBLE NOT NULL DEFAULT 0,
                rate DOUBLE NOT NULL DEFAULT 0,
                status VARCHAR(16) NOT NULL DEFAULT 'pending',
                created_at DATETIME NOT NULL,
                paid_at DATETIME NOT NULL,
                UNIQUE KEY uq_aff_up_no (upgrade_no),
                KEY idx_aff_up_aff (aff_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS aff_withdraws (
                id INT AUTO_INCREMENT PRIMARY KEY,
                aff_id INT NOT NULL,
                email VARCHAR(190) NOT NULL DEFAULT '',
                amount DOUBLE NOT NULL DEFAULT 0,
                alipay_account VARCHAR(190) NOT NULL DEFAULT '',
                alipay_name VARCHAR(120) NOT NULL DEFAULT '',
                qr_file VARCHAR(255) NOT NULL DEFAULT '',
                status VARCHAR(16) NOT NULL DEFAULT 'pending',
                created_at DATETIME NOT NULL,
                done_at DATETIME NOT NULL,
                note VARCHAR(255) NOT NULL DEFAULT '',
                KEY idx_aff_wd_aff (aff_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        ];
    } else {
        $ddl = [
            "CREATE TABLE IF NOT EXISTS affiliates (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT NOT NULL UNIQUE,
                code TEXT NOT NULL UNIQUE,
                rate REAL NOT NULL DEFAULT 10,
                alipay_account TEXT NOT NULL DEFAULT '',
                alipay_name TEXT NOT NULL DEFAULT '',
                qr_file TEXT NOT NULL DEFAULT '',
                created_at TEXT NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS aff_clicks (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                aff_id INTEGER NOT NULL,
                code TEXT NOT NULL,
                ip TEXT NOT NULL DEFAULT '',
                ua TEXT NOT NULL DEFAULT '',
                path TEXT NOT NULL DEFAULT '',
                referer TEXT NOT NULL DEFAULT '',
                ts INTEGER NOT NULL DEFAULT 0,
                day TEXT NOT NULL DEFAULT ''
            )",
            "CREATE TABLE IF NOT EXISTS aff_orders (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                order_no TEXT NOT NULL UNIQUE,
                aff_id INTEGER NOT NULL,
                code TEXT NOT NULL DEFAULT '',
                buyer_email TEXT NOT NULL DEFAULT '',
                amount REAL NOT NULL DEFAULT 0,
                rate REAL NOT NULL DEFAULT 0,
                commission REAL NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL
            )",
            "CREATE TABLE IF NOT EXISTS aff_upgrades (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                upgrade_no TEXT NOT NULL UNIQUE,
                aff_id INTEGER NOT NULL,
                price REAL NOT NULL DEFAULT 0,
                rate REAL NOT NULL DEFAULT 0,
                status TEXT NOT NULL DEFAULT 'pending',
                created_at TEXT NOT NULL,
                paid_at TEXT NOT NULL DEFAULT ''
            )",
            "CREATE TABLE IF NOT EXISTS aff_withdraws (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                aff_id INTEGER NOT NULL,
                email TEXT NOT NULL DEFAULT '',
                amount REAL NOT NULL DEFAULT 0,
                alipay_account TEXT NOT NULL DEFAULT '',
                alipay_name TEXT NOT NULL DEFAULT '',
                qr_file TEXT NOT NULL DEFAULT '',
                status TEXT NOT NULL DEFAULT 'pending',
                created_at TEXT NOT NULL,
                done_at TEXT NOT NULL DEFAULT '',
                note TEXT NOT NULL DEFAULT ''
            )",
        ];
    }
    foreach ($ddl as $sql) {
        try { $pdo->exec($sql); } catch (Throwable $e) { slog('error', 'aff schema: ' . $e->getMessage()); }
    }
    foreach ([
        "CREATE INDEX IF NOT EXISTS idx_aff_clicks_code ON aff_clicks(code)",
        "CREATE INDEX IF NOT EXISTS idx_aff_clicks_aff ON aff_clicks(aff_id)",
        "CREATE INDEX IF NOT EXISTS idx_aff_orders_aff ON aff_orders(aff_id)",
        "CREATE INDEX IF NOT EXISTS idx_aff_up_aff ON aff_upgrades(aff_id)",
        "CREATE INDEX IF NOT EXISTS idx_aff_wd_aff ON aff_withdraws(aff_id)",
    ] as $sql) { try { $pdo->exec($sql); } catch (Throwable $e) {} }

    // 永久归属表：买家邮箱 -> 推广码（首次绑定后永久有效，不依赖 cookie）
    try {
        $pdo->exec(db_driver() === 'mysql'
            ? "CREATE TABLE IF NOT EXISTS aff_binds (email VARCHAR(190) NOT NULL PRIMARY KEY, code VARCHAR(32) NOT NULL DEFAULT '', created_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
            : "CREATE TABLE IF NOT EXISTS aff_binds (email TEXT NOT NULL PRIMARY KEY, code TEXT NOT NULL DEFAULT '', created_at TEXT NOT NULL)");
    } catch (Throwable $e) {}

    // 版本迁移：affiliates.usdt_addr / usdt_chain，aff_withdraws 的 method / usdt_*
    try {
        if (db_driver() === 'mysql') {
            $acols = $pdo->query("SHOW COLUMNS FROM affiliates")->fetchAll(PDO::FETCH_COLUMN);
            $wcols = $pdo->query("SHOW COLUMNS FROM aff_withdraws")->fetchAll(PDO::FETCH_COLUMN);
        } else {
            $acols = array_column($pdo->query("PRAGMA table_info(affiliates)")->fetchAll(), 'name');
            $wcols = array_column($pdo->query("PRAGMA table_info(aff_withdraws)")->fetchAll(), 'name');
        }
        $vdef = db_driver() === 'mysql' ? "VARCHAR(64) NOT NULL DEFAULT ''" : "TEXT NOT NULL DEFAULT ''";
        $fdef = db_driver() === 'mysql' ? "DOUBLE NOT NULL DEFAULT 0" : "REAL NOT NULL DEFAULT 0";
        foreach (['usdt_addr' => [$acols, $vdef], 'usdt_chain' => [$acols, $vdef]] as $c => $m) {
            if (!in_array($c, $m[0], true)) $pdo->exec("ALTER TABLE affiliates ADD COLUMN $c {$m[1]}");
        }
        foreach (['method' => [$wcols, $vdef], 'usdt_addr' => [$wcols, $vdef], 'usdt_chain' => [$wcols, $vdef], 'usdt_amount' => [$wcols, $fdef]] as $c => $m) {
            if (!in_array($c, $m[0], true)) $pdo->exec("ALTER TABLE aff_withdraws ADD COLUMN $c {$m[1]}");
        }
    } catch (Throwable $e) {}

    // orders.aff_code：下单时带上的推广码
    try {
        if (db_driver() === 'mysql') {
            $cols = $pdo->query("SHOW COLUMNS FROM orders")->fetchAll(PDO::FETCH_COLUMN);
        } else {
            $cols = array_column($pdo->query("PRAGMA table_info(orders)")->fetchAll(), 'name');
        }
        if (!in_array('aff_code', $cols, true)) {
            $pdo->exec("ALTER TABLE orders ADD COLUMN aff_code " . (db_driver() === 'mysql' ? "VARCHAR(32) NOT NULL DEFAULT ''" : "TEXT NOT NULL DEFAULT ''"));
        }
    } catch (Throwable $e) {}
}

function aff_enabled(): bool
{
    return setting('aff_on', '1') === '1';
}

function aff_default_rate(): float
{
    $r = (float)setting('aff_default_rate', '10');
    if ($r < 0) $r = 0;
    if ($r > 100) $r = 100;
    return $r;
}

/** 升级套餐：设置项 aff_packages，每行「价格:提成%」，如 30:30 */
/** 提现汇率：1 USDT 折合多少人民币 */
function aff_usdt_rate(): float
{
    $r = (float)setting('aff_usdt_rate', '7.2');
    if ($r <= 0) $r = 7.2;
    return $r;
}

function aff_usdt_chains(): array
{
    return ['TRC20', 'ERC20', 'BSC', 'Polygon'];
}

function aff_packages(): array
{
    $raw = trim((string)setting('aff_packages', "30:30"));
    $out = [];
    foreach (preg_split('/[\r\n,;]+/', $raw) ?: [] as $line) {
        $line = trim($line);
        if ($line === '') continue;
        if (preg_match('/^([0-9]+(?:\.[0-9]+)?)\s*[:：]\s*([0-9]+(?:\.[0-9]+)?)$/', $line, $m)) {
            $price = (float)$m[1];
            $rate  = (float)$m[2];
            if ($price > 0 && $rate > 0 && $rate <= 100) $out[] = ['price' => $price, 'rate' => $rate];
        }
    }
    usort($out, fn($a, $b) => $a['price'] <=> $b['price']);
    return $out;
}

function aff_row_by_email(string $email): ?array
{
    aff_ready();
    $st = db()->prepare("SELECT * FROM affiliates WHERE email=?");
    $st->execute([strtolower(trim($email))]);
    $r = $st->fetch();
    return $r ?: null;
}
function aff_row_by_code(string $code): ?array
{
    aff_ready();
    $code = strtolower(trim($code));
    if ($code === '') return null;
    $st = db()->prepare("SELECT * FROM affiliates WHERE code=?");
    $st->execute([$code]);
    $r = $st->fetch();
    return $r ?: null;
}
function aff_row_by_id(int $id): ?array
{
    aff_ready();
    $st = db()->prepare("SELECT * FROM affiliates WHERE id=?");
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

function aff_gen_code(): string
{
    $pool = 'abcdefghjkmnpqrstuvwxyz23456789';
    $c = '';
    for ($i = 0; $i < 8; $i++) $c .= $pool[random_int(0, strlen($pool) - 1)];
    return $c;
}

function aff_create(string $email): ?array
{
    $email = strtolower(trim($email));
    $row = aff_row_by_email($email);
    if ($row) return $row;
    aff_ready();
    for ($i = 0; $i < 10; $i++) {
        $code = aff_gen_code();
        if (aff_row_by_code($code)) continue;
        try {
            db()->prepare("INSERT INTO affiliates (email,code,rate,created_at) VALUES (?,?,?,?)")
                ->execute([$email, $code, aff_default_rate(), now()]);
        } catch (Throwable $e) {
            continue;
        }
        $row = aff_row_by_email($email);
        if ($row) return $row;
    }
    return null;
}

/** 推广专属链接（用于对外展示/统计事件标签） */
function aff_link_url(string $code): string
{
    $b = rtrim((string)cfg('site_url'), '/');
    if ($b === '') {
        $b = (((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    }
    return $b . '/?ref=' . rawurlencode($code);
}

function aff_cookie_code(): string
{
    return strtolower(trim((string)($_COOKIE['aff_ref'] ?? '')));
}

/** 访问带 ?ref=CODE 时记录点击并写永久 cookie（10 年） */
function aff_maybe_track(string $path = ''): void
{
    if (!aff_enabled()) return;
    $code = strtolower(trim((string)($_GET['ref'] ?? '')));
    if ($code === '') return;
    aff_ready();
    $aff = aff_row_by_code($code);
    if (!$aff) return;
    if (!headers_sent()) {
        setcookie('aff_ref', (string)$aff['code'], ['expires' => time() + 86400 * 3650, 'path' => '/', 'samesite' => 'Lax']);
        $_COOKIE['aff_ref'] = (string)$aff['code'];
    }
    $ip = login_ip();
    $st = db()->prepare("SELECT id FROM aff_clicks WHERE code=? AND ip=? AND ts>? LIMIT 1");
    $st->execute([$aff['code'], $ip, time() - 1800]);
    if ($st->fetch()) return;
    try {
        db()->prepare("INSERT INTO aff_clicks (aff_id,code,ip,ua,path,referer,ts,day) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([
                (int)$aff['id'], (string)$aff['code'], $ip,
                mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 200),
                mb_substr($path, 0, 240),
                mb_substr((string)($_SERVER['HTTP_REFERER'] ?? ''), 0, 240),
                time(), date('Y-m-d'),
            ]);
        // 同步上报百度统计自定义事件（事件分析 → 类别「推广链接」）
        if (function_exists('tj_evt')) tj_evt('推广链接', '点击', aff_link_url((string)$aff['code']));
    } catch (Throwable $e) {}
}

function aff_bind_code_for_email(string $email): string
{
    $e = strtolower(trim($email));
    if ($e === '') return '';
    try {
        $st = db()->prepare("SELECT code FROM aff_binds WHERE email=?");
        $st->execute([$e]);
        $r = $st->fetch();
        return $r ? (string)$r['code'] : '';
    } catch (Throwable $e) { return ''; }
}

function aff_save_bind(string $email, string $code): void
{
    $e = strtolower(trim($email));
    if ($e === '' || $code === '') return;
    try {
        $st = db()->prepare("SELECT email FROM aff_binds WHERE email=?");
        $st->execute([$e]);
        if ($st->fetch()) return;
        db()->prepare("INSERT INTO aff_binds (email,code,created_at) VALUES (?,?,?)")->execute([$e, $code, date('Y-m-d H:i:s')]);
    } catch (Throwable $e) {}
}

/** 下单时把推广码写到订单（cookie 优先；没有则按邮箱永久归属；自己推自己不返佣） */
function aff_bind_order(string $orderNo, string $buyerEmail): void
{
    if (!aff_enabled()) return;
    aff_ready();
    $buyer = strtolower(trim($buyerEmail));
    $code = aff_cookie_code();
    $aff = $code !== '' ? aff_row_by_code($code) : null;
    if ($aff) {
        if ($buyer !== '' && strcasecmp((string)$aff['email'], $buyer) === 0) return;
        if ($buyer !== '') aff_save_bind($buyer, (string)$aff['code']);
    } else {
        $bc = aff_bind_code_for_email($buyer);
        if ($bc === '') return;
        $aff = aff_row_by_code($bc);
        if (!$aff) return;
        if (strcasecmp((string)$aff['email'], $buyer) === 0) return;
    }
    try {
        db()->prepare("UPDATE orders SET aff_code=? WHERE order_no=?")->execute([(string)$aff['code'], $orderNo]);
    } catch (Throwable $e) {}
}

/** 订单支付成功后记一笔佣金（幂等，一个订单只记一次） */
function aff_commission_for_order(array $o): void
{
    if (!aff_enabled()) return;
    $orderNo = (string)($o['order_no'] ?? '');
    $code = trim((string)($o['aff_code'] ?? ''));
    if ($orderNo === '' || $code === '') return;
    aff_ready();
    $aff = aff_row_by_code($code);
    if (!$aff) return;
    $buyer = strtolower(trim((string)($o['email'] ?? '')));
    if ($buyer !== '' && strcasecmp((string)$aff['email'], $buyer) === 0) return;
    try {
        $st = db()->prepare("SELECT id FROM aff_orders WHERE order_no=?");
        $st->execute([$orderNo]);
        if ($st->fetch()) return;
        $amount = (float)($o['amount'] ?? 0);
        $rate = (float)$aff['rate'];
        $comm = round($amount * $rate / 100, 2);
        db()->prepare("INSERT INTO aff_orders (order_no,aff_id,code,buyer_email,amount,rate,commission,created_at) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([$orderNo, (int)$aff['id'], (string)$aff['code'], $buyer, $amount, $rate, $comm, now()]);
    } catch (Throwable $e) {}
}

function aff_upgrade_by_no(string $no): ?array
{
    aff_ready();
    $st = db()->prepare("SELECT * FROM aff_upgrades WHERE upgrade_no=?");
    $st->execute([$no]);
    $r = $st->fetch();
    return $r ?: null;
}

function aff_new_upgrade(int $affId, float $price, float $rate): ?array
{
    aff_ready();
    $no = 'UP' . date('YmdHis') . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    try {
        db()->prepare("INSERT INTO aff_upgrades (upgrade_no,aff_id,price,rate,status,created_at) VALUES (?,?,?,?,'pending',?)")
            ->execute([$no, $affId, $price, $rate, now()]);
    } catch (Throwable $e) { return null; }
    return aff_upgrade_by_no($no);
}

/** 升级订单支付成功：状态置 paid + 提升推广员提成比例 */
function aff_upgrade_paid(string $upNo): bool
{
    $up = aff_upgrade_by_no($upNo);
    if (!$up) return false;
    $st = db()->prepare("UPDATE aff_upgrades SET status='paid', paid_at=? WHERE upgrade_no=? AND status='pending'");
    $st->execute([now(), $upNo]);
    if ($st->rowCount() === 0) return true;
    db()->prepare("UPDATE affiliates SET rate=? WHERE id=?")->execute([(float)$up['rate'], (int)$up['aff_id']]);
    return true;
}

function aff_stats(int $affId): array
{
    aff_ready();
    $pdo = db();
    $out = ['clicks' => 0, 'clicks_today' => 0, 'orders' => 0, 'amount' => 0.0, 'commission' => 0.0,
            'paid_out' => 0.0, 'pending_out' => 0.0, 'balance' => 0.0];
    $st = $pdo->prepare("SELECT COUNT(*) FROM aff_clicks WHERE aff_id=?"); $st->execute([$affId]); $out['clicks'] = (int)$st->fetchColumn();
    $st = $pdo->prepare("SELECT COUNT(*) FROM aff_clicks WHERE aff_id=? AND day=?"); $st->execute([$affId, date('Y-m-d')]); $out['clicks_today'] = (int)$st->fetchColumn();
    $st = $pdo->prepare("SELECT COUNT(*) c, COALESCE(SUM(amount),0) a, COALESCE(SUM(commission),0) m FROM aff_orders WHERE aff_id=?");
    $st->execute([$affId]); $r = $st->fetch(PDO::FETCH_ASSOC) ?: [];
    $out['orders'] = (int)($r['c'] ?? 0);
    $out['amount'] = (float)($r['a'] ?? 0);
    $out['commission'] = (float)($r['m'] ?? 0);
    $st = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM aff_withdraws WHERE aff_id=? AND status='pending'"); $st->execute([$affId]); $out['pending_out'] = (float)$st->fetchColumn();
    $st = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM aff_withdraws WHERE aff_id=? AND status='paid'"); $st->execute([$affId]); $out['paid_out'] = (float)$st->fetchColumn();
    $out['balance'] = round(max(0, $out['commission'] - $out['paid_out'] - $out['pending_out']), 2);
    return $out;
}

function aff_epay_url(array $up): string
{
    $c = epay_conf();
    $base = site_url();
    $params = [
        'pid' => $c['pid'], 'out_trade_no' => (string)$up['upgrade_no'],
        'notify_url' => $base . '/notify-aff', 'return_url' => $base . '/return-aff',
        'name' => '推广提成升级', 'money' => money((float)$up['price']),
    ];
    $params['sign'] = epay_sign($params, $c['key']);
    $params['sign_type'] = 'MD5';
    return $c['url'] . '/submit.php?' . http_build_query($params);
}

/** 保存上传的收款二维码，返回相对路径（失败返回 ''） */
function aff_save_qr(array $file, int $affId): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return '';
    if (!is_uploaded_file((string)$file['tmp_name'])) return '';
    if ((int)$file['size'] > 4 * 1024 * 1024) return '';
    $info = @getimagesize((string)$file['tmp_name']);
    $ext = '';
    if (is_array($info)) {
        $m = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
        $ext = $m[(string)($info['mime'] ?? '')] ?? '';
    }
    if ($ext === '') return '';
    $dir = APP_ROOT . '/public/uploads/aff';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $name = 'qr_' . $affId . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!@move_uploaded_file((string)$file['tmp_name'], $dir . '/' . $name)) return '';
    @chmod($dir . '/' . $name, 0644);
    return 'uploads/aff/' . $name;
}

function aff_upgrade_status_text(string $s): string
{
    return ['pending' => '待支付', 'paid' => '已支付', 'cancelled' => '已取消'][$s] ?? $s;
}
function aff_withdraw_status_text(string $s): string
{
    return ['pending' => '待处理', 'paid' => '已打款', 'rejected' => '已拒绝'][$s] ?? $s;
}

/* ================= OKX 自动提币（USDT） ================= */

function aff_okx_configured(): bool
{
    return trim((string)setting('aff_okx_key', '')) !== ''
        && trim((string)setting('aff_okx_secret', '')) !== ''
        && trim((string)setting('aff_okx_pass', '')) !== '';
}

function aff_okx_auto_enabled(): bool
{
    return setting('aff_usdt_auto', '0') === '1';
}

function aff_withdraw_by_id(int $id): ?array
{
    aff_ready();
    $st = db()->prepare("SELECT * FROM aff_withdraws WHERE id=?");
    $st->execute([$id]);
    $r = $st->fetch();
    return $r ?: null;
}

/** 调 OKX v5 接口：$body 为数组（POST）或 null（GET），$qs 为已编码的查询串 */
function aff_okx_request(string $method, string $path, ?array $body = null, string $qs = ''): array
{
    $key = trim((string)setting('aff_okx_key', ''));
    $secret = secret_decrypt((string)setting('aff_okx_secret', ''));
    $pass = secret_decrypt((string)setting('aff_okx_pass', ''));
    if ($key === '' || $secret === '' || $pass === '') return ['ok' => false, 'msg' => 'OKX API 未配置'];
    $ms = (int)round(microtime(true) * 1000);
    $ts = gmdate('Y-m-d\TH:i:s', (int)($ms / 1000)) . '.' . sprintf('%03d', $ms % 1000) . 'Z';
    $bodyStr = $body === null ? '' : (string)json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $reqPath = $path . ($qs !== '' ? '?' . $qs : '');
    $pre = $ts . strtoupper($method) . $reqPath . $bodyStr;
    $sign = base64_encode(hash_hmac('sha256', $pre, $secret, true));
    $ch = curl_init('https://www.okx.com' . $reqPath);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => [
            'OK-ACCESS-KEY: ' . $key,
            'OK-ACCESS-SIGN: ' . $sign,
            'OK-ACCESS-TIMESTAMP: ' . $ts,
            'OK-ACCESS-PASSPHRASE: ' . $pass,
            'Content-Type: application/json',
        ],
    ]);
    if ($bodyStr !== '') curl_setopt($ch, CURLOPT_POSTFIELDS, $bodyStr);
    $raw = curl_exec($ch);
    $err = (string)curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($raw === false) return ['ok' => false, 'msg' => 'OKX 请求失败：' . $err];
    $j = json_decode((string)$raw, true);
    if (!is_array($j)) return ['ok' => false, 'msg' => 'OKX 返回异常（HTTP ' . $code . '）'];
    if ((string)($j['code'] ?? '') !== '0') {
        return ['ok' => false, 'msg' => 'OKX 错误 ' . (string)($j['code'] ?? '') . '：' . (string)($j['msg'] ?? '')];
    }
    return ['ok' => true, 'data' => $j['data'] ?? []];
}

/** 查 USDT 在指定网络上的真实链名、手续费、最小提币量 */
function aff_okx_chain_info(string $ourChain): array
{
    $r = aff_okx_request('GET', '/api/v5/asset/currencies', null, 'ccy=USDT');
    if (empty($r['ok'])) return ['ok' => false, 'msg' => (string)($r['msg'] ?? 'OKX 查询失败')];
    $want = [
        'TRC20'   => ['TRC20', 'TRON'],
        'ERC20'   => ['ERC20'],
        'BSC'     => ['BSC', 'BEP20'],
        'Polygon' => ['POLYGON', 'MATIC'],
    ][$ourChain] ?? [strtoupper($ourChain)];
    foreach (($r['data'] ?? []) as $row) {
        $ch = strtoupper((string)($row['chain'] ?? ''));
        foreach ($want as $w) {
            if ($w !== '' && str_contains($ch, $w)) {
                if (isset($row['canWd']) && $row['canWd'] === false) continue 2;
                return [
                    'ok' => true,
                    'chain' => (string)$row['chain'],
                    'minFee' => (float)($row['minFee'] ?? 0),
                    'minWd' => (float)($row['minWd'] ?? 0),
                ];
            }
        }
    }
    return ['ok' => false, 'msg' => 'OKX 不支持该网络：' . $ourChain];
}

/** 用 OKX API 给提现单的 USDT 地址自动提币 */
function aff_okx_withdraw(array $w): array
{
    if (!aff_okx_configured()) return ['ok' => false, 'msg' => 'OKX API 未配置'];
    $addr = trim((string)($w['usdt_addr'] ?? ''));
    $chain = (string)($w['usdt_chain'] ?? 'TRC20');
    $usdt = (float)($w['usdt_amount'] ?? 0);
    if ($addr === '') return ['ok' => false, 'msg' => '收款地址为空'];
    if ($usdt <= 0) return ['ok' => false, 'msg' => 'USDT 金额无效'];
    $ci = aff_okx_chain_info($chain);
    if (empty($ci['ok'])) return ['ok' => false, 'msg' => (string)($ci['msg'] ?? 'OKX 查询失败')];
    $fee = (float)$ci['minFee'];
    $minWd = (float)$ci['minWd'];
    $amt = round($usdt - $fee, 2);
    if ($amt <= 0 || ($minWd > 0 && $amt < $minWd)) {
        return ['ok' => false, 'msg' => '提现金额不足：手续费 ' . money($fee) . ' USDT，最低提币 ' . money($minWd) . ' USDT'];
    }
    $r = aff_okx_request('POST', '/api/v5/asset/withdrawal', [
        'ccy' => 'USDT',
        'amt' => (string)$amt,
        'dest' => '4',
        'toAddr' => $addr,
        'chain' => (string)$ci['chain'],
        'fee' => (string)$fee,
        'clientId' => 'aff' . (int)$w['id'] . substr(md5((string)$w['id'] . '|' . (string)$w['created_at']), 0, 10),
    ]);
    if (empty($r['ok'])) return ['ok' => false, 'msg' => (string)($r['msg'] ?? 'OKX 提币失败')];
    $d = $r['data'][0] ?? [];
    return ['ok' => true, 'wd_id' => (string)($d['wdId'] ?? ''), 'amt' => (string)($d['amt'] ?? $amt), 'fee' => $fee];
}

/** 当前服务器出口 IP（缓存 24h，用于提示欧易 API 白名单）——不要把固定 IP 写进源码 */
function aff_server_ip(): string
{
    $f = DATA_DIR . '/server_ip.txt';
    if (is_file($f) && time() - filemtime($f) < 86400) {
        $ip = trim((string)@file_get_contents($f));
        if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
    }
    $ip = '';
    $ch = curl_init('https://api.ipify.org');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 3, CURLOPT_CONNECTTIMEOUT => 2]);
    $r = curl_exec($ch);
    curl_close($ch);
    if (is_string($r)) $ip = trim($r);
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        $ip = (string)($_SERVER['SERVER_ADDR'] ?? '');
        if (!filter_var($ip, FILTER_VALIDATE_IP)) return '';
    }
    @file_put_contents($f, $ip);
    return $ip;
}
