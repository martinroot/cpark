<?
require_once __DIR__.'/vendor/autoload.php';

$appId = 141381;
$secretKey = '<KADAM_SECRET_KEY>'; // or token if auth by bearer token

// initial with signature
$kadamApi = new \kadam\KadamApi($appId, $secretKey);
$campaignId = 580968;
/** @var \kadam\KadamApi $kadamApi */
$id = $kadamApi->updateCampaign($campaignId, [
    'name' => 'Ads campaign update',
    'black_list' => ['1381179489360655', '1382131101711890'], // if need black list
//    'white_list' => ['321', '654'], // if need  white list
]);
var_dump($id);
?>
