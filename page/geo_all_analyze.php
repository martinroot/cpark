
<link rel="stylesheet" type="text/css" href="/rtb/js/calendar/tcal.css" />
<script type="text/javascript" src="/rtb/js/calendar/tcal.js"></script>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
     <?
        $query = 'SELECT * FROM `campaings` WHERE `id` = '.$_GET['cmpid'];
        $result = $conn->query($query);
        if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
        {
          $camp_name=$line654['name'];
          $source_id=$line654['source_id'];
        }
          ?>
     
        <h1 class="h2">Статистика по кампании</h1> 
    <?

  //  ini_set('display_errors', 1); 
  //  ini_set('display_startup_errors', 1);
 // error_reporting(E_ALL);

//var_dump ($_GET);
//var_dump ($_POST);
$query = 'SELECT CURRENT_TIMESTAMP;';
$result = $conn->query($query);
if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
{
    //var_dump($line654);
    $result_return=$line654['CURRENT_TIMESTAMP'];
}
$date_hour=date('Y-m-d H',  strtotime($result_return));
//$date_from=date('Y-m-d H',  strtotime("-0 hour"));
$date_from=$date_hour.':00:00';

//$date_to=date('Y-m-d H', strtotime("-0 hour"));
$date_to=$date_hour.':59:00';


if ($_GET['date_from'] AND $_GET['date_to'] AND $_GET['fast_data']=='custom')
{
  //$_GET['date_from']=$date_from;
  //$_GET['date_to']=$date_today;
  $date_from=$_GET['date_from'];
  $date_to=$_GET['date_to'];
  $select_custom=' selected';
}
elseif ($_GET['fast_data']=='hour')
{
  $query = 'SELECT CURRENT_TIMESTAMP;';
  $result = $conn->query($query);
  if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
  {
      //var_dump($line654);
      $result_return=$line654['CURRENT_TIMESTAMP'];
  }
  $date_hour=date('Y-m-d H',  strtotime($result_return));
//$date_from=date('Y-m-d H',  strtotime("-0 hour"));
$date_from=$date_hour.':00:00';

//$date_to=date('Y-m-d H', strtotime("-0 hour"));
$date_to=$date_hour.':59:00';
  $select_hour=' selected';
}
elseif ($_GET['fast_data']=='today')
{
 $date_from=date('Y-m-d', time());
 $date_from.=' 00:00:00';
 $date_to=date('Y-m-d', time());
 $date_to.=' 23:59:00';
    $select_today=' selected';
}
elseif ($_GET['fast_data']=='yesterday')
{
    $date_from=date('Y-m-d', strtotime("-1 day"));
    $date_from.=' 00:00:00';
    $date_to=date('Y-m-d', strtotime("-1 day"));
    $date_to.=' 23:59:00';
    $select_yesterday=' selected';
}
elseif ($_GET['fast_data']=='l7d')
{
    $date_from=date('Y-m-d', strtotime("-7 day"));
    $date_from.=' 00:00:00';
    $date_to=date('Y-m-d', time());
    $date_to.=' 23:59:00';
    $select_l7d=' selected';
}
elseif ($_GET['fast_data']=='l14d')
{
    $date_from=date('Y-m-d', strtotime("-14 day"));
    $date_from.=' 00:00:00';
    $date_to=date('Y-m-d', time());
    $date_to.=' 23:59:00';
    $select_l14d=' selected';
}
elseif ($_GET['fast_data']=='l30d')
{
    $date_from=date('Y-m-d', strtotime("-30 day"));
    $date_from.=' 00:00:00';
    $date_to=date('Y-m-d', time());
    $date_to.=' 23:59:00';
    $select_l30d=' selected';
}
elseif ($_GET['fast_data']=='at')
{
    $date_from=date('Y-m-d', strtotime("-365 day"));
    $date_from.=' 00:00:00';
    $date_to=date('Y-m-d', time());
    $date_to.=' 23:59:00';
    $select_at=' selected';
}

if ($_GET['db']) $db=$_GET['db'];
else $db='click';
   ?>
