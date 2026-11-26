<?php
//ini_set('display_errors', 1); 
//ini_set('display_startup_errors', 1);
//error_reporting(E_ALL);

echo '<h4>============= УПРАВЛЕНИЕ У МОДУЛЯ 19 =================</h4>';
echo '<h4>============= КАДАМ ПОПС CPC =================</h4>';
echo 'Переменные окружения<br>';
echo '$task_id='.$task_id.'<br>';
echo '$camp_id='.$camp_id.'<br>';
echo '$v1='.$v1.'<br>';
echo '$v2='.$v2.'<br>';
echo '$v3='.$v3.'<br>';
echo '$offer_id='.$offer_id.'<br>';
echo '$source_id='.$source_id.'<br>';
echo '$source_camp='.$source_camp.'<br>';
echo '$payout='.$payout.'<br>';
//$start_time = microtime(true);
//$payout=$payout;

// Start Measuring Time
$start = microtime( true );


// End Measuring Time
//$end_time = hrtime(true);


$date_from=date('Y-m-d', strtotime("-4 day"));
$date_from.=' 00:00:00';
$date_to=date('Y-m-d', time());
$date_to.=' 23:59:00';




echo '<h1>ШАГ ЗАКУПКИ '.$v1.'</h1>';
echo '<h1>V2 '.$v2.'</h1>';

?>
<table class="table table-striped table-sm">
<thead>
        <tr>
        <th>BL</th>
            <th>Camp</th>
            <th>Click</th>
            <th>CR</th>
            <th>CTR</th>
            <th>CPM</th>
            <th>EPM</th>
            <th>Leads</th>
            <th>Cost</th>
            <th>Rev $</th>
            <th>Proff</th>
            <th>ROI</th>
        </tr>
    </thead>
    <tbody>
        <?
$log_pubs_count=0;
$log_bl_count=0;

$arr_source = '';
$arr_trial_source = '';
$arr_install_source = '';
$arr_cr_source = '';

// $date_7 = strtotime(date("Y-m-d", strtotime("-7 day")));
$total_trial=0;
$total_api=0;
$total_active=0;
$total_paycount=0;
$total_waitpaycount=0;
$total_trial_cancel=0;
$bl1_pub="";
$count_lead_good_pub=0;
$count_lead_good_click=0;
$count_lead_good_rev=0;

$total_click=0;
$total_lead=0;
$total_cost=0;
$total_rev=0;
$test_step1_status=0;



$query = 'SELECT * FROM `campaings` WHERE id='.$camp_id;

$result = $conn->query($query);
if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
{
    echo '<h1>'.$line654['name'].'</h1>';
}

$query = 'SELECT token1, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(CASE WHEN lp_view= 1 THEN 1 ELSE 0 END) as lp_view_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" AND `camp_id`="'.$camp_id.'"GROUP BY `token1`  HAVING click_count>50 order by `click_count` desc';

