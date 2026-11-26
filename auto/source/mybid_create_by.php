<?php
/**
 * CLI/HTTP script: creates a tracker campaign (BY), builds tracking link,
 * then creates a campaign in MyBid via API using provided token.
 * Outputs JSON with tracker cmpid, tracking_url and MyBid API response.
 *
 * Safe: uses existing env/DB if available; otherwise opens local fallback.
 */

if (php_sapi_name() !== 'cli') {
    header('Content-Type: application/json; charset=utf-8');
}

// Try to load existing environment/DB (do not break anything)
$auto_path = __DIR__ . '/../auto.php';
if (file_exists($auto_path)) {
    /** @noinspection PhpIncludeInspection */
    @require_once $auto_path;
}

// If no $conn, open a non-intrusive fallback connection
if (!isset($conn) || !is_object($conn)) {
    $servername = "localhost";
    $username = "rtb_web";
    $password = trim((string) @file_get_contents('/etc/rtb-migration/db_password'));
    $dbname     = "push";
    $conn = @new mysqli($servername, $username, $password, $dbname);
    try { $conn->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"); $conn->query("SET SESSION max_execution_time=60000"); $conn->query("SET SESSION tmp_table_size=16777216"); $conn->query("SET SESSION max_heap_table_size=16777216"); } catch (Throwable $rtbSqlModeEx) { error_log("rtb: session setup failed: ".$rtbSqlModeEx->getMessage()); }
$conn->query("SET SESSION time_zone='+03:00'");
}
if (!is_object($conn) || $conn->connect_error) {
    echo json_encode(['error' => 'DB connection failed'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
$conn->set_charset('utf8');

// Configs
$MYBID_TOKEN = '<API_TOKEN>';
$MYBID_BASE  = 'http://api.mybid.io/gateway/v1/api';
$TIMEOUT     = 25;

// Helpers
function http_json_req($method, $url, $token, $data = null, $timeout = 20) {
    $method = strtoupper($method);
    $headers = [
        'X-Auth-Token: ' . $token,
        'Accept: application/json',
        'Content-Type: application/json',
    ];
    $body = $data === null ? null : json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $code = 0;
    $err  = null;
    $resp = null;

    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH' || $method === 'DELETE') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            if ($body !== null) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            }
        }
        $resp = curl_exec($ch);
        if ($resp === false) {
            $err = curl_error($ch);
        } else {
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        }
        curl_close($ch);
    } else {
        $opts = [
            'http' => [
                'method' => $method,
                'timeout' => $timeout,
                'header' => implode("\r\n", $headers),
                'content' => $body ?? '',
                'ignore_errors' => true,
            ]
        ];
        $context = stream_context_create($opts);
        $resp = @file_get_contents($url, false, $context);
        if (isset($http_response_header)) {
            foreach ($http_response_header as $h) {
                if (preg_match('~^HTTP/\S+\s+(\d{3})~', $h, $m)) {
                    $code = (int)$m[1];
                    break;
                }
            }
        }
        if ($resp === false) {
            $err = 'HTTP request failed';
        }
    }
    $json = null;
    if (is_string($resp) && $resp !== '') {
        $json = json_decode($resp, true);
    }
    return [
        'http_code' => $code,
        'error' => $err,
        'raw' => $resp,
        'json' => $json,
        'request' => [
            'method' => $method,
            'url' => $url,
            'body' => $data,
        ],
    ];
}

/**
 * Insert tracker campaign with dynamic column mapping (only existing columns).
 * Returns insert_id or 0 on failure.
 */
function insert_tracker_campaign(mysqli $conn, array $values): int {
    // Discover columns
    $cols = [];
    $res = $conn->query("SHOW COLUMNS FROM `campaings`");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $cols[] = $row['Field'];
        }
        $res->free();
    }
    if (!$cols) {
        return 0;
    }
    // Map only allowed fields
    $data = [];
    foreach ($values as $k => $v) {
        if (in_array($k, $cols, true)) {
            $data[$k] = $v;
        }
    }
    if (!$data) {
        return 0;
    }
    $fields = array_keys($data);
    $place  = implode(',', array_fill(0, count($fields), '?'));
    $sql = "INSERT INTO `campaings` (`" . implode("`,`", $fields) . "`) VALUES ($place)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return 0;
    }
    $types = '';
    $bind  = [];
    foreach ($data as $v) {
        if (is_int($v)) { $types .= 'i'; }
        elseif (is_float($v)) { $types .= 'd'; }
        else { $types .= 's'; }
        $bind[] = $v;
    }
    $stmt->bind_param($types, ...$bind);
    $ok = $stmt->execute();
    $id = $ok ? $conn->insert_id : 0;
    $stmt->close();
    return (int)$id;
}

