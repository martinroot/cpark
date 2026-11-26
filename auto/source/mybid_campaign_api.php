<?php
/**
 * CLI utility for MyBid campaign API
 *
 * Provides:
 * 1) Update campaign status:
 *    php auto/source/mybid_campaign_api.php status --id 382 --status active --token YOUR_TOKEN
 *
 * 2) Update campaign settings:
 *    php auto/source/mybid_campaign_api.php update --id 382 --bid 0.1 --black_list "1-11,111,222" --white_list "6-66,666,777" --smart_purchase true --bid_by_source '{"2":0.1,"3":0.2}'
 *
 * Token can be passed via:
 *  --token ARG
 *  environment variables: X_AUTH_TOKEN or MYBID_TOKEN
 */

ini_set('display_errors', 'stderr');

function print_usage_exit($msg = null, $code = 1) {
    if ($msg) {
        fwrite(STDERR, $msg . PHP_EOL);
    }
    $usage = <<<TXT
Usage:
  Update status:
    php auto/source/mybid_campaign_api.php status --id <int> --status <active|paused> [--token <token>]

  Update campaign:
    php auto/source/mybid_campaign_api.php update --id <int> [--bid <float>] [--black_list "<item,[item]>"] [--white_list "<item,[item]>"] [--bid_by_source '{"src":float,...}'] [--smart_purchase <true|false>] [--token <token>]

Token sources (checked in order):
  --token ARG, env X_AUTH_TOKEN, env MYBID_TOKEN
TXT;
    fwrite(STDERR, $usage . PHP_EOL);
    exit($code);
}

function get_arg_value($key, $default = null) {
    $argv = $_SERVER['argv'] ?? [];
    foreach ($argv as $i => $arg) {
        if ($arg === "--$key" && isset($argv[$i+1])) {
            return $argv[$i+1];
        }
        if (strpos($arg, "--$key=") === 0) {
            return substr($arg, strlen("--$key="));
        }
    }
    return $default;
}

function get_bool_arg($key, $default = null) {
    $val = get_arg_value($key, null);
    if ($val === null) return $default;
    $valL = strtolower($val);
    if (in_array($valL, ['1','true','yes','on'], true)) return true;
    if (in_array($valL, ['0','false','no','off'], true)) return false;
    return null; // invalid
}

function get_token() {
    $token = get_arg_value('token');
    if (!$token) {
        $token = getenv('X_AUTH_TOKEN') ?: getenv('MYBID_TOKEN');
    }
    return $token;
}

function valid_list_item($s) {
    // Only digits and optional single hyphen range: 123 or 123-456
    return (bool)preg_match('/^\d+(?:-\d+)?$/', $s);
}

function parse_list_arg($key) {
    $val = get_arg_value($key);
    if ($val === null || $val === '') return null;
    // Allow comma-separated or JSON array
    $trim = trim($val);
    $items = [];
    if (strlen($trim) > 0 && ($trim[0] === '[' || $trim[0] === '"')) {
        $decoded = json_decode($trim, true);
        if (!is_array($decoded)) {
            return ['error' => "$key must be a JSON array of strings"];
        }
        $items = $decoded;
    } else {
        // split by comma
        $parts = array_map('trim', explode(',', $val));
        $items = array_values(array_filter($parts, function($p) { return $p !== ''; }));
    }
    foreach ($items as $it) {
        if (!is_string($it) || !valid_list_item($it)) {
            return ['error' => "$key contains invalid item: " . json_encode($it)];
        }
    }
    return $items;
}

function parse_bid_by_source() {
    $val = get_arg_value('bid_by_source');
    if ($val === null || $val === '') return null;
    $decoded = json_decode($val, true);
    if (!is_array($decoded)) {
        return ['error' => 'bid_by_source must be JSON object like {"2":0.1,"3":0.2}'];
    }
    $out = [];
    foreach ($decoded as $k => $v) {
        if (!is_string($k) && !is_int($k)) {
            return ['error' => 'bid_by_source keys must be strings or ints'];
        }
        if (!is_numeric($v)) {
            return ['error' => "bid_by_source[$k] must be numeric"];
        }
        $out[(string)$k] = (float)$v;
    }
    return $out;
}

