<?php
// === TRACE MODE INIT ===
$is_trace = (isset($_GET['trace']) && $_GET['trace'] == 1);
$trace_data = [];
if ($is_trace) {
    ini_set('display_errors', 1); 
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
    $trace_data['get'] = $_GET;
    $trace_data['post'] = $_POST;
    $trace_data['server'] = $_SERVER;
}

$servername = "localhost";
$username = "rtb_web";
$password = trim((string) @file_get_contents('/etc/rtb-migration/db_password')); 
$dbname = "push";
$conn = new mysqli($servername, $username, $password, $dbname);
try { $conn->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"); $conn->query("SET SESSION max_execution_time=60000"); $conn->query("SET SESSION tmp_table_size=16777216"); $conn->query("SET SESSION max_heap_table_size=16777216"); } catch (Throwable $rtbSqlModeEx) { error_log("rtb: session setup failed: ".$rtbSqlModeEx->getMessage()); }
$conn->query("SET SESSION time_zone='+03:00'");
if ($conn->connect_error) {
    if ($is_trace) {
        $trace_data['db_connect_error'] = $conn->connect_error;
        echo "<pre>TRACE MODE\n";
        print_r($trace_data);
        echo "</pre>";
        exit;
    }
    die("Connection failed: " . $conn->connect_error);
}
if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
    $ip = $_SERVER['HTTP_CLIENT_IP'];
    if ($is_trace) $trace_data['trace_steps'][] = [
        'step' => 'ip_detect',
        'condition' => 'HTTP_CLIENT_IP',
        'ip' => $ip
    ];
} elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    if ($is_trace) $trace_data['trace_steps'][] = [
        'step' => 'ip_detect',
        'condition' => 'HTTP_X_FORWARDED_FOR',
        'ip' => $ip
    ];
} else {
    $ip = $_SERVER['REMOTE_ADDR'];
    if ($is_trace) $trace_data['trace_steps'][] = [
        'step' => 'ip_detect',
        'condition' => 'REMOTE_ADDR',
        'ip' => $ip
    ];
}
if ($is_trace) $trace_data['ip'] = $ip;


//ini_set('display_errors', 1); 
//ini_set('display_startup_errors', 1);
//error_reporting(E_ALL);

$referrer_domain="";
$referrer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
if (!empty($referrer)) {
    $parsedUrl = parse_url($referrer);
    $referrer_domain = isset($parsedUrl['host']) ? $parsedUrl['host'] : '';
}
if ($is_trace) {
    $trace_data['referrer'] = $referrer;
    $trace_data['referrer_domain'] = $referrer_domain;
}

// Optional diagnostic query (executes only if explicitly requested)
if (isset($_GET['diag']) && $_GET['diag'] === 'stats') {
    $sql_stats = "SELECT c.source_id, s.name AS source_name, COUNT(*) AS clicks
FROM click AS c
LEFT JOIN source AS s ON s.id = c.source_id
WHERE CONVERT_TZ(c.click_time, '+03:00', '+03:00') >= DATE_FORMAT(CONVERT_TZ(NOW(), '+00:00', '+03:00'), '%Y-%m-%d 00:00:00')
  AND CONVERT_TZ(c.click_time, '+03:00', '+03:00') <  DATE_FORMAT(CONVERT_TZ(NOW(), '+00:00', '+03:00'), '%Y-%m-%d 23:59:59')
GROUP BY c.source_id, s.name
ORDER BY clicks DESC;";
    $conn->query($sql_stats);
}

$array = [];
include ('include_click.php'); 
if (!is_array($array)) $array = [];
if ($is_trace) $trace_data['array'] = $array;
 //var_dump ($array[]);
 

if (count($array)>1)
{
    
    $index_array=rand(0,count($array)-1);

}else
{
    $index_array=0;
}
if ($is_trace) $trace_data['index_array'] = $index_array;

//https://gaka.io/rtb/click_t.php?cmpid=1039&c1={987987}&c2={click_id}&c3=RU
//echo $index_array;
//===========================
//$temp_array=$array[0];
//var_dump ($temp_array);
$camp_flag=0;
$count_arr=0;
$url_offer = null;
$cpc = null;
$source_id = null;
$lp_active = null;
$lp_url = null;
$oid = null;
$lp_id = null;
$splitid = null;
$camp_type = null;

