<?php
// Minimal standalone client for MyBid API statistic and campaign status update
// - Validates input
// - Forces group_by when os_* filters present
// - Supports JSON and CSV statistic responses
// - Supports campaign status update example (action=campaign_status)

// Helper: get request method and input JSON
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$queryAction = isset($_GET['action']) ? strtolower((string)$_GET['action']) : 'statistic';

function get_request_json(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function http_json_response(int $code, array $payload): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function get_header_value(string $name): ?string {
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        foreach ($headers as $k => $v) {
            if (strcasecmp($k, $name) === 0) {
                return $v;
            }
        }
    }
    $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
    return $_SERVER[$key] ?? null;
}

function validate_date(string $date): bool {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return false;
    [$y,$m,$d] = explode('-', $date);
    return checkdate((int)$m,(int)$d,(int)$y);
}

function curl_json(string $url, string $method, array $headers, array $body = null): array {
    $ch = curl_init($url);
    $h = array_merge(['Content-Type: application/json'], $headers);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $h);
    if (!empty($body)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    $respBody = curl_exec($ch);
    $errno = curl_errno($ch);
    $error = curl_error($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [
        'status' => $status ?: 0,
        'error' => $errno ? $error : null,
        'body' => $respBody,
    ];
}

// Detect API key without logging it
$apiKey = get_header_value('X-Auth-Token');
if (!$apiKey) {
    // fallback to env variable or query param (not recommended)
    $apiKey = getenv('MYBID_API_TOKEN') ?: ($_GET['api_key'] ?? null);
}
if (!$apiKey) {
    http_json_response(401, ['code' => 401, 'message' => 'Missing X-Auth-Token', 'data' => null]);
}

// Constants and allowed values
$ALLOWED_AD_TYPES = ['push','native','popunder','inpage','banner','video'];
$ALLOWED_OS_TYPES = ['computer','tablet','mobile','console','wearable','smarttv'];
$ALLOWED_OS_FAMILIES = ['windowsphone','windows','macosx','ios','android','blackberry','chromeos','kindle','webos','playstation','xbox','nintendo','linux'];
$ALLOWED_GROUP_BY_ALL = ['campaign','os','country','day','source','spot','creative'];
$ALLOWED_GROUP_BY_WITH_OS = ['os','spot','creative'];

// Action router
if ($queryAction === 'campaign_status') {
    if (!in_array($method, ['POST','PUT'], true)) {
        http_json_response(405, ['code' => 405, 'message' => 'Method Not Allowed', 'data' => null]);
    }
    $payload = get_request_json();
    if (!$payload) {
        http_json_response(400, ['code' => 400, 'message' => 'Empty JSON payload', 'data' => null]);
    }
    // Basic shape check, keep flexible
    if (!isset($payload['campaign_id']) && !isset($payload['campaignId'])) {
        http_json_response(400, ['code' => 400, 'message' => 'campaign_id is required', 'data' => null]);
    }
    if (!isset($payload['status'])) {
        http_json_response(400, ['code' => 400, 'message' => 'status is required', 'data' => null]);
    }
    $url = 'http://api.mybid.io/gateway/v1/api/campaign/status';
    $resp = curl_json($url, 'PUT', ['X-Auth-Token: ' . $apiKey], $payload);
    if ($resp['error']) {
        http_json_response(502, ['code' => 502, 'message' => 'Upstream error: ' . $resp['error'], 'data' => null]);
    }
    $body = json_decode((string)$resp['body'], true);
    if (!is_array($body)) {
        http_json_response(502, ['code' => 502, 'message' => 'Invalid upstream response', 'data' => null]);
    }
    http_response_code($resp['status'] ?: 502);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Default: statistic
if ($method !== 'POST') {
    http_json_response(405, ['code' => 405, 'message' => 'Method Not Allowed', 'data' => null]);
}

$req = get_request_json();
if (!$req) {
    http_json_response(400, ['code' => 400, 'message' => 'Empty JSON payload', 'data' => null]);
}

// Validation
$errors = [];
$payload = [];

// campaigns
if (isset($req['campaigns'])) {
    if (!is_array($req['campaigns']) || array_filter($req['campaigns'], fn($v)=>!is_int($v)) ) {
        $errors[] = 'campaigns must be an array of int';
    } else {
        $payload['campaigns'] = array_values($req['campaigns']);
    }
}
// ad_types
if (isset($req['ad_types'])) {
    if (!is_array($req['ad_types'])) {
        $errors[] = 'ad_types must be an array';
    } else {
        $types = [];
        foreach ($req['ad_types'] as $t) {
            if (!is_string($t) || !in_array(strtolower($t), $ALLOWED_AD_TYPES, true)) {
                $errors[] = 'ad_types contains invalid value';
                $types = [];
                break;
            }
            $types[] = strtolower($t);
        }
        if ($types) $payload['ad_types'] = $types;
    }
}
// countries
if (isset($req['countries'])) {
    if (!is_array($req['countries'])) {
        $errors[] = 'countries must be an array';
    } else {
        $countries = [];
        foreach ($req['countries'] as $c) {
            if (!is_string($c) || !preg_match('/^[A-Z]{2}$/', strtoupper($c))) {
                $errors[] = 'countries contains invalid ISO 3166-1 alpha-2';
                $countries = [];
                break;
            }
            $countries[] = strtoupper($c);
        }
        if ($countries) $payload['countries'] = $countries;
    }
}
// os_types
$osTypesProvided = false;
if (isset($req['os_types'])) {
    if (!is_array($req['os_types'])) {
        $errors[] = 'os_types must be an array';
    } else {
        $os = [];
        foreach ($req['os_types'] as $o) {
            if (!is_string($o) || !in_array(strtolower($o), $ALLOWED_OS_TYPES, true)) {
                $errors[] = 'os_types contains invalid value';
                $os = [];
                break;
            }
            $os[] = strtolower($o);
        }
        if ($os) {
            $payload['os_types'] = $os;
            $osTypesProvided = true;
        }
    }
}
// os_families
$osFamiliesProvided = false;
if (isset($req['os_families'])) {
    if (!is_array($req['os_families'])) {
        $errors[] = 'os_families must be an array';
    } else {
        $fam = [];
        foreach ($req['os_families'] as $f) {
            if (!is_string($f) || !in_array(strtolower($f), $ALLOWED_OS_FAMILIES, true)) {
                $errors[] = 'os_families contains invalid value';
                $fam = [];
                break;
            }
            $fam[] = strtolower($f);
        }
        if ($fam) {
            $payload['os_families'] = $fam;
            $osFamiliesProvided = true;
        }
    }
}
// dates
foreach (['date_from','date_to'] as $dk) {
    if (!isset($req[$dk]) || !is_string($req[$dk]) || !validate_date($req[$dk])) {
        $errors[] = "$dk must be in YYYY-MM-DD format";
    } else {
        $payload[$dk] = $req[$dk];
    }
}
if (isset($payload['date_from'], $payload['date_to'])) {
