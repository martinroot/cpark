<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// === [A] Ловим фатальные ошибки ===
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error !== NULL) {
        echo "<b style='color:red'>FATAL ERROR:</b><br><pre>";
        print_r($error);
        echo "</pre>";
    }
});
set_exception_handler(function ($e) {
    echo "<b style='color:darkred'>EXCEPTION:</b><br><pre>";
    echo $e->getMessage() . "\n" . $e->getTraceAsString();
    echo "</pre>";
});

// module33.php — ZeyDoo_AUTOBID (на базе 19): GEO-автобиддер
// Логика:
// - если кликов > 100 и ROI < -40% — страна STOP
// - по остальным — выставлять ставки относительно EPM
// Ограничения ТЗ: не менять подключения/роутинг, без внешних зависимостей, минимальные правки

if (php_sapi_name() !== 'cli') {
    header('Content-Type: text/html; charset=utf-8');
}

// Попытка подхватить окружение (как в модулях 28/31)
$auto_path = __DIR__ . '/auto.php';
if (file_exists($auto_path)) {
    require_once $auto_path; // предоставляет $conn, insert_log и переменные окружения
}

// Входные переменные от оркестратора/GET/POST
$task_id     = isset($task_id) ? (int)$task_id : (int)($_GET['task_id'] ?? ($_POST['task_id'] ?? 0));
$camp_id     = isset($camp_id) ? (int)$camp_id : (int)($_GET['camp_id'] ?? ($_POST['camp_id'] ?? 0));
$source_id   = isset($source_id) ? (int)$source_id : (int)($_GET['source_id'] ?? ($_POST['source_id'] ?? 0));
$source_camp = isset($source_camp) ? $_GET['source_camp'] ?? ($_POST['source_camp'] ?? $source_camp) : ($_GET['source_camp'] ?? ($_POST['source_camp'] ?? ''));
$offer_id    = isset($offer_id) ? (int)$offer_id : (int)($_GET['offer_id'] ?? ($_POST['offer_id'] ?? 0));
$payout      = isset($payout) ? (float)$payout : (float)($_GET['payout'] ?? ($_POST['payout'] ?? 0));

// Пороговые параметры (по ТЗ)
$MIN_CLICKS = 101;       // "кликов > 100"
$ROI_STOP   = -40.0;     // ROI < -40%
$EPM_RATIO  = 1.0;       // множитель для пересчёта ставок из EPM (можно тюнить в шаблоне)
$CENTS_CLIP = [10, 20000]; // клиппинг CPM в центах (минимум/максимум), если понадобится