if (count($array) > 0) {
    foreach ($array as $temp_array)
    {
       if ($count_arr==$index_array)
       {
        $url_offer=$temp_array['url_offer'] ?? null;
        $cpc=$temp_array['cpc'] ?? null;
        $source_id=$temp_array['source_id'] ?? null;
        $lp_active=$temp_array['lp_active'] ?? null;
        $lp_url=$temp_array['lp_url'] ?? null;
        $oid=$temp_array['oid'] ?? null;
        $lp_id=$temp_array['lp_id'] ?? null;
        $splitid=$temp_array['splitid'] ?? null;
        $camp_type=$temp_array['type'] ?? null;
        $camp_flag=1;
        if ($is_trace) {
            $trace_data['selected_temp_array'] = $temp_array;
            $trace_data['trace_steps'][] = [
                'step' => 'array_select',
                'condition' => '$count_arr == $index_array',
                'index_array' => $index_array,
                'count_arr' => $count_arr,
                'selected' => $temp_array
            ];
        }
        break;
       }
        $count_arr=$count_arr+1;
        if ($is_trace) {
            $trace_data['trace_steps'][] = [
                'step' => 'array_skip',
                'condition' => '$count_arr != $index_array',
                'index_array' => $index_array,
                'count_arr' => $count_arr
            ];
        }
    }
} else {
    // Логирование ошибки в click_error_log
    $campid = isset($_GET['cmpid']) ? (int)$_GET['cmpid'] : 0;
    $full_url = $_SERVER['REQUEST_URI'] ?? '';
    $error_text = "No offer available for this click (array is empty after include_click.php)";
    $log_query = "INSERT INTO click_error_log (campid, full_url, error_text, created_at) VALUES ($campid, '" . $conn->real_escape_string($full_url) . "', '" . $conn->real_escape_string($error_text) . "', NOW())";
    $conn->query($log_query);
    if ($is_trace) {
        $trace_data['error'] = $error_text;
        $trace_data['error_log_query'] = $log_query;
    }

    // Попытка найти лучший оффер по GEO (cc)
    $geo = $_GET['c3'] ?? '';
    $best_offer = null;
    $best_offer_query = "SELECT * FROM ecp_geo_offer_volume WHERE cc = '" . $conn->real_escape_string($geo) . "' ORDER BY ecpm DESC LIMIT 1";
    $result_best = $conn->query($best_offer_query);
    if ($is_trace) $trace_data['best_offer_query'] = $best_offer_query;
    if ($result_best && $result_best->num_rows > 0) {
        $best_offer = $result_best->fetch_assoc();
        if ($is_trace) $trace_data['best_offer_row'] = $best_offer;
    }

    if ($best_offer) {
        // Подставляем значения из лучшего оффера
        $oid = $best_offer['offer_id'] ?? 0;
        $url_offer = $best_offer['url_offer'] ?? '';
        $cpc = $best_offer['ecpm'] ?? 0;
        $geo = $best_offer['cc'] ?? '';
        $camp_type = 1;
        $camp_flag = 1;

        // split_offer: ищем или создаём
        $splitid = 0;
        $lp_id = 0;
        $split_offer_query = "SELECT id FROM split_offer WHERE camp_id=$campid AND offer_id=$oid LIMIT 1";
        $result_split = $conn->query($split_offer_query);
        if ($result_split && $result_split->num_rows > 0) {
            $row = $result_split->fetch_assoc();
            $splitid = $row['id'];
            if ($is_trace) $trace_data['split_offer_found'] = $splitid;
        } else {
            $insert_split = "INSERT INTO split_offer (camp_id, offer_id, split_pecent) VALUES ($campid, $oid, 1)";
            $conn->query($insert_split);
            $splitid = $conn->insert_id;
            if ($is_trace) $trace_data['split_offer_inserted'] = ['query'=>$insert_split, 'id'=>$splitid];
        }

        // split_offer_to_lp: ищем или создаём (lp_id=0, PECENT=1)
        $split_offer_to_lp_query = "SELECT id FROM split_offer_to_lp WHERE split_id=$splitid AND lp_id=0 LIMIT 1";
        $result_lp = $conn->query($split_offer_to_lp_query);
        if ($result_lp && $result_lp->num_rows > 0) {
            $row = $result_lp->fetch_assoc();
            $lp_id = 0;
            if ($is_trace) $trace_data['split_offer_to_lp_found'] = $row['id'];
        } else {
            $insert_lp = "INSERT INTO split_offer_to_lp (split_id, lp_id, PECENT) VALUES ($splitid, 0, 1)";
            $conn->query($insert_lp);
            $lp_id = 0;
            if ($is_trace) $trace_data['split_offer_to_lp_inserted'] = ['query'=>$insert_lp, 'id'=>$conn->insert_id];
        }

        if ($is_trace) {
            $trace_data['recovered_offer'] = [
                'oid' => $oid,
                'splitid' => $splitid,
                'lp_id' => $lp_id,
                'url_offer' => $url_offer,
                'cpc' => $cpc,
                'geo' => $geo
            ];
        }
        // Продолжаем выполнение как с обычным оффером (array не нужен)
    } else {
        // Нет оффера даже в аварийном режиме — ошибка
        if ($is_trace) {
            $trace_data['fatal_error'] = 'No offer found in ecp_geo_offer_volume for campid='.$campid;
            trace_exit($trace_data);
        } else {
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
            echo "ERROR: No offer available for this click and no backup offer found in ecp_geo_offer_volume for campid=$campid";
            exit;
        }
    }
}

//echo '<h1>['.$camp_type.']</h1>';

//echo $url_offer.'<br>';
//echo $cpc.'<br>';
//echo $source_id.'<br>';
//echo $lp_active.'<br>';
//echo $lp_url.'<br>';
//echo $oid.'<br>';
//echo $lp_id.'<br>';
//echo $splitid.'<br>';
//============================

