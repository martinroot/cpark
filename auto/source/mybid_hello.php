<?php
// Minimal MyBid "Hello" script (module 26 helper)
// - Requires auto.php (env/DB/route preservation)
// - Uses hardcoded MyBid token per task
// - Performs a simple API call to /current-balance and prints concise result

if (php_sapi_name() !== 'cli') {
    header('Content-Type: text/plain; charset=utf-8');
}

// Include environment (DB, configs, RK_трекера/РК_источника, etc.)
$auto_path = dirname(__DIR__) . '/auto.php';
if (file_exists($auto_path)) {
    require_once $auto_path;
}

$MYBID_TOKEN = '<API_TOKEN>';
$MYBID_BASE  = 'http://api.mybid.io/gateway/v1/api';

// Best-effort read of RK values from env (do not fail if absent)
$rk_tracker = null;
$rk_source  = null;
foreach ([
    'rk_tracker','rk_tr','rk_tracker_id','RK_TRACKER','RK_TRACKER_ID','RK_TR','РК_трекера','rk_трекера'
] as $k) {
    if (isset($GLOBALS[$k]) && $GLOBALS[$k] !== '') { $rk_tracker = $GLOBALS[$k]; break; }
}
foreach ([
    'rk_source','rk_src','rk_source_id','RK_SOURCE','RK_SOURCE_ID','RK_SRC','РК_источника','rk_источника'
] as $k) {
    if (isset($GLOBALS[$k]) && $GLOBALS[$k] !== '') { $rk_source = $GLOBALS[$k]; break; }
}

function mybid_http_request($method, $url, $token, $body = null, $timeout = 10) {
    $method = strtoupper($method);
    // Prefer cURL if available
    if (function_exists('curl_init')) {
        $ch = curl_init();
        $headers = [
            'X-Auth-Token: ' . $token,
            'Accept: application/json',
        ];
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
        }
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
        $respBody = curl_exec($ch);
        $errno = curl_errno($ch);
        $err  = curl_error($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($errno) {
            return ['http' => 0, 'ok' => false, 'error' => "curl:$errno $err", 'json' => null];
        }
        $json = json_decode((string)$respBody, true);
        return ['http' => $http, 'ok' => $http >= 200 && $http < 500, 'error' => null, 'json' => $json];
    }
    // Fallback to streams
    $headers = [
        'X-Auth-Token: ' . $token,
        'Accept: application/json',
    ];
    $opts = ['http' => ['method' => $method, 'timeout' => $timeout, 'ignore_errors' => true, 'header' => implode("\r\n", $headers)]];
    if ($body !== null) {
        $opts['http']['content'] = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $opts['http']['header'] .= "\r\nContent-Type: application/json";
    }
    $ctx = stream_context_create($opts);
    $respBody = @file_get_contents($url, false, $ctx);
    $http = 0;
    if (isset($http_response_header) && is_array($http_response_header)) {
        foreach ($http_response_header as $h) {
            if (preg_match('~^HTTP/\S+\s+(\d{3})~', $h, $m)) { $http = (int)$m[1]; break; }
        }
    }
    $json = json_decode((string)$respBody, true);