// 1) Prepare tracker campaign data (Belarus BY)
$now = date('Y-m-d H:i:s');
$uniq = substr(md5($now . mt_rand()), 0, 6);
$camp_name = "MyBid Auto BY {$uniq}";
$tracker_values = [
    'name' => $camp_name,
    // keep generic fields if present in schema
    'country' => 'BY',
    'source_type' => 'mybid',
    'status' => 1,
    'date_create' => $now,
];

$cmpid = insert_tracker_campaign($conn, $tracker_values);
if ($cmpid <= 0) {
    echo json_encode([
        'error' => 'Tracker campaign insert failed',
        'context' => $tracker_values,
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// 2) Build tracking URL with required macros (do not escape)
$tracking_url = "https://velvetflux.click/rtb/click.php?cmpid={$cmpid}&c1={%source_id%}&c2={%click_id%}&c3={%country%}&c5={%cost%}";

// 3) Create campaign in MyBid with BY targeting
$payload = [
    'name' => $camp_name,
    'adtype' => 'push',          // default ad type; adjust if needed
    'budget' => 50.0,            // total budget
    'daily_budget' => 10.0,      // daily cap
    'bid' => 0.001,              // starting bid
    'status' => 'active',
    'tracking_url' => $tracking_url,
    // geo targeting: BY
    'countries' => ['BY'],
];
$createResp = http_json_req('POST', rtrim($MYBID_BASE, '/') . '/campaigns', $MYBID_TOKEN, $payload, $TIMEOUT);

// Optionally save remote id to tracker if column exists
$remote_id = 0;
if (is_array($createResp['json']) && isset($createResp['json']['data']['id'])) {
    $remote_id = (int)$createResp['json']['data']['id'];
}
// Try to update campaings.source_campaing_id or remote_id if present
try {
    $colsCheck = [];
    $rc = $conn->query("SHOW COLUMNS FROM `campaings`");
    if ($rc) {
        while ($r = $rc->fetch_assoc()) {
            $colsCheck[] = $r['Field'];
        }
        $rc->free();
    }
    if ($remote_id > 0) {
        if (in_array('source_campaing_id', $colsCheck, true)) {
            $st = $conn->prepare("UPDATE `campaings` SET `source_campaing_id` = ? WHERE `id` = ?");
            if ($st) { $st->bind_param('ii', $remote_id, $cmpid); $st->execute(); $st->close(); }
        } elseif (in_array('remote_id', $colsCheck, true)) {
            $st = $conn->prepare("UPDATE `campaings` SET `remote_id` = ? WHERE `id` = ?");
            if ($st) { $st->bind_param('ii', $remote_id, $cmpid); $st->execute(); $st->close(); }
        }
    }
    // also store tracking_url if table has url/click_url
    if (in_array('url', $colsCheck, true)) {
        $st = $conn->prepare("UPDATE `campaings` SET `url` = ? WHERE `id` = ?");
        if ($st) { $st->bind_param('si', $tracking_url, $cmpid); $st->execute(); $st->close(); }
    } elseif (in_array('click_url', $colsCheck, true)) {
        $st = $conn->prepare("UPDATE `campaings` SET `click_url` = ? WHERE `id` = ?");
        if ($st) { $st->bind_param('si', $tracking_url, $cmpid); $st->execute(); $st->close(); }
    }
} catch (Throwable $e) {