<!-- Выбор приложения и даты -->
        <form>
 <div class="contaner">
 <div class="form-row align-items-center justify-content-end">
 <input type="hidden" name="p" value="geo_all" />
                <input type="hidden" name="cmpid" value="<?=$_GET['cmpid'];?>" />
 <!--
 <div class="col-lg-2 col-6">
          <select class="form-control form-control-sm tcal" name="db">
            <option value="click">Click</option>
            <option value="click2">Click2(backup)</option>
            </select>
          </div> -->
            <div class="col-lg-2 d-none d-lg-block">
        <input type="text" name="date_from" class="form-control form-control-sm tcal" value="<?=$date_from;?>" />
    </div>
          <div class="col-lg-2 d-none d-lg-block">
        <input type="text" name="date_to" class="form-control form-control-sm tcal" value="<?=$date_to;?>" />
    </div>
                <div class="col-lg-2 col-4">
    <select onchange="this.form.submit()" class="form-control  form-control-sm" name="fast_data" id="exampleFormControlSelect1">
    <option <?=$select_custom;?> value="custom">Custom date</option>
    <option <?=$select_hour;?> value="hour">hour</option>
      <option <?=$select_today;?> value="today">Today</option>
      <option <?=$select_yesterday;?> value="yesterday">Yesterday</option>
      <option <?=$select_l7d;?> value="l7d">Last 7 Days</option>
      <option <?=$select_l14d;?> value="l14d">Last 14 Days</option>
      <option <?=$select_l30d;?> value="l30d">Last 30 Days</option>
      <option <?=$select_at;?> value="at">All Time</option>
    </select>
  </div>
    <div class="col-auto">
      <button type="submit" class="btn btn-outline-dark btn-sm">Confirm</button>
    </div>
     </div>
     </div>
    </form>

</div>
 <!-- // -->

