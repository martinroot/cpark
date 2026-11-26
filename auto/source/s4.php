<?php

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


require_once __DIR__.'/vendor/autoload.php';
                
$appId = 141381;
$secretKey = '<KADAM_SECRET_KEY>'; // or token if auth by bearer token

// initial with signature
$kadamApi = new \kadam\KadamApi($appId, $secretKey);
$campaignId = 806026;


$id = $kadamApi->updateCampaign($campaignId, [
    'name' => '1038 OFFERGATE - Smartlink Mix LK (API2)',
    'countryTarget' => ['1' => ['bid' => 0.000012,'leadCost' => 0.01,],
        
    ],
//    'black_list' => ['123', '456'], // if need black list
//    'white_list' => ['321', '654'], // if need  white list
]);
var_dump($id);
echo '--------------------------';

?>
 