function http_put_json($url, $token, $payload, $timeout = 20) {
    $ch = curl_init($url);
    $json = json_encode($payload, JSON_UNESCAPED_SLASHES);
    $headers = [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($json),
    ];
    if ($token) {
        $headers[] = 'X-Auth-Token: ' . $token;
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => 'PUT',
        CURLOPT_POSTFIELDS => $json,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => false,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => $timeout,
    ]);
    $body = curl_exec($ch);
    $errno = curl_errno($ch);
    $err = curl_error($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return [$status, $body, $errno, $err];
}

function output_result($code, $message) {
    // Print compact JSON with code/message
    $out = ['code' => (int)$code, 'message' => (string)$message, 'data' => null];
    echo json_encode($out, JSON_UNESCAPED_SLASHES) . PHP_EOL;
}

function handle_api_response($status, $body, $curlErrno, $curlError) {
    if ($curlErrno) {
        output_result(500, 'try again later');
        return;
    }
    $data = json_decode((string)$body, true);
    if (is_array($data) && isset($data['code'], $data['message'])) {
        output_result($data['code'], $data['message']);
        return;
    }
    // Fallback by HTTP code
    if ($status >= 200 && $status < 300) {
        output_result(200, 'Ok');
    } elseif ($status === 400) {
        output_result(400, 'bad request');
    } elseif ($status >= 500) {
        output_result(500, 'try again later');
    } else {
        output_result($status ?: 500, 'try again later');
    }
}

function run_status() {
    $id = get_arg_value('id');
    $status = get_arg_value('status');
    $token = get_token();

    if ($token === null || $token === '') {
        print_usage_exit('Token is required: pass --token or set X_AUTH_TOKEN/MYBID_TOKEN');
    }
    if ($id === null || !ctype_digit((string)$id)) {
        print_usage_exit('id must be integer');
    }
    $allowed = ['active', 'paused'];
    if (!in_array($status, $allowed, true)) {
        output_result(400, 'status is not valid');
        return;
    }
    $payload = [
        'id' => (int)$id,
        'status' => $status,
    ];
    $url = 'http://api.mybid.io/gateway/v1/api/campaign/status';
    [$httpCode, $body, $errno, $error] = http_put_json($url, $token, $payload);
    handle_api_response($httpCode, $body, $errno, $error);
}

function run_update() {
    $id = get_arg_value('id');
    $token = get_token();
    if ($token === null || $token === '') {
        print_usage_exit('Token is required: pass --token or set X_AUTH_TOKEN/MYBID_TOKEN');
    }
    if ($id === null || !ctype_digit((string)$id)) {
        print_usage_exit('id must be integer');
    }

    $payload = [];

    // bid
    $bidStr = get_arg_value('bid');
    if ($bidStr !== null) {
        if (!is_numeric($bidStr)) {
            output_result(400, 'bid must be numeric');
            return;
        }
        $payload['bid'] = (float)$bidStr;
    }

    // smart_purchase
    $smart = get_bool_arg('smart_purchase', null);
    if ($smart === null && get_arg_value('smart_purchase') !== null) {
        output_result(400, 'smart_purchase must be boolean (true/false)');
        return;
    }
    if ($smart !== null) {
        $payload['smart_purchase'] = (bool)$smart;
    }

    // lists
    $bl = parse_list_arg('black_list');
    if (is_array($bl) && isset($bl['error'])) {
        output_result(400, $bl['error']);
        return;
    } elseif ($bl !== null) {
        $payload['black_list'] = $bl;
    }
    $wl = parse_list_arg('white_list');
    if (is_array($wl) && isset($wl['error'])) {
        output_result(400, $wl['error']);
        return;
    } elseif ($wl !== null) {
        $payload['white_list'] = $wl;
    }

    // bid_by_source
    $bbs = parse_bid_by_source();
    if (is_array($bbs) && isset($bbs['error'])) {
        output_result(400, $bbs['error']);
        return;
    } elseif ($bbs !== null) {
        $payload['bid_by_source'] = $bbs;
    }

    if (empty($payload)) {
        print_usage_exit('Nothing to update. Provide at least one of: --bid, --black_list, --white_list, --bid_by_source, --smart_purchase');
    }

    $url = 'http://api.mybid.io/gateway/v1/api/campaign/' . (int)$id;
    [$httpCode, $body, $errno, $error] = http_put_json($url, $token, $payload);
    handle_api_response($httpCode, $body, $errno, $error);
}

// Entry point
if (php_sapi_name() !== 'cli') {
    http_response_code(405);
