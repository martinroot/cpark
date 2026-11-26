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

//var_dump ($_GET);
//var_dump ($_POST);

//echo '<h1>'.$ts_id.'</h1>';
$date_from=date('Y-m-d', time());
//echo ($date_from);
$date_from.=' 00:00:00';

$date_to=date('Y-m-d', time());
$date_to.=' 23:59:00';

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
           if ($_GET['app']==0) $where_find_app='';
           else $where_find_app='app_id="'.$app_id.'" AND ';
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
          //$query = 'SELECT camp_id, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "0000-00-00 00:00:00" GROUP BY `camp_id` order by `click_count` desc';
         // if (strtotime($date_from)>strtotime('2021-03-30 00:00:00'))
          $query = 'SELECT geo, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(CASE WHEN lp_view= 1 THEN 1 ELSE 0 END) as lp_view_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE 

          click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" GROUP BY `geo` order by `click_count` desc';
         /*
          else
          $query = '(SELECT geo, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(CASE WHEN lp_view= 1 THEN 1 ELSE 0 END) as lp_view_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" AND `camp_id`="'.$_GET['cmpid'].'" GROUP BY `geo` '.$having.' order by `click_count` desc)
          UNION (SELECT geo, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(CASE WHEN lp_view= 1 THEN 1 ELSE 0 END) as lp_view_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click2` WHERE click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" AND `camp_id`="'.$_GET['cmpid'].'" GROUP BY `geo`  '.$having.' order by `click_count` desc)
          order by `click_count` desc
          ';
          */
          //echo '<textarea>'.$query.'</textarea>';
         // $query = 'SELECT traffic_offer,SUM(CASE WHEN paymentState = 0 AND sub_update = 1 THEN 1 ELSE 0 END) as trial_waitpay, SUM(CASE WHEN cancelReason = 0  AND sub_update = 1 THEN 1 ELSE 0 END) as trial_cancel, SUM(CASE WHEN paymentState = 2  AND sub_update = 1 AND cancelReason = 5  THEN 1 ELSE 0 END) as trial_active, SUM(CASE WHEN paymentState = 1 THEN 1 ELSE 0 END) as pay_count,SUM(CASE WHEN sub_update = 1 THEN 1 ELSE 0 END) as api,SUM(trial) as t_trial FROM `event_click` WHERE '.$where_find_app.' geo_cc <> "" AND '.$where_find_ts.' data >= "'.$date_from.'" AND data <= "'.$date_to.'" AND trial=1 GROUP BY `traffic_offer` order by `t_trial` desc';
        // echo '<textarea>'.$date_from.'</textarea>';
         //echo '<textarea>'.$query.'</textarea>';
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
            $bl=0;
            $wl=0;
            $query_bl = 'SELECT * FROM `black_list_ts` WHERE `pub_name` = "'.$line654['token1'].'" AND `camp_id`="'.$_GET['cmpid'].'"';
            $result_bl = $conn->query($query_bl);
            if ($result_bl->num_rows > 0) while($line_bl = $result_bl->fetch_assoc()) 
            {
              $bl=1;
              if ($_GET['amnist']=='true')
              {
                if ($roi>0)
                {
                  $query2_a = 'DELETE FROM `black_list_ts` WHERE `id`='.$line_bl['id'];
                  $result2_a = $conn->query($query2_a);
                }
              }
            }
           
              $flag_pub=0;
              $query_bl = 'SELECT * FROM `white_list_ts` WHERE `pub_name` = "'.$line654['token1'].'" AND `camp_id`="'.$_GET['cmpid'].'"';
              $result_bl = $conn->query($query_bl);
              if ($result_bl->num_rows > 0) while($line_bl = $result_bl->fetch_assoc()) 
              {
                $wl=1;
                $button_bl.="-FIND";
                $flag_pub=1;
              }
            
              if ($flag_pub==0 && $_GET['wl']=='add')
              {
                $log_count_bl_camp=$log_count_bl_camp+1;
                $button_bl.="-INSERT-";
                //$button_bl='<b>ADD_BL</b>';
                $query2 = 'INSERT INTO `white_list_ts` (`id`, `pub_name`, `source_id`, `camp_id`, `status_api`) 
                VALUES (NULL, "'.$line654['token1'].'", "'.$source_id.'", "'.$_GET['cmpid'].'", "0");';
                $result2 = $conn->query($query2);
                $button_bl.=$result2;
              }

    
            
  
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
			
							
			if ($_GET['act']=="del_geo_50cl_ROI_m65")
			{
				if ($line654['click_count']>50 AND $roi<-40)
				{
					$pub_from_delite.=$line654['geo'].'
';
					$query277='DELETE FROM `click` WHERE `camp_id`="'.$_GET['cmpid'].'" AND `geo`="'.$line654['geo'].'"';
					$result2 = $conn->query($query277);
					echo '<h1>DEL OFFER = '.$result2.'</h1>';
					//$res3=file_get_contents('https://gaka.io/rtb/get_url.php');
				}
			}
			
			if ($_GET['act']=="del_geo_0cl_ROI_0")
			{
				if ($line654['click_count']>0 AND $roi<-15)
				{
					$pub_from_delite.=$line654['geo'].'
';
					$query277='DELETE FROM `click` WHERE `camp_id`="'.$_GET['cmpid'].'" AND `geo`="'.$line654['geo'].'"';
					$result2 = $conn->query($query277);
					echo '<h1>DEL OFFER = '.$result2.'</h1>';
					//$res3=file_get_contents('https://gaka.io/rtb/get_url.php');
				}
			}
			
			if ($_GET['act']=="del_geo_100cl_ROI_m60")
			{
				if ($line654['click_count']>100 AND $roi<-65)
				{
					$pub_from_delite.=$line654['geo'].'
';
					$query277='DELETE FROM `click` WHERE `camp_id`="'.$_GET['cmpid'].'" AND `geo`="'.$line654['geo'].'"';
					$result2 = $conn->query($query277);
					echo '<h1>DEL OFFER = '.$result2.'</h1>';
					//$res3=file_get_contents('https://gaka.io/rtb/get_url.php');
				}
			}

      if ($_GET['act']=="del_geo_100cl_ROI_0")
			{
				if ($line654['click_count']>100 AND $roi<0)
				{
					$pub_from_delite.=$line654['geo'].'
';
					$query277='DELETE FROM `click` WHERE `camp_id`="'.$_GET['cmpid'].'" AND `geo`="'.$line654['geo'].'"';
					$result2 = $conn->query($query277);
					echo '<h1>DEL OFFER = '.$result2.'</h1>';
					//$res3=file_get_contents('https://gaka.io/rtb/get_url.php');
				}
			}
			
			
			
			
			
			
			
			
			
			
            echo '<tr style="background-color: #'.$bg_color.' !important;">
            <td>'.$button_bl.'</td>
            <td><a href="/rtb/?p=geo_all_analyze&geo='.$line654['geo'].'">'.$line654['geo'].'</a></td>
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
			
			
			

            if ($roi>-0) $wl_pub.= '`geo`<>"'.$line654['geo'].'" AND
