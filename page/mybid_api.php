<?php
// MyBid API endpoint: self-contained, no external lib dependencies
// - Uses include/config.php for DB connection ($conn)
// - Provides local helpers: rows() and json_request()
// - Returns JSON with proper headers; no PHP warnings leaked

// Load DB connection and session helpers (read-only file)
require_once __DIR__ . '/../include/config.php';

// Load MyBid config (token, api_base, timeout)
$cfgPath = __DIR__ . '/../config/mybid.php';
$cfg = is_file($cfgPath) ? include $cfgPath : [];
$cfg = is_array($cfg) ? $cfg : [];

// Ensure JSON header early
header('Content-Type: application/json; charset=utf-8');

// Helpers
function text_to_list(string $s): array {
    $s = str_replace(["\r\n","\n","\t",";"], [",",",",",",","], $s);
    $parts = array_filter(array_map('trim', explode(',', $s)), fn($x) => $x !== '');
    return array_values(array_unique($parts));
}

/**
 * Execute a prepared SELECT and return rows as assoc array
 * @param string $sql
 * @param array<int, mixed> $params
 * @return array<int, array<string, mixed>>
 */
function rows(string $sql, array $params = []): array {
    global $conn;
    if (!($conn instanceof mysqli)) {
        return [];
    }
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return [];
    }
    if ($params) {
        $types = '';
        $bind = [];
        foreach ($params as $p) {
            if (is_int($p)) { $types .= 'i'; }
            elseif (is_float($p)) { $types .= 'd'; }
            else { $types .= 's'; }
            $bind[] = $p;
        }
        $stmt->bind_param($types, ...$bind);
    }
    if (!$stmt->execute()) {
        $stmt->close();
        return [];
    }
    $res = $stmt->get_result();
    $out = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $out[] = $row;
        }
        $res->free();
    }
    $stmt->close();
    return $out;
}

/**
 * Minimal HTTP JSON request wrapper using cURL
 * @param string $method GET|POST|PUT|DELETE
 * @param string $url
 * @param array $headersAssoc key => value or list of "Key: value"
 * @param mixed $body array for JSON or string|null
 * @param int $timeout
 * @return array{ok:bool,status:int,error?:string,raw?:string,json?:array}
 */
