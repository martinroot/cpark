<?php


echo '<h4>============= УПРАВЛЕНИЕ У МОДУЛЯ 12 =================</h4>';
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
//$source_camp
echo '$payout='.$payout.'<br>';

//$payout=$payout;

$date_from=date('Y-m-d', strtotime("-90 day"));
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

$query = 'SELECT token1, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(CASE WHEN lp_view= 1 THEN 1 ELSE 0 END) as lp_view_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" AND `camp_id`="'.$camp_id.'"GROUP BY `token1`  HAVING click_count>30 order by `click_count` desc';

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
$total_click=$total_click+$line654['click_count'];
$total_lead=$total_lead+$line654['lead_sum'];
$total_cost=$total_cost+$line654['cost_sum'];
$total_rev=$total_rev+$line654['rev_sum'];
$cr=round((($line654['lead_sum']/$line654['click_count'])*100),2);

if ($line654['lead_sum']>0 AND $roi>-40 AND $line654['click_count']>30) 
{
    $count_lead_good_pub=$count_lead_good_pub+$line654['lead_sum'];
    $count_lead_good_click=$count_lead_good_click+$line654['click_count'];
    $count_lead_good_rev=$count_lead_good_rev+$line654['rev_sum'];
}

if ($roi>0) // Амнистия для пабов
    {
        $query_bl = 'SELECT * FROM `black_list_ts` WHERE `pub_name` = "'.$line654['token1'].'" AND `camp_id`="'.$camp_id.'"';
        $result_bl = $conn->query($query_bl);
        if ($result_bl->num_rows > 0) while($line_bl = $result_bl->fetch_assoc()) 
        {
            $query2 = 'DELETE FROM `black_list_ts` WHERE id='.$line_bl['id'];
            $result2 = $conn->query($query2);
        }
    }
if ($line654['click_count']>300 AND $roi<-50)
    {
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
         echo '<h1>ZONE='.$line6_bl['pub_name'].'</h1>';
     }
 }
 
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
 
 
 
 $msg='В  пропеллере по кампании '.$global_camping_name.' успешно обновили '.$count_list.' паблишеров';
 insert_log($conn,$line_module2['module_id'],$camp_id,$msg,"0",$line_module2['id']);

 



?>
    </tbody>
</table>
<?
echo '<h1>Найденно '.$count_lead_good_pub.' хороших лидов</h1>';
$msg='В кампании '.$global_camping_name.' проверили '.$log_pubs_count.' паблишеров и добавили в блек лист '.$log_bl_count;
insert_log($conn,$line_module2['module_id'],$camp_id,$msg,"0",$line_module2['id']);

?>