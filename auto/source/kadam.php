<?



echo '----------------------------';
   $your_secret_key = "<KADAM_SECRET_KEY>";
   $your_app_id = '141381';

   $campaign_data = [
    'app_id' => $your_app_id,
    'client_id' => $your_app_id,
    'campaign_id' => '584516',
    'status' => 1
];

$fields=[
    'name' => 'Ads campaign update',
    'black_list' => ['123', '456']
];


$campaign_data = array_merge($campaign_data, $fields);
//var_dump($campaign_data);

$stt= json_encode($campaign_data);
$sss=http_build_query($campaign_data);
echo $sss;
//var_dump($stt);
//$sss=http_build_query($campaign_data);
//echo $sss.'<br>';
/*

// Сортируем параметры
\ksort($params);

$url_params = [];
foreach ($params as $param => $value) {
    // Формируем параметры со значениями
    $url_params[] = $param . '=' . \urlencode($value);
}

// Параметры в виде строки
$params_string = \implode('&', $url_params);
// Если требуется сигнатура - дополняем строку параметров сигнатурой от строки параметров


/*
$url = prepare_url(
    'ads.campaigns.update', [
    'data' => json_encode($campaign_data)
]
);
echo $url;
*/

 
   ?>