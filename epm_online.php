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


?>

<table class="table table-striped table-sm">
                <thead>
                        <tr>
                        <th>BL</th>


                            <th>СМАРТЛ</th>
                            
                            <th>ГЕО</th>
                            <th>УСТРОЙТВО</th>
                            <th>БРАУЗЕР</th>
                            <th>ISP</th>
                            
                            <th>Click</th>
                            <th>lp_c</th>
                            <th>CTR</th>
                            <th>Leads</th>
                            <th>CR</th>
                           
                            <th>CPI</th>
                            <th>CPM</th>
                            <th>EPM</th>
                            <th>Cost</th>
                            <th>Rev $</th>
                            <th>Proff</th>
                            <th>ROI</th>
                        </tr>
                    </thead>
                    <tbody>
            
<?

$date_from=date('Y-m-d', strtotime("-2 day"));
$date_from.=' 00:00:00';

$w_geo="";

if ($_GET['geo']!="") $w_geo=' AND `geo`="'.$_GET['geo'].'"';
echo $w_geo;

$clicl_tot1=0;

$query = 'SELECT oid,geo,id_job, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(CASE WHEN lp_view= 1 THEN 1 ELSE 0 END) as lp_view_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "'.$date_from.'" AND `id_job`<>0'.$w_geo.' GROUP BY `id_job` order by `click_count` desc';

echo '<textarea>'.$query .'</textarea>';

$result = $conn->query($query);
if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
{
    //$token1=$line654['token1'];
    $oid=$line654['oid'];
    $geo=$line654['geo'];
    $device_type=$line654['device_type'];
    $browser=$line654['browser'];
    $browser=$line654['browser'];
    $type_connect=$line654['type_connect'];
    $id_job=$line654['id_job'];


    $query_bl777 = 'SELECT * FROM `offer` WHERE `id` = "'.$oid.'"';
    $result_bl77 = $conn->query($query_bl777);
    if ($result_bl77->num_rows > 0) while($line_bl77 = $result_bl77->fetch_assoc()) 
    {
        $offer_name=$line_bl77['name'];
    }

    $query_bl777888 = 'SELECT * FROM `job_sm` WHERE `id` = "'.$id_job.'"';
    $result_bl7888887 = $conn->query($query_bl777888);
    if ($result_bl7888887->num_rows > 0) while($line_bl788877787 = $result_bl7888887->fetch_assoc()) 
    {
    $type_job=$line_bl788877787['type'];
    }

    $total_click=$total_click+$line654['click_count'];
    $total_lead=$total_lead+$line654['lead_sum'];
    $total_rev=$total_rev+$line654['rev_sum'];
    $total_cost=$total_cost+$line654['cost_sum'];
    $total_lp_view=$total_lp_view+$line654['lp_view_sum'];

    if ($line654['cost_sum']>0) $roi=round((($line654['rev_sum']-$line654['cost_sum'])/$line654['cost_sum'])*100,1);
    else $roi=-100;
    $bl=0;
    $wl=0;

    if ($bl==1) $button_bl='<span class="badge bg-danger" style="color: #ffffff !important;">BL</span>'; 
    elseif ($wl==1) $button_bl='<span class="badge bg-success" style="color: #ffffff !important;">WL</span>'; 
    else $button_bl='';


    if ($roi>=0 && $roi<=20) $bg_color='f4ffed';
    if ($roi>20 && $roi<=50) $bg_color='deffc9';
    if ($roi>50) $bg_color='c4fca2';

    if ($roi>-30 && $roi<0) $bg_color='faf2f2';
    if ($roi>-50 && $roi<-30) $bg_color='ffdede';
    if ($roi<-50) $bg_color='faa7a7';

    $cr=round((($line654['lead_sum']/$line654['click_count'])*100),2);
    $cr2=round((($line654['lead_sum2']/$line654['click_count'])*100),2);
    $cr3=round((($line654['lead_sum3']/$line654['click_count'])*100),2);
    if ($line654['lead_sum4'] > 0) $cr4=round((($line654['lead_sum4']/$line654['click_count'])*100),2);
    if ($line654['lead_sum'] > 0) $cpi=round($line654['cost_sum']/$line654['lead_sum'],2);
    $cpc=round(($line654['cost_sum']/$line654['click_count'])*1000,3);
    $epc=round(($line654['rev_sum']/$line654['click_count'])*1000,3);

    $ctr=round((($line654['lp_view_sum']/$line654['click_count'])*100),2);
    $prof=round($line654['rev_sum']-$line654['cost_sum'],2);

    echo '<tr style="background-color: #'.$bg_color.' !important;">
    <td>'.$button_bl.'</td>

    <td><b>'.$offer_name.'</b></td>
    
    <td><b>'.$geo.'</b></td>';
    if ($_GET['cmpid']==980) echo '<td><b>'.$line654['type_connect'].'</b></td>';
    else echo '<td><b></b></td>';

    $clicl_tot1=$clicl_tot1+$line654['click'];


    echo '<td><b></b></td>
    <td><b></b></td>
    <td>'.$line654['click_count'].'</td>
    <td>'.$line654['lp_view_sum'].'</td>
    <td>'.$ctr.'</td>
    <td>'.$line654['lead_sum'].'</td>
    <td>'.$cr.'</td>
    <td>'.$cpi.'</td>
    <td>'.$cpc.'</td>
    <td>'.$epc.'</td>

    <td>'.round($line654['cost_sum'],3).'</td>
    <td>'.round($line654['rev_sum'],3).'</td>
    <td>'.$prof.'</td>
    <td>'.$roi.'%</td>
    <td>'.$type_job.'%</td>
    
    
    </tr>';

    $query48='UPDATE `job_sm` SET `leads`="'.$line654['lead_sum'].'",`spend`="'.round($line654['cost_sum'],3).'",`rev`="'.round($line654['rev_sum'],3).'",`prof`="'.$prof.'",`roi`="'.$roi.'", 	click="'.$line654['click_count'].'", epm="'.$epc.'" WHERE `job_sm`.`id` = '.$id_job;
    $result99 = $conn->query($query48);
}
    echo '</table>';

    echo '<h1>'.$clicl_tot1.'</h1>';
    
    
    ?>
    


    <table class="table table-striped table-sm">
    <thead>
            <tr>

            
            <th>BL</th>
       

        <th>offer_name</th>
        <th>$country</th>
        
