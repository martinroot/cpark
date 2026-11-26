<?php
// FILE: page/simple_api_text_mybid.php
// Purpose: Add creation of a new local campaign with validation and stable JSON responses
// Notes:
// - Required: user_id, name
// - Optional: budget, source
// - Idempotency: by (user_id, name)
// - Response: {ok:1,camp_id} or {ok:0,error}
// - Keep environment (config/include, DB, routing) intact; do not change READ files

@ini_set('display_errors', '0');
@ini_set('log_errors', '1');

function mybid_log_sa($line) {
    $logDir = __DIR__ . '/../auto/source/logs';
    if (!is_dir($logDir)) { @mkdir($logDir, 0775, true); }
    $logFile = $logDir . '/mybid_simple_api.log';
    $ts = date('Y-m-d H:i:s');
    @file_put_contents($logFile, "[$ts] [simple_api_text_mybid] $line\n", FILE_APPEND);
}

function json_out_sa(array $payload, int $code = 200) {
    if (!headers_sent()) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}

function db_connect_sa() {
    // Use existing project DB config
    $cfgPath = __DIR__ . '/../include/config.php';
    if (!file_exists($cfgPath)) {
        mybid_log_sa('DB config not found: include/config.php');
        return null;
    }
    require_once $cfgPath; // expected to define $conn (mysqli)
    if (!isset($conn) || !($conn instanceof mysqli)) {
        mybid_log_sa('DB connection variable $conn is not set or invalid');
        return null;
    }
    if ($conn->connect_error) {
        mybid_log_sa('DB connect error: ' . $conn->connect_error);
        return null;
    }
    @$conn->set_charset('utf8');
    return $conn;
}

/**
 * Detect existing columns of "campaings" table to build safe INSERT
 * @return array<string,bool> map of column => exists
 */
function table_columns_map_sa(mysqli $conn, string $table): array {
    $map = [];
    if ($res = @$conn->query('SHOW COLUMNS FROM ' . $table)) {
        while ($row = $res->fetch_assoc()) {
            $map[$row['Field']] = true;
        }
        $res->free();
    }
    return $map;
}

/**
 * Build safe INSERT for campaings with available columns
 * Required to include: user_id, name
 * Optional if exists: budget_daily or budget, traffic_source, source, status, timezone, created_at, updated_at
 */
function insert_campaign_sa(mysqli $conn, array $colsMap, array $data) {
    $table = 'campaings';
    $cols = [];
    $vals = [];
    $types = '';
    $bind = [];

    // Required
    $cols[] = 'user_id';     $types .= 'i'; $bind[] = (int)$data['user_id']; $vals[] = '?';
    $cols[] = 'name';        $types .= 's'; $bind[] = (string)$data['name']; $vals[] = '?';

    // Optional budget
    if (!empty($data['budget'])) {
        if (isset($colsMap['budget_daily'])) {
            $cols[] = 'budget_daily'; $types .= 'd'; $bind[] = (float)$data['budget']; $vals[] = '?';
        } elseif (isset($colsMap['budget'])) {
            $cols[] = 'budget'; $types .= 'd'; $bind[] = (float)$data['budget']; $vals[] = '?';
        }
    }

    // Optional source
    if (!empty($data['source'])) {
        if (isset($colsMap['traffic_source'])) {
            $cols[] = 'traffic_source'; $types .= 's'; $bind[] = (string)$data['source']; $vals[] = '?';
        } elseif (isset($colsMap['source'])) {
            $cols[] = 'source'; $types .= 's'; $bind[] = (string)$data['source']; $vals[] = '?';
        }
    }

    // Optional defaults if present
    if (isset($colsMap['status']) && isset($data['status'])) {
        $cols[] = 'status'; $types .= 's'; $bind[] = (string)$data['status']; $vals[] = '?';
    }
    if (isset($colsMap['timezone']) && isset($data['timezone'])) {
        $cols[] = 'timezone'; $types .= 's'; $bind[] = (string)$data['timezone']; $vals[] = '?';
    }
    if (isset($colsMap['created_at'])) {
        $cols[] = 'created_at'; $types .= 's'; $bind[] = date('Y-m-d H:i:s'); $vals[] = '?';
    }
    if (isset($colsMap['updated_at'])) {
        $cols[] = 'updated_at'; $types .= 's'; $bind[] = date('Y-m-d H:i:s'); $vals[] = '?';
    }

    $sql = 'INSERT INTO ' . $table . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', $vals) . ')';
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return [false, null, 'db_prepare_error'];
    }
    if ($bind) {
        $stmt->bind_param($types, ...$bind);
    }
    if (!$stmt->execute()) {
        $err = $stmt->errno === 1062 ? 'duplicate' : 'db_execute_error';
        $stmt->close();
        return [false, null, $err];
    }
    $id = $stmt->insert_id;
    $stmt->close();
    return [true, (int)$id, null];
}