function json_request(string $method, string $url, array $headersAssoc = [], $body = null, int $timeout = 25): array {
    $ch = curl_init();
    if (!$ch) {
        return ['ok' => false, 'status' => 0, 'error' => 'curl_init failed'];
    }
    $headers = [];
    $hasAccept = false;
    $hasContentType = false;
    foreach ($headersAssoc as $k => $v) {
        if (is_int($k)) {
            $line = (string)$v;
        } else {
            $line = $k . ': ' . $v;
        }
        $headers[] = $line;
        $lk = strtolower(is_int($k) ? strtok($line, ':') : (string)$k);
        if ($lk === 'accept') $hasAccept = true;
        if ($lk === 'content-type') $hasContentType = true;
    }
    if (!$hasAccept) $headers[] = 'Accept: application/json';

    $opts = [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_CONNECTTIMEOUT => max(1, min($timeout, 30)),
        CURLOPT_TIMEOUT => max(3, min($timeout + 5, 60)),
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
    ];

    $payload = null;
    if (in_array(strtoupper($method), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        if (is_array($body)) {
            $payload = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (!$hasContentType) {
                $opts[CURLOPT_HTTPHEADER][] = 'Content-Type: application/json; charset=utf-8';
            }
        } elseif (is_string($body)) {
            $payload = $body;
        } elseif ($body !== null) {
            $payload = (string)$body;
        }
        if ($payload !== null) {
            $opts[CURLOPT_POSTFIELDS] = $payload;
        }
    }

    curl_setopt_array($ch, $opts);
    $resp = curl_exec($ch);
    if ($resp === false) {
        $err = curl_error($ch);
        curl_close($ch);
        return ['ok' => false, 'status' => 0, 'error' => $err ?: 'curl_exec failed'];
    }
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hdrSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    $rawHeaders = substr($resp, 0, $hdrSize);
    $rawBody = substr($resp, $hdrSize);
    $json = json_decode($rawBody, true);
    $isJson = is_array($json);

    $ok = ($status >= 200 && $status < 300);
    return $ok
        ? ['ok' => true, 'status' => $status, 'json' => $isJson ? $json : [], 'raw' => $rawBody]
        : ['ok' => false, 'status' => $status, 'error' => $rawBody !== '' ? $rawBody : 'HTTP ' . $status, 'raw' => $rawBody];
}

// Read action
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$input = [];
if ($method === 'POST') {
    $input = $_POST;
} else {
    // Allow GET for simple tests
    $input = $_GET;
}
$action = isset($input['action']) ? (string)$input['action'] : '';
if ($action === '') {
    echo json_encode(['ok' => false, 'error' => 'no action']);
    exit;
}

// Prepare MyBid API parameters
$base = rtrim((string)($cfg['api_base'] ?? 'http://api.mybid.io/gateway/v1/api'), '/');
$token = (string)($cfg['token'] ?? '');
$timeout = intval($cfg['timeout'] ?? 25);
$headers = ['X-Auth-Token' => $token, 'Accept' => 'application/json'];

// Actions
if ($action === 'create_campaign') {
    $name = trim((string)($input['name'] ?? ''));
    $daily_budget = floatval($input['daily_budget'] ?? 0);
    $total_budget = floatval($input['total_budget'] ?? 0);
    $min_epm = floatval($input['min_epm'] ?? 0);
    $max_countries = max(1, intval($input['max_countries'] ?? 10));
    $base_cpm = max(0.0001, floatval($input['base_cpm'] ?? 0.05));
    $extra_json = trim((string)($input['extra_json'] ?? ''));

    // Try multiple sources for EPM countries (best-effort)
    $countries = [];
    $queries = [
        "SELECT country, epm FROM epm_country WHERE updated_at >= NOW() - INTERVAL 1 DAY ORDER BY epm DESC LIMIT ?",
        "SELECT geo as country, epm FROM epm_online ORDER BY ts DESC, epm DESC LIMIT ?",
        "SELECT country, epm FROM ecp_geo_offer_volume ORDER BY updated_at DESC, epm DESC LIMIT ?",
    ];
    foreach ($queries as $sql) {
        try {
            $rows = rows($sql, [$max_countries]);
            if ($rows) { $countries = $rows; break; }
        } catch (Throwable $e) {
            // ignore, try next source
        }
    }
    if (!$countries) {
        echo json_encode(['ok' => false, 'error' => 'Нет данных EPM: настрой SQL в page/mybid_api.php']);
        exit;
    }

    $geo = [];
    foreach ($countries as $r) {
        $cc = strtoupper(trim((string)($r['country'] ?? '')));
        $epm = floatval($r['epm'] ?? 0);
        if ($cc !== '' && $epm >= $min_epm) $geo[] = $cc;
    }
    $geo = array_slice(array_values(array_unique($geo)), 0, $max_countries);
    if (!$geo) {
        echo json_encode(['ok' => false, 'error' => 'Фильтр EPM отрезал все страны']);
        exit;
    }

    $payload = [
        "name" => $name !== '' ? $name : ("Auto " . $geo[0] . " " . date('Ymd-His')),
        "status" => "ACTIVE",
        "budget" => ["type" => "DAILY", "amount" => $daily_budget, "total" => $total_budget],
        "targeting" => ["geo" => $geo],
        "bids" => ["default_cpm" => $base_cpm],
    ];
    if ($extra_json !== '') {
        $extra = json_decode($extra_json, true);
        if (is_array($extra)) {
            $payload = array_replace_recursive($payload, $extra);
        }
    }

    $resp = json_request('POST', $base . '/campaign', $headers, $payload, $timeout);
    if (!empty($resp['ok'])) {
        $id = $resp['json']['id'] ?? null;
        echo json_encode(['ok' => true, 'id' => $id, 'desc' => 'Создана РК #' . $id]);
    } else {
        $status = intval($resp['status'] ?? 0);
        $err = $resp['raw'] ?? ($resp['error'] ?? 'request failed');
        echo json_encode(['ok' => false, 'error' => 'API: ' . $status . ' ' . $err]);
    }
    exit;
}

if ($action === 'blacklist_publishers') {
    $campaign_id = trim((string)($input['campaign_id'] ?? ''));
    $publishers = text_to_list((string)($input['publishers'] ?? ''));
    if ($campaign_id === '' || !$publishers) {
        echo json_encode(['ok' => false, 'error' => 'id кампании и список паблишеров обязательны']);
        exit;
    }
    $payload = ["publisher_blacklist" => $publishers];
    $resp = json_request('PUT', $base . '/campaign/' . rawurlencode($campaign_id), $headers, $payload, $timeout);
    if (!empty($resp['ok'])) {
        echo json_encode(['ok' => true, 'desc' => 'Блэклист обновлён (' . count($publishers) . ')']);
    } else {
        $status = intval($resp['status'] ?? 0);
        $err = $resp['raw'] ?? ($resp['error'] ?? 'request failed');
        echo json_encode(['ok' => false, 'error' => 'API: ' . $status . ' ' . $err]);
    }
    exit;
}

if ($action === 'update_bids') {
    $campaign_id = trim((string)($input['campaign_id'] ?? ''));
    if ($campaign_id === '') {
        echo json_encode(['ok' => false, 'error' => 'id кампании обязателен']);
        exit;
    }
    $cpm = max(0.0001, floatval($input['cpm'] ?? 0));
    $geo = text_to_list((string)($input['geo'] ?? ''));
    $payload = $geo
        ? ["bids" => ["geo_cpm" => array_fill_keys($geo, $cpm)]]
        : ["bids" => ["default_cpm" => $cpm]];

    $resp = json_request('PUT', $base . '/campaign/' . rawurlencode($campaign_id), $headers, $payload, $timeout);
    if (!empty($resp['ok'])) {
        echo json_encode(['ok' => true, 'desc' => 'Ставки обновлены']);
    } else {
        $status = intval($resp['status'] ?? 0);
        $err = $resp['raw'] ?? ($resp['error'] ?? 'request failed');
        echo json_encode(['ok' => false, 'error' => 'API: ' . $status . ' ' . $err]);
    }
    exit;
}

// Correct spend-today calculation with timezone and robust parsing
if ($action === 'spend_today') {
    // Optional: campaign_id filter and explicit timezone
    $campaignId = isset($input['campaign_id']) ? trim((string)$input['campaign_id']) : '';
    $tzName = (string)($input['tz'] ?? ($cfg['timezone'] ?? ($cfg['tz'] ?? 'UTC')));
    if (!in_array($tzName, timezone_identifiers_list(), true)) {
        $tzName = 'UTC';
    }
    try {
        $tz = new DateTimeZone($tzName);
    } catch (Throwable $e) {
        $tz = new DateTimeZone('UTC');
    }

    // Today boundaries in provided TZ
    $nowTz = new DateTime('now', $tz);
    $startTz = (new DateTime('today', $tz))->setTime(0, 0, 0);
    // Convert to UTC ISO8601 for API
    $startUtc = clone $startTz;
    $startUtc->setTimezone(new DateTimeZone('UTC'));
    $endUtc = clone $nowTz;
    $endUtc->setTimezone(new DateTimeZone('UTC'));

    // MyBid statistic endpoint and params
    // Try primary: /statistic with from/to; fallback to /statistics if vendor requires
    $fromIso = $startUtc->format('Y-m-d\TH:i:s\Z');
    $toIso = $endUtc->format('Y-m-d\TH:i:s\Z');

    // Build query
    $q = [
        'from' => $fromIso,
        'to' => $toIso,
        // Use higher granularity to ensure accurate sum (hourly); backend will sum anyway
        'granularity' => 'HOUR',
    ];
    if ($campaignId !== '') {
        $q['campaign_id'] = $campaignId;
    }
    $query = http_build_query($q);
    $url1 = $base . '/statistic' . (strpos($base, '?') === false ? '?' : '&') . $query;
    $url2 = $base . '/statistics' . (strpos($base, '?') === false ? '?' : '&') . $query;

    // Request with primary URL; if non-2xx, fallback
    $resp = json_request('GET', $url1, $headers, null, $timeout);
    if (empty($resp['ok'])) {
        $resp2 = json_request('GET', $url2, $headers, null, $timeout);
        if (!empty($resp2['ok'])) {
            $resp = $resp2;
        }
    }

    if (empty($resp['ok'])) {
        $status = intval($resp['status'] ?? 0);
        $errRaw = $resp['raw'] ?? ($resp['error'] ?? 'request failed');
        echo json_encode([
            'ok' => false,
            'error' => 'API: ' . $status,
            'details' => is_string($errRaw) ? mb_substr($errRaw, 0, 500) : 'no details',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $j = $resp['json'] ?? [];
    // Normalize data list
    $items = [];
    if (isset($j['data']) && is_array($j['data'])) {
        $items = $j['data'];
    } elseif (isset($j['items']) && is_array($j['items'])) {
        $items = $j['items'];
    } elseif (is_array($j)) {
        // Some APIs return plain list
        $items = array_values(array_filter($j, 'is_array'));
    }

    $sum = 0.0;
    $currency = null;

    $extractCost = function ($row) {
        // Try various common keys
        $keys = ['spend', 'cost', 'expense', 'amount', 'total_spend', 'total', 'sum'];
        foreach ($keys as $k) {
            if (isset($row[$k]) && is_numeric($row[$k])) {
                return (float)$row[$k];
            }
        }
        // Nested metrics node?
        if (isset($row['metrics']) && is_array($row['metrics'])) {
            foreach (['spend', 'cost', 'expense', 'amount'] as $k) {
                if (isset($row['metrics'][$k]) && is_numeric($row['metrics'][$k])) {
                    return (float)$row['metrics'][$k];
                }
            }
        }
        return 0.0;
    };

    foreach ($items as $it) {
        if (!is_array($it)) continue;
        $sum += $extractCost($it);
        if ($currency === null) {
            // try to guess currency once
            foreach (['currency', 'curr'] as $ck) {
                if (!empty($it[$ck]) && is_string($it[$ck])) {
                    $currency = $it[$ck];
                    break;
                }
            }
        }
    }

    // Fallback: some APIs return a single aggregate field
    if ($sum <= 0 && is_array($j)) {
        foreach (['spend', 'cost', 'expense', 'amount', 'total_spend', 'total'] as $k) {
            if (isset($j[$k]) && is_numeric($j[$k])) {
                $sum = (float)$j[$k];
                break;
            }
        }
    }

    // Round to 5 decimals as required; avoid "-0.00000"
    $sum = round($sum + 0.0, 5);
    if (abs($sum) < 0.000005) $sum = 0.0;

    echo json_encode([
        'ok' => true,
        'spend_today' => number_format($sum, 5, '.', ''),
        'currency' => $currency,
        'tz' => $tzName,
        'from' => $fromIso,
        'to' => $toIso,
        'campaign_id' => $campaignId !== '' ? $campaignId : null,
    ]);
    exit;
}

echo json_encode(['ok' => false, 'error' => 'unknown action']);