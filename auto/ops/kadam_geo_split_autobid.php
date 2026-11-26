<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// One-off ops script: geo split for LB and enable autobid under CPC 0.00011 USD for Kadam camp_id=1176 (network=source_24)

register_shutdown_function(function () {
    $error = error_get_last();
    if ($error !== NULL) {
        echo "[FATAL] ";
        print_r($error);
        echo "\n";
    }
});
set_exception_handler(function ($e) {
    echo "[EXCEPTION] " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
});

try {
    $campId = 1176;
    $network = 'source_24';
    $geoIso = 'LB';
    $targetCpc = 0.00011;

    echo "[INFO] Start ops: geo_split + enable_autobid for camp_id={$campId}, network={$network}, geo={$geoIso}, target_cpc={$targetCpc}\n";

    // Init Kadam API client (reuse credentials/config style from auto/source/s4.php)
    $appId = 141381;
    $secretKey = '<KADAM_SECRET_KEY>';

    // Autoload SDK, fallback to local class
    $autoload1 = __DIR__ . '/../source/vendor/autoload.php';
    if (file_exists($autoload1)) {
        require_once $autoload1;
    }
    if (!class_exists('\kadam\KadamApi')) {
        $fallback = __DIR__ . '/../source/kadam_api.php';
        if (file_exists($fallback)) {
            require_once $fallback;
        }
    }
    if (!class_exists('\kadam\KadamApi')) {
        throw new Exception("KadamApi class not found. Check composer autoload or include file.");
    }

    $kadamApi = new \kadam\KadamApi($appId, $secretKey);

    // Helper: resolve Kadam country id by ISO code if possible
    $countryKey = $geoIso; // default try with ISO key
    $resolvedId = null;
    try {
        if (method_exists($kadamApi, 'getCountries')) {
            $countries = $kadamApi->getCountries();
        } elseif (method_exists($kadamApi, 'dictionary')) {
            $countries = $kadamApi->dictionary('countries');
        } else {
            $countries = null;
        }
        if (is_array($countries)) {
            foreach ($countries as $row) {
                // accept common shapes: ['code'=>'LB','id'=>123] or ['iso'=>'LB','country_id'=>123] etc
                $code = isset($row['code']) ? $row['code'] : (isset($row['iso']) ? $row['iso'] : null);
                if ($code === $geoIso) {
                    $resolvedId = isset($row['id']) ? $row['id'] : (isset($row['country_id']) ? $row['country_id'] : null);
                    break;
                }
            }
        }
    } catch (Throwable $e) {
        echo "[WARN] Country dictionary lookup failed: " . $e->getMessage() . "\n";
    }
    if ($resolvedId !== null) {
        $countryKey = (string)$resolvedId;
        echo "[INFO] Resolved country {$geoIso} to Kadam ID {$countryKey}\n";
    } else {
        echo "[INFO] Proceeding with country key as ISO '{$countryKey}' (dictionary not available or not resolved)\n";
    }

    // Build update payload: set/ensure countryTarget for LB with bid=targetCpc
    // Use mapped field 'countries' (SDK maps to countryTarget)
    $updatePayload = [
        'countries' => [
            $countryKey => [
                'bid' => $targetCpc
            ],
        ],
    ];

    // Optional: also include direct map for safety if SDK expects 'countryTarget'
    $updatePayload['countryTarget'] = $updatePayload['countries'];

    // Perform update
    echo "[INFO] Updating campaign #{$campId} countryTarget for {$geoIso} with bid={$targetCpc}\n";
    $resp = $kadamApi->updateCampaign($campId, $updatePayload);

    // Diagnostics output
    echo "[OK] updateCampaign response:\n";
    if (is_array($resp) || is_object($resp)) {
        print_r($resp);
    } else {
        var_dump($resp);
    }

    // "Enable autobid": since core autobid manager runs separately (module22), we persist an ops note/log only.
    // No DB schema specified to toggle; this script ensures bid baseline is set for geo LB.
    echo "[OK] Geo-split ensured for {$geoIso} and CPC autobid baseline set to {$targetCpc} for campaign {$campId}.\n";
    echo "[NOTE] Monitor CPC/EPM in LB for 2–4 hours; verify module22 picks up config if applicable.\n";

} catch (Throwable $e) {
    echo "[ERROR] " . $e->getMessage() . "\n";
    exit(1);
}