// ========= Хелпер: GEO → ISO-2 =========
function normalizeGeo(?string $code): string {
    static $ISO3_TO_2 = [
        'AFG'=>'AF','ALA'=>'AX','ALB'=>'AL','DZA'=>'DZ','ASM'=>'AS','AND'=>'AD','AGO'=>'AO','AIA'=>'AI','ATA'=>'AQ','ATG'=>'AG','ARG'=>'AR','ARM'=>'AM','ABW'=>'AW',
        'AUS'=>'AU','AUT'=>'AT','AZE'=>'AZ','BHS'=>'BS','BHR'=>'BH','BGD'=>'BD','BRB'=>'BB','BLR'=>'BY','BEL'=>'BE','BLZ'=>'BZ','BEN'=>'BJ','BMU'=>'BM','BTN'=>'BT',
        'BOL'=>'BO','BES'=>'BQ','BIH'=>'BA','BWA'=>'BW','BVT'=>'BV','BRA'=>'BR','IOT'=>'IO','BRN'=>'BN','BGR'=>'BG','BFA'=>'BF','BDI'=>'BI','CPV'=>'CV','KHM'=>'KH',
        'CMR'=>'CM','CAN'=>'CA','CYM'=>'KY','CAF'=>'CF','TCD'=>'TD','CHL'=>'CL','CHN'=>'CN','CXR'=>'CX','CCK'=>'CC','COL'=>'CO','COM'=>'KM','COG'=>'CG','COD'=>'CD',
        'COK'=>'CK','CRI'=>'CR','CIV'=>'CI','HRV'=>'HR','CUB'=>'CU','CUW'=>'CW','CYP'=>'CY','CZE'=>'CZ','DNK'=>'DK','DJI'=>'DJ','DMA'=>'DM','DOM'=>'DO','ECU'=>'EC',
        'EGY'=>'EG','SLV'=>'SV','GNQ'=>'GQ','ERI'=>'ER','EST'=>'EE','SWZ'=>'SZ','ETH'=>'ET','FLK'=>'FK','FRO'=>'FO','FIN'=>'FI','FRA'=>'FR','GUF'=>'GF','PYF'=>'PF',
        'ATF'=>'TF','GAB'=>'GA','GMB'=>'GM','GEO'=>'GE','DEU'=>'DE','GHA'=>'GH','GIB'=>'GI','GRC'=>'GR','GRL'=>'GL','GRD'=>'GD','GLP'=>'GP','GUM'=>'GU','GTM'=>'GT',
        'GGY'=>'GG','GIN'=>'GN','GNB'=>'GW','GUY'=>'GY','HTI'=>'HT','HMD'=>'HM','VAT'=>'VA','HND'=>'HN','HKG'=>'HK','HUN'=>'HU','ISL'=>'IS','IND'=>'IN','IDN'=>'ID',
        'IRN'=>'IR','IRQ'=>'IQ','IRL'=>'IE','IMN'=>'IM','ISR'=>'IL','ITA'=>'IT','JAM'=>'JM','JPN'=>'JP','JEY'=>'JE','JOR'=>'JO','KAZ'=>'KZ','KEN'=>'KE','KIR'=>'KI',
        'PRK'=>'KP','KOR'=>'KR','KWT'=>'KW','KGZ'=>'KG','LAO'=>'LA','LVA'=>'LV','LBN'=>'LB','LSO'=>'LS','LBR'=>'LR','LBY'=>'LY','LIE'=>'LI','LTU'=>'LT','LUX'=>'LU',
        'MAC'=>'MO','MDG'=>'MG','MWI'=>'MW','MYS'=>'MY','MDV'=>'MV','MLI'=>'ML','MLT'=>'MT','MHL'=>'MH','MTQ'=>'MQ','MRT'=>'MR','MUS'=>'MU','MYT'=>'YT','MEX'=>'MX',
        'FSM'=>'FM','MDA'=>'MD','MCO'=>'MC','MNG'=>'MN','MNE'=>'ME','MSR'=>'MS','MAR'=>'MA','MOZ'=>'MZ','MMR'=>'MM','NAM'=>'NA','NRU'=>'NR','NPL'=>'NP','NLD'=>'NL',
        'NCL'=>'NC','NZL'=>'NZ','NIC'=>'NI','NER'=>'NE','NGA'=>'NG','NIU'=>'NU','NFK'=>'NF','MKD'=>'MK','MNP'=>'MP','NOR'=>'NO','OMN'=>'OM','PAK'=>'PK','PLW'=>'PW',
        'PSE'=>'PS','PAN'=>'PA','PNG'=>'PG','PRY'=>'PY','PER'=>'PE','PHL'=>'PH','PCN'=>'PN','POL'=>'PL','PRT'=>'PT','PRI'=>'PR','QAT'=>'QA','REU'=>'RE','ROU'=>'RO',
        'RUS'=>'RU','RWA'=>'RW','BLM'=>'BL','SHN'=>'SH','KNA'=>'KN','LCA'=>'LC','MAF'=>'MF','SPM'=>'PM','VCT'=>'VC','WSM'=>'WS','SMR'=>'SM','STP'=>'ST','SAU'=>'SA',
        'SEN'=>'SN','SRB'=>'RS','SYC'=>'SC','SLE'=>'SL','SGP'=>'SG','SXM'=>'SX','SVK'=>'SK','SVN'=>'SI','SLB'=>'SB','SOM'=>'SO','ZAF'=>'ZA','SGS'=>'GS','SSD'=>'SS',
        'ESP'=>'ES','LKA'=>'LK','SDN'=>'SD','SUR'=>'SR','SJM'=>'SJ','SWE'=>'SE','CHE'=>'CH','SYR'=>'SY','TWN'=>'TW','TJK'=>'TJ','TZA'=>'TZ','THA'=>'TH','TLS'=>'TL',
        'TGO'=>'TG','TKL'=>'TK','TON'=>'TO','TTO'=>'TT','TUN'=>'TN','TUR'=>'TR','TKM'=>'TM','TCA'=>'TC','TUV'=>'TV','UGA'=>'UG','UKR'=>'UA','ARE'=>'AE','GBR'=>'GB',
        'USA'=>'US','UMI'=>'UM','URY'=>'UY','UZB'=>'UZ','VUT'=>'VU','VEN'=>'VE','VNM'=>'VN','VGB'=>'VG','VIR'=>'VI','WLF'=>'WF','ESH'=>'EH','YEM'=>'YE','ZMB'=>'ZM',
        'ZWE'=>'ZW','XKX'=>'XK',

        // Часто встречающиеся нестандарты от сеток (расширим на всякий случай):
        'ROM'=>'RO','SUN'=>'RU','TMP'=>'TL','SCG'=>'RS','ANT'=>'AN' /* историч., если вдруг прилетит */,
    ];

    static $ALIAS_2 = [
        'UK' => 'GB', // Великобритания
        'EL' => 'GR', // Греция (иногда EL)
        'XK' => 'XK', // Косово — де-факто код
    ];

    $code = strtoupper((string)$code);
    $code = preg_replace('/[^A-Z]/', '', $code);

    if ($code === '') return '';

    // Уже alpha-2
    if (strlen($code) === 2) {
        return $ALIAS_2[$code] ?? $code;
    }

    // Alpha-3 → Alpha-2
    if (strlen($code) === 3) {
        if (isset($ISO3_TO_2[$code])) return $ALIAS_2[$ISO3_TO_2[$code]] ?? $ISO3_TO_2[$code];
        // неизвестный 3-буквенный: best-effort
        return substr($code, 0, 2);
    }

    // Иное — пусто
    return '';
}



$geo="";
// === TRACE: условия по source_id и cmpid ===
if ($source_id=="2")
{
    $cpc=$_GET['c4'];
    $cpc=$cpc+($cpc/7);
    $geo=$_GET['c3'];
    if ($is_trace) $trace_data['trace_steps'][] = [
        'step' => 'source_id==2',
        'condition' => '$source_id=="2"',
        'cpc' => $cpc,
        'geo' => $geo
    ];
}
if ($source_id=="1" AND $_GET['c4']!='{cpc}')
{
    $cpc=$_GET['c4'];
   // $cpc=$cpc+($cpc/10);
    $geo=$_GET['c3'];
    if ($is_trace) $trace_data['trace_steps'][] = [
        'step' => 'source_id==1',
        'condition' => '$source_id=="1" AND $_GET["c4"]!="{cpc}"',
        'cpc' => $cpc,
        'geo' => $geo
    ];
}

if ($source_id=="23" AND $_GET['c4']!='{cpc}')
{
    $cpc=$_GET['c4'];
   // $cpc=$cpc+($cpc/10);
    $geo=$_GET['c3'];
    if ($is_trace) $trace_data['trace_steps'][] = [
        'step' => 'source_id==23',
        'condition' => '$source_id=="23" AND $_GET["c4"]!="{cpc}"',
        'cpc' => $cpc,
        'geo' => $geo
    ];
}
if ($source_id=="21" AND $_GET['c4']!='{cpc}')
{
    if ($is_trace) $trace_data['trace_steps'][] = [
        'step' => 'source_id==21',
        'condition' => '$source_id=="21" AND $_GET["c4"]!="{cpc}"',
        'note' => 'Блок закомментирован, переменные не изменяются'
    ];
}

