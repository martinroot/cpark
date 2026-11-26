<?php
// Auto operation: blacklist GEO on Kadam campaign level
// Requirements per task: camp_id=1176, source_id=24, GEO ['LB','PS']

// Bootstrap environment (DB connection, helpers)
require_once __DIR__ . '/../../auto.php';
require_once __DIR__ . '/../source/kadam_api.php';

use kadam\KadamApi;

// Params (allow override via GET, default to task values)
$camp_id   = isset($_GET['camp_id']) ? (int)$_GET['camp_id'] : 1176;
$source_id = isset($_GET['source_id']) ? (int)$_GET['source_id'] : 24;
$task_id   = isset($_GET['task_id']) ? $_GET['task_id'] : '';
$module_id = 'blacklist_geo';

$geoItems = ['LB','PS'];
if (!empty($_GET['items'])) {
    $items = explode(',', $_GET['items']);
    $geoItems = array_values(array_unique(array_filter(array_map('trim', $items))));
}

// Strict scope checks
if ($camp_id !== 1176 || $source_id !== 24) {
    insert_log($conn, $module_id, $camp_id, 'Skip: scope mismatch (camp_id or source_id)', 1, $task_id);
    exit;
}

// Fetch source campaign id from DB
$source_camp = '';
$q = 'SELECT `source_camp` FROM `campaings` WHERE `id`=' . (int)$camp_id . ' AND `source_id`=' . (int)$source_id . ' LIMIT 1';
$res = $conn->query($q);
if ($res && $res->num_rows > 0) {
    $row = $res->fetch_assoc();
    $source_camp = isset($row['source_camp']) ? trim($row['source_camp']) : '';
}
if (empty($source_camp)) {
    insert_log($conn, $module_id, $camp_id, 'Kadam source_camp not found', 1, $task_id);
    exit;
}

// Kadam API credentials (reuse known working credentials from environment)
$appId = 141381;
$secretKey = '<KADAM_SECRET_KEY>';

try {
    $kadamApi = new KadamApi($appId, $secretKey);
} catch (Exception $e) {
    insert_log($conn, $module_id, $camp_id, 'KadamApi init error: '.$e->getMessage(), 1, $task_id);
    exit;
}

// Resolve Kadam country IDs for requested ISO2 codes
try {
    $countries = $kadamApi->getCountriesTarget();
} catch (Exception $e) {
    insert_log($conn, $module_id, $camp_id, 'Kadam getCountriesTarget error: '.$e->getMessage(), 1, $task_id);
    exit;
}

// Build maps by code and by name (defensive in case API schema differs)
$mapByCode = [];
$mapByName = [];
if (is_array($countries)) {
    foreach ($countries as $c) {
        // possible shapes: ['id'=>..,'code'=>'US','name'=>'United States'] OR nested
        if (is_array($c)) {
            $id   = isset($c['id']) ? $c['id'] : (isset($c['value']) ? $c['value'] : null);
            $code = isset($c['code']) ? strtoupper($c['code']) : (isset($c['iso']) ? strtoupper($c['iso']) : null);
            $name = isset($c['name']) ? $c['name'] : (isset($c['title']) ? $c['title'] : null);
            if ($id !== null) {
                if ($code) $mapByCode[strtoupper($code)] = $id;
                if ($name) $mapByName[$name] = $id;
            }
        }
    }
}

$geoIds = [];
foreach ($geoItems as $iso2) {
    $iso2U = strtoupper($iso2);
    if (isset($mapByCode[$iso2U])) {
        $geoIds[] = $mapByCode[$iso2U];
        continue;
    }
    // fallback by common names
    $fallbackNames = [];
    if ($iso2U === 'LB') $fallbackNames = ['Lebanon'];
    if ($iso2U === 'PS') $fallbackNames = ['Palestine', 'Palestinian Territory', 'Palestinian Territories'];
    foreach ($fallbackNames as $nm) {
        if (isset($mapByName[$nm])) {
            $geoIds[] = $mapByName[$nm];
            break;
        }
    }
}
$geoIds = array_values(array_unique(array_filter($geoIds, function($v){ return !empty($v); })));

if (empty($geoIds)) {
    insert_log($conn, $module_id, $camp_id, 'No GEO IDs resolved for: '.implode(',', $geoItems), 1, $task_id);
    exit;
}

// Prepare update payload to exclude countries on campaign level
// Kadam SDK maps 'countries' => 'countryTarget'
$payload = [
    'countries' => [
        'list' => $geoIds,
        'isExcluded' => true
    ],
];

// Execute update
$ok = false;
$errorMsg = '';
try {
    // Ensure numeric campaign id if needed
    $kadamCampId = is_numeric($source_camp) ? (int)$source_camp : $source_camp;
    $resp = $kadamApi->updateCampaign($kadamCampId, $payload);
    // Heuristic success check
    if ($resp === true) {
        $ok = true;
    } elseif (is_array($resp)) {
        if ((isset($resp['success']) && $resp['success']) || (isset($resp['code']) && (int)$resp['code'] === 200)) {
            $ok = true;
        }
    }
    if (!$ok) {
        $errorMsg = is_string($resp) ? $resp : json_encode($resp, JSON_UNESCAPED_UNICODE);
    }
} catch (Exception $e) {