$result = $conn->query($query);
if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
{
    
    $log_pubs_count=$log_pubs_count+1;
    $bl=0;

    if ($line654['cost_sum']>0 AND $line654['rev_sum']>0) $roi=round((($line654['rev_sum']-$line654['cost_sum'])/$line654['cost_sum'])*100,1);
    else $roi=-100;

$ctr=round((($line654['lp_view_sum']/$line654['click_count'])*100),2);
$cpm=round(($line654['cost_sum']/$line654['click_count'])*1000,3);
$epm=round(($line654['rev_sum']/$line654['click_count'])*1000,3);
$cr=round((($line654['lead_sum']/$line654['click_count'])*100),2);
$total_click=$total_click+$line654['click_count'];
$total_lead=$total_lead+$line654['lead_sum'];
$total_cost=$total_cost+$line654['cost_sum'];
$total_rev=$total_rev+$line654['rev_sum'];

if ($line654['lead_sum']>0 AND $roi>-40 AND $line654['click_count']>30) 
{
    $count_lead_good_pub=$count_lead_good_pub+$line654['lead_sum'];
    $count_lead_good_click=$count_lead_good_click+$line654['click_count'];
    $count_lead_good_rev=$count_lead_good_rev+$line654['rev_sum'];
}

if ($roi>0 AND $cr>80) // Амнистия для пабов
    {
        $query_bl = 'SELECT * FROM `black_list_ts` WHERE `pub_name` = "'.$line654['token1'].'" AND `camp_id`="'.$camp_id.'"';
        $result_bl = $conn->query($query_bl);
        if ($result_bl->num_rows > 0) while($line_bl = $result_bl->fetch_assoc()) 
        {
            $query2 = 'DELETE FROM `black_list_ts` WHERE id='.$line_bl['id'];
            $result2 = $conn->query($query2);
        }
    }
if (($line654['click_count']>50 AND $roi<0) OR ($line654['click_count']>100 AND $cr<70))
    {
        /*
        $query277='DELETE FROM `click` WHERE `camp_id`="'.$camp_id.'" AND `token1`="'.$line654['token1'].'"';
		$result2 = $conn->query($query277);*/
		echo '<h1>DEL TOKEN = '.$result2.'</h1>';
        $button_bl='<b>ADD_BL</b>';
        $flag_pub=0;
        $query_bl = 'SELECT * FROM `black_list_ts` WHERE `pub_name` = "'.$line654['token1'].'" AND `camp_id`="'.$camp_id.'"';
        $result_bl = $conn->query($query_bl);
        if ($result_bl->num_rows > 0) while($line_bl = $result_bl->fetch_assoc()) 
        {
            $flag_pub=1;
        }
        if ($flag_pub==0)
        {
            $log_bl_count=$log_bl_count+1;
            $query2 = 'INSERT INTO `black_list_ts` (`id`, `pub_name`, `source_id`, `camp_id`, `status_api`) 
            VALUES (NULL, "'.$line654['token1'].'", "'.$source_id.'", "'.$camp_id.'", "0");';
            $result2 = $conn->query($query2);
            $button_bl.=$result2;
        }
    }else
    {
        $button_bl='';
    }
    $diff = sprintf( '%.6f sec.', microtime( true ) - $start );
echo "<h1>Время выполнения: $diff </h1>"; // Время выполнения: 0.000014 sec.

if ($roi>=0 && $roi<=20) $bg_color='f4ffed';
if ($roi>20 && $roi<=50) $bg_color='deffc9';
if ($roi>50) $bg_color='c4fca2';

if ($roi>-30 && $roi<0) $bg_color='faf2f2';
if ($roi>-50 && $roi<-30) $bg_color='ffdede';
if ($roi<-50) $bg_color='faa7a7';

$prof=round($line654['rev_sum']-$line654['cost_sum'],2);
echo '<tr style="background-color: #'.$bg_color.' !important;">
<td>'.$button_bl.'</td>
<td>'.$line654['token1'].'</td>
<td>'.$line654['click_count'].'</td>
<td>'.$cr.'</td>
<td>'.$ctr.'</td>
<td>'.$cpm.'</td>
<td>'.$epm.'</td>
<td>'.$line654['lead_sum'].'</td>
<td>'.round($line654['cost_sum'],3).'</td>
<td>'.round($line654['rev_sum'],3).'</td>
<td>'.$prof.'</td>
<td>'.$roi.'%</td>
</tr>';
 }
    $epm=round(($count_lead_good_rev/$count_lead_good_click)*1000,3);
    $source_epm=round(($epm/100)*70,2);
    echo '$source_epm='.$source_epm.'<br>';
    echo '$epm='.$epm.'<br>';
    echo '$epm='.$epm.'<br>';
    echo '$roi='.$roi.'<br>';
    echo '$proff='.$total_rev-$total_cost.'<br>';
 
 $flag_need_update=0;
 $query_bl = 'SELECT * FROM `black_list_ts` WHERE `camp_id` = '.$camp_id;
 echo '<textarea>'.$query_bl.'</textarea>';
 $result_bl = $conn->query($query_bl); 
 $where_bl=array();
 if ($result_bl->num_rows > 0) while($line6_bl = $result_bl->fetch_assoc()) 
 {
     $count_list=$count_list+1;
    // echo 'PUB='.$line6_bl['pub_name'].'<br>';
    
     if ($line6_bl['pub_name']!='{zoneid}') 
     {
        // echo '<h1>ZONE='.$line6_bl['pub_name'].'</h1>';
     if ($line6_bl['status_api']==0) $flag_need_update=1;
     array_push($where_bl,$line6_bl['pub_name']);
     //if ($where_bl=='{"zone":[') $where_bl.='"'.$line6_bl['pub_name'].'"';
     //else $where_bl.=',"'.$line6_bl['pub_name'].'"';
     //$where_bl
     if ($line6_bl['status_api']=='0')
     {
         $query2 = 'UPDATE `black_list_ts` SET `status_api` = "1" WHERE `black_list_ts`.`id` = '.$line6_bl['id'].';';
         $result2 = $conn->query($query2);
     }
     }else{
         echo '<b>ZONE='.$line6_bl['pub_name'].'</b><br>';
     }
 }