<!-- Графики -->
    <div class="row">
         <div class="col-lg-12">
        <div class="ibox3">
       
              <h5> <?=$camp_name;?> по паблишерам</h5>
              <? include ('menu_camp.php'); ?>
            <div class="table-responsive">
       
            <a class="btn btn-outline-success" href="/rtb/?p=camp_stat_det&cmpid=<?=$_GET['cmpid'];?>&fast_filter=epc0.15" role="button">FastFilter: EPM>0.1</a>
            <a class="btn btn-outline-success" href="/rtb/?p=camp_stat_det&cmpid=<?=$_GET['cmpid'];?>&fast_filter=lead_0" role="button">FastFilter: Lead>0</a>
            <a class="btn btn-outline-success" href="/rtb/?p=camp_stat_det&cmpid=<?=$_GET['cmpid'];?>&fast_filter=proff" role="button">FastFilter: proff>0</a>
                <table class="table table-striped table-sm">
                <thead>
                        <tr>
                        <th>BL</th>
                            <th>Camp</th>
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
           $arr_source = '';
           $arr_trial_source = '';
           $arr_install_source = '';
           $arr_cr_source = '';
           if ($ts_id==999) $where_find_ts='';
           else $where_find_ts='`traffic_offer` = '.$ts_id.' AND ';

           if ($_GET['fast_filter']=='epc0.1')
           {
             $having=' HAVING ((rev_sum/click_count)*1000)>=0.15 ';
           }
           if ($_GET['fast_filter']=='lead_0')
           {
             $having=' HAVING lead_sum>0 ';
           }
           if ($_GET['fast_filter']=='proff')
           {
             $having=' HAVING (rev_sum-cost_sum)>0 ';
           }

           
           //=============
        
          // $date_7 = strtotime(date("Y-m-d", strtotime("-7 day")));
          $total_lp_view=0;
         $total_click=0;
         $total_lead=0;
         $total_rev=0;
         $total_cost=0;         
          $total_trial=0;
          $total_api=0;
          $total_active=0;
          $total_paycount=0;
          $total_waitpaycount=0;
          $total_trial_cancel=0;
          $tot_list="";
          $wl_pub="";
          $bl1_pub="";
          $bl2_pub="";
          $bl3_pub="";
          $bl4_pub="";
          $bl5_pub="";
          $bl6_pub="";
          $bl7_pub="";
          $bl8_pub="";
          $bl9_pub="";
          $bl10_pub="";
		  $pub_from_delite="";
         
          $query = 'SELECT camp_id, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(CASE WHEN lp_view= 1 THEN 1 ELSE 0 END) as lp_view_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE geo="'.$_GET['geo'].'" AND click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" GROUP BY `camp_id` order by `click_count` desc';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            $total_click=$total_click+$line654['click_count'];
            $total_lead=$total_lead+$line654['lead_sum'];
            $total_rev=$total_rev+$line654['rev_sum'];
            $total_cost=$total_cost+$line654['cost_sum'];
            $total_lp_view=$total_lp_view+$line654['lp_view_sum'];
            
            if ($line654['cost_sum']>0) $roi=round((($line654['rev_sum']-$line654['cost_sum'])/$line654['cost_sum'])*100,1);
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

            $cr=round((($line654['lead_sum']/$line654['click_count'])*100),2);
            $cpi=round($line654['cost_sum']/$line654['lead_sum'],2);
            $cpc=round(($line654['cost_sum']/$line654['click_count'])*1000,3);
            $epc=round(($line654['rev_sum']/$line654['click_count'])*1000,3);
			
			


            $ctr=round((($line654['lp_view_sum']/$line654['click_count'])*100),2);
            $prof=round($line654['rev_sum']-$line654['cost_sum'],2);
			
		
			
            $query_name = 'SELECT * FROM `campaings` WHERE id="'.$line654['camp_id'].'"';
            $result_name = $conn->query($query_name);
            if ($result_name->num_rows > 0) while($line_name = $result_name->fetch_assoc()) 
            {
              //$group_id=$line_name['group_id'];
              $camp_name=$line_name['name'];
            }
			
		
			
			
			
			
			
            echo '<tr style="background-color: #'.$bg_color.' !important;">
            <td></td>
            <td>'.$camp_name.'</a></td>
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
            </tr>';


            $query_inner = 'SELECT 	id_job, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(CASE WHEN lp_view= 1 THEN 1 ELSE 0 END) as lp_view_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE geo="'.$_GET['geo'].'" AND camp_id="'.$line654['camp_id'].'" AND click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" GROUP BY `id_job` order by `click_count` desc';
            $result_inner = $conn->query($query_inner);
            if ($result_inner->num_rows > 0) while($line654_inner = $result_inner->fetch_assoc()) 
            {
            
              
              if ($line654_inner['cost_sum']>0) $roi=round((($line654_inner['rev_sum']-$line654_inner['cost_sum'])/$line654_inner['cost_sum'])*100,1);
              else $roi=-100; 
    
              if ($bl==1) $button_bl='<span class="badge bg-danger" style="color: #ffffff !important;">BL</span>'; 
              elseif ($wl==1) $button_bl='<span class="badge bg-success" style="color: #ffffff !important;">WL</span>'; 
              else $button_bl='';
              $query_bl777 = 'SELECT * FROM `offer` WHERE `id` = "'.$line654_inner['oid'].'"';
              $result_bl77 = $conn->query($query_bl777);
              if ($result_bl77->num_rows > 0) while($line_bl77 = $result_bl77->fetch_assoc()) 
              {
                  $offer_name=$line_bl77['name'];
              }
              
  
  
              if ($roi>=0 && $roi<=20) $bg_color='f4ffed';
              if ($roi>20 && $roi<=50) $bg_color='deffc9';
              if ($roi>50) $bg_color='c4fca2';
  
              if ($roi>-30 && $roi<0) $bg_color='faf2f2';
              if ($roi>-50 && $roi<-30) $bg_color='ffdede';
              if ($roi<-50) $bg_color='faa7a7';
  
              $cr=round((($line654_inner['lead_sum']/$line654_inner['click_count'])*100),2);
              $cpi=round($line654_inner['cost_sum']/$line654_inner['lead_sum'],2);
              $cpc=round(($line654_inner['cost_sum']/$line654_inner['click_count'])*1000,3);
              $epc=round(($line654_inner['rev_sum']/$line654_inner['click_count'])*1000,3);
        
 
  
              $ctr=round((($line654_inner['lp_view_sum']/$line654_inner['click_count'])*100),2);
              $prof=round($line654_inner['rev_sum']-$line654_inner['cost_sum'],2);

              echo '<tr style="background-color: #'.$bg_color.' !important;">
              <td></td>
              <td>'.$offer_name.'['.$line654_inner['id_job'].']</a></td>
              <td>'.$line654_inner['click_count'].'</td>
              <td>'.$line654_inner['lp_view_sum'].'</td>
              <td>'.$ctr.'</td>
              <td>'.$line654_inner['lead_sum'].'</td>
              <td>'.$cr.'</td>
                <td>'.$cpi.'</td>
                <td>'.$cpc.'</td>
                <td>'.$epc.'</td>
  
                <td>'.round($line654_inner['cost_sum'],3).'</td>
                <td>'.round($line654_inner['rev_sum'],3).'</td>
                <td>'.$prof.'</td>
                <td>'.$roi.'%</td>
              </tr>';
        
      
        
            }


			
			
			


}
          ?>
                    </tbody>
                </table>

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
$query = 'SELECT geo,oid,COUNT(*) as svyazok, SUM(rev) as rev_sum, SUM(click) as click, SUM(spend) as spend_t, SUM(leads) as leads_t  FROM `job_sm` WHERE `geo`="'.$_GET['geo'].'" GROUP BY `oid`,`geo` order by `click` desc';

echo '<textarea>'.$query .'</textarea>';

$result = $conn->query($query);
if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
{
    $query_find_top = 'SELECT id,geo,oid,COUNT(*) as svyazok, SUM(rev) as rev_sum, SUM(click) as click, SUM(spend) as spend_t, SUM(leads) as leads_t FROM `job_sm`  WHERE `geo`= "'.$line654['geo'].'" AND `oid`= "'.$line654['oid'].'"  order by `click` desc LIMIT 1';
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




echo '<tr style="background-color: #'.$bg_color.' !important;">
<td>'.$button_bl.'</td>

<td><b>[job='.$max_job_id.'][oid='.$line654['oid'].']'.$offer_name.'</b></td>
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
?>

            </div>
        </div>
		
	
		<hr><hr>
		
		
    </div>
  
</div>
</main>