if ($source_id=="11")
{
    if ($_GET['c4']>0) $cpc=$_GET['c4']/1000;
    $cpc=$cpc+($cpc/10);
    if ($is_trace) $trace_data['trace_steps'][] = [
        'step' => 'source_id==11',
        'condition' => '$source_id=="11"',
        'cpc' => $cpc
    ];
}

if ($_GET['cmpid']==489 || $_GET['cmpid']==490)
{
    $cpc=0;
    if ($is_trace) $trace_data['trace_steps'][] = [
        'step' => 'cmpid==489_or_490',
        'condition' => '$_GET["cmpid"]==489 || $_GET["cmpid"]==490',
        'cpc' => $cpc
    ];
}

if ($source_id == "26") {
    // Заменяем запятую на точку и приводим к float
    if ($_GET['c5']<1) {
        $cpc=$_GET['c5'];
        $trace_cond = '$_GET["c5"]<1';
    } else {
        $cpc=0.0001;
        $trace_cond = '$_GET["c5"]>=1';
    }
   // $cpc=$cpc+($cpc/10);
    $geo=$_GET['c3'];
    if ($is_trace) $trace_data['trace_steps'][] = [
        'step' => 'source_id==26',
        'condition' => '$source_id=="26", '.$trace_cond,
        'cpc' => $cpc,
        'geo' => $geo
    ];
}
if ($source_id == "16") { // Clickdilla
    // Заменяем запятую на точку и приводим к float
    if ($_GET['c5']>0 AND $_GET['c5']<3) {
        $cpc=round($_GET['c5']/1000,5);
        $trace_cond = '$_GET["c5"]>0 AND $_GET["c5"]<3';
    } else {
        $cpc=0.00011111;
        $trace_cond = 'else';
    }
   // $cpc=$cpc+($cpc/10);
    //$geo=$_GET['c3'];
    // GEO нормализация → ISO-2 (MA/MAR→MA, TCD→TD и т.д.)
    $geo = normalizeGeo($_GET['c3'] ?? ''); 
    if ($is_trace) $trace_data['trace_steps'][] = [
        'step' => 'source_id==16',
        'condition' => '$source_id=="16", '.$trace_cond,
        'cpc' => $cpc,
        'geo' => $geo
    ];
}
if ($source_id == "3") { // Clicadu
    // Заменяем запятую на точку и приводим к float
    if ($_GET['c5']>0 AND $_GET['c5']<0.005) {
        $cpc=$_GET['c5'];
        $trace_cond = '$_GET["c5"]>0 AND $_GET["c5"]<0.005';
    } elseif ($_GET['c5']>0.005 AND $_GET['c5']<10) {
        $cpc=$_GET['c5']/1000;
        $trace_cond = '$_GET["c5"]>0.005 AND $_GET["c5"]<10';
    } else {
        $cpc=0.000333;
        $trace_cond = 'else';
    }
   // $cpc=$cpc+($cpc/10);
    $geo = strtoupper($_GET['c3'] ?? '');
    if ($is_trace) $trace_data['trace_steps'][] = [
        'step' => 'source_id==3',
        'condition' => '$source_id=="3", '.$trace_cond,
        'cpc' => $cpc,
        'geo' => $geo
    ];
}



if ($source_id == "24") {
    // Заменяем запятую на точку и приводим к float
    if ($_GET['c4']=="{cpc}") {
        $cpc=0.0001;
        $trace_cond = '$_GET["c4"]=="{cpc}"';
    } else {
        $cpc=$_GET['c4'];
        $trace_cond = 'else';
    }
    //$cpc=$_GET['c5'];
   // $cpc=$cpc+($cpc/10);
    $geo=$_GET['c3'];
    if ($is_trace) $trace_data['trace_steps'][] = [
        'step' => 'source_id==24',
        'condition' => '$source_id=="24", '.$trace_cond,
        'cpc' => $cpc,
        'geo' => $geo
    ];
}

//https://gaka.io/rtb/click.php/?cmpid=947&c1={site_id}&c2={click_id}&c3={country_code}&c4={cpc}&c5={ad_id}&c3={country_code}&c4={cpc}&device={device}&isp={isp}&page_cat_id={page_cat_id}&browser={browser}
//INSERT INTO `job_sm` (`id`, `oid`, `pub`, `geo`, `device`, `browser`, `isp`) VALUES (NULL, '100', 'pub', 'geo', 'device', 'browser', 'isp');
$device="";
$isp="";
$browser="";
if ($_GET['platform']) $device=$_GET['platform'];
if ($_GET['isp']) $isp=$_GET['isp'];
if ($_GET['browser']) $browser=$_GET['browser'];
if ($is_trace) $trace_data['device_isp_browser'] = ['device'=>$device, 'isp'=>$isp, 'browser'=>$browser];
//if ($_GET['device']) $device=$_GET['device'];

$id_job=0;
$offer_job_url="";
if ($is_trace) $trace_data['pre_job_vars'] = [
    'id_job'=>$id_job, 'offer_job_url'=>$offer_job_url, 'lp_active'=>isset($lp_active)?$lp_active:null, 'lp_url'=>isset($lp_url)?$lp_url:null,
    'oid'=>isset($oid)?$oid:null, 'lp_id'=>isset($lp_id)?$lp_id:null, 'splitid'=>isset($splitid)?$splitid:null, 'camp_type'=>isset($camp_type)?$camp_type:null
];
//$query_ts = 'SELECT * FROM `job_sm` WHERE `oid`="'.$oid.'" AND `geo`="'.$geo.'" AND `device`="'.$device.'" AND `browser`="'.$browser.'"';
//$query_ts = 'SELECT * FROM `job_sm` WHERE `geo`="'.$geo.'" AND `device`="'.$device.'" AND `browser`="'.$browser.'" AND `isp`="'.$isp.'" AND `camp_id`="'.$_GET['cmpid'].'" AND `type`=1';
$flag_find_geo=0;
if ($camp_flag==0) 
{
    $camp_type=1;
    $geo=$_GET['c3'];
    if ($is_trace) $trace_data['trace_steps'][] = [
        'step' => 'camp_flag==0',
        'condition' => '$camp_flag==0',
        'camp_type' => $camp_type,
        'geo' => $geo
    ];
    //echo '['.$geo.']';
}