$diff = sprintf( '%.6f sec.', microtime( true ) - $start );
echo "<h1>Время выполнения: $diff </h1>"; // Время выполнения: 0.000014 sec.
//=================================================================


$date_from_yest=date('Y-m-d', time());
$date_from_yest.=' 00:00:00';
$query = 'SELECT COUNT(*) as click_count FROM `click` WHERE `camp_id`="'.$camp_id.'"';

$result = $conn->query($query);
if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
{
    $total_count_for_geo=$line654['click_count'];
}

//------------------------------
function check_profit_geo($c_geo,$conn,$camp_id)
{

    $query = 'SELECT CURRENT_TIMESTAMP;';
    $result = $conn->query($query);
    if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
    {
        $result_return=$line654['CURRENT_TIMESTAMP'];
    }
    $date_hour=date('Y-m-d H',  strtotime($result_return));
    //$date_from=date('Y-m-d H',  strtotime("-0 hour"));
    $date_from=$date_hour.':00:00';

    //$date_to=date('Y-m-d H', strtotime("-0 hour"));
    $date_to=$date_hour.':59:00';
    $query = 'SELECT geo, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(CASE WHEN lp_view= 1 THEN 1 ELSE 0 END) as lp_view_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "'.$date_from.'" AND `camp_id`="'.$camp_id.'" AND `geo`="'.$c_geo.'" GROUP BY `geo`  HAVING click_count>0 order by `click_count` desc';

    $flag_t=0;
    $result = $conn->query($query);
    if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
    {
        //$total_count_for_geo=$line654['click_count'];
        if ($line654['click_count']>100)
        {
            if ($line654['cost_sum']>0 AND $line654['rev_sum']>0) $roi=round((($line654['rev_sum']-$line654['cost_sum'])/$line654['cost_sum'])*100,1);
            else $roi=-100;
            if ($roi<-60)
            {
                $flag_t=1;

                echo '<h1>FLAG MINUSSSSSS</h1>';
            }
        }
    }
    $diff = sprintf( '%.6f sec.', microtime( true ) - $start );
    echo "<h1>Время выполнения: $diff </h1>"; // Время выполнения: 0.000014 sec.
    return $flag_t;

}

$geo_minus = [];
$count_minus=0;
$count_profit=0;
$roi=0;

    $date_from_yest=date('Y-m-d', strtotime("-0 day"));
    $date_from_yest.=' 00:00:00';
    $query = 'SELECT geo, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(CASE WHEN lp_view= 1 THEN 1 ELSE 0 END) as lp_view_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "'.$date_from_yest.'" GROUP BY `geo`  HAVING click_count>0 order by `click_count` desc';

    
    $result = $conn->query($query);
    if ($line654['cost_sum']>0 AND $line654['rev_sum']>0) $roi=round((($line654['rev_sum']-$line654['cost_sum'])/$line654['cost_sum'])*100,1);
    else $roi=-100;
    if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
    {
        //$total_count_for_geo=$line654['click_count'];
        $profit= $line654['rev_sum']-$line654['cost_sum'];
        if ($line654['click_count']>200 AND $profit<0)
        {

            $count_minus=$count_minus+1;
            $count_profit=$count_profit+$profit;
            //$epc_r=round(($line654['rev_sum']/$line654['click_count']),5);
            $geo_minus[$line654['geo']]=1;
            //echo '<h1>$geo_minus='.$line654['geo'].'</h1>';
            //$geo_epc=
        }
    }
    echo '<h1>MNUS COUNT = '.$count_minus.'</h1>';
    echo '<h1>count_profit  = '.$count_profit.'</h1>';
   // var_dump($geo_epm);







