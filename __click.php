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
if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
    $ip = $_SERVER['HTTP_CLIENT_IP'];
} elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
} else {
    $ip = $_SERVER['REMOTE_ADDR'];
}


//ini_set('display_errors', 1); 
//ini_set('display_startup_errors', 1);
//error_reporting(E_ALL);

$referrer_domain="";
$referrer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
if (!empty($referrer)) {
    $parsedUrl = parse_url($referrer);
    $referrer_domain = isset($parsedUrl['host']) ? $parsedUrl['host'] : '';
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

include ('include_click.php'); 
 //var_dump ($array[]);
 

if (count($array)>1)
{
    
    $index_array=rand(0,count($array)-1);

}else
{
    $index_array=0;
}

//https://gaka.io/rtb/click_t.php?cmpid=1039&c1={987987}&c2={click_id}&c3=RU
//echo $index_array;
//===========================
//$temp_array=$array[0];
//var_dump ($temp_array);
$camp_flag=0;
$count_arr=0;
foreach ($array as $temp_array)
{
   if ($count_arr==$index_array)
   {
    //var_dump($temp_array);

    $url_offer=$temp_array['url_offer'];
    $cpc=$temp_array['cpc'];
    $source_id=$temp_array['source_id'];
    $lp_active=$temp_array['lp_active'];
    $lp_url=$temp_array['lp_url'];
    $oid=$temp_array['oid'];
    $lp_id=$temp_array['lp_id'];
    $splitid=$temp_array['splitid'];
    $camp_type=$temp_array['type'];
    $camp_flag=1;
    break;
   }
    $count_arr=$count_arr+1;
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
$geo="";
if ($source_id=="2")
{
    $cpc=$_GET['c4'];
    $cpc=$cpc+($cpc/7);
    $geo=$_GET['c3'];
    
}
if ($source_id=="1" AND $_GET['c4']!='{cpc}')
{
    $cpc=$_GET['c4'];
   // $cpc=$cpc+($cpc/10);
    $geo=$_GET['c3'];
}

if ($source_id=="23" AND $_GET['c4']!='{cpc}')
{
    $cpc=$_GET['c4'];
   // $cpc=$cpc+($cpc/10);
    $geo=$_GET['c3'];
}
if ($source_id=="21" AND $_GET['c4']!='{cpc}')
{
    //$cpc=$_GET['c4'];
   // $cpc=$cpc+($cpc/10);
    //$geo=$_GET['c3'];
}

if ($source_id=="11")
{
    if ($_GET['c4']>0) $cpc=$_GET['c4']/1000;
    $cpc=$cpc+($cpc/10);
}

if ($_GET['cmpid']==489 || $_GET['cmpid']==490)
{
    $cpc=0;
}

if ($source_id == "26") {
    // Заменяем запятую на точку и приводим к float
    $cpc=$_GET['c5'];
   // $cpc=$cpc+($cpc/10);
    $geo=$_GET['c3'];
}

if ($source_id == "24") {
    // Заменяем запятую на точку и приводим к float
    if ($_GET['c4']=="{cpc}") $cpc=0.0001;
    else $cpc=$_GET['c4'];
    //$cpc=$_GET['c5'];
   // $cpc=$cpc+($cpc/10);
    $geo=$_GET['c3'];
}

//https://gaka.io/rtb/click.php/?cmpid=947&c1={site_id}&c2={click_id}&c3={country_code}&c4={cpc}&c5={ad_id}&c3={country_code}&c4={cpc}&device={device}&isp={isp}&page_cat_id={page_cat_id}&browser={browser}
//INSERT INTO `job_sm` (`id`, `oid`, `pub`, `geo`, `device`, `browser`, `isp`) VALUES (NULL, '100', 'pub', 'geo', 'device', 'browser', 'isp');
$device="";
$isp="";
$browser="";
if ($_GET['platform']) $device=$_GET['platform'];
if ($_GET['isp']) $isp=$_GET['isp'];
if ($_GET['browser']) $browser=$_GET['browser'];
//if ($_GET['device']) $device=$_GET['device'];

$id_job=0;
$offer_job_url="";
//$query_ts = 'SELECT * FROM `job_sm` WHERE `oid`="'.$oid.'" AND `geo`="'.$geo.'" AND `device`="'.$device.'" AND `browser`="'.$browser.'"';
//$query_ts = 'SELECT * FROM `job_sm` WHERE `geo`="'.$geo.'" AND `device`="'.$device.'" AND `browser`="'.$browser.'" AND `isp`="'.$isp.'" AND `camp_id`="'.$_GET['cmpid'].'" AND `type`=1';
$flag_find_geo=0;
if ($camp_flag==0) 
{
    $camp_type=1;
    $geo=$_GET['c3'];
    //echo '['.$geo.']';
}

if ($camp_type==1)
{
    // --- Блок фильтрации по разрешённым офферам ---
    $allowed_offer_ids = [];
    if (isset($_GET['cmpid']) && intval($_GET['cmpid']) > 0) {
        $q_allowed = 'SELECT offer_id FROM camp_offer_rotate WHERE camp_id = '.intval($_GET['cmpid']);
        $r_allowed = $conn->query($q_allowed);
        if ($r_allowed && $r_allowed->num_rows > 0) {
            while ($row = $r_allowed->fetch_assoc()) {
                $allowed_offer_ids[] = intval($row['offer_id']);
            }
        }
    }
    $count_epm=0;
    if (count($allowed_offer_ids) > 0) {
        $query_ts999 = 'SELECT * FROM `ecp_geo_offer_volume` WHERE `cc`="'.$geo.'" AND `ecpm`>0 AND offer_id IN ('.implode(',', $allowed_offer_ids).') order by `ecpm` desc LIMIT 10';
    } else {
        $query_ts999 = 'SELECT * FROM `ecp_geo_offer_volume` WHERE `cc`="'.$geo.'" AND `ecpm`>0 order by `ecpm` desc LIMIT 10';
    }
    $result88 = $conn->query($query_ts999);
    if ($result88->num_rows > 0) while($line658787 = $result88->fetch_assoc())
    {
       
        //echo '<h1>'.$line658787['ecpm'].'</h1>';
        if ($count_epm==0)
        {
            $flag_find_geo=1;
            $best_id=$line658787['job_id'];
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
        // 20% шанс тестировать офферы
       
            $count_epm = 0;
            $flag_find_geo = 0;
            
            // Выбираем топ-10 офферов по ecpm для данного гео
            $query_ts999 = 'SELECT * FROM `ecp_geo_offer_volume` WHERE `cc` = "' . $geo . '" ORDER BY `ecpm` DESC LIMIT 10';
            $result88 = $conn->query($query_ts999);
            
            if ($result88->num_rows > 0) {
                while ($line658787 = $result88->fetch_assoc()) {
                    if ($count_epm == 0) {
                        $flag_find_geo = 1;
                        $best_id = $line658787['job_id'];
                    }
                    $count_epm++;
                }
            }
            $query_ts = 'SELECT * FROM `job_sm` WHERE id="'.$best_id.'" AND ban=0 ORDER BY `epm` desc';
            $result_ts = $conn->query($query_ts);
            $count=0;
            $flag_offer_in_camp=0;
            if ($result_ts->num_rows > 0) while($line654_ts = $result_ts->fetch_assoc()) 
            {

                $num_fields = $result_ts->num_rows;
                //echo '<h2>$best_id=['.$line654_ts['id'].']</h2>';
                if ($count==0)
                {
                    
                    $id_job=$line654_ts['id'];
                    $oid=$line654_ts['oid'];
                    $query_bl777 = 'SELECT * FROM `offer` WHERE `id` = "'.$oid.'"';
                    $result_bl77 = $conn->query($query_bl777);
                    if ($result_bl77->num_rows > 0) while($line_bl77 = $result_bl77->fetch_assoc())
                    {
                        $offer_job_url=$line_bl77['url'];
                        
                    }
                    $query_bl7772 = 'SELECT * FROM `split_offer` WHERE `camp_id` = "'.$_GET['cmpid'].'" AND offer_id="'.$oid.'"';
                    $result_bl772 = $conn->query($query_bl7772);
                    if ($result_bl772->num_rows > 0) while($line_bl772 = $result_bl772->fetch_assoc()) 
                    {
                        $flag_offer_in_camp=1;

                    
                        $query_lp = 'SELECT * FROM `split_offer_to_lp` WHERE `split_id` = '.$$line_bl772['id'].' ORDER BY `id` DESC';
                        $result_lp = $conn->query($query_lp);
                        if ($result_lp->num_rows > 0) while($line654_lp = $result_lp->fetch_assoc()) 
                        {
                            $splitid=$line654_lp['id'];
                        }
                    }
                    if ($flag_offer_in_camp==0)
                    {
                        $query2='INSERT INTO `split_offer` (`id`, `camp_id`, `offer_id`, `split_pecent`) VALUES 
                            (NULL, "'.$_GET['cmpid'].'", "'.$oid.'", "1");';
                        $result2 = $conn->query($query2);
                        //echo '<b>INSERT = '.$result2.'</b><br>';
                        $spliii=$conn->insert_id;
                        //=======================
                        $query2='INSERT INTO `split_offer_to_lp` (`id`, `split_id`, `lp_id`, `PECENT`) 
                        VALUES (NULL, "'.$spliii.'", "0", "1");';
                        $result2 = $conn->query($query2);
                        //echo '<b>INSERT = '.$result2.'</b><br>';
                        $splitid=$conn->insert_id;
                    }
                }
                $count=$count+1;


            }



    }
    

}
if ($camp_type==2)
{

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


//echo '<h2>$id_job=['.$id_job.']</h2>';
//echo '<h2>$oid=['.$oid.']</h2>';
$lead=0;
$payout=0;
if ($oid==56)
{
    $lead=1;
    //$payout=0.00025;
    $query_ts5666 = 'SELECT * FROM `kadam_data` WHERE `region_code` = "'.$geo.'"';
    $result_ts55 = $conn->query($query_ts5666);

    if ($result_ts55->num_rows > 0) while($line654_ts66 = $result_ts55->fetch_assoc()) 
    {
        $payout=$line654_ts66['block_cpm']/1000;
    }

}

$query = 'INSERT INTO `click` (`id`, `ip`, `token1`, `token2`, `token3`, `token4`, `token5`, `cpc`, `lead`, `rev`, `geo`, `source_id`, `camp_id`, `click_time`,`lp_id`,`lp_view`,`oid`,`splitid`,`lead2`,`lead3`,`lead4`,`reff_domain`,`device_type`,`browser`,`type_connect`,`id_job`,`full_reff`,`user_agent`,`cookies_enabled`,`is_iframe`,`screen_orientation`,`hardware_concurrency`,`device_memory`,`gpu`,`mouse_move`,`time_on_page`, `sampled_5`, `bot_flag`, `bot_score`,`js_present`,`iframe_flag`,`vis_hidden`,`webdriver`,`plugins`,`mem_mb`,`concurrent`,`ttfb_js_ms`,`ua`,`tz`,`lang`,`bot_reason`,`bot_raw`,`updated_at`)
VALUES (NULL, "'.$ip.'", "'.$_GET['c1'].'", "'.$_GET['c2'].'", "'.$_GET['c3'].'", "'.$_GET['c4'].'", "'.$_GET['c5'].'", "'.$cpc.'", "'.$lead.'", "'.$payout.'", "'.$geo.'", "'.$source_id.'", "'.$_GET['cmpid'].'", NOW(), "'.$lp_id.'","0","'.$oid.'","'.$splitid.'","0","0","0","'.$referrer_domain.'","'.$device.'","'.$browser.'","'.$isp.'","'.$id_job.'","'.$referrer.'","0","0","0","0","0","0","0","0","0","0","0","0","0","0","0","0","0","0","0","0","0","0","0","0","0",NOW());';
//echo '<textarea>'.$query.'</textarea>';
$result = $conn->query($query);

$uid=$conn->insert_id;

if ($payout>0) $res3=file_get_contents('https://gaka.io/rtb/postback.php?cnv_id='.$uid.'&payout='.$payout);  

//echo '<textarea>'.$query.'</textarea>';
//echo '<h2>'.$uid.'</h2>';

// Helper: get per-source JS percent (0..100). Fallback to previous behavior (100%) if not configured.
function get_source_js_percent($conn, $source_id) {
    $default_percent = 100; // keep behavior unchanged if no per-source value
    $source_id = (int)$source_id;
    if ($source_id <= 0) return $default_percent;

    $sql = 'SELECT * FROM `source` WHERE `id` = '.$source_id.' LIMIT 1';
    $res = $conn->query($sql);
    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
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
$__js_percent_for_source = get_source_js_percent($conn, $source_id);
$__route_to_js_bridge = (rand(1,100) <= $__js_percent_for_source);

if ($offer_job_url!="")
{
    $url_offer=$offer_job_url;
    $url_offer=str_replace('{CLICK_ID}',$uid,$url_offer);
    $url_offer=str_replace('{CMPID}',$_GET["cmpid"],$url_offer);
    $url_offer=str_replace('{ZONE}',$_GET['c1'],$url_offer);
    $url_offer=str_replace('{CPC}',$cpc,$url_offer);
    $url_offer=str_replace('{GEO}',$geo,$url_offer);

    if ($__route_to_js_bridge) {
        $bridge = 'https://velvetflux.click/rtb/bot_bridge.php?click_id='.$uid.'&cmpid='.urlencode((string)$_GET["cmpid"]).'&src_id='.urlencode((string)$source_id).'&target='.rawurlencode($url_offer);
        header("Location: ".$bridge); exit();
    }
    
    header("Location: ".$url_offer); exit();

}else
{
    

    if ($lp_active==0)
    {
        //echo '<h2>$lp_active==0</h2>';
        //$url_offer=$offer_job_url;
        //https://bainushe.com/link?z=3879511&var={SOURCE_ID}&ymid={CLICK_ID}
        $url_offer=str_replace('{CLICK_ID}',$uid,$url_offer);
        $url_offer=str_replace('{CMPID}',$_GET["cmpid"],$url_offer);
        $url_offer=str_replace('{ZONE}',$_GET['c1'],$url_offer);
        $url_offer=str_replace('{CPC}',$cpc,$url_offer);
        $url_offer=str_replace('{GEO}',$geo,$url_offer);
        //echo '<h2>'.$url_offer.'</h2>';
        if ($__route_to_js_bridge) {
            $bridge = 'https://velvetflux.click/rtb/bot_bridge.php?click_id='.$uid.'&cmpid='.urlencode((string)$_GET["cmpid"]).'&src_id='.urlencode((string)$source_id).'&target='.rawurlencode($url_offer);
            header("Location: ".$bridge); exit();
        }
        header("Location: ".$url_offer); exit();
    }elseif ($lp_active==1)
    {
        //$url_offer=$offer_job_url;
        //echo '<h2>'.$url_offer.'</h2>';
        $lp_url.='?uid='.$uid.'&cid='.$_GET["cmpid"].'&oid='.$oid.'&click_id='.$uid.'&tt=1';
        header("Location: ".$lp_url); exit();
    }

}