';
            if ($line654['cost_sum']>0.35 && $roi<-50) $bl1_pub.=$line654['geo'].', ';
            if ($line654['click_count']>300 && $roi<-15) $bl2_pub.=$line654['geo'].'
';

if ($line654['click_count']>600 && $roi<0) $bl3_pub.=$line654['geo'].'
';
if ($line654['cost_sum']>0.14 && $roi<-20) $bl4_pub.=$line654['geo'].'
';
if ($line654['cost_sum']>0.30 && $roi<-15) $bl5_pub.=$line654['geo'].', ';
        
if ($roi<0) $bl6_pub.=$line654['geo'].'
';
if ($line654['lead_sum']>0 && $roi>20) $bl7_pub.=$line654['geo'].'
';
if ($line654['cost_sum']>0.14 && $roi<20) $bl8_pub.=$line654['geo'].'
';
if ($line654['click_count']>150 && $roi<0) $bl9_pub.=$line654['geo'].'
';
if ($epc<0.09) $bl10_pub.=$line654['geo'].'
';
$tot_list.=$line654['geo'].'
';

}
if ($total_cost>0) $roi=round((($total_rev-$total_cost)/$total_cost)*100,1);
            else $roi=-100;
$cr=$total_click>0?round((($total_lead/$total_click)*100),2):0;
$cpi=$total_lead>0?round($total_cost/$total_lead,2):0;
$cpc=$total_click>0?round(($total_cost/$total_click)*1000,3):0;
$epc=$total_click>0?round(($total_rev/$total_click)*1000,3):0;
$ctr=round((($total_lp_view/$total_click)*100),2);
$proffff=$total_rev-$total_cost;
          echo '<tr>

          <td>-</td>
          <td>total:</td>
          <td><b>'.$total_click.'</b></td>
          <td>'.$total_lp_view.'</td>
          <td>'.$ctr.'</td>
          <td><b>'.$total_lead.'</b></td>
          <td><b>'.$cr.'</b></td>
          <td><b>'.$cpi.'</b></td>
          <td><b>'.$cpc.'</b></td>
          <td><b>'.$epc.'</b></td>
          <td><b>'.$total_cost.'</b></td>
          <td><b>'.$total_rev.'</b></td>
          <td><b>'.$proffff.'</b></td>
          <td><b>'.$roi.'</b></td>

        </tr>';
          ?>
                    </tbody>
                </table>
            </div>
        </div>
		
		<? echo 'DELITE BAD GEO <textarea>'.$pub_from_delite.'</textarea><br>'; ?>
		<hr><hr>
		
		
        <? echo 'WL ROI > -35 <textarea>'.$wl_pub.'</textarea><br>'; ?>
        <? echo 'BL Spend>0.35, ROI < -50 <textarea>'.$bl1_pub.'</textarea><br>'; ?>
        <? echo 'BL2 Click>300, ROI < 0 <textarea>'.$bl2_pub.'</textarea><br>'; ?>
        <? echo 'BL3 Click>600, ROI < 0 <textarea>'.$bl3_pub.'</textarea><br>'; ?>
        <? echo 'BL4 Cost>0.14, ROI < -20 <textarea>'.$bl4_pub.'</textarea><br>'; ?>
        <? echo 'BL5 Cost>0.30, ROI < -15 <textarea>'.$bl5_pub.'</textarea><br>'; ?>
        <? echo 'BL6 ROI < 0 <textarea>'.$bl6_pub.'</textarea><br>'; ?>
        <? echo 'WL7 ROI > 20, lead > 0<textarea>'.$bl7_pub.'</textarea><br>'; ?>
        <? echo 'BL4 Cost>0.12, ROI < 20 <textarea>'.$bl8_pub.'</textarea><br>'; ?>
        <? echo 'BL2 Click>150, ROI < 0 <textarea>'.$bl9_pub.'</textarea><br>'; ?>
        <? echo 'epm<0.09 add BL <textarea>'.$bl10_pub.'</textarea><br>'; ?>
        <? echo 'Oll pub<textarea>'.$tot_list.'</textarea><br>'; ?>
<a href="https://gaka.io/rtb/?p=camp_det_geo&cmpid=<?=$_GET['cmpid'];?>&act=del_geo_50cl_ROI_m65">Гео > 50 AND ROI < -40%</a><br>
<a href="https://gaka.io/rtb/?p=camp_det_geo&cmpid=<?=$_GET['cmpid'];?>&act=del_geo_0cl_ROI_0">del_geo_0cl_ROI_0</a><br>
<a href="https://gaka.io/rtb/?p=camp_det_geo&cmpid=<?=$_GET['cmpid'];?>&act=del_geo_100cl_ROI_m60">del_geo_100cl_ROI_-60</a><br>
<a href="https://gaka.io/rtb/?p=camp_det_geo&cmpid=<?=$_GET['cmpid'];?>&act=del_geo_100cl_ROI_0">del_geo_100cl_ROI_0</a><br>

    </div>
  
</div>
</main>