/**
 * Idempotent fetch by (user_id, name)
 */
function find_campaign_by_uname_sa(mysqli $conn, int $userId, string $name): ?int {
    $sql = 'SELECT id FROM campaings WHERE user_id = ? AND name = ? LIMIT 1';
    $stmt = $conn->prepare($sql);
    if (!$stmt) return null;
    $stmt->bind_param('is', $userId, $name);
    if (!$stmt->execute()) { $stmt->close(); return null; }
    $res = $stmt->get_result();
    $id = null;
    if ($res && ($row = $res->fetch_assoc())) {
        $id = (int)$row['id'];
        $res->free();
    }
    $stmt->close();
    return $id;
}

// Controller: handle creation
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($method === 'POST' && $action === 'create_campaign') {
    // Collect and validate params
    $user_id = $_POST['user_id'] ?? null;
    $name    = $_POST['name'] ?? null;
    $budget  = $_POST['budget'] ?? ($_POST['daily_budget'] ?? null);
    $source  = $_POST['source'] ?? ($_POST['traffic_source'] ?? null);

    // Normalize
    $user_id = is_numeric($user_id) ? (int)$user_id : 0;
    $name = trim((string)$name);
    $source = $source !== null ? trim((string)$source) : null;
    $budget = ($budget === '' || $budget === null) ? null : (float)$budget;

    $errors = [];
    if ($user_id <= 0) $errors['user_id'] = 'required integer > 0';
    if ($name === '') $errors['name'] = 'required non-empty string';
    if ($budget !== null && $budget < 0) $errors['budget'] = 'must be >= 0';

    if ($errors) {
        mybid_log_sa('Validation failed: ' . json_encode($errors, JSON_UNESCAPED_UNICODE));
        json_out_sa(['ok' => 0, 'error' => 'validation_error', 'details' => $errors], 400);
    }

    $conn = db_connect_sa();
    if (!$conn) {
        json_out_sa(['ok' => 0, 'error' => 'db_connect_error'], 500);
    }

    // Idempotency: check existing by (user_id, name)
    $existing = find_campaign_by_uname_sa($conn, $user_id, $name);
    if ($existing) {
        json_out_sa(['ok' => 1, 'camp_id' => (int)$existing], 200);
    }

    // Start transaction for safe insert
    if (!$conn->begin_transaction()) {
        mybid_log_sa('Failed to begin transaction');
        json_out_sa(['ok' => 0, 'error' => 'db_tx_begin_failed'], 500);
    }

    try {
        $colsMap = table_columns_map_sa($conn, 'campaings');

        $data = [
            'user_id' => $user_id,
            'name' => $name,
            'budget' => $budget,
            'source' => $source,
            'status' => 'active',
            'timezone' => 'UTC',
        ];

        // Try insert
        [$ok, $newId, $err] = insert_campaign_sa($conn, $colsMap, $data);
        if (!$ok) {
            if ($err === 'duplicate') {
                // Re-check idempotency (race condition safe)
                $again = find_campaign_by_uname_sa($conn, $user_id, $name);
                if ($again) {
                    $conn->rollback(); // no changes by us
                    json_out_sa(['ok' => 1, 'camp_id' => (int)$again], 200);
                }
                $conn->rollback();
                mybid_log_sa('Duplicate error but not found by uname');
                json_out_sa(['ok' => 0, 'error' => 'duplicate'], 409);
            }
            $conn->rollback();
            mybid_log_sa('Insert error: ' . $err);
            json_out_sa(['ok' => 0, 'error' => $err ?: 'db_error'], 500);
        }

        if (!$conn->commit()) {
            $conn->rollback();
            mybid_log_sa('Commit failed');
            json_out_sa(['ok' => 0, 'error' => 'db_tx_commit_failed'], 500);
        }

        json_out_sa(['ok' => 1, 'camp_id' => (int)$newId], 201);
    } catch (Throwable $e) {
        @$conn->rollback();
        mybid_log_sa('Exception: ' . $e->getMessage());
        json_out_sa(['ok' => 0, 'error' => 'exception'], 500);
    }
}

// Fallback for non-create paths (keep silent for compatibility)
if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
}
echo json_encode(['ok' => 0, 'error' => 'unsupported'], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);