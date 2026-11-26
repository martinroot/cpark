<?php
/**
 * Экспорт агрегатов трекера RTB (push.click) в JSON.
 * GET ?key=ADMIN_KEY&days=N  -> campaigns + daily(day, camp_id, name, clicks, cost, rev, leads)
 */
$days = isset($_REQUEST['days']) ? max(1, min(90, (int)$_REQUEST['days'])) : 30;
$key = isset($_REQUEST['key']) ? (string)$_REQUEST['key'] : '';
foreach ($_SERVER as $h => $v) if (stripos($h, 'http_x_admin_key') === 0) { $key = trim($v); break; }
$kfile = '/var/www/pornfluxx.ru/money/admin_key';
if (!$key || !is_file($kfile) || !hash_equals(trim((string)file_get_contents($kfile)), $key)) {
    http_response_code(403); echo json_encode(['ok'=>false,'error'=>'forbidden']); exit;
}
$pw = trim((string)@file_get_contents('/var/www/velvetflux.click/rtb/.api_money_pw'));
$c = @new mysqli('localhost', 'rtb_web', $pw, 'push');
if ($c->connect_error) { http_response_code(500); echo json_encode(['ok'=>false,'error'=>'db']); exit; }
$c->set_charset('utf8mb4');
$out = ['ok' => true, 'days' => $days, 'generated' => gmdate('c')];

$camps = [];
$r = $c->query("SELECT id, name, source_campaing_id cid, active, cpc, geo FROM campaings");
while ($row = $r->fetch_assoc()) $camps[] = $row;
$out['campaigns'] = $camps;

$daily = [];
$st = $c->prepare("SELECT DATE(click_time) d, camp_id cid, campaings.name name,
        COUNT(*) clicks, SUM(click.cpc) cost, SUM(click.rev) revenue, SUM(click.`lead`) leads
    FROM click LEFT JOIN campaings ON campaings.id = click.camp_id
    WHERE click_time >= DATE_SUB(NOW(), INTERVAL ? DAY)
    GROUP BY d, camp_id, campaings.name ORDER BY d DESC");
if ($st) {
    $st->bind_param('i', $days); $st->execute();
    $res = $st->get_result();
    while ($row = $res->fetch_assoc()) {
        $row['clicks'] = (int)$row['clicks'];
        $row['leads'] = (int)$row['leads'];
        $row['cost'] = round((float)$row['cost'], 6);
        $row['revenue'] = round((float)$row['revenue'], 6);
        $row['name'] = $row['name'] ?: ('camp ' . $row['cid']);
        $daily[] = $row;
    }
}
$out['daily'] = $daily;
header('Content-Type: application/json; charset=utf-8');
echo json_encode($out);
