<?php
echo 's1<br>';
$config = include './kadam_api.php';
$your_secret_key = "<KADAM_SECRET_KEY>";
$your_app_id = '141381';
echo 's1<br>';
$kadamApi = new KadamApi($your_app_id, $your_secret_key);
echo 's2<br>';
/*
//$kadamApi = new \kadam\KadamApi($config['appId'], $config['secretKey']);
$campaignId = 1;
$id = $kadamApi->updateCampaign($campaignId, [
    'name' => 'Ads campaign update',
    'geoExclude' => 1,
    'langTarget' => [0,1,2,3,4,5,6,7,8,9,10],
    'cityTarget' => [5819],
    'countryTarget' => [
        187 => [
            'bid' => 0.2,
            'leadCost' => 0.8,
        ],
        83 => [
            'bid' => 0.5,
            'leadCost' => 1,
        ],
        20 => [
            'bid' => 0.5,
            'leadCost' => 1,
        ],
    ],
    'regionTarget' => [50360],
//    'black_list' => ['123', '456'], // black list
//    'white_list' => ['321', '654'], // white list
]);

var_dump($id);*/
?>