<th>geo</th>
<th>svyazok</th>
<th>cost</th>
<th>rev_sum</th>
<th>click</th>
<th>leads</th>
<th>epm</th>
<th>update</th>
<th>Max)JOB</th>


            
            </tr>
        </thead>
        <tbody>

<?

$date_from=date('Y-m-d', strtotime("-2 day"));
$date_from.=' 00:00:00';

$w_geo="";

if ($_GET['geo']!="") $w_geo=' AND `geo`="'.$_GET['geo'].'"';
echo $w_geo;


$clicl_tot2=0;
$query = 'SELECT geo,oid,COUNT(*) as svyazok, SUM(rev) as rev_sum, SUM(click) as click, SUM(spend) as spend_t, SUM(leads) as leads_t  FROM `job_sm` WHERE `ban`=0 GROUP BY `oid`,`geo` order by `click` desc';

echo '<textarea>'.$query .'</textarea>';

$result = $conn->query($query);
if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
{


    $query_find_top = 'SELECT id,geo,oid,COUNT(*) as svyazok, SUM(rev) as rev_sum, SUM(click) as click, SUM(spend) as spend_t, SUM(leads) as leads_t FROM `job_sm`  WHERE `geo`= "'.$line654['geo'].'" AND `oid`= "'.$line654['oid'].'"  AND `ban`=0 order by `click` desc LIMIT 1';
   // echo '<textarea>'.$query_find_top.'</textarea>';
    $result_job = $conn->query($query_find_top);
    if ($result_job->num_rows > 0) while($line654_job = $result_job->fetch_assoc()) 
    {
       // echo '!!!!!!!!!!!!!!!!!!!!!!!!!!!!!';
        $max_job_id=$line654_job['id'];
    }

//echo '<textarea>'.$query .'</textarea>';

$query_bl777 = 'SELECT * FROM `offer` WHERE `id` = "'.$line654['oid'].'"';
$result_bl77 = $conn->query($query_bl777);
if ($result_bl77->num_rows > 0) while($line_bl77 = $result_bl77->fetch_assoc()) 
{
    $offer_name=$line_bl77['name'];
}

$query_ts888 = 'SELECT * FROM `kadam_geolist` WHERE `cc`="'.$line654['geo'].'"';
$result888 = $conn->query($query_ts888);
if ($result888->num_rows > 0) while($line98080 = $result888->fetch_assoc()) 
{
    $country=$line98080['title'];
}

if ($line654['spend_t']>0) $roi=round((($line654['rev_sum']-$line654['spend_t'])/$line654['spend_t'])*100,1);
else $roi=-100;


if ($bl==1) $button_bl='<span class="badge bg-danger" style="color: #ffffff !important;">BL</span>'; 
elseif ($wl==1) $button_bl='<span class="badge bg-success" style="color: #ffffff !important;">WL</span>'; 
else $button_bl='';


if ($roi>=0 && $roi<=20) $bg_color='f4ffed';
if ($roi>20 && $roi<=50) $bg_color='deffc9';
if ($roi>50) $bg_color='c4fca2';

if ($roi>-30 && $roi<0) $bg_color='faf2f2';
if ($roi>-50 && $roi<-30) $bg_color='ffdede';
if ($roi<-50) $bg_color='faa7a7';
if ($line654['click']>0) $epm=round(($line654['rev_sum']/$line654['click'])*1000,3);
else $epm=0;




$query_ts999 = 'SELECT * FROM `ecp_geo_offer_volume` where `cc`="'.$line654['geo'].'" AND `offer_id`="'.$line654['oid'].'"';
$result88 = $conn->query($query_ts999);
$flag=0;
    if ($result88->num_rows > 1) echo 'MANY<br>';

    if ($result88->num_rows > 0) while($line658787 = $result88->fetch_assoc()) 
    {
        $query4888='UPDATE `ecp_geo_offer_volume` SET `ecpm`="'.$epm.'",`volume`="'.$line654['click'].'" ,`rev`="'.$line654['rev_sum'].'", `job_id`="'.$max_job_id.'" WHERE `ecp_geo_offer_volume`.`id` = '.$line658787['id'];
        $result99888999 = $conn->query($query4888);
       // echo 'UPDATE='.$result99888999.'<br>';
        $flag=1;
    }
    if ($flag==0)
    {
    
        $query48888='INSERT INTO `ecp_geo_offer_volume` (`id`, `cc`, `country`, `offer_name`, `ecpm`, `volume`, `offer_id`,`rev`,`job_id`,`keff`) VALUES (NULL, "'.$line654['geo'].'", "'.$country.'", "'.$offer_name.'", "'.$epm.'", "'.$line654['click'].'", "'.$line654['oid'].'","'.$line654['rev_sum'].'","'.$max_job_id.'",1);';
        //echo '<textarea>'.$query48888.'</textarea>';
       // echo 'INSERT<br>';
        $result9998 = $conn->query($query48888);
    }

    $clicl_tot2=$clicl_tot2+$line654['click'];

echo '<tr style="background-color: #'.$bg_color.' !important;">
<td>'.$button_bl.'</td>

<td><b>'.$offer_name.'</b></td>
<td><b>'.$country.'</b></td>
<td><b>'.$line654['geo'].'</b></td>
<td><b>'.$line654['svyazok'].'</b></td>
<td>'.$line654['rev_sum'].'</td>
<td>'.$line654['spend_t'].'</td>
<td>'.$line654['click'].'</td>
<td>'.$line654['leads_t'].'</td>


<td>'.$epm.'</td>
<td>'.$result99888999.'</td>
<td>'.$max_job_id.'</td>

</tr>';

}

