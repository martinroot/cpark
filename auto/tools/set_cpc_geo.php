<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// One-off tool: set CPC for specific GEO in Kadam campaign based on internal camp_id
// Task: camp_id=1176, GEO=LB, CPC=0.00011 (today UTC run)

date_default_timezone_set('UTC');

$TARGET_CAMP_ID = 1176;
$TARGET_GEO = 'LB';
$TARGET_CPC = 0.00011;

echo "=== set_cpc_geo tool ===\n";
echo "UTC now: " . gmdate('Y-m-d H:i:s') . "\n";
echo "Params: camp_id={$TARGET_CAMP_ID}, geo={$TARGET_GEO}, cpc={$TARGET_CPC}\n";

// DB connect (reuse environment settings)
$servername = "localhost";
$username = "rtb_web";
$password = trim((string) @file_get_contents('/etc/rtb-migration/db_password'));
$dbname     = "push";
$conn = new mysqli($servername, $username, $password, $dbname);
try { $conn->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"); $conn->query("SET SESSION max_execution_time=60000"); $conn->query("SET SESSION tmp_table_size=16777216"); $conn->query("SET SESSION max_heap_table_size=16777216"); } catch (Throwable $rtbSqlModeEx) { error_log("rtb: session setup failed: ".$rtbSqlModeEx->getMessage()); }
$conn->query("SET SESSION time_zone='+03:00'");
if ($conn->connect_error) {
    fwrite(STDERR, "DB connection failed: " . $conn->connect_error . "\n");
    exit(1);
}
$conn->set_charset("utf8");

// Resolve external source campaign id (Kadam campaign id) from our internal campaings table
$campaignId = null;
$source_id = null;
$q = "SELECT `source_camp`, `source_id`, `name` FROM `campaings` WHERE `id` = ".intval($TARGET_CAMP_ID)." LIMIT 1";
$res = $conn->query($q);
if ($res && $res->num_rows > 0) {
    $row = $res->fetch_assoc();
    $campaignId = isset($row['source_camp']) ? trim((string)$row['source_camp']) : '';
    $source_id = isset($row['source_id']) ? (int)$row['source_id'] : null;
    echo "Resolved source_camp (Kadam campaignId): {$campaignId}\n";
} else {
    fwrite(STDERR, "Campaign not found in DB by id={$TARGET_CAMP_ID}\n");
    exit(2);
}
if ($campaignId === '' || !ctype_digit(preg_replace('/\D/', '', $campaignId))) {
    fwrite(STDERR, "Invalid or empty source_camp for camp_id={$TARGET_CAMP_ID}\n");
    exit(3);
}
$campaignId = (int)$campaignId;

// Kadam API init (same credentials as in auto/source)
require_once __DIR__ . '/../source/vendor/autoload.php';
$appId = 141381;
$secretKey = '<KADAM_SECRET_KEY>';
$kadamApi = new \kadam\KadamApi($appId, $secretKey);

// Helper: find Kadam country ID by ISO code or name
function findKadamCountryIdByCode($kadamApi, $iso2)
{
    $iso2 = strtoupper($iso2);
    try {
        $countries = $kadamApi->getCountriesTarget();
    } catch (Exception $e) {
        throw new RuntimeException("getCountriesTarget failed: " . $e->getMessage());
    }
    $candidateByName = null;
    foreach ($countries as $key => $val) {
        // Normalize record structure
        $id = null;
        $code = null;
        $name = null;
        if (is_array($val)) {
            if (isset($val['id'])) $id = $val['id'];
            if (isset($val['code'])) $code = $val['code'];
            if (isset($val['countryCode'])) $code = $val['countryCode'];
            if (isset($val['name'])) $name = $val['name'];
            if (!$id && is_numeric($key)) $id = $key;
        } else {
            // Sometimes SDK may return [id => 'Country Name']
            $id = is_numeric($key) ? $key : null;
            $name = is_string($val) ? $val : null;
        }
        if ($code && strtoupper($code) === $iso2) {
            return (int)$id;
        }
        if ($name && strcasecmp($name, 'Lebanon') === 0 && $iso2 === 'LB') {
            $candidateByName = (int)$id;
        }
    }
    if ($candidateByName) return $candidateByName;
    return null;
}

try {
    $lbId = findKadamCountryIdByCode($kadamApi, $TARGET_GEO);
    if (!$lbId) {
        throw new RuntimeException("Can't resolve Kadam country id for GEO={$TARGET_GEO}");
    }
    echo "Resolved GEO {$TARGET_GEO} -> Kadam country id {$lbId}\n";

    // Get current campaign config
    $camp = $kadamApi->getCampaign($campaignId);
    if (!is_array($camp)) {
        throw new RuntimeException("getCampaign returned unexpected result");
    }

    // Prepare updated countryTarget preserving all others
    $countryTarget = [];
    if (isset($camp['countryTarget']) && is_array($camp['countryTarget'])) {
        $countryTarget = $camp['countryTarget'];
    }

    // Normalize numeric-string keys
    $normalized = [];
    foreach ($countryTarget as $cid => $cfg) {
        $normalized[(string)$cid] = $cfg;
    }
    $countryTarget = $normalized;

    $key = (string)$lbId;
    $existing = isset($countryTarget[$key]) && is_array($countryTarget[$key]) ? $countryTarget[$key] : [];
    $leadCost = isset($existing['leadCost']) ? $existing['leadCost'] : null;

    $countryTarget[$key] = array_filter([
        'bid' => $TARGET_CPC,
        'leadCost' => $leadCost,
    ], function ($v) {
        return $v !== null;
    });

    // Update campaign with merged countryTarget only (do not touch other settings)
    $payload = [
        'countryTarget' => $countryTarget,
    ];

    echo "Applying updateCampaign... ";
    $updRes = $kadamApi->updateCampaign($campaignId, $payload);
    echo "done.\n";

    // Simple verification readback (optional, non-fatal if fails)
    try {
        $camp2 = $kadamApi->getCampaign($campaignId);
        $ok = false;
        if (isset($camp2['countryTarget'][(string)$lbId]['bid'])) {
            $applied = (float)$camp2['countryTarget'][(string)$lbId]['bid'];
            $ok = abs($applied - $TARGET_CPC) < 1e-9;
            echo "Readback CPC for {$TARGET_GEO}: {$applied}\n";
        }
        echo $ok ? "Status: CPC applied successfully.\n" : "Status: Unable to confirm CPC, please verify in UI.\n";
    } catch (Exception $e) {
        echo "Readback failed: " . $e->getMessage() . "\n";
    }

    // Log to stdout for monitoring
    echo "Completed: camp_id={$TARGET_CAMP_ID}, kadam_id={$campaignId}, GEO={$TARGET_GEO}, CPC={$TARGET_CPC}\n";
} catch (Exception $e) {
    fwrite(STDERR, "ERROR: " . $e->getMessage() . "\n");
    exit(10);
} catch (Throwable $t) {
    fwrite(STDERR, "FATAL: " . $t->getMessage() . "\n");
    exit(11);
}
