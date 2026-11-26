<?php
/* Часовой пояс интерфейса. click_time и все прочие временные метки пишутся
   MySQL-функцией NOW(), а MySQL для трекера работает в зоне MSK (+03:00).
   php.ini при этом стоит в UTC, поэтому date('Y-m-d') на страницах отдавал
   дату на 2 часа назад: с 00:00 до 02:00 по серверу «сегодня» у интерфейса
   было ещё вчерашним, свежие клики падали в завтрашний день и графики
   выглядели замершими. Ровняем PHP по MySQL — источник меток именно он (MSK, без перехода на летнее время). */
date_default_timezone_set('Europe/Moscow');
$servername = "localhost";
$username = "rtb_web";
$password = trim((string) @file_get_contents('/etc/rtb-migration/db_password'));
$dbname = "push";
$conn = new mysqli($servername, $username, $password, $dbname);
try { $conn->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"); $conn->query("SET SESSION max_execution_time=60000"); $conn->query("SET SESSION tmp_table_size=16777216"); $conn->query("SET SESSION max_heap_table_size=16777216"); } catch (Throwable $rtbSqlModeEx) { error_log("rtb: session setup failed: ".$rtbSqlModeEx->getMessage()); }
$conn->query("SET SESSION time_zone='+03:00'");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
$conn->set_charset("utf8");

// Session and CSRF helpers for safe POST actions (e.g., delete/edit)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
function csrf_token() {
    return $_SESSION['csrf_token'] ?? '';
}
function csrf_check($token) {
    return hash_equals($_SESSION['csrf_token'] ?? '', $token ?? '');
}

/*
  Bot-detect sampling and helpers.
  Keep defaults minimal; other scripts may override if needed.
*/
if (!defined('BOT_SAMPLE_PERCENT')) {
    define('BOT_SAMPLE_PERCENT', 5); // percent of traffic to JS bridge
}
if (!defined('BOT_BRIDGE_PATH')) {
    // Page that performs JS checks and then redirects to original target
    define('BOT_BRIDGE_PATH', '/page/bot_bridge.php');
}

/*
  Helpers for URLs and environment
*/
function app_base_url() {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $https = ($_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
    }
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');
    return $scheme . '://' . $host;
}

function build_url($path, $params = []) {
    $base = (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) ? $path : (rtrim(app_base_url(), '/') . '/' . ltrim($path, '/'));
    if (!empty($params)) {
        $query = http_build_query($params);
        return $base . (strpos($base, '?') === false ? '?' : '&') . $query;
    }
    return $base;
}

function current_full_url() {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $scheme = $_SERVER['HTTP_X_FORWARDED_PROTO'];
    }
    $host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    return $scheme . '://' . $host . $uri;
}

function get_client_ip() {
    foreach (['HTTP_CF_CONNECTING_IP','HTTP_X_REAL_IP','HTTP_X_FORWARDED_FOR','HTTP_CLIENT_IP','REMOTE_ADDR'] as $key) {
        if (!empty($_SERVER[$key])) {
            $val = $_SERVER[$key];
            if ($key === 'HTTP_X_FORWARDED_FOR') {
                $parts = explode(',', $val);
                $val = trim($parts[0]);
            }
            return $val;
        }
    }
    return '0.0.0.0';
}

function random_percent_hit($percent) {
    $p = max(0, min(100, (int)$percent));
    return mt_rand(1, 100) <= $p;
}

/*
  Simple sanitizers
*/
function safe_int($v, $default = 0) {
    if ($v === null || $v === '') return (int)$default;
    return (int)$v;
}
function safe_str($v, $maxLen = 255) {
    $s = trim((string)$v);
    if ($maxLen > 0) {
        $s = mb_substr($s, 0, $maxLen, 'UTF-8');
    }
    return $s;
}

/*
  Minimal DB update helper. Uses escaping; keep fields list controlled.
*/
function db_update_by_id($table, $id, $fields, $id_field = 'id') {
    global $conn;
    if (!$table || !$id || !is_array($fields) || empty($fields)) return false;
    $sets = [];
    foreach ($fields as $k => $v) {
        $col = preg_replace('/[^a-zA-Z0-9_]/', '', $k);
        if ($v === null) {
            $sets[] = "`{$col}`=NULL";
        } elseif (is_numeric($v)) {
            $sets[] = "`{$col}`=" . (0 + $v);
        } else {
            $sets[] = "`{$col}`='" . $conn->real_escape_string($v) . "'";
        }
    }
    $id_field = preg_replace('/[^a-zA-Z0-9_]/', '', $id_field);
    $id_val = is_numeric($id) ? (0 + $id) : "'" . $conn->real_escape_string($id) . "'";
    $sql = "UPDATE `{$table}` SET " . implode(',', $sets) . " WHERE `{$id_field}`={$id_val} LIMIT 1";
    return $conn->query($sql);
}

/*
  Shortcut for marking bot-related fields for a click
  Example fields: sampled_5, js_present, bot_score, bot_flag, iframe_flag, user_agent_hash, etc.
*/
function click_mark_bot_fields($click_id, $fields) {
    return db_update_by_id('click', $click_id, $fields, 'id');
}
?>