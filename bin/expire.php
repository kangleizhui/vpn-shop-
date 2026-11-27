<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

$now = now();
$n = 0;
$rows = db()->query("SELECT id, email, expire_at FROM subs WHERE status='active' AND expire_at<>'' AND expire_at < " . db()->quote($now))->fetchAll();
foreach ($rows as $s) {
    $st = db()->prepare("UPDATE subs SET status='expired' WHERE id=? AND status='active'");
    $st->execute([(int)$s['id']]);
    $n += $st->rowCount();
}
printf("[%s] expired %d subs\n", $now, $n);
