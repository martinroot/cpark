<?php
// Hardened entry: avoid HTTP 500 by catching fatals/exceptions and returning JSON safely.
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Simple logger to file (safe path). Avoid secrets in logs.
function kadam_log($level, $msg, array $ctx = []) {
    // redact potential secrets
    $redactKeys = ['KADAM_API_KEY','KADAM_SECRET','Authorization','token','secret','api_key','apikey','key'];
    foreach ($ctx as $k => $v) {
        foreach ($redactKeys as $rk) {
            if (stripos((string)$k, $rk) !== false) {
                $ctx[$k] = '[redacted]';
            }
            if (is_string($v) && stripos($v, $rk) !== false) {
                $ctx[$k] = '[redacted]';
            }
        }
        if (is_string($v) && strlen($v) > 2000) {
            $ctx[$k] = substr($v, 0, 2000) . '...<cut>';
        } elseif (is_object($v) || is_resource($v)) {
            $ctx[$k] = gettype($v);
        }
    }

    $line = '[' . gmdate('Y-m-d H:i:s') . " UTC] [$level] $msg";
    if (!empty($ctx)) {
        $line .= ' | ' . json_encode($ctx, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    $logFile = rtrim(sys_get_temp_dir(), '/\\') . '/kadam_create_campaign_zeydoo.log';
    @file_put_contents($logFile, $line . PHP_EOL, FILE_APPEND);
}
function output_json($code, $data) {
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($code);
    }
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";
}

register_shutdown_function(function () {
    $error = error_get_last();
    if ($error !== null) {
        kadam_log('FATAL', 'Shutdown error', $error);
        if (!headers_sent()) {
            output_json(500, [
                'ok' => false,
                'error' => 'Internal server error',
            ]);
        } else {
            echo "\n";
        }
    }
});
set_exception_handler(function ($e) {
    kadam_log('EXCEPTION', $e->getMessage(), ['trace' => $e->getTraceAsString()]);
    output_json(500, [
        'ok' => false,
        'error' => 'Unhandled exception',
    ]);
});

// Simple param resolver for CLI (--key=value) and HTTP (?key=value)
function get_param(string $key, $default = null) {
    static $argvParsed = null;
    if ($argvParsed === null) {
        $argvParsed = [];
        if (php_sapi_name() === 'cli' && !empty($_SERVER['argv'])) {
            foreach ($_SERVER['argv'] as $arg) {
                if (preg_match('/^--([^=]+)=(.*)$/', $arg, $m)) {
                    $argvParsed[$m[1]] = $m[2];
                }
            }
        }
    }
    if (isset($argvParsed[$key])) return $argvParsed[$key];
    if (isset($_GET[$key])) return $_GET[$key];
    if (isset($_POST[$key])) return $_POST[$key];
    return $default;
}

// Resolve vendor autoload (keep existing env layout)
$autoloadOk = false;
$vendorAutoload = __DIR__ . '/../source/vendor/autoload.php';
if (file_exists($vendorAutoload)) {
    require_once $vendorAutoload;
    $autoloadOk = true;
} else {
    $alt = __DIR__ . '/../../vendor/autoload.php';
    if (file_exists($alt)) {
        require_once $alt;
        $autoloadOk = true;
    }
}
// Fallback to local Kadam API class if composer isn't present
if (!class_exists('\kadam\KadamApi')) {
    $fallbackApi = __DIR__ . '/../source/kadam_api.php';
    if (file_exists($fallbackApi)) {
        require_once $fallbackApi;
    }
}
// If still missing, return safe error
if (!class_exists('\kadam\KadamApi')) {
    kadam_log('ERROR', 'KadamApi class not found. Autoload missing.', ['autoloadOk' => $autoloadOk]);
    output_json(500, [
        'ok' => false,
        'error' => 'Service misconfigured: API client unavailable',
    ]);
    exit;
}

// Kadam credentials: prefer bearer token from env
$envToken  = getenv('KADAM_API_KEY') ?: '';
$envAppId  = getenv('KADAM_APP_ID') ?: '';
$envSecret = getenv('KADAM_SECRET') ?: '';

$appId = (int) ($envAppId !== '' ? $envAppId : 141381);
$secretKey = (string) ($envSecret !== '' ? $envSecret : '<KADAM_SECRET_KEY>');

// Build Kadam API client with robust init and timeouts/TLS
function kadam_init_client(int $appId, string $secretKey, string $token): array {
    $client = null;
    $initMode = null;
    $errors = [];

    // Be conservative with timeouts for global handlers
    @ini_set('default_socket_timeout', '30');

    // Try token-first if provided
    if ($token !== '') {
        try {
            // Many SDKs accept (appId, token) or (token) alone; attempt common patterns
            $client = new \kadam\KadamApi($appId, $token);
            $initMode = 'ctor_token';
        } catch (\Throwable $e) {
            $errors[] = 'ctor_token: ' . $e->getMessage();
            try {
                $client = new \kadam\KadamApi($appId, $secretKey);
                if (method_exists($client, 'setToken')) {
                    $client->setToken($token);
                    $initMode = 'setToken';
                } else {
                    throw new \RuntimeException('setToken method not available');
                }
            } catch (\Throwable $e2) {
                $errors[] = 'setToken: ' . $e2->getMessage();
            }
        }
    }

    // If token flow failed and we have secret, try signature-based
    if ($client === null && $secretKey !== '') {
        try {
            $client = new \kadam\KadamApi($appId, $secretKey);
            $initMode = 'signature';
        } catch (\Throwable $e) {
            $errors[] = 'signature: ' . $e->getMessage();
        }
    }

    if ($client === null) {
        return [null, $initMode, $errors];
    }

    // Apply base URL and network options if supported
    $base = getenv('KADAM_BASE_URL') ?: 'https://api.kadam.net';
    try {
        if (method_exists($client, 'setBaseUrl')) {
            $client->setBaseUrl($base);
        }
        if (method_exists($client, 'setTimeout')) {
            $client->setTimeout(30);
        }
        if (method_exists($client, 'setConnectTimeout')) {
            $client->setConnectTimeout(10);
        }
        if (method_exists($client, 'setVerifySSL')) {
            $client->setVerifySSL(true);
        }
        if (method_exists($client, 'setDefaultHeaders')) {
            $client->setDefaultHeaders([
                'Accept' => 'application/json',
            ]);
        }
    } catch (\Throwable $e) {
        $errors[] = 'options: ' . $e->getMessage();
    }

    // Lightweight ping: countries list is public enough with auth
    try {
        if (method_exists($client, 'getCountriesTarget')) {
            $client->getCountriesTarget();
        }
    } catch (\Throwable $e) {
        // Do not fail init, but record for diagnostics
        $errors[] = 'ping: ' . $e->getMessage();
    }

    return [$client, $initMode, $errors];
}

// Validate env presence per brief
if ($envToken === '' && $envSecret === '') {
    kadam_log('ERROR', 'Missing credentials', ['has_token' => $envToken !== '', 'has_secret' => $envSecret !== '']);
    output_json(400, [
        'ok' => false,
        'error' => 'KADAM_API_KEY or KADAM_SECRET not configured in environment',
        'reason' => 'missing_credentials',
    ]);
    exit;
}

[$kadamApi, $initMode, $initErrors] = kadam_init_client($appId, $secretKey, $envToken);
if (!$kadamApi) {
    kadam_log('ERROR', 'Failed to init KadamApi', ['modes_tried' => $initErrors]);
    output_json(502, [
        'ok' => false,
        'error' => 'API client initialization failed',
        'reason' => 'init_error',
    ]);
    exit;
}
if (!empty($initErrors)) {
    kadam_log('WARN', 'KadamApi init warnings', ['initMode' => $initMode, 'errors' => $initErrors]);
}

// DB helper (independent from auto.php to avoid side effects like echo)
function db_connect() {
    $servername = "localhost";
    $username = "rtb_web";
    $password = trim((string) @file_get_contents('/etc/rtb-migration/db_password'));
    $dbname     = "push";
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @new mysqli($servername, $username, $password, $dbname);
    try { $conn->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"); $conn->query("SET SESSION max_execution_time=60000"); $conn->query("SET SESSION tmp_table_size=16777216"); $conn->query("SET SESSION max_heap_table_size=16777216"); } catch (Throwable $rtbSqlModeEx) { error_log("rtb: session setup failed: ".$rtbSqlModeEx->getMessage()); }
$conn->query("SET SESSION time_zone='+03:00'");
    if ($conn->connect_error) {
        kadam_log('ERROR', 'DB connect failed', ['err' => $conn->connect_error]);
        return null;
    }
    $conn->set_charset("utf8mb4");
    return $conn;
}
function db_table_exists(mysqli $conn, string $table): bool {
    $table = $conn->real_escape_string($table);
    $res = $conn->query("SHOW TABLES LIKE '{$table}'");
    return $res && $res->num_rows > 0;
}
function db_column_exists(mysqli $conn, string $table, string $column): bool {
    $tbl = $conn->real_escape_string($table);
    $col = $conn->real_escape_string($column);
    $res = $conn->query("SHOW COLUMNS FROM `{$tbl}` LIKE '{$col}'");
    return $res && $res->num_rows > 0;
}

// Action switcher: default analyze per task, keep backward compatibility for create
$action = strtolower((string)get_param('action', 'analyze'));

// ============ ACTION: ANALYZE (diagnostic for Kadam ID 844416 / Zeydoo Smartlink) ============
if ($action === 'analyze') {
    $campKadamId = (int)get_param('kadam_id', 844416);
    $smartlinkLabel = (string)get_param('smartlink_label', 'Smartlink_1321605_anna.zharikova@datasegment.io');
    $lookbackDays = (int)get_param('days', 7);

    $result = [
        'ok' => true,
        'action' => 'analyze',
        'kadam_id' => $campKadamId,
        'smartlink_label' => $smartlinkLabel,
        'lookback_days' => $lookbackDays,
        'checks' => [],
        'suspicions' => [],
    ];

    // 1) Kadam campaign status and settings
    $campInfo = null;
    $campErrors = [];
    try {
        $campInfo = $kadamApi->getCampaign($campKadamId);
        $result['checks']['kadam_campaign_raw'] = $campInfo;
    } catch (\Throwable $e) {
        $campErrors[] = 'getCampaign failed: ' . $e->getMessage();
        kadam_log('ERROR', 'getCampaign failed', ['id' => $campKadamId, 'e' => $e->getMessage()]);
    }

    // Try to fetch creatives/banners info with multiple potential method names
    $creatives = null;
    $creativeMethod = null;
    foreach (['getBanners', 'getCampaignBanners', 'getCampaignTeasers', 'getCampaignCreatives'] as $m) {
        try {
            if (method_exists($kadamApi, $m)) {
                $tmp = $kadamApi->{$m}($campKadamId);
                $creatives = $tmp;
                $creativeMethod = $m;
                break;
            }
        } catch (\Throwable $e) {
            // continue
        }
    }
    if ($creatives !== null) {
        $result['checks']['kadam_creatives_method'] = $creativeMethod;
        $result['checks']['kadam_creatives_raw'] = $creatives;
    } else {
        $result['checks']['kadam_creatives_raw'] = null;
    }

    // Extract key fields from campInfo heuristically
    $campSummary = [
        'status' => null,
        'moderation' => null,
        'daily_budget' => null,
        'spent_today' => null,
        'linkUrl' => null,
        'geo_targets' => null,
        'cost_type' => null,
        'cpc' => null,
        'ad_format' => null,
    ];
    if (is_array($campInfo)) {
        $campSummary['status'] = $campInfo['status'] ?? ($campInfo['state'] ?? ($campInfo['active'] ?? null));
        $campSummary['moderation'] = $campInfo['moderation_status'] ?? ($campInfo['moderation'] ?? null);
        $campSummary['daily_budget'] = $campInfo['dayBudget'] ?? ($campInfo['day_budget'] ?? null);
        $campSummary['spent_today'] = $campInfo['spent'] ?? ($campInfo['spent_today'] ?? null);
        $campSummary['linkUrl'] = $campInfo['linkUrl'] ?? ($campInfo['url'] ?? ($campInfo['link'] ?? null));
        $campSummary['geo_targets'] = $campInfo['countryTarget'] ?? ($campInfo['countries'] ?? null);
        $campSummary['cost_type'] = $campInfo['cost_type'] ?? ($campInfo['pricing'] ?? null);
        $campSummary['cpc'] = $campInfo['bid'] ?? ($campInfo['cpc'] ?? null);
        $campSummary['ad_format'] = $campInfo['ad_format'] ?? null;
    }
    $result['checks']['kadam_campaign_summary'] = $campSummary;

    // Sanity checks on campaign
    if ($campSummary['status'] !== null && (string)$campSummary['status'] !== '1' && $campSummary['status'] !== 1 && $campSummary['status'] !== true && $campSummary['status'] !== 'active') {
        $result['suspicions'][] = 'Campaign is not active (status=' . json_encode($campSummary['status']) . ')';
    }
    if (!empty($campSummary['moderation']) && !in_array((string)$campSummary['moderation'], ['approved','1','ok','passed'], true)) {
        $result['suspicions'][] = 'Campaign moderation not approved (moderation=' . json_encode($campSummary['moderation']) . ')';
    }
    if (isset($campSummary['daily_budget']) && (float)$campSummary['daily_budget'] === 0.0) {
        $result['suspicions'][] = 'Daily budget is zero';
    }
    if (empty($campSummary['linkUrl'])) {
        $result['suspicions'][] = 'Campaign linkUrl is empty';
    }

    // Check Smartlink tokens in URL (clickid/subs)
    $urlCheck = [
        'has_clickid' => null,
        'has_sub1' => null,
        'has_s2' => null,
        'has_s3' => null,
        'contains_smartlink_label' => null,
        'url' => $campSummary['linkUrl'],
    ];
    if (!empty($campSummary['linkUrl'])) {
        $u = strtolower($campSummary['linkUrl']);
        $urlCheck['has_clickid'] = (strpos($u, 'clickid=') !== false) || (strpos($u, 'click_id=') !== false) || (strpos($u, '{click') !== false);
        $urlCheck['has_sub1'] = (strpos($u, 'sub1=') !== false);
        $urlCheck['has_s2'] = (strpos($u, 's2=') !== false) || (strpos($u, '{s2}') !== false);
        $urlCheck['has_s3'] = (strpos($u, 's3=') !== false) || (strpos($u, '{s3}') !== false);
        $urlCheck['contains_smartlink_label'] = (stripos($campSummary['linkUrl'], $smartlinkLabel) !== false) || (strpos($u, '1321605') !== false);
        if (!$urlCheck['has_clickid'] && !$urlCheck['has_sub1']) {
            $result['suspicions'][] = 'Destination URL likely missing clickid/sub1 token for Zeydoo postback attribution';
        }
    }
    $result['checks']['url_tokens'] = $urlCheck;

    // 2) Local DB traffic and postback diagnostics
    $conn = db_connect();
    $dbDiag = [
        'connected' => $conn !== null,
        'tables_checked' => [],
        'clicks' => [],
        'postbacks' => [],
        'last_click_samples' => [],
        'last_postback_errors' => [],
    ];
    $since = date('Y-m-d H:i:s', time() - 86400 * max(1, $lookbackDays));
    if ($conn) {
        // Candidate tables and columns
        $clickTables = ['clicks','click','click_log','traffic_clicks'];
        $pbTables = ['postbacks','postback','log_postback','conversions','lead','leads'];
        foreach ($clickTables as $t) {
            if (!db_table_exists($conn, $t)) continue;
            $dbDiag['tables_checked'][] = $t;
            // Detect columns
            $cols = [
                'ts' => null,
                'created_at' => null,
                'time' => null,
                'date' => null,
                'datetime' => null,
            ];
            $timeCol = null;
            foreach (array_keys($cols) as $c) {
                if (db_column_exists($conn, $t, $c)) { $timeCol = $c; break; }
            }
            if (!$timeCol) {
                // try id as fallback to get last rows
                $timeCol = db_column_exists($conn, $t, 'created') ? 'created' : null;
            }

            // Build WHERE heuristics to match campaign id or smartlink label in URL/name
            $whereParts = [];
            if (db_column_exists($conn, $t, 'campaign_id')) $whereParts[] = "campaign_id=".(int)$campKadamId;
            if (db_column_exists($conn, $t, 'kadam_id')) $whereParts[] = "kadam_id=".(int)$campKadamId;
            if (db_column_exists($conn, $t, 'source_camp')) $whereParts[] = "source_camp=".(int)$campKadamId;
            if (db_column_exists($conn, $t, 'camp_id')) $whereParts[] = "camp_id=".(int)$campKadamId;
            if (db_column_exists($conn, $t, 'url')) $whereParts[] = "url LIKE '%".$conn->real_escape_string('1321605')."%'";
            if (db_column_exists($conn, $t, 'offer')) $whereParts[] = "offer LIKE '%".$conn->real_escape_string('1321605')."%'";
            if (db_column_exists($conn, $t, 'name')) $whereParts[] = "name LIKE '%".$conn->real_escape_string('Smartlink')."%'";
            $where = !empty($whereParts) ? ('(' . implode(' OR ', $whereParts) . ')') : '1=1';

            // Count clicks for period
            $timeCond = $timeCol ? "`$timeCol` >= '".$conn->real_escape_string($since)."'" : '1=1';
            $sqlCnt = "SELECT COUNT(*) AS c FROM `{$t}` WHERE {$timeCond} AND {$where}";
            $cnt = null;
            if ($res = $conn->query($sqlCnt)) {
                if ($row = $res->fetch_assoc()) $cnt = (int)$row['c'];
            }
            $dbDiag['clicks'][$t] = ['count' => $cnt, 'where' => $where, 'time_col' => $timeCol];

            // Last samples
            $orderCol = $timeCol ?: (db_column_exists($conn, $t, 'id') ? 'id' : null);
            if ($orderCol) {
                $sqlSample = "SELECT * FROM `{$t}` WHERE {$where} ORDER BY `{$orderCol}` DESC LIMIT 10";
                if ($res2 = $conn->query($sqlSample)) {
                    $rows = [];
                    while ($r = $res2->fetch_assoc()) {
                        // redact possibly sensitive fields
                        foreach ($r as $k => $v) {
                            if (is_string($v) && strlen($v) > 300) $r[$k] = substr($v, 0, 300) . '...<cut>';
                        }
                        $rows[] = $r;
                    }
                    $dbDiag['last_click_samples'][$t] = $rows;
                }
            }
        }

        foreach ($pbTables as $t) {
            if (!db_table_exists($conn, $t)) continue;
            $dbDiag['tables_checked'][] = $t;

            $timeCol = null;
            foreach (['ts','created_at','time','date','datetime','added','dt'] as $c) {
                if (db_column_exists($conn, $t, $c)) { $timeCol = $c; break; }
            }

            $whereParts = [];
            foreach (['campaign_id','kadam_id','source_camp','camp_id'] as $c) {
                if (db_column_exists($conn, $t, $c)) $whereParts[] = "{$c}=".(int)$campKadamId;
            }
            foreach (['url','offer','name','source','aff_sub1','sub1','clickid'] as $c) {
                if (db_column_exists($conn, $t, $c)) $whereParts[] = "{$c} LIKE '%".$conn->real_escape_string('1321605')."%'";
            }
            $where = !empty($whereParts) ? ('(' . implode(' OR ', $whereParts) . ')') : '1=1';

            $timeCond = $timeCol ? "`$timeCol` >= '".$conn->real_escape_string($since)."'" : '1=1';
            $sqlCnt = "SELECT COUNT(*) AS c FROM `{$t}` WHERE {$timeCond} AND {$where}";
            $cnt = null;
            if ($res = $conn->query($sqlCnt)) {
                if ($row = $res->fetch_assoc()) $cnt = (int)$row['c'];
            }
            $dbDiag['postbacks'][$t] = ['count' => $cnt, 'where' => $where, 'time_col' => $timeCol];

            // Last errors if error/status column exists
            $errCol = db_column_exists($conn, $t, 'error') ? 'error' : (db_column_exists($conn, $t, 'status') ? 'status' : null);
            if ($errCol && $timeCol) {
                $sqlErr = "SELECT * FROM `{$t}` WHERE {$timeCond} AND {$where} AND `{$errCol}` <> '' ORDER BY `{$timeCol}` DESC LIMIT 20";
                if ($res2 = $conn->query($sqlErr)) {
                    $rows = [];
                    while ($r = $res2->fetch_assoc()) {
                        foreach ($r as $k => $v) {
                            if (is_string($v) && strlen($v) > 300) $r[$k] = substr($v, 0, 300) . '...<cut>';
                        }
                        $rows[] = $r;
                    }
                    $dbDiag['last_postback_errors'][$t] = $rows;
                }
            }
        }
    }
    $result['checks']['db'] = $dbDiag;

    // Heuristic conclusions
    // 1) If clicks in DB are zero across all click tables
    $totalClicks = 0;
    foreach ($dbDiag['clicks'] as $t => $info) {
        if (isset($info['count'])) $totalClicks += (int)$info['count'];
    }
    $totalPB = 0;
    foreach ($dbDiag['postbacks'] as $t => $info) {
        if (isset($info['count'])) $totalPB += (int)$info['count'];
    }

    if ($totalClicks === 0) {
        $result['suspicions'][] = 'No tracked clicks found in local DB for the period. Possible issues: wrong redirect URL in Kadam, wrong domain/DNS, tracker endpoint down, or URL filters not matching.';
    } elseif ($totalClicks > 0 && $totalPB === 0) {
        $result['suspicions'][] = 'Clicks are present, but no postbacks detected. Likely missing/incorrect clickid token in Smartlink or postback not configured/firing from Zeydoo.';
    }

    // If creatives missing or rejected
    if ($creatives === null || (is_array($creatives) && empty($creatives))) {
        $result['suspicions'][] = 'No active creatives returned by Kadam API (possible reason: all rejected/paused).';
    }

    // GEO targeting edge case
    if (!empty($campSummary['geo_targets']) && is_array($campSummary['geo_targets'])) {
        $geoCount = count($campSummary['geo_targets']);
        if ($geoCount === 0) {
            $result['suspicions'][] = 'Empty GEO targeting configured: campaign may not receive traffic.';
        }
    }

    // CPC sanity vs cost_type
    if (isset($campSummary['cost_type']) && (int)$campSummary['cost_type'] !== 0) {
        $result['suspicions'][] = 'Campaign cost_type is not CPC; check pricing model vs tracker expectations.';
    }

    // Final output
    output_json(200, $result);
    exit;
}

// ============ ACTION: CREATE (kept for backward compatibility) ============

// Input params
$name = (string) get_param('name', 'Zeydoo Smartlink Auto');
$url  = (string) get_param('url', '');
$geo  = (string) get_param('geo', ''); // CSV of ISO2 (e.g., US,GB,DE). Empty = no geo filter.
$cpc  = (float)  get_param('cpc', 0.0002); // USD
$status = (int)  get_param('status', 1); // 1=enabled, 0=paused

// Basic validation
if (!$url) {
    $resp = [
        'ok' => false,
        'error' => 'Param "url" is required. Example: --url="https://zeydoo.com/click?...&clickid={CLICK_ID}"',
    ];
    kadam_log('WARN', 'Validation failed: missing url', ['params' => ['name' => $name, 'geo' => $geo, 'cpc' => $cpc, 'status' => $status]]);
    output_json(400, $resp);
    exit;
}
if (!filter_var($url, FILTER_VALIDATE_URL)) {
    $resp = [
        'ok' => false,
        'error' => 'Param "url" is not a valid URL',
    ];
    kadam_log('WARN', 'Validation failed: invalid url', []);
    output_json(400, $resp);
    exit;
}
if ($cpc <= 0) {
    $resp = [
        'ok' => false,
        'error' => 'Param "cpc" must be > 0',
    ];
    kadam_log('WARN', 'Validation failed: cpc <= 0', ['cpc' => $cpc]);
    output_json(400, $resp);
    exit;
}

kadam_log('INFO', 'Init Kadam API for create', ['appId_present' => $appId > 0, 'mode' => isset($initMode) ? $initMode : 'n/a']);

// Build countryTarget if GEO provided
$countryTarget = [];
$geoList = [];
if (strlen(trim($geo)) > 0) {
    $geoList = array_values(array_filter(array_map(function ($v) {
        return strtoupper(trim($v));
    }, explode(',', $geo)), function ($v) {
        return $v !== '';
    }));
}

if (!empty($geoList)) {
    try {
        $countries = $kadamApi->getCountriesTarget();
    } catch (\Throwable $e) {
        // If cannot fetch countries, log and continue without geo targeting
        kadam_log('ERROR', 'getCountriesTarget failed', ['msg' => $e->getMessage()]);
        $countries = [];
    }
    // Build lookup by ISO2 and name
    $byIso = [];
    $byName = [];
    if (is_array($countries)) {
        foreach ($countries as $item) {
            $id = null;
            $iso = null;
            $name = null;
            if (is_array($item)) {
                $id = $item['id'] ?? ($item['countryId'] ?? ($item['i'] ?? null));
                $iso = strtoupper($item['iso'] ?? ($item['code'] ?? ($item['iso2'] ?? '')));
                $name = $item['name'] ?? ($item['title'] ?? ($item['n'] ?? ''));
            } elseif (is_object($item)) {
                $id = $item->id ?? ($item->countryId ?? null);
                $iso = strtoupper($item->iso ?? ($item->code ?? ($item->iso2 ?? '')));
                $name = $item->name ?? ($item->title ?? '');
            }
            if ($id !== null) {
                if ($iso) $byIso[$iso] = $id;
                if ($name) $byName[strtoupper($name)] = $id;
            }
        }
    }
    foreach ($geoList as $g) {
        if (isset($byIso[$g])) {
            $countryTarget[] = (int)$byIso[$g];
        } else {
            // fallback: try by name if provided as name mistakenly
            $up = strtoupper($g);
            if (isset($byName[$up])) {
                $countryTarget[] = (int)$byName[$up];
            } else {
                kadam_log('WARN', 'GEO code not found in Kadam countries', ['geo' => $g]);
            }
        }
    }
    // deduplicate
    $countryTarget = array_values(array_unique(array_filter($countryTarget, function($v){ return $v !== null; })));
}

// Prepare payload
$payload = [
    'ad_format'   => (int) get_param('ad_format', 40), // default teaser
    'cost_type'   => 0, // CPC
    'name'        => $name,
    'linkUrl'     => $url,
    'realUrl'     => $url,
    'status'      => $status ? 1 : 0,
];
// Kadam sometimes uses bid or cost; set both safely
$payload['bid']  = $cpc;
$payload['cost'] = $cpc;

if (!empty($countryTarget)) {
    $payload['countryTarget'] = $countryTarget;
}

// Attempt create
try {
    $createdId = $kadamApi->createCampaign($payload);
    $resp = [
        'ok' => true,
        'action' => 'create',
        'id' => is_array($createdId) && isset($createdId['id']) ? $createdId['id'] : $createdId,
        'request' => [
            'name' => $name,
            'geo'  => $geoList,
            'cpc'  => $cpc,
            'status' => $status,
        ],
    ];
    output_json(200, $resp);
} catch (\Throwable $e) {
    // Try to extract HTTP code if present in message
    $msg = $e->getMessage();
    $httpCode = null;
    if (preg_match('/\b(4\d\d|5\d\d)\b/', $msg, $m)) {
        $httpCode = (int)$m[1];
    }
    kadam_log('ERROR', 'createCampaign failed', ['err' => $msg, 'payload_keys' => array_keys($payload)]);
    output_json($httpCode ?: 502, [
        'ok' => false,
        'error' => 'Kadam createCampaign failed',
        'reason' => $msg,
    ]);
}
exit;