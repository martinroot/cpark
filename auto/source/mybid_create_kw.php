<?php
// Script: Create tracker campaign, build tracking URL, create MyBid campaign for GEO KW
// - Keeps existing env by requiring auto.php
// - Uses MyBid API key from task
// - Minimal assumptions about DB: dynamically detects a suitable table/columns

if (php_sapi_name() !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
}

// Preserve environment (DB/route/config)
$auto_path = dirname(__DIR__) . '/auto.php';
if (file_exists($auto_path)) {
    require_once $auto_path;
}

$MYBID_TOKEN = '<API_TOKEN>';
$MYBID_BASE  = 'http://api.mybid.io/gateway/v1/api';
$GEO         = 'KW';
$TRACKER_CLICK_TPL = 'https://velvetflux.click/rtb/click.php?cmpid=%d&c1={%source_id%}&c2={%click_id%}&c3={%country%}&c5={%cost%}';

// Logging helper (best-effort)
function mybid_log($msg) {
    $dir = dirname(__DIR__) . '/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $line = '[' . date('Y-m-d H:i:s') . "] mybid_create_kw: " . $msg . PHP_EOL;
    @file_put_contents($dir . '/mybid_create_kw.log', $line, FILE_APPEND);
}

function db_table_exists(mysqli $conn, string $table): bool {
    $res = $conn->query("SHOW TABLES LIKE '" . $conn->real_escape_string($table) . "'");
    if ($res instanceof mysqli_result) {
        $ok = $res->num_rows > 0;
        $res->free();
        return $ok;
    }
    return false;
}

function db_table_columns(mysqli $conn, string $table): array {
    $cols = [];
    $res = $conn->query("DESCRIBE `$table`");
    if ($res instanceof mysqli_result) {
        while ($row = $res->fetch_assoc()) {
            $cols[] = $row['Field'];
        }
        $res->free();
    }
    return $cols;
}

function choose_campaign_table(mysqli $conn): ?array {
    $candidates = [
        'campaigns',
        'rtb_campaigns',
        'tracker_campaigns',
        'rk',
        'rk_tracker',
        'campaign',
    ];
    foreach ($candidates as $t) {
        if (db_table_exists($conn, $t)) {
            $cols = db_table_columns($conn, $t);
            if ($cols) {
                return [$t, $cols];
            }
        }
    }
    return null;
}

function now_expr(mysqli $conn, array $cols): ?string {
    // Prefer datetime columns
    foreach (['created_at','add_date','created','ctime','date_add','dt_add'] as $c) {
        if (in_array($c, $cols, true)) return $c;
    }
    return null;
}

function mybid_http($method, $url, $token, $body = null, $timeout = 15): array {
    $headers = [
        'X-Auth-Token: ' . $token,
        'Accept: application/json',
    ];
    $payload = null;
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        $payload = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    $respBody = '';
    $httpCode = 0;
    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        }
        $respBody = curl_exec($ch);
        if ($respBody === false) {
            $err = curl_error($ch);
            $httpCode = 0;
            curl_close($ch);
            return ['code' => $httpCode, 'body' => null, 'raw' => '', 'error' => $err];
        }
        $httpCode = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
    } else {
        $opts = [
            'http' => [
                'method' => strtoupper($method),
                'header' => implode("\r\n", $headers) . "\r\n",
                'content' => $payload ?? '',
                'timeout' => $timeout,
            ],
        ];
        $context = stream_context_create($opts);
        $respBody = @file_get_contents($url, false, $context);
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $h) {
                if (preg_match('~^HTTP/\S+\s+(\d{3})~', $h, $m)) {
                    $httpCode = (int)$m[1];
                    break;
                }
            }
        }
        if ($respBody === false) {
            return ['code' => $httpCode, 'body' => null, 'raw' => '', 'error' => 'stream request failed'];
        }
    }
    $json = json_decode($respBody, true);
    return ['code' => $httpCode, 'body' => $json, 'raw' => (string)$respBody, 'error' => null];
}

// 1) Create campaign in tracker to obtain cmpid
$cmpid = null;
$tracker_table = null;
$tracking_url = null;
$campaign_name = 'KW_Auto_' . date('Ymd_His');