echo '</table>';
echo '<h1>'.$clicl_tot2.'</h1>';
/*
    $query_ts999 = 'SELECT `cc`,MAX(ecpm) AS max_ecpm, `volume` FROM `ecp_geo_offer_volume` where `volume`>100 GROUP BY `cc` order by `ecpm` desc';
    $result88 = $conn->query($query_ts999);
    if ($result88->num_rows > 0) while($line658787 = $result88->fetch_assoc()) 
    {
        echo $line658787['cc'].'. max_ecpm='.$line658787['max_ecpm'].'. volume='.$line658787['volume'].'<br>';
    }*/
               
    $query_ts999 = 'SELECT `job_id`,`cc`,`country`, count(*) as potok,MAX(ecpm) AS max_ecpm, SUM(`volume`) as all_clicl,  SUM(`rev`) as all_rev FROM `ecp_geo_offer_volume` WHERE `cc`="BO" order by `volume` desc LIMIT 1';
    $result88 = $conn->query($query_ts999);
    if ($result88->num_rows > 0) while($line658787 = $result88->fetch_assoc())
    {
        echo '<h1>'.$line658787['job_id'].'</h1>';
        $epm=round(($line658787['all_rev']/$line658787['all_clicl'])*1000,3);
        echo '<b>'.$line658787['country'].' cc='.$line658787['cc'].' potoks='.$line658787['potok'].' Volume='.$line658787['volume'].' $epm='.$epm.' max_ecpm'.round($line658787['max_ecpm'],3).'</b></br>';
    }

