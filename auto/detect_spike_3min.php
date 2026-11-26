<?php
// New cron-able detector for sharp negative volume spike within last N minutes (default 3).
// Triggers Telegram alert mentioning @martinroot when recent volume <= (baseline_avg / factor).
// Params (GET/CLI):
//  - window: int minutes for recent window (default 3)
//  - baseline: int minutes before recent window to compute baseline avg (default 15)
//  - factor: float drop factor X (default 2.0) => trigger if recent <= baseline_avg / X
//  - min_clicks: minimum baseline average clicks per minute to consider (default 30)
//  - camp_id: optional filter by campaign id
//  - source_id: optional filter by source id
//  - token: optional Telegram bot token (fallback to env TELEGRAM_BOT_TOKEN)
//  - chat: optional Telegram chat id  (fallback to env TELEGRAM_CHAT_ID)
//  - dry: if set=1, do not send alert, only output result
//
// Notes:
//  - Keeps same DB env as detect_hour.php
//  - Minimal dependencies; uses auto/lib/telegram_chart.php if available (tg_send_message)
//  - Debounce: sends at most once per 10 minutes per key (filters+thresholds)

$servername = "localhost";
$username = "rtb_web";
$password = trim((string) @file_get_contents('/etc/rtb-migration/db_password'));
$dbname = "push";
$conn = new mysqli($servername, $username, $password, $dbname);
try { $conn->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"); $conn->query("SET SESSION max_execution_time=60000"); $conn->query("SET SESSION tmp_table_size=16777216"); $conn->query("SET SESSION max_heap_table_size=16777216"); } catch (Throwable $rtbSqlModeEx) { error_log("rtb: session setup failed: ".$rtbSqlModeEx->getMessage()); }
$conn->query("SET SESSION time_zone='+03:00'");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

function get_mysql_time($conn)
{
    $query = 'SELECT CURRENT_TIMESTAMP;';
    $result = $conn->query($query);
    if ($result && $result->num_rows > 0) while($line654 = $result->fetch_assoc())
    {
        $result_return=$line654['CURRENT_TIMESTAMP'];
    }
    return isset($result_return) ? $result_return : date('Y-m-d H:i:s');
}

// CLI -> GET normalize
if (php_sapi_name() === 'cli' && isset($argv) && is_array($argv)) {
    foreach ($argv as $arg) {
        if (strpos($arg, '=') !== false) {
            list($k,$v) = explode('=', $arg, 2);
            $_GET[$k] = $v;
        }
    }
}

$window   = max(1, (int)($_GET['window'] ?? 3));
$baseline = max($window, (int)($_GET['baseline'] ?? 15));
$factor   = max(1.01, (float)($_GET['factor'] ?? 2.0)); // must be >1
$minAvg   = max(0, (int)($_GET['min_clicks'] ?? 30));   // min baseline avg clicks/min
$campId   = isset($_GET['camp_id']) ? (int)$_GET['camp_id'] : null;
$sourceId = isset($_GET['source_id']) ? (int)$_GET['source_id'] : null;
$token    = isset($_GET['token']) ? trim($_GET['token']) : getenv('TELEGRAM_BOT_TOKEN');
$chatId   = isset($_GET['chat']) ? trim($_GET['chat']) : getenv('TELEGRAM_CHAT_ID');
$dryRun   = isset($_GET['dry']) && (string)$_GET['dry'] === '1';

// Time bounds
$nowStr = get_mysql_time($conn);
$nowTs  = strtotime($nowStr);
$recentFromTs = $nowTs - ($window * 60);
$baselineFromTs = $recentFromTs - ($baseline * 60);
$baselineToTs   = $recentFromTs;

$recentFrom = date('Y-m-d H:i:s', $recentFromTs);
$baselineFrom = date('Y-m-d H:i:s', $baselineFromTs);
$baselineTo   = date('Y-m-d H:i:s', $baselineToTs);

// Build filters
$filters = [];
$filters[] = 'click_time >= "'.$conn->real_escape_string($baselineFrom).'"';
$filters[] = 'click_time < "'.$conn->real_escape_string(date('Y-m-d H:i:s', $nowTs)).'"';
if ($campId !== null)    $filters[] = 'camp_id='.(int)$campId;
if ($sourceId !== null)  $filters[] = 'source_id='.(int)$sourceId;
$whereAll = implode(' AND ', $filters);

// Recent window filter
$filtersRecent = $filters;
array_pop($filtersRecent); // remove "< now"
$filtersRecent[] = 'click_time >= "'.$conn->real_escape_string($recentFrom).'"';
$filtersRecent[] = 'click_time < "'.$conn->real_escape_string(date('Y-m-d H:i:s', $nowTs)).'"';
$whereRecent = implode(' AND ', $filtersRecent);

// Baseline-only filter
$filtersBase = [];
$filtersBase[] = 'click_time >= "'.$conn->real_escape_string($baselineFrom).'"';
$filtersBase[] = 'click_time < "'.$conn->real_escape_string($baselineTo).'"';
if ($campId !== null)    $filtersBase[] = 'camp_id='.(int)$campId;
if ($sourceId !== null)  $filtersBase[] = 'source_id='.(int)$sourceId;
$whereBase = implode(' AND ', $filtersBase);

// Query clicks
$qRecent = 'SELECT COUNT(*) AS c FROM `click` WHERE '.$whereRecent;
$qBase   = 'SELECT COUNT(*) AS c FROM `click` WHERE '.$whereBase;

$recentClicks = 0;
$baselineClicks = 0;

$r = $conn->query($qRecent);
if ($r && $r->num_rows > 0) {
    $row = $r->fetch_assoc();
    $recentClicks = (int)$row['c'];
}
$r = $conn->query($qBase);
if ($r && $r->num_rows > 0) {
    $row = $r->fetch_assoc();
    $baselineClicks = (int)$row['c'];
}

$baselineMinutes = max(1, $baseline);
$baselineAvgPerMin = $baselineClicks / $baselineMinutes;
$recentAvgPerMin = $recentClicks / max(1, $window);

$trigger = false;
$reason  = '';
if ($baselineAvgPerMin >= $minAvg) {
    // Trigger if recent <= baselineAvg / factor
    if ($recentAvgPerMin <= ($baselineAvgPerMin / $factor)) {
        $trigger = true;
        $reason = sprintf('recent avg %.2f <= baseline avg %.2f / %.2f', $recentAvgPerMin, $baselineAvgPerMin, $factor);
    }
} else {
    $reason = sprintf('baseline avg per min too low: %.2f < %d', $baselineAvgPerMin, $minAvg);
}

// Debounce: send at most once per 10 minutes per key
$keyParts = [
    'w'.$window,
    'b'.$baseline,
    'f'.number_format($factor,2,'.',''),
    'm'.$minAvg,
    'camp'.($campId ?? 'any'),
    'src'.($sourceId ?? 'any')
];
$key = implode('_', $keyParts);
$lockDir = sys_get_temp_dir();
$lockFile = $lockDir.'/spike3min_'.$key.'.lock';
$now = time();
$debounceSec = 600; // 10 minutes
$allowSend = true;
if (file_exists($lockFile)) {
    $last = (int)@file_get_contents($lockFile);
    if ($last && ($now - $last) < $debounceSec) {
        $allowSend = false;
    }
}

// Prepare message
$rangeRecent = date('H:i', $recentFromTs) . ' — ' . date('H:i', $nowTs);
$rangeBase   = date('H:i', $baselineFromTs) . ' — ' . date('H:i', $baselineToTs);
$titleFilter = [];
if ($campId !== null)   $titleFilter[] = 'camp '.$campId;
if ($sourceId !== null) $titleFilter[] = 'src '.$sourceId;
$filterStr = $titleFilter ? (' (' . implode(', ', $titleFilter) . ')') : '';

$msgLines = [];
$msgLines[] = "⚠️ Резкий минусовой всплеск объёма".$filterStr;
$msgLines[] = "@martinroot";
$msgLines[] = "Окно: {$rangeRecent} (последние {$window} мин)";
$msgLines[] = "База: {$rangeBase} (предыдущие {$baseline} мин)";
$msgLines[] = "Порог: X".rtrim(rtrim(number_format($factor,2,'.',''), '0'), '.')." • Мин.ср/мин: ".$minAvg;
$msgLines[] = "Клики: recent={$recentClicks} (".number_format($recentAvgPerMin,2,'.','')."/мин), baseline={$baselineClicks} (".number_format($baselineAvgPerMin,2,'.','')."/мин)";
if ($reason) $msgLines[] = "Условие: ".$reason;
$message = implode("\n", $msgLines);

// Send helper
function send_telegram_message($token, $chatId, $text) {
    if (!$token || !$chatId) return false;
    $url = "https://api.telegram.org/bot".$token."/sendMessage";
    $payload = [
        'chat_id' => $chatId,
        'text' => $text,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => true
    ];
    // Prefer cURL
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        $resp = curl_exec($ch);
        $ok = ($resp !== false);
        curl_close($ch);
        return $ok;
    }
    // Fallback
    $opts = [
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query($payload),
            'timeout' => 8
        ]
    ];
    $context = stream_context_create($opts);
    $resp = @file_get_contents($url, false, $context);
    return $resp !== false;
}

// Try to use helper from auto/lib/telegram_chart.php if available
$tgSent = false;
if ($trigger) {
    if (!$dryRun && $allowSend) {
        $usedHelper = false;
        $helperPath = __DIR__ . '/lib/telegram_chart.php';
        if (file_exists($helperPath)) {
            require_once $helperPath;
            if (function_exists('tg_send_message')) {
                // Some repos define BOT_TOKEN/CHAT_ID constants, but we respect provided params/env first
                $tk = $token ?: (defined('BOT_TOKEN') ? BOT_TOKEN : null);
                $ch = $chatId ?: (defined('CHAT_ID') ? CHAT_ID : null);
                if ($tk && $ch) {
                    $tgSent = @tg_send_message($tk, $ch, $message);
                    $usedHelper = true;
                }
            }
        }