if ($camp_type==1)
{
    if ($is_trace) $trace_data['trace_steps'][] = [
        'step' => 'camp_type==1',
        'condition' => '$camp_type==1',
        'allowed_offer_ids' => []
    ];
    // --- Блок фильтрации по разрешённым офферам ---
    $allowed_offer_ids = [];
    if (isset($_GET['cmpid']) && intval($_GET['cmpid']) > 0) {
        $q_allowed = 'SELECT offer_id FROM camp_offer_rotate WHERE camp_id = '.intval($_GET['cmpid']);
        $r_allowed = $conn->query($q_allowed);
        if ($is_trace) $trace_data['q_allowed'] = $q_allowed;
        if ($r_allowed && $r_allowed->num_rows > 0) {
            while ($row = $r_allowed->fetch_assoc()) {
                $allowed_offer_ids[] = intval($row['offer_id']);
            }
        }
        if ($is_trace) $trace_data['allowed_offer_ids'] = $allowed_offer_ids;
    }
    $count_epm=0;
    if (count($allowed_offer_ids) > 0) {
        $query_ts999 = 'SELECT * FROM `ecp_geo_offer_volume` WHERE `cc`="'.$geo.'" AND `ecpm`>0 AND offer_id IN ('.implode(',', $allowed_offer_ids).') order by `ecpm` desc LIMIT 10';
    } else {
        $query_ts999 = 'SELECT * FROM `ecp_geo_offer_volume` WHERE `cc`="'.$geo.'" AND `ecpm`>0 order by `ecpm` desc LIMIT 10';
    }
    if ($is_trace) $trace_data['query_ts999'] = $query_ts999;
    $result88 = $conn->query($query_ts999);
    if ($is_trace) $trace_data['result88_num_rows'] = $result88 ? $result88->num_rows : 0;
    if ($result88 && $result88->num_rows > 0) while($line658787 = $result88->fetch_assoc())
    {
       
        //echo '<h1>'.$line658787['ecpm'].'</h1>';
        if ($count_epm==0)
        {
            $flag_find_geo=1;
            $best_id=$line658787['job_id'];
            if ($is_trace) $trace_data['best_id'] = $best_id;
            //echo '<h2>$best_id=['.$line658787['job_id'].']</h2>';
            //echo '<h1>best_ecpm==>'.$line658787['ecpm'].'</h1>';

        }
        
        $count_epm=$count_epm+1;
       // echo '<h2>$best_id==>>>['.$count_epm.']['.$best_id.']</h2>';
        
    }
    //echo '<h2>$best_id============>>>['.$best_id.']</h2>';


    //$query_ts = 'SELECT * FROM `job_sm` WHERE `geo`="'.$geo.'" AND `click`>0 AND `leads`>0 AND `rev`>0 order by `epm` desc';
    if ($flag_find_geo==1)
    {
        if ($is_trace) $trace_data['trace_steps'][] = [
            'step' => 'flag_find_geo==1',
            'condition' => '$flag_find_geo==1',
            'note' => 'Ветка выбора best_id и job_sm'
        ];
        // 20% шанс тестировать офферы
       
            $count_epm = 0;
            $flag_find_geo = 0;
            
            // Выбираем топ-10 офферов по ecpm для данного гео
            $query_ts999 = 'SELECT * FROM `ecp_geo_offer_volume` WHERE `cc` = "' . $geo . '" ORDER BY `ecpm` DESC LIMIT 10';
            if ($is_trace) $trace_data['query_ts999_2'] = $query_ts999;
            $result88 = $conn->query($query_ts999);
            
            if ($result88 && $result88->num_rows > 0) {
                while ($line658787 = $result88->fetch_assoc()) {
                    if ($count_epm == 0) {
                        $flag_find_geo = 1;
                        $best_id = $line658787['job_id'];
                        if ($is_trace) $trace_data['best_id_2'] = $best_id;
                        if ($is_trace) $trace_data['trace_steps'][] = [
                            'step' => 'best_id_selected',
                            'condition' => '$count_epm==0',
                            'best_id' => $best_id
                        ];
                    }
                    $count_epm++;
                }
            }
            $query_ts = 'SELECT * FROM `job_sm` WHERE id="'.$best_id.'" AND ban=0 ORDER BY `epm` desc';
            if ($is_trace) $trace_data['query_ts'] = $query_ts;
            $result_ts = $conn->query($query_ts);
            $count=0;
            $flag_offer_in_camp=0;
            if ($is_trace) $trace_data['result_ts_num_rows'] = $result_ts ? $result_ts->num_rows : 0;
            if ($result_ts && $result_ts->num_rows > 0) while($line654_ts = $result_ts->fetch_assoc()) 
            {

                $num_fields = $result_ts->num_rows;
                //echo '<h2>$best_id=['.$line654_ts['id'].']</h2>';
                if ($count==0)
                {
                    
                    $id_job=$line654_ts['id'];
                    $oid=$line654_ts['oid'];
                    if ($is_trace) $trace_data['job_sm_row'] = $line654_ts;
                    if ($is_trace) $trace_data['trace_steps'][] = [
                        'step' => 'job_sm_selected',
                        'condition' => '$count==0',
                        'id_job' => $id_job,
                        'oid' => $oid
                    ];
                    $query_bl777 = 'SELECT * FROM `offer` WHERE `id` = "'.$oid.'"';
                    if ($is_trace) $trace_data['query_bl777'] = $query_bl777;
                    $result_bl77 = $conn->query($query_bl777);
                    if ($is_trace) $trace_data['result_bl77_num_rows'] = $result_bl77 ? $result_bl77->num_rows : 0;
                    if ($result_bl77 && $result_bl77->num_rows > 0) while($line_bl77 = $result_bl77->fetch_assoc())
                    {
                        $offer_job_url=$line_bl77['url'];
                        if ($is_trace) $trace_data['offer_job_url'] = $offer_job_url;
                        if ($is_trace) $trace_data['trace_steps'][] = [
                            'step' => 'offer_selected',
                            'condition' => 'offer found',
                            'offer_job_url' => $offer_job_url
                        ];
                    }
                    $query_bl7772 = 'SELECT * FROM `split_offer` WHERE `camp_id` = "'.$_GET['cmpid'].'" AND offer_id="'.$oid.'"';
                    if ($is_trace) $trace_data['query_bl7772'] = $query_bl7772;
                    $result_bl772 = $conn->query($query_bl7772);
                    if ($is_trace) $trace_data['result_bl772_num_rows'] = $result_bl772 ? $result_bl772->num_rows : 0;
                    if ($result_bl772 && $result_bl772->num_rows > 0) while($line_bl772 = $result_bl772->fetch_assoc()) 
                    {
                        $flag_offer_in_camp=1;
                        if ($is_trace) $trace_data['trace_steps'][] = [
                            'step' => 'split_offer_found',
                            'condition' => 'split_offer found',
                            'split_offer_id' => $line_bl772['id']
                        ];

                    
                        $query_lp = 'SELECT * FROM `split_offer_to_lp` WHERE `split_id` = '.$$line_bl772['id'].' ORDER BY `id` DESC';
                        if ($is_trace) $trace_data['query_lp'] = $query_lp;
                        $result_lp = $conn->query($query_lp);
                        if ($is_trace) $trace_data['result_lp_num_rows'] = $result_lp ? $result_lp->num_rows : 0;
                        if ($result_lp && $result_lp->num_rows > 0) while($line654_lp = $result_lp->fetch_assoc()) 
                        {
                            $splitid=$line654_lp['id'];
                            if ($is_trace) $trace_data['splitid'] = $splitid;
                            if ($is_trace) $trace_data['trace_steps'][] = [
                                'step' => 'splitid_selected',
                                'condition' => 'split_offer_to_lp found',
                                'splitid' => $splitid
                            ];
                        }
                    }
                    if ($flag_offer_in_camp==0)
                    {
                        $query2='INSERT INTO `split_offer` (`id`, `camp_id`, `offer_id`, `split_pecent`) VALUES 
                            (NULL, "'.$_GET['cmpid'].'", "'.$oid.'", "1");';
                        if ($is_trace) $trace_data['query2_insert_split_offer'] = $query2;
                        $result2 = $conn->query($query2);
                        if ($is_trace) $trace_data['result2_insert_split_offer'] = $result2;
                        $spliii=$conn->insert_id;
                        if ($is_trace) $trace_data['spliii'] = $spliii;
                        if ($is_trace) $trace_data['trace_steps'][] = [
                            'step' => 'split_offer_inserted',
                            'condition' => 'flag_offer_in_camp==0',
                            'spliii' => $spliii
                        ];
                        //=======================
                        $query2='INSERT INTO `split_offer_to_lp` (`id`, `split_id`, `lp_id`, `PECENT`) 
                        VALUES (NULL, "'.$spliii.'", "0", "1");';
                        if ($is_trace) $trace_data['query2_insert_split_offer_to_lp'] = $query2;
                        $result2 = $conn->query($query2);
                        if ($is_trace) $trace_data['result2_insert_split_offer_to_lp'] = $result2;
                        $splitid=$conn->insert_id;
                        if ($is_trace) $trace_data['splitid_inserted'] = $splitid;
                        if ($is_trace) $trace_data['trace_steps'][] = [
                            'step' => 'split_offer_to_lp_inserted',
                            'condition' => 'split_offer_to_lp inserted',
                            'splitid' => $splitid
                        ];
                    }
                }
                $count=$count+1;


            }



    }
    

}
if ($camp_type==2)
{
    if ($is_trace) $trace_data['trace_steps'][] = [
        'step' => 'camp_type==2',
        'condition' => '$camp_type==2'
    ];

    //$query_ts = 'SELECT * FROM `job_sm` WHERE `geo`="'.$geo.'" AND `oid`="'.$oid.'" order by `click` desc';
    $query_ts = 'SELECT * FROM `job_sm` WHERE `geo`="'.$geo.'" AND `oid`="'.$oid.'" order by `click` desc';


    $result_ts = $conn->query($query_ts);
    $count=0;
    $flag_offer_in_camp=0;

    if ($result_ts->num_rows > 0) while($line654_ts = $result_ts->fetch_assoc()) 
    {
        if ($count==0)
        {
            $id_job=$line654_ts['id'];
            if ($is_trace) $trace_data['trace_steps'][] = [
                'step' => 'camp_type2_job_selected',
                'condition' => '$count==0',
                'id_job' => $id_job
            ];
            //echo '<h2>id_job=='.$id_job.'</h2>';

        }
        $count=$count+1;


    }

}