/*

$query_ts = 'SELECT * FROM `kadam_geolist`';
$result = $conn->query($query_ts);
if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
{
    $query_tsss = '$query = 'SELECT geo,oid,COUNT(*) as svyazok, SUM(rev) as rev_sum, SUM(click) as click, SUM(spend) as spend_t, SUM(leads) as leads_t  FROM `job_sm` GROUP BY `oid` order by `click` desc';
    $result_sss = $conn->query($query_tsss);
    if ($result_sss->num_rows > 0) while($line654_ddd = $result_sss->fetch_assoc()) 
    {
        $line654_ddd['']
        
}*/
   


    //INSERT INTO `ecp_geo_offer_volume` (`id`, `cc`, `country`, `offer_name`, `ecpm`, `volume`, `offer_id`) VALUES (NULL, 'RU', 'Russia', 'Offer', '0.434', '12213', '10');
    //INSERT INTO `ecp_geo_volume` (`id`, `cc`, `country`, `ecp_1d`, `volume_1d`) VALUES (NULL, 'RU', 'Russia', '0.231', '34565');




if ($_GET['geo'])
{
    
    $query_ts = 'SELECT * FROM `job_sm` WHERE `geo`="'.$_GET['geo'].'" AND `click`>0 AND `leads`>0 AND `epm`>0.05 AND `rev`>0 order by `epm` desc';
    $result = $conn->query($query_ts);
    if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
    {
        //$token1=$line654['token1'];
        $oid=$line654['oid'];
        $geo=$line654['geo'];
        $device_type=$line654['device_type'];
        $browser=$line654['browser'];
        $browser=$line654['browser'];
        $type_connect=$line654['type_connect'];
        $id_job=$line654['id_job'];


        $query_bl777 = 'SELECT * FROM `offer` WHERE `id` = "'.$oid.'"';
        $result_bl77 = $conn->query($query_bl777);
        if ($result_bl77->num_rows > 0) while($line_bl77 = $result_bl77->fetch_assoc()) 
        {
            $offer_name=$line_bl77['name'];
        }
        echo '<h2>'.$offer_name.' Click='.$offer_name.' Rev='.$line654['rev'].' Leads '.$line654['leads'].' EPM='.$line654['epm'].'</h2>';
    }
}



?>
