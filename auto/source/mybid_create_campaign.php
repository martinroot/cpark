<?php
// Script: create tracker campaign -> build click URL -> create MyBid campaign (GEO SA) via API
// Environment/DB preserved via auto.php if exists. No external deps.

if (php_sapi_name() !== 'cli') {
    header('Content-Type: application/json; charset=utf-8');
}

// Include environment (DB/configs) if available
$auto_path = dirname(__DIR__) . '/auto.php';
if (file_exists($auto_path)) {
    require_once $auto_path;
}

// Ensure DB connection $conn exists (best-effort; do not break current environment)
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
    echo json_encode(['ok' => false, 'step' => 'db_connect', 'error' => 'DB connection failed'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
$conn->set_charset('utf8');

// Params
$geo_code = 'SA'; // Saudi Arabia
$tracker_name = null;
// Allow override via GET/CLI
if (isset($_GET['name']) && $_GET['name'] !== '') {
    $tracker_name = trim($_GET['name']);
} elseif (isset($argv) && is_array($argv)) {
    foreach ($argv as $arg) {
        if (strpos($arg, 'name=') === 0) {
            $tracker_name = trim(substr($arg, 5));
            break;
        }
    }
}
if (!$tracker_name) {
    $tracker_name = 'MyBid SA ' . date('Y-m-d H:i:s');
}

// MyBid API setup
$MYBID_TOKEN = getenv('X_AUTH_TOKEN');
if (!$MYBID_TOKEN) {
    // fallback to task token
    $MYBID_TOKEN = '<API_TOKEN>';
}
$MYBID_BASE  = 'http://api.mybid.io/gateway/v1/api';

function http_json($method, $url, $token, $payload = null, $timeout = 20)
{
    $ch = curl_init();
    $headers = [
        'Accept: application/json',
        'X-Auth-Token: ' . $token
    ];
    $opts = [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_HTTPHEADER => $headers,
    ];
    if ($payload !== null) {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $headers[] = 'Content-Type: application/json';
        $opts[CURLOPT_HTTPHEADER] = $headers;
        $opts[CURLOPT_POSTFIELDS] = $json;
    }
    curl_setopt_array($ch, $opts);
    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = null;
    if ($resp !== false) {
        $decoded = json_decode($resp, true);
        if (is_array($decoded)) {
            $data = $decoded;
        }
    }
    return ['http' => $http, 'error' => $err, 'body' => $data, 'raw' => $resp];
}

function table_has_column($conn, $table, $column)
{
    $table = $conn->real_escape_string($table);
    $column = $conn->real_escape_string($column);
    $sql = "SHOW COLUMNS FROM `{$table}` LIKE '{$column}'";
    if ($res = $conn->query($sql)) {
        $ok = $res->num_rows > 0;
        $res->free();
        return $ok;
    }
    return false;
}

$log = [
    'ok' => false,
    'tracker' => [
        'inserted' => false,
        'id' => null,
        'name' => $tracker_name,
        'update_source_id' => false
    ],
    'click_url' => null,
    'mybid' => [
        'request' => null,
        'response' => null,
        'campaign_id' => null
    ],
    'errors' => []
];

// 1) Create campaign in tracker
$tracker_id = null;
try {
    $stmt = $conn->prepare("INSERT INTO `campaings` (`name`) VALUES (?)");
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }
    $stmt->bind_param('s', $tracker_name);
    if (!$stmt->execute()) {
        throw new Exception('Execute failed: ' . $stmt->error);
    }
    $tracker_id = (int)$stmt->insert_id;
    $stmt->close();
    $log['tracker']['inserted'] = true;
    $log['tracker']['id'] = $tracker_id;
} catch (Throwable $e) {
    $log['errors'][] = 'tracker_insert: ' . $e->getMessage();
    echo json_encode($log, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// 2) Build click URL
$click_url = "https://velvetflux.click/rtb/click.php?cmpid={$tracker_id}&c1={%source_id%}&c2={%click_id%}&c3={%country%}&c5={%cost%}";
$log['click_url'] = $click_url;

// 3) Create campaign in MyBid
$mybid_payload = [
    // Fields inferred from available docs; API may accept subset
    'name' => $tracker_name,
    'countries' => [$geo_code],
    // Try common field names used by RTB platforms for click URLs
    'url' => $click_url,
    'click_url' => $click_url,
    'clickUrl' => $click_url,
    // Best-effort auto-enable
    'status' => 'active'
];
$mybid_url = rtrim($MYBID_BASE, '/') . '/campaign';
$log['mybid']['request'] = ['url' => $mybid_url, 'payload' => $mybid_payload];
$resp = http_json('POST', $mybid_url, $MYBID_TOKEN, $mybid_payload, 30);
$log['mybid']['response'] = $resp;

$mybid_campaign_id = null;
if (is_array($resp['body'])) {
    // Expected structure per mybid docs: { code, message, data }
    if (isset($resp['body']['code']) && (int)$resp['body']['code'] === 200) {
        if (isset($resp['body']['data']['id'])) {
            $mybid_campaign_id = (int)$resp['body']['data']['id'];
        } elseif (isset($resp['body']['data']['campaign_id'])) {
            $mybid_campaign_id = (int)$resp['body']['data']['campaign_id'];
        }
    }
    // Fallback: sometimes API returns the object itself
    if (!$mybid_campaign_id && isset($resp['body']['data']) && is_array($resp['body']['data'])) {
        foreach (['id','campaign_id'] as $k) {
            if (isset($resp['body']['data'][$k]) && is_numeric($resp['body']['data'][$k])) {
                $mybid_campaign_id = (int)$resp['body']['data'][$k];
                break;
            }
        }
    }
}
$log['mybid']['campaign_id'] = $mybid_campaign_id;

// 4) Save external ID in tracker if column exists
if ($mybid_campaign_id) {
    if (table_has_column($conn, 'campaings', 'source_campaing_id')) {
        $stmt2 = $conn->prepare("UPDATE `campaings` SET `source_campaing_id` = ? WHERE `id` = ?");
        if ($stmt2) {
            $stmt2->bind_param('ii', $mybid_campaign_id, $tracker_id);
            $log['tracker']['update_source_id'] = $stmt2->execute();
            $stmt2->close();
        }
    }
    $log['ok'] = true;
} else {
    $log['errors'][] = 'mybid_create_failed';
}