// Хелперы
function h33($s){ return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function val33($a,$k,$d=null){ return isset($a[$k]) ? $a[$k] : $d; }
function pct($num, $den){ if ($den == 0) return 0.0; return ($num / $den) * 100.0; }
function safe_float($x){ return is_numeric($x) ? (float)$x : 0.0; }
function safe_int($x){ return is_numeric($x) ? (int)$x : 0; }
function round_cents($v){ return (int)round($v); } // целые центы

try {
// Start
$start = microtime(true);
$date_from = date('Y-m-d', strtotime("-4 day")) . ' 00:00:00';
$date_to   = date('Y-m-d') . ' 23:59:00';

// Проверка соединения БД
if (!isset($conn) || !($conn instanceof mysqli)) {
    echo 'DB connection not available';
    exit;
}

// SQL COT MANDATE (обязательный запрос, без побочных эффектов)
try {
    $conn->query("DESCRIBE template_module");
} catch (Throwable $e) {
    // Игнорируем, если нет прав/таблицы — по мандату запрос должен присутствовать
}

// Получение статистики по GEO
// Пробуем найти агрегированную таблицу по GEO. В проекте встречается ecp_geo_offer_volume для EPC/EPM.
// Делаем максимально безопасный запрос с фильтрами кампании/источника, если поля существуют.
$stats = [];
$errors = [];

// Кандидаты таблиц (в порядке приоритета). Берём первую существующую.
$table_candidates = [
    // Ожидаем поля: geo, clicks, cost, revenue, impressions/visits/views (для EPM), optional: camp_id, source_camp, source_id, offer_id, ts/dt
    ['name' => 'ecp_geo_offer_volume', 'dt' => 'dt'],
    ['name' => 'stats_geo',            'dt' => 'dt'],
];

$table_found = null;
foreach ($table_candidates as $tc) {
    $t = $conn->real_escape_string($tc['name']);
    $res = $conn->query("SHOW TABLES LIKE '{$t}'");
    if ($res && $res->num_rows > 0) {
        $table_found = $tc;
        break;
    }
}

if (!$table_found) {
    $msg = 'No GEO stats table found, skip';
    if (function_exists('insert_log')) insert_log($conn, 33, $camp_id, $msg, 1, $task_id);
    echo h33($msg);
    exit;
} catch (Throwable $e) {
    echo "<b style='color:crimson'>UNCAUGHT ERROR:</b><br><pre>";
    echo $e->getMessage() . "\n" . $e->getTraceAsString();
    echo "</pre>";
}
}

$T = $table_found['name'];
$DT_FIELD = $table_found['dt'];

// Проверим доступные колонки
$cols = [];
$resCols = $conn->query("SHOW COLUMNS FROM `{$T}`");
if ($resCols) {
    while ($r = $resCols->fetch_assoc()) $cols[strtolower($r['Field'])] = true;
}
// Мэппинг полей
$f_geo   = isset($cols['geo']) ? 'geo' : (isset($cols['country']) ? 'country' : null);
$f_clk   = isset($cols['clicks']) ? 'clicks' : (isset($cols['clk']) ? 'clk' : null);
$f_cost  = isset($cols['cost']) ? 'cost' : (isset($cols['spend']) ? 'spend' : null);
$f_rev   = isset($cols['revenue']) ? 'revenue' : (isset($cols['rev']) ? 'rev' : null);
$f_imp   = isset($cols['impressions']) ? 'impressions' : (isset($cols['views']) ? 'views' : (isset($cols['visits']) ? 'visits' : null));
$f_camp  = isset($cols['camp_id']) ? 'camp_id' : null;
$f_srcid = isset($cols['source_id']) ? 'source_id' : null;
$f_srcc  = isset($cols['source_camp']) ? 'source_camp' : null;
$f_off   = isset($cols['offer_id']) ? 'offer_id' : null;
$f_dt    = isset($cols[strtolower($DT_FIELD)]) ? $DT_FIELD : null;

if (!$f_geo || !$f_clk || !$f_cost || !$f_rev) {
    $msg = "Table {$T} missing required columns";
    if (function_exists('insert_log')) insert_log($conn, 33, $camp_id, $msg, 1, $task_id);
    echo h33($msg);
    exit;
}

// Собираем WHERE
$where = [];
if ($f_dt)   $where[] = "`{$f_dt}` BETWEEN '{$conn->real_escape_string($date_from)}' AND '{$conn->real_escape_string($date_to)}'";
if ($f_camp && $camp_id > 0)   $where[] = "`{$f_camp}` = " . (int)$camp_id;
if ($f_srcid && $source_id > 0) $where[] = "`{$f_srcid}` = " . (int)$source_id;
if ($f_srcc && $source_camp !== '') $where[] = "`{$f_srcc}` = '" . $conn->real_escape_string($source_camp) . "'";
if ($f_off && $offer_id > 0)   $where[] = "`{$f_off}` = " . (int)$offer_id;
$where_sql = count($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "SELECT `{$f_geo}` AS geo,
               SUM(`{$f_clk}`)  AS clicks,
               SUM(`{$f_cost}`) AS cost,
               SUM(`{$f_rev}`)  AS revenue" .
       ($f_imp ? ", SUM(`{$f_imp}`) AS imps" : "") . "
        FROM `{$T}` {$where_sql}
        GROUP BY `{$f_geo}`";
$res = $conn->query($sql);
if (!$res) {
    $msg = "Stats query failed: " . $conn->error;
    if (function_exists('insert_log')) insert_log($conn, 33, $camp_id, $msg, 1, $task_id);
    echo h33($msg);
    exit;
}

while ($row = $res->fetch_assoc()) {
    $geo  = strtoupper(trim($row['geo'] ?? ''));
    if ($geo === '') continue;
    $clicks  = safe_int($row['clicks'] ?? 0);
    $cost    = safe_float($row['cost'] ?? 0);
    $revenue = safe_float($row['revenue'] ?? 0);
    $imps    = safe_int($row['imps'] ?? 0);
    $roi     = $cost > 0 ? pct($revenue - $cost, $cost) : 0.0;
    // EPM: если есть показы — rev per 1000; иначе — оценка из кликов (условно EPC*CTR*1000, CTR неизвестен => используем суррогат EPC*1000/5)
    $epm = 0.0;
    if ($imps > 0) {
        $epm = ($revenue / $imps) * 1000.0;
    } elseif ($clicks > 0) {
        $epc = $revenue / max(1, $clicks);
        $epm = $epc * 200.0; // суррогат (предположим CTR~0.2) — безопасная оценка без внешних завязок
    }
    $stats[$geo] = [
        'clicks'  => $clicks,
        'cost'    => $cost,
        'revenue' => $revenue,
        'roi'     => $roi,
        'epm'     => $epm,
    ];
}

if (!$stats) {
    $msg = 'No GEO stats rows';
    if (function_exists('insert_log')) insert_log($conn, 33, $camp_id, $msg, 1, $task_id);
    echo h33($msg);
    exit;
}

// Основная логика автобиддера (минимально, чтобы не менять структуру)
$result = [];
foreach ($stats as $geo => $row) {
    if ($row['clicks'] >= $MIN_CLICKS && $row['roi'] < $ROI_STOP) {
        $result[$geo] = ['action' => 'STOP', 'clicks' => $row['clicks'], 'roi' => $row['roi']];
    } else {
        // Выставляем ставку относительно EPM
        $bid_cents = round_cents($row['epm'] * $EPM_RATIO * 100);
        $bid_cents = max($CENTS_CLIP[0], min($bid_cents, $CENTS_CLIP[1]));
        $result[$geo] = ['action' => 'BID', 'bid_cents' => $bid_cents, 'epm' => $row['epm']];
    }
}

// Вывод результата (json)
header('Content-Type: application/json; charset=utf-8');
echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

exit;
