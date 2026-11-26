<?php
/**
 * MyBid: Update Campaign Status helper
 * Usage (CLI):
 *   php auto/source/mybid_campaign_status.php --api-key=XXXX --campaign-id=123 --status=paused
 *
 * Usage (HTTP):
 *   PUT/POST with JSON:
 *   {
 *     "api_key": "XXXX",
 *     "campaign_id": 123,
 *     "status": "paused"
 *   }
 *
 * This script calls: PUT http://api.mybid.io/gateway/v1/api/campaign/status
 * Sends X-Auth-Token header and JSON body with campaign_id and status.
 */

declare(strict_types=1);

// -------- Helpers --------
function mybid_cs_json_response(int $code, string $message, $data = null): void {
    if (PHP_SAPI !== 'cli') {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($code >= 100 && $code < 600 ? $code : 200);
        }
    }
    $out = [
        'code' => $code,
        'message' => $message,
    ];
    if ($data !== null) {
        $out['data'] = $data;
    }
    echo json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

function mybid_cs_read_input(): array {
    // CLI mode
    if (PHP_SAPI === 'cli') {
        $args = [];
        foreach ($GLOBALS['argv'] ?? [] as $arg) {
            if (strpos($arg, '--') === 0) {
                $eq = strpos($arg, '=');
                if ($eq !== false) {
                    $k = substr($arg, 2, $eq - 2);
                    $v = substr($arg, $eq + 1);
                    $args[$k] = $v;
                } else {
                    $k = substr($arg, 2);
                    $args[$k] = true;
                }
            }
        }
        return [
            'api_key' => $args['api-key'] ?? getenv('MYBID_API_KEY') ?: null,
            'campaign_id' => isset($args['campaign-id']) ? (int)$args['campaign-id'] : null,
            'status' => $args['status'] ?? null,
        ];
    }

    // HTTP mode: JSON body preferred
    $raw = file_get_contents('php://input');
    $json = json_decode($raw, true);
    if (is_array($json)) {
        return [
            'api_key' => $json['api_key'] ?? ($_SERVER['HTTP_X_AUTH_TOKEN'] ?? null),
            'campaign_id' => isset($json['campaign_id']) ? (int)$json['campaign_id'] : null,
            'status' => isset($json['status']) ? (string)$json['status'] : null,
        ];
    }
    // Fallback to form fields
    return [
        'api_key' => $_POST['api_key'] ?? ($_SERVER['HTTP_X_AUTH_TOKEN'] ?? null),
        'campaign_id' => isset($_POST['campaign_id']) ? (int)$_POST['campaign_id'] : null,
        'status' => isset($_POST['status']) ? (string)$_POST['status'] : null,
    ];
}

function mybid_cs_validate(array $in, array &$errors): ?array {
    $errors = [];
    $apiKey = $in['api_key'] ?? null;
    $campaignId = $in['campaign_id'] ?? null;
    $status = $in['status'] ?? null;

    if (!$apiKey || !is_string($apiKey)) {
        $errors[] = 'api_key is required';
    }
    if (!is_int($campaignId) || $campaignId <= 0) {
        $errors[] = 'campaign_id must be positive integer';
    }
    if (!is_string($status) || $status === '') {
        $errors[] = 'status is required';
    }

    // Accept any non-empty status string, but gently check common values
    $allowed = ['active','paused','stopped','archived','pause','enable','disabled'];
    if (is_string($status) && $status !== '' && !in_array(strtolower($status), $allowed, true)) {
        // Not blocking, just normalize without failing
        // You can adjust mapping here if API expects particular values
    }

    if ($errors) {
        return null;
    }
    return [
        'api_key' => $apiKey,
        'campaign_id' => (int)$campaignId,
        'status' => (string)$status,
    ];
}

function mybid_cs_call(string $apiKey, int $campaignId, string $status): array {
    $url = 'http://api.mybid.io/gateway/v1/api/campaign/status';
    $payload = json_encode([
        'campaign_id' => $campaignId,
        'status' => $status,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => 'PUT',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'X-Auth-Token: ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_TIMEOUT => 30,
    ]);
    $body = curl_exec($ch);
    $errno = curl_errno($ch);
    $err = curl_error($ch);
    $statusCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($errno) {
        return [
            'ok' => false,
            'status' => 0,
            'error' => 'cURL error: ' . $err,
            'response' => null,
        ];
    }

    $decoded = json_decode((string)$body, true);
    return [
        'ok' => $statusCode >= 200 && $statusCode < 300,
        'status' => $statusCode,
        'error' => $statusCode >= 200 && $statusCode < 300 ? null : ('HTTP ' . $statusCode),
        'response' => $decoded ?? $body,
    ];
}

// -------- Main --------
$input = mybid_cs_read_input();
$errors = [];
$validated = mybid_cs_validate($input, $errors);

if ($validated === null) {
    mybid_cs_json_response(400, 'validation_error', ['errors' => $errors]);
    exit;
}

$result = mybid_cs_call($validated['api_key'], $validated['campaign_id'], $validated['status']);

if (!$result['ok']) {
    mybid_cs_json_response(