/*
    $query = 'SELECT CURRENT_TIMESTAMP;';
    $result = $conn->query($query);
    if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
    {
        $result_return=$line654['CURRENT_TIMESTAMP'];
    }
    $date_hour=date('Y-m-d H',  strtotime($result_return));
    //$date_from=date('Y-m-d H',  strtotime("-0 hour"));
    $date_from=$date_hour.':00:00';

    //$date_to=date('Y-m-d H', strtotime("-0 hour"));
    $date_to=$date_hour.':59:00';
    $query = 'SELECT geo, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(CASE WHEN lp_view= 1 THEN 1 ELSE 0 END) as lp_view_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "'.$date_from.'" AND `camp_id`="'.$camp_id.'" GROUP BY `geo`  HAVING click_count>0 order by `click_count` desc';

    $epc_r=0;
    $result = $conn->query($query);
    if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
    {
        //$total_count_for_geo=$line654['click_count'];
        if ($line654['click_count']>10)
        {
            $epc_r=round(($line654['rev_sum']/$line654['click_count']),5);
            $geo_epm[$line654['geo']]=$epc_r;
            //echo '<h1>$epc_r='.$epc_r.'</h1>';
            //$geo_epc=
        }
    }
    var_dump($geo_epm);

*/

$countryBids = [];
$countryBids_skip = [];

// Собираем EPM из базы (сутки/max_ecpm) в массив
$geo_epm_db = [];
$geo_volume = [];
$geo_country = [];
$query7777 = 'SELECT `cc`,`country`, count(*) as potok, MAX(ecpm) AS max_ecpm, SUM(`volume`) as all_clicl, SUM(`rev`) as all_rev FROM `ecp_geo_offer_volume` WHERE `volume`>1 GROUP BY `cc` ORDER BY `volume` DESC';
$result777 = $conn->query($query7777);

if ($result777 && $result777->num_rows > 0) {
    while($line = $result777->fetch_assoc()) {
        $geo_epm_db[$line['cc']] = $line['max_ecpm'];
        $geo_volume[$line['cc']] = $line['all_clicl'];
        $geo_country[$line['cc']] = $line['country'];
    }
}

// EPM за 20 минут по geo (по кликам, не по базе!)
$geo_epm_20min = [];
$query_time = 'SELECT CURRENT_TIMESTAMP as tnow';
$res_time = $conn->query($query_time);
$now = $res_time && $res_time->num_rows ? $res_time->fetch_assoc()['tnow'] : date('Y-m-d H:i:s');
$date_to_20min = date('Y-m-d H:i:s', strtotime($now));
$date_from_20min = date('Y-m-d H:i:s', strtotime($now) - 60*60);
$q20 = 'SELECT geo, SUM(rev) as rev_sum, COUNT(*) as click_count FROM `click` WHERE click_time >= "'.$date_from_20min.'" AND click_time <= "'.$date_to_20min.'" AND `camp_id`="'.$camp_id.'" GROUP BY geo';
$r20 = $conn->query($q20);
if ($r20 && $r20->num_rows > 0) while($l = $r20->fetch_assoc()) {
    $geo_epm_20min[$l['geo']] = ($l['click_count'] > 0) ? round($l['rev_sum'] / $l['click_count'] * 1000, 3) : 0;
}
var_dump($geo_epm_20min);