if (!$_GET['c1']) $_GET['c1']='';
if (!$_GET['c2']) $_GET['c2']='';
if (!$_GET['c3']) $_GET['c3']='';
if (!$_GET['c4']) $_GET['c4']='';
if (!$_GET['c5']) $_GET['c5']='';
if (!$cpc) $cpc="0";
if ($is_trace) $trace_data['final_vars'] = [
    'c1'=>$_GET['c1'], 'c2'=>$_GET['c2'], 'c3'=>$_GET['c3'], 'c4'=>$_GET['c4'], 'c5'=>$_GET['c5'], 'cpc'=>$cpc,
    'geo'=>$geo, 'device'=>$device, 'isp'=>$isp, 'browser'=>$browser, 'id_job'=>$id_job, 'offer_job_url'=>$offer_job_url, 'lp_active'=>isset($lp_active)?$lp_active:null, 'lp_url'=>isset($lp_url)?$lp_url:null, 'oid'=>isset($oid)?$oid:null, 'lp_id'=>isset($lp_id)?$lp_id:null, 'splitid'=>isset($splitid)?$splitid:null, 'camp_type'=>isset($camp_type)?$camp_type:null
];


//echo '<h2>$id_job=['.$id_job.']</h2>';
//echo '<h2>$oid=['.$oid.']</h2>';
$lead=0;
$payout=0;
if ($oid==56)
{
    $lead=1;
    //$payout=0.00025;
    $query_ts5666 = 'SELECT * FROM `kadam_data` WHERE `region_code` = "'.$geo.'"';
    if ($is_trace) $trace_data['query_ts5666'] = $query_ts5666;
    $result_ts55 = $conn->query($query_ts5666);

    if ($result_ts55 && $result_ts55->num_rows > 0) while($line654_ts66 = $result_ts55->fetch_assoc()) 
    {
        $payout=$line654_ts66['block_cpm']/1000;
        if ($is_trace) $trace_data['kadam_data_row'] = $line654_ts66;
    }

}