if (isset($conn) && $conn instanceof mysqli) {
    $chosen = choose_campaign_table($conn);
    if ($chosen) {
        [$table, $cols] = $chosen;
        $tracker_table = $table;
        // Prepare fields best-effort based on available columns
        $fields = [];
        if (in_array('name', $cols, true))            $fields['name'] = $campaign_name;
        if (in_array('title', $cols, true) && !isset($fields['name'])) $fields['title'] = $campaign_name;
        if (in_array('geo', $cols, true))             $fields['geo'] = $GEO;
        if (in_array('country', $cols, true))         $fields['country'] = $GEO;
        if (in_array('countries', $cols, true))       $fields['countries'] = $GEO;
        if (in_array('source', $cols, true))          $fields['source'] = 'MyBid';
        if (in_array('source_name', $cols, true))     $fields['source_name'] = 'MyBid';
        if (in_array('traffic_source', $cols, true))  $fields['traffic_source'] = 'MyBid';
        if (in_array('status', $cols, true))          $fields['status'] = 'active';
        // Temporarily leave external id empty; will update after MyBid creation
        foreach (['source_campaign_id','external_id','ext_id','mybid_id'] as $c) {
            if (in_array($c, $cols, true)) { $fields[$c] = null; break; }
        }
        $tsCol = now_expr($conn, $cols);
        // Build INSERT dynamically
        $colParts = [];
        $valParts = [];
        foreach ($fields as $k => $v) {
            $colParts[] = "`$k`";
            if ($v === null) {
                $valParts[] = "NULL";
            } else {
                $valParts[] = "'" . $conn->real_escape_string((string)$v) . "'";
            }
        }
        if ($tsCol !== null) {
            $colParts[] = "`$tsCol`";
            $valParts[] = "NOW()";
        }
        $sql = "INSERT INTO `$table` (" . implode(',', $colParts) . ") VALUES (" . implode(',', $valParts) . ")";
        if ($conn->query($sql)) {
            $cmpid = (int)$conn->insert_id;
        } else {
            mybid_log("DB insert failed into $table: " . $conn->error);
        }
    } else {
        mybid_log("No suitable tracker campaign table found");
    }
} else {
    mybid_log("DB connection not available; cannot create tracker campaign");
}

if (!$cmpid) {
    echo "ERROR: Failed to create tracker campaign ID\n";
    exit(1);
}

$tracking_url = sprintf($TRACKER_CLICK_TPL, $cmpid);

// 2) Create campaign in MyBid with GEO KW and our tracking URL
$payload = [
    'name' => $campaign_name,
    // Best-guess minimal fields; adjust if API changes
    'adtype' => 'push',
    'budget' => 50.0,
    'daily_budget' => 50.0,
    'bid' => 0.01,
    'countries' => [$GEO],
    'status' => 'active',
    'tracking_url' => $tracking_url,
];

$resp = mybid_http('POST', $MYBID_BASE . '/campaigns', $MYBID_TOKEN, $payload, 20);
mybid_log("Request: POST /campaigns payload=" . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
mybid_log("Response: http_code={$resp['code']} raw=" . substr($resp['raw'] ?? '', 0, 2000));

$ok = false;
$mybid_campaign_id = null;
if (is_array($resp['body'])) {
    // Expected format: { code, message, data }
    $apiCode = $resp['body']['code'] ?? null;
    if ((int)$apiCode === 200) {
        $ok = true;
        $data = $resp['body']['data'] ?? null;
        if (is_array($data)) {
            // Try common keys
            if (isset($data['id'])) {
                $mybid_campaign_id = (int)$data['id'];
            } elseif (isset($data['campaign_id'])) {
                $mybid_campaign_id = (int)$data['campaign_id'];
            }
        }
    }
}

if (!$ok) {
    echo "Tracker cmpid: {$cmpid}\n";
    echo "Tracking URL: {$tracking_url}\n";
    echo "ERROR: MyBid campaign creation failed. HTTP {$resp['code']}. Response: " . ($resp['raw'] ?? 'NULL') . "\n";
    exit(2);
}

