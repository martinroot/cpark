<?php
/************************************************************
 * rotator_fast_bl.php
 *
 * Быстрый блек-лист паблишеров для ротатора:
 *  - БД: push, таблица click
 *  - camp_id = 1083 (ротатор)
 *  - Группировка по token1
 *  - Условие BL:
 *      clicks > 50 AND CR(lead2=1) < 10%
 *  - Kadam:
 *      campaign_id = 806525 (жёстко)
 *      app_id      = 141381
 *      bearer      = <API_KEY>
 *
 * Результат:
 *  - Отправка black_list в Kadam
 *  - Таблица по пабам (token1, clicks, leads, CR, BL)
 ************************************************************/

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
date_default_timezone_set('Europe/Berlin');

/* ---------- CONFIG ---------- */

$DB = [
    'host' => 'localhost',
    'user' => 'pma',
    'pass' => 'WhoviQuayb4',
    'name' => 'push',
];

$KADAM = [
    'app_id'      => 141381,
    'client_id'   => 141381,
    'bearer'      => '<ROTATOR_BEARER>',
    'campaign_id' => 849108, // РК в Kadam для ротатора
];

$ROTATOR_CAMP_ID = 1269; // camp_id в push.click

/* ---------- DB CONNECT ---------- */

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli($DB['host'], $DB['user'], $DB['pass'], $DB['name']);
try { $conn->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"); $conn->query("SET SESSION max_execution_time=60000"); $conn->query("SET SESSION tmp_table_size=16777216"); $conn->query("SET SESSION max_heap_table_size=16777216"); } catch (Throwable $rtbSqlModeEx) { error_log("rtb: session setup failed: ".$rtbSqlModeEx->getMessage()); }
$conn->query("SET SESSION time_zone='+03:00'");
if ($conn->connect_error) {
    die('DB connect error: ' . htmlspecialchars($conn->connect_error));
}
$conn->set_charset('utf8mb4');

/* ---------- ВЫБОРКА ПО ПАБАМ ---------- */

$sql = "
    SELECT 
        COALESCE(token1, '') AS token1,
        COUNT(*)            AS clicks,
        SUM(lead2 = 1)      AS leads
    FROM `click`
    WHERE camp_id = " . (int)$ROTATOR_CAMP_ID . " AND oid=82
    GROUP BY COALESCE(token1, '')
";
$rs = $conn->query($sql);
if ($rs === false) {
    die('SQL ERROR: ' . htmlspecialchars($conn->error));
}

/* ---------- РАСЧЁТ CR И ФОРМИРОВАНИЕ BL ---------- */

$rows = [];
$black_list = [];

while ($row = $rs->fetch_assoc()) {
    $token1 = (string)$row['token1'];
    $clicks = (int)$row['clicks'];
    $leads  = (int)$row['leads'];

    if ($token1 === '') {
        continue; // пустых не трогаем
    }

    $cr = $clicks > 0 ? ($leads / $clicks * 100.0) : 0.0;
    $bl = ($clicks > 50 && $cr < 4); // Условие BL

    if ($bl) {
        $black_list[] = $token1;
    }

    $rows[$token1] = [
        'clicks' => $clicks,
        'leads'  => $leads,
        'cr'     => $cr,
        'bl'     => $bl,
    ];
}

$black_list = array_values(array_unique($black_list));

/* ---------- ОТПРАВКА В KADAM ---------- */

$kadam_response = null;

if (!empty($black_list)) {
    $payload = [
        'client_id'   => $KADAM['client_id'],
        'campaign_id' => $KADAM['campaign_id'],
        'black_list'  => $black_list,
    ];

    $fields = [
        'app_id' => $KADAM['app_id'],
        'data'   => json_encode($payload, JSON_UNESCAPED_UNICODE),
    ];

    $ch = curl_init('https://api.kadam.net/ads.campaigns.update');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $KADAM['bearer'],
            'Content-Type: application/x-www-form-urlencoded; charset=utf-8',
        ],
        CURLOPT_POSTFIELDS     => http_build_query($fields, '', '&'),
        CURLOPT_TIMEOUT        => 30,
    ]);

    $raw  = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    $kadam_response = [
        'http'  => $http,
        'error' => $err ?: null,
        'raw'   => $raw,
        'json'  => json_decode($raw, true),
    ];
}

/* ---------- UI: ТАБЛИЦА ---------- */

function cr_row_color(float $cr, int $clicks, bool $bl): string {
    // Красим только проблемные и ушедшие в BL
    if ($bl) {
        return 'background:#ffeaea;';
    }
    if ($clicks > 50 && $cr < 10.0) {
        return 'background:#fff3cd;'; // мягкий жёлтый для "пороговых"
    }
    return '';
}

echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">';
echo '<title>Rotator Fast BL (camp_id='.(int)$ROTATOR_CAMP_ID.')</title>';
echo '<style>
body{font-family:Arial,sans-serif;font-size:13px;color:#222;padding:10px;}
h1,h2,h3{margin:8px 0;}
.table{width:100%;border-collapse:collapse;margin-top:10px;}
.table th,.table td{border:1px solid #ccc;padding:6px 4px;text-align:center;font-variant-numeric:tabular-nums;}
.table th{background:#f3f3f3;}
.badge{display:inline-block;padding:.25em .55em;font-size:90%;font-weight:700;line-height:1;border-radius:.25rem;color:#fff;}
.badge-danger{background:#dc3545;}
.badge-secondary{background:#6c757d;}
pre{white-space:pre-wrap;word-break:break-word;font-size:11px;background:#f8f8f8;padding:8px;border:1px solid #ddd;}
</style></head><body>';

echo '<h1>Rotator Fast BL</h1>';
echo '<p>Источник: <code>push.click</code>, camp_id = <b>'.(int)$ROTATOR_CAMP_ID.'</b></p>';
echo '<p>Kadam campaign_id (BL): <b>'.(int)$KADAM['campaign_id'].'</b></p>';

echo '<h2>Пабы по token1</h2>';
echo '<table class="table">';
echo '<tr>
<th>token1</th>
<th>Clicks</th>
<th>Leads (lead2=1)</th>
<th>CR %</th>
<th>BL (clicks&gt;50 &amp; CR&lt;10%)</th>
</tr>';

uasort($rows, fn($a,$b)=>$b['clicks']<=>$a['clicks']);

foreach ($rows as $token1 => $m) {
    $row_style = cr_row_color($m['cr'], $m['clicks'], $m['bl']);
    echo '<tr style="'.htmlspecialchars($row_style).'">
<td>'.htmlspecialchars($token1).'</td>
<td>'.$m['clicks'].'</td>
<td>'.$m['leads'].'</td>
<td>'.number_format($m['cr'],2,'.','').'%</td>
<td>'.($m['bl'] ? '<span class="badge badge-danger">BL</span>' : '<span class="badge badge-secondary">ok</span>').'</td>
</tr>';
}
echo '</table>';

echo '<h2>black_list, отправленный в Kadam</h2>';
echo '<pre>'.htmlspecialchars(json_encode($black_list, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)).'</pre>';

echo '<h2>Ответ Kadam</h2>';
echo '<pre>'.htmlspecialchars(json_encode($kadam_response, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)).'</pre>';

echo '<h3>SQL</h3>';
echo '<pre>'.htmlspecialchars($sql).'</pre>';

echo '</body></html>';

$conn->close();