$insert_fields = [
    'id', 'ip', 'token1', 'token2', 'token3', 'token4', 'token5', 'cpc', 'lead', 'rev', 'geo', 'source_id', 'camp_id', 'click_time',
    'lp_id', 'lp_view', 'oid', 'splitid', 'lead2', 'lead3', 'lead4', 'reff_domain', 'device_type', 'browser', 'type_connect', 'id_job',
    'full_reff', 'user_agent', 'cookies_enabled', 'is_iframe', 'screen_orientation', 'hardware_concurrency', 'device_memory', 'gpu',
    'mouse_move', 'time_on_page', 'sampled_5', 'bot_flag', 'bot_score', 'js_present', 'iframe_flag', 'vis_hidden', 'webdriver', 'plugins',
    'mem_mb', 'concurrent', 'ttfb_js_ms', 'ua', 'tz', 'lang', 'bot_reason', 'bot_raw', 'updated_at'
];
if ($cpc>0.01) $cpc=0.00009999;
$insert_values = [
    'NULL', // id
    "'".$conn->real_escape_string($ip)."'", // ip
    "'".$conn->real_escape_string($_GET['c1'] ?? '')."'", // token1
    "'".$conn->real_escape_string($_GET['c2'] ?? '')."'", // token2
    "'".$conn->real_escape_string($_GET['c3'] ?? '')."'", // token3
    "'".$conn->real_escape_string($_GET['c4'] ?? '')."'", // token4
    "'".$conn->real_escape_string($_GET['c5'] ?? '')."'", // token5
    is_numeric($cpc) ? $cpc : 0, // cpc
    is_numeric($lead) ? $lead : 0, // lead
    is_numeric($payout) ? $payout : 0, // rev
    "'".$conn->real_escape_string((string)$geo)."'", // geo
    is_numeric($source_id) ? $source_id : 0, // source_id
    is_numeric($_GET['cmpid'] ?? null) ? (int)$_GET['cmpid'] : 0, // camp_id
    'NOW()', // click_time
    is_numeric($lp_id) ? $lp_id : 0, // lp_id
    is_numeric($lp_view ?? null) ? $lp_view : 0, // lp_view
    is_numeric($oid) ? $oid : 0, // oid
    is_numeric($splitid) ? $splitid : 0, // splitid
    is_numeric($lead2 ?? null) ? $lead2 : 0, // lead2
    is_numeric($lead3 ?? null) ? $lead3 : 0, // lead3
    is_numeric($lead4 ?? null) ? $lead4 : 0, // lead4
    "'".$conn->real_escape_string((string)$referrer_domain)."'", // reff_domain
    "'".$conn->real_escape_string((string)$device)."'", // device_type
    "'".$conn->real_escape_string((string)$browser)."'", // browser
    "'".$conn->real_escape_string((string)$isp)."'", // type_connect
    is_numeric($id_job) ? $id_job : 0, // id_job
    "'".$conn->real_escape_string((string)$referrer)."'", // full_reff
    is_numeric($user_agent ?? null) ? $user_agent : 0, // user_agent (int)
    is_numeric($cookies_enabled ?? null) ? $cookies_enabled : 0, // cookies_enabled
    is_numeric($is_iframe ?? null) ? $is_iframe : 0, // is_iframe
    is_numeric($screen_orientation ?? null) ? $screen_orientation : 0, // screen_orientation
    is_numeric($hardware_concurrency ?? null) ? $hardware_concurrency : 0, // hardware_concurrency
    is_numeric($device_memory ?? null) ? $device_memory : 0, // device_memory
    is_numeric($gpu ?? null) ? $gpu : 0, // gpu
    is_numeric($mouse_move ?? null) ? $mouse_move : 0, // mouse_move
    is_numeric($time_on_page ?? null) ? $time_on_page : 0, // time_on_page
    is_numeric($sampled_5 ?? null) ? $sampled_5 : 0, // sampled_5
    is_numeric($bot_flag ?? null) ? $bot_flag : 0, // bot_flag
    is_numeric($bot_score ?? null) ? $bot_score : 0, // bot_score
    is_numeric($js_present ?? null) ? $js_present : 0, // js_present
    is_numeric($iframe_flag ?? null) ? $iframe_flag : 0, // iframe_flag
    is_numeric($vis_hidden ?? null) ? $vis_hidden : 0, // vis_hidden
    is_numeric($webdriver ?? null) ? $webdriver : 0, // webdriver
    is_numeric($plugins ?? null) ? $plugins : 0, // plugins
    is_numeric($mem_mb ?? null) ? $mem_mb : 0, // mem_mb
    is_numeric($concurrent ?? null) ? $concurrent : 0, // concurrent
    is_numeric($ttfb_js_ms ?? null) ? $ttfb_js_ms : 0, // ttfb_js_ms
    "'".$conn->real_escape_string($ua ?? '')."'", // ua
    "'".$conn->real_escape_string($tz ?? '')."'", // tz
    "'".$conn->real_escape_string($lang ?? '')."'", // lang
    "'".$conn->real_escape_string($bot_reason ?? '')."'", // bot_reason
    "'".$conn->real_escape_string($bot_raw ?? '')."'", // bot_raw
    'NOW()' // updated_at
];
$query = 'INSERT INTO `click` (`' . implode('`,`', $insert_fields) . '`) VALUES (' . implode(',', $insert_values) . ');';
if ($is_trace) $trace_data['insert_click_query'] = $query;
$result = $conn->query($query);
if ($is_trace) {
    $trace_data['insert_click_result'] = $result;
    $trace_data['insert_click_error'] = $conn->error;
}
$uid=$conn->insert_id;
if ($is_trace) $trace_data['uid'] = $uid;

if (!$result) {
    if ($is_trace) {
        $trace_data['insert_click_failed'] = true;
        $trace_data['insert_click_error_fatal'] = $conn->error;
        trace_exit($trace_data);
    } else {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo "ERROR: Failed to insert click into database\n";
        echo "SQL: $query\n";
        echo "MySQL error: " . $conn->error;
        exit;
    }
}

if ($payout>0) {
    $res3=file_get_contents('https://gaka.io/rtb/postback.php?cnv_id='.$uid.'&payout='.$payout);  
    if ($is_trace) $trace_data['postback'] = [
        'url' => 'https://gaka.io/rtb/postback.php?cnv_id='.$uid.'&payout='.$payout,
        'result' => $res3
    ];
}

//echo '<textarea>'.$query.'</textarea>';
//echo '<h2>'.$uid.'</h2>';

// Helper: get per-source JS percent (0..100). Fallback to previous behavior (100%) if not configured.
function get_source_js_percent($conn, $source_id, &$trace_data = null) {
    $default_percent = 100; // keep behavior unchanged if no per-source value
    $source_id = (int)$source_id;
    if ($source_id <= 0) return $default_percent;

    $sql = 'SELECT * FROM `source` WHERE `id` = '.$source_id.' LIMIT 1';
    if (is_array($trace_data)) $trace_data['js_percent_sql'] = $sql;
    $res = $conn->query($sql);
    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        if (is_array($trace_data)) $trace_data['js_percent_row'] = $row;
        // Direct column js_percent
        if (isset($row['js_percent'])) {
            $val = (int)$row['js_percent'];
            if ($val < 0) $val = 0;
            if ($val > 100) $val = 100;
            return $val;
        }
        // JSON config field (config or cfg)
        $cfgRaw = null;
        if (isset($row['config'])) $cfgRaw = $row['config'];
        elseif (isset($row['cfg'])) $cfgRaw = $row['cfg'];
        if ($cfgRaw) {
            $cfg = json_decode($cfgRaw, true);
            if (is_array($cfg) && isset($cfg['js_percent'])) {
                $val = (int)$cfg['js_percent'];
                if ($val < 0) $val = 0;
                if ($val > 100) $val = 100;
                return $val;
            }
        }
    }
    return $default_percent;
}