// ============== UI СТИЛИ ==============
echo '<style>
    table { border-collapse: collapse; min-width:970px; margin:12px 0; font-size:14px;}
    th, td { border: 1px solid #d2d2d2; padding: 4px 9px; text-align: center;}
    th { background: #f2f2f2; }
    .roi_pos { background: #eaffea; color: #197e1f; font-weight:bold; }
    .roi_neg { background: #ffeaea; color: #c9302c; font-weight:bold; }
    .status_ok { background: #eaf4ff; color: #1970c1; font-weight:bold;}
    .status_skip { background: #f7f7f7; color: #aaaaaa; font-style:italic;}
    .status_block { background: #ffe8ae; color:#8f6c00; }
    .cpm_epm { font-weight:bold;}
    .epm_high { background:#eaffeb;}
    .epm_low { background:#ffeaea;}
    .cell_min { color:#cccccc; }
</style>';

// ========== ОСНОВНАЯ ТАБЛИЦА (по кликам) ===========
echo '<h3>Таблица по кликам (основной цикл, для расчёта и ставок по странам):</h3>';
echo '<table>
<tr>
    <th>GEO</th>
    <th>Kadam ID</th>
    <th>Clicks</th>
    <th>CTR (%)</th>
    <th>CR (%)</th>
    <th>CPM ($)</th>
    <th>EPM 60min ($)</th>
    <th>EPM в базе ($)</th>
    <th><b>EPM min</b> ($)</th>
    <th>ROI (%)</th>
    <th>Bid ($)</th>
    <th>Status</th>
</tr>';

$date_from_yest = date('Y-m-d').' 00:00:00';
$query = 'SELECT geo, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(CASE WHEN lp_view= 1 THEN 1 ELSE 0 END) as lp_view_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "'.$date_from_yest.'" AND `camp_id`="'.$camp_id.'" GROUP BY `geo` HAVING click_count>0 ORDER BY `click_count` DESC';

$result = $conn->query($query);
if ($result && $result->num_rows > 0) while($line = $result->fetch_assoc()) 
{
    $bid=0;
    $geo = $line['geo'];
    $ctr=round((($line['lp_view_sum']/$line['click_count'])*100),2);
    $cr=round((($line['lead_sum']/$line['click_count'])*100),2);
    $cpm=round(($line['cost_sum']/$line['click_count'])*1000,3);
    $epm_clicks=round(($line['rev_sum']/$line['click_count'])*1000,3);

    $epm_db = $geo_epm_db[$geo] ?? 0;
    $epm_20 = $geo_epm_20min[$geo] ?? 0;
    // Берём минимум из двух (0 если обе 0)
    $epm_min = ($epm_20 > 0 && $epm_db > 0) ? min($epm_20, $epm_db) : max($epm_20, $epm_db);

    if ($line['cost_sum']>0 AND $line['rev_sum']>0) $roi=round((($line['rev_sum']-$line['cost_sum'])/$line['cost_sum'])*100,1);
    else $roi=-100;

    $query88 = 'SELECT * FROM `kadam_geolist` WHERE `cc` = "'.$geo.'"';
    $result777 = $conn->query($query88);
    $kadam_id = 0;
    if ($result777 && $result777->num_rows > 0) while($k = $result777->fetch_assoc()) $kadam_id=$k['kadam_id'];

    // ========== BID — использует именно EPM min! =========
    $bid = 0; $status = 'OK';
    $skip_geo=0;

/*
    if ($roi > 100)      $bid = round(($epm_min*0.4)/1000,5);
    elseif ($roi <= 100 and $roi > 30) $bid = round(($cpm - $cpm*0.1)/1000, 5);
    elseif ($roi < 0 AND $line['click_count'] > 300) {
        if ($epm_min > 0.2) $bid = round($epm_min/2, 5);
        else { $skip_geo=1; $bid = 0.0001; $status = 'SKIP'; }
    } else {
        $bid = round(($cpm - $cpm*0.1)/1000, 5);
        if ($bid < 0.0001) $bid = 0.0001;
    }*/
    $epc=round($epm_clicks/1000,5);
    $epm_min=round($epm_min/1000,5);



    if ($epm_min > 0) {
    // EPM min – это доход на 1000 кликов, ROI 100% = полставки (50%)
        $bid = round($epm_min/2.3, 5);
        $status = 'OK';
    } else {
    // Нет EPM – ставим минимальную ставку и пропускаем
        $bid = 0.0001;
        $status = 'SKIP';
        $skip_geo = 1;
    }
    echo '<h3>$bid='.$bid.'</h3>';




    if ($epm_min < 0.00015 && $epm_min > 0) { $skip_geo=1; $bid = 0.0001; $status = 'SKIP'; }
    if (isset($geo_minus[$geo]) && $geo_minus[$geo]==1) { $skip_geo=1; $status = 'SKIP'; }

    if($kadam_id>0 && !$skip_geo)
    {
        //if ($bid > 0.002) $bid = 0.002;
        //$epc=$epm_clicks/1000;
        //if ($bid > $epc) $bid = $epc/2;
        //echo 
        echo '<h3>$bid='.$bid.'</h3>';
        if ($bid+0.00001 >=  $epm_min/2.3 && $epm_min>0) 
        {
            $bid = round($epm_min/2.3, 5);
            echo '<h2>$bid >  $epm_min/2 && $epm_min>0<h2>';
            echo '<h3>$epm_min='.$epm_min.'</h3>';
            echo '<h3>$epc='.$epc.'</h3>';
            echo '<h3>$bid='.$bid.'</h3>';
            echo '<hr>';
        }
        else 
        {
            echo '<h2>ELSE $bid >  $epm_min/2 && $epm_min>0<h2>';
            $bid = round($epc/2.3, 5);
            echo '<h3>$epm_min='.$epm_min.'</h3>';
            echo '<h3>$epc='.$epc.'</h3>';
            echo '<h3>$bid='.$bid.'</h3>';
            echo '<hr>';
        }
        //$countryBids[$kadam_id] = ['bid' => $bid, 'leadCost' => 0.01];
        if ($bid>0.0015)
        { 
            $bid=0.0015;
        }
        $countryBids[$kadam_id] = ['bid' => $bid, 'leadCost' => 0.01];
    } else if ($kadam_id>0 && $skip_geo) {
        $countryBids_skip[$kadam_id] = ['bid' => 0.0001, 'leadCost' => 0.01];
    }

    $roi_class = ($roi < 0) ? 'roi_neg' : 'roi_pos';
    $epm_20_class = ($epm_20 > 0.2) ? 'epm_high' : 'epm_low';
    $epm_db_class = ($epm_db > 0.2) ? 'epm_high' : 'epm_low';
    $epm_min_class = ($epm_min > 0.2) ? 'epm_high' : 'epm_low';
    $status_class = ($status=='OK' ? 'status_ok' : ($status=='BLOCK'?'status_block':'status_skip'));

    echo '<tr>
        <td>'.$geo.'</td>
        <td>'.$kadam_id.'</td>
        <td>'.$line['click_count'].'</td>
        <td>'.$ctr.'</td>
        <td>'.$cr.'</td>
        <td class="cpm_epm">'.$cpm.'</td>
        <td class="cpm_epm '.$epm_20_class.'">'.$epm_20.'</td>
        <td class="cpm_epm '.$epm_db_class.'">'.$epm_db.'</td>
        <td class="cpm_epm '.$epm_min_class.'">'.$epm_min.'</td>
        <td class="'.$roi_class.'">'.$roi.'</td>
        <td>'.($bid !== '-' ? $bid : '-').'</td>
        <td class="'.$status_class.'">'.$status.'</td>
    </tr>';
}
echo '</table>';


// ======= ТАБЛИЦА ДОЗАКУПОВ (ecp_geo_offer_volume без ставок) =======

//$query7777 = 'SELECT `cc`,`country`, count(*) as potok, SUM(`volume`) as all_clicl,  SUM(`rev`) as all_rev FROM `ecp_geo_offer_volume` where `volume`>0 GROUP BY `cc` order by `volume` desc';
$query7777 = 'SELECT `cc`,`country`, count(*) as potok,MAX(ecpm) AS max_ecpm, SUM(`volume`) as all_clicl,  SUM(`rev`) as all_rev FROM `ecp_geo_offer_volume` where `volume`>1 GROUP BY `cc` order by `volume` desc';
echo '<textarea>'.$query7777.'</textarea>';
$result777 = $conn->query($query7777);
echo '<h3>Таблица по кликам (основной цикл, для расчёта и ставок по странам):</h3>';
echo '<table>
<tr>
    <th>GEO</th>
    <th>Kadam ID</th>
    <th>Clicks</th>
    <th>CTR (%)</th>
    <th>CR (%)</th>
    <th>CPM ($)</th>
    <th>EPM 20min ($)</th>
    <th>EPM в базе ($)</th>
    <th><b>EPM min</b> ($)</th>
    <th>ROI (%)</th>
    <th>Bid ($)</th>
    <th>Status</th>
</tr>';
if ($result777->num_rows > 0) while($line65488 = $result777->fetch_assoc()) 
{

    
    //echo '<b>'.$line65488['id'].' EPM='.$line65488['max_ecpm'].' potok='.$line65488['max_ecpm'].'</b><br>';
    //$epm = round(($line65488['all_rev'] / $line65488['all_clicl']) * 1000, 3);    
    if ($line65488['max_ecpm']>0.15 AND $line65488['all_clicl']>0)
    {
            //==================
            $kadam_id=0;

            $query889999 = 'SELECT * FROM `kadam_geolist` WHERE `cc` = "'.$line65488['cc'].'"';
            $result7778888 = $conn->query($query889999);
            if ($result7778888->num_rows > 0) while($line654887777 = $result7778888->fetch_assoc()) 
            {
                $kadam_id=$line654887777['kadam_id'];
            }
            
            if (!isset($countryBids[$kadam_id]) AND !isset($countryBids_skip[$kadam_id])  AND $kadam_id>0)
            {
                $out_push_cpc=round(($line65488['max_ecpm']/2.3)/1000,5);
                //if ($out_push_cpc>0.003) $out_push_cpc=0.003;
                //if ($out_push_cpc<0.0001) $out_push_cpc=0.0001;
                if ($out_push_cpc>0.001)
                { 
                    $out_push_cpc=0.001;
                }

                $countryBids[$kadam_id] = ['bid' => $out_push_cpc, 'leadCost' => 0.01];
                //echo '<b>ADD PLUS GEO='.$line65488['cc'].' OUT_EPM='.$out_push_cpc.' </b><br>';
                $date_from_yest = date('Y-m-d').' 00:00:00';


                echo '<tr>
                    <td>'.$line65488['cc'].'</td>
                    <td>'.$kadam_id.'</td>
                    <td>-</td>
                    <td>-</td>
                    <td>'.$cr.'</td>
                    <td class="cpm_epm">-</td>
                    <td class="cpm_epm">-</td>
                    <td class="cpm_epm">'.$line65488['max_ecpm'].'</td>
                    <td class="cpm_epm">-</td>
                    <td>-</td>
                    <td>'.$out_push_cpc.'</td>
                    <td>OK</td>
                </tr>';
            }else
            {
                $out_push_cpc=round(($line65488['max_ecpm']/2.3)/1000,5);
                if ($out_push_cpc>0.002) $out_push_cpc=0.002;
                //echo 'GEO УЖЕ ЕСТЬ ['.$line65488['cc'].'] EPM='.$out_push_cpc.' <br>';
                echo '<tr>
                <td>'.$line65488['cc'].'</td>
                <td>'.$kadam_id.'</td>
                <td>-</td>
                <td>-</td>
                <td>'.$cr.'</td>
                <td class="cpm_epm">-</td>
                <td class="cpm_epm">-</td>
                <td class="cpm_epm">'.$line65488['max_ecpm'].'</td>
                <td class="cpm_epm">-</td>
                <td>-</td>
                <td>'.$out_push_cpc.'</td>
                <td>SKEEP</td>
            </tr>';
            }            

    }
    $diff = sprintf( '%.6f sec.', microtime( true ) - $start );
    echo "<h1>Время выполнения: $diff </h1>"; // Время выполнения: 0.000014 sec.


}
echo '</table>';




if (!empty($countryBids)) {
    require_once __DIR__.'/source/vendor/autoload.php';


echo '<h2>----------START_GEO------</h2>';

    $appId = 141381;
    $secretKey = '<KADAM_SECRET_KEY>';

    $kadamApi = new \kadam\KadamApi($appId, $secretKey);
    $campaignId = $source_camp;

    $response = $kadamApi->updateCampaign($campaignId, [
        'countryTarget' => $countryBids
    ]);
    echo '<h2>----------countryBids------</h2>';
    var_dump($countryBids);
    echo '<h2>----------response------</h2>';
    var_dump($response);
    echo '<h2>----------END_GEO------</h2>';

}
    


 echo 'flag_need_update='.$flag_need_update.'<br>';
 if ($flag_need_update==1)
 {
     var_dump($where_bl);
     
    require_once __DIR__.'/source/vendor/autoload.php';

    $appId = 141381;
    $secretKey = '<KADAM_SECRET_KEY>'; // or token if auth by bearer token
    
    // initial with signature
    $kadamApi = new \kadam\KadamApi($appId, $secretKey);
    $campaignId = $source_camp;
  
    $id = $kadamApi->updateCampaign($campaignId, [
        
        'black_list' => $where_bl, // if need black list
    //    'white_list' => ['321', '654'], // if need  white list
    ]);
    var_dump($id);
    
     $msg='В  пропеллере по кампании '.$global_camping_name.' успешно обновили '.$count_list.' паблишеров';
     insert_log($conn,$line_module2['module_id'],$camp_id,$msg,"0",$line_module2['id']);
     curl_close($ch);
     
 }
 
 
 
 
//$msg='В  пропеллере по кампании '.$global_camping_name.' успешно обновили '.$count_list.' паблишеров';
//insert_log($conn,$line_module2['module_id'],$camp_id,$msg,"0",$line_module2['id']);

 



?>
    </tbody>
</table>
<?
echo '<h1>Найденно '.$count_lead_good_pub.' хороших лидов</h1>';
$msg='В кампании '.$global_camping_name.' проверили '.$log_pubs_count.' паблишеров и добавили в блек лист '.$log_bl_count;
insert_log($conn,$line_module2['module_id'],$camp_id,$msg,"0",$line_module2['id']);

?>