// Per-source routing to JS bridge
$__js_percent_for_source = get_source_js_percent($conn, $source_id, $trace_data);
$__route_to_js_bridge = (rand(1,100) <= $__js_percent_for_source);
if ($is_trace) $trace_data['js_bridge'] = [
    'js_percent' => $__js_percent_for_source,
    'route_to_js_bridge' => $__route_to_js_bridge
];

function trace_exit($trace_data) {
    echo "<pre>TRACE MODE\n";
    if (function_exists('json_encode')) {
        echo json_encode($trace_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    } else {
        print_r($trace_data);
    }
    echo "</pre>";
    exit;
}

if ($is_trace) {
    $trace_data['final_vars_post'] = [
        'offer_job_url'=>$offer_job_url, 'url_offer'=>isset($url_offer)?$url_offer:null, 'lp_active'=>isset($lp_active)?$lp_active:null, 'lp_url'=>isset($lp_url)?$lp_url:null, 'oid'=>isset($oid)?$oid:null, 'lp_id'=>isset($lp_id)?$lp_id:null, 'splitid'=>isset($splitid)?$splitid:null, 'camp_type'=>isset($camp_type)?$camp_type:null, 'camp_flag'=>isset($camp_flag)?$camp_flag:null, 'geo'=>isset($geo)?$geo:null, 'device'=>isset($device)?$device:null, 'isp'=>isset($isp)?$isp:null, 'browser'=>isset($browser)?$browser:null, 'id_job'=>isset($id_job)?$id_job:null, 'lead'=>isset($lead)?$lead:null, 'payout'=>isset($payout)?$payout:null, 'uid'=>isset($uid)?$uid:null
    ];
    // В trace-режиме insert в click должен происходить всегда, если есть cmpid
    if (!empty($_GET['cmpid']) && $can_insert) {
        // повторно выполнить insert, если не был выполнен ранее
        if (!$result) {
            $result = $conn->query($query);
            $trace_data['insert_click_query_trace'] = $query;
            $trace_data['insert_click_result_trace'] = $result;
            $trace_data['insert_click_error_trace'] = $conn->error;
            $uid = $conn->insert_id;
            $trace_data['uid_trace'] = $uid;
        }
    }
    trace_exit($trace_data);
}

if ($offer_job_url!="")
{
    $url_offer=$offer_job_url;
    $url_offer=str_replace('{CLICK_ID}',$uid,$url_offer);
    $url_offer=str_replace('{CMPID}',$_GET["cmpid"],$url_offer);
    $url_offer=str_replace('{ZONE}',$_GET['c1'],$url_offer);
    $url_offer=str_replace('{CPC}',$cpc,$url_offer);
    $url_offer=str_replace('{GEO}',$geo,$url_offer);

    if ($__route_to_js_bridge) {
        // $bridge не присваивался: header уходил с пустым Location и клик
        // на JS-мост терялся. Строка восстановлена по __click.php.
        $bridge = 'https://velvetflux.click/rtb/bot_bridge.php?click_id='.$uid.'&cmpid='.urlencode((string)$_GET["cmpid"]).'&src_id='.urlencode((string)$source_id).'&target='.rawurlencode($url_offer);
        if ($is_trace) {
            $trace_data['trace_steps'][] = [
                'step' => 'redirect_js_bridge',
                'condition' => '$__route_to_js_bridge==true',
                'bridge_url' => 'https://velvetflux.click/rtb/bot_bridge.php?click_id='.$uid.'&cmpid='.urlencode((string)$_GET["cmpid"]).'&src_id='.urlencode((string)$source_id).'&target='.rawurlencode($url_offer)
            ];
            trace_exit($trace_data);
        }
        header("Location: ".$bridge); exit();
    }
    if ($is_trace) {
        $trace_data['trace_steps'][] = [
            'step' => 'redirect_offer_url',
            'condition' => '$offer_job_url!=""',
            'url_offer' => $url_offer
        ];
        trace_exit($trace_data);
    }
    header("Location: ".$url_offer); exit();

}else
{
    if ($lp_active==0)
    {
        $url_offer=str_replace('{CLICK_ID}',$uid,$url_offer);
        $url_offer=str_replace('{CMPID}',$_GET["cmpid"],$url_offer);
        $url_offer=str_replace('{ZONE}',$_GET['c1'],$url_offer);
        $url_offer=str_replace('{CPC}',$cpc,$url_offer);
        $url_offer=str_replace('{GEO}',$geo,$url_offer);
        if ($__route_to_js_bridge) {
            $bridge = 'https://velvetflux.click/rtb/bot_bridge.php?click_id='.$uid.'&cmpid='.urlencode((string)$_GET["cmpid"]).'&src_id='.urlencode((string)$source_id).'&target='.rawurlencode($url_offer);
            if ($is_trace) {
                $trace_data['trace_steps'][] = [
                    'step' => 'redirect_js_bridge',
                    'condition' => '$__route_to_js_bridge==true (lp_active==0)',
                    'bridge_url' => 'https://velvetflux.click/rtb/bot_bridge.php?click_id='.$uid.'&cmpid='.urlencode((string)$_GET["cmpid"]).'&src_id='.urlencode((string)$source_id).'&target='.rawurlencode($url_offer)
                ];
                trace_exit($trace_data);
            }
            header("Location: ".$bridge); exit();
        }
        if ($is_trace) {
            $trace_data['trace_steps'][] = [
                'step' => 'redirect_offer_url',
                'condition' => '$lp_active==0',
                'url_offer' => $url_offer
            ];
            trace_exit($trace_data);
        }
        header("Location: ".$url_offer); exit();
    }elseif ($lp_active==1)
    {
        $lp_url.='?uid='.$uid.'&cid='.$_GET["cmpid"].'&oid='.$oid.'&click_id='.$uid.'&tt=1';
        if ($is_trace) {
            $trace_data['trace_steps'][] = [
                'step' => 'redirect_lp_url',
                'condition' => '$lp_active==1',
                'lp_url' => $lp_url
            ];
            trace_exit($trace_data);
        }
        header("Location: ".$lp_url); exit();
    }

}
