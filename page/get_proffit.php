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
        }
      ?>
     
        <h1 class="h2">Статистика по кампании</h1> 
    <?

if ($_GET['ts']) $ts_id=$_GET['ts'];
else $ts_id=2;

//var_dump ($_GET);
//var_dump ($_POST);

//echo '<h1>'.$ts_id.'</h1>';
$date_from=date('Y-m-d', strtotime("-90 day"));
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
 $date_from=date('Y-m-d H',  strtotime("-4 hour"));
 $date_from.=':00:00';
 $date_to=date('Y-m-d H', strtotime("-4 hour"));
 $date_to.=':59:00';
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
   ?>
    
    
<!-- Выбор приложения и даты -->
        <form>
 <div class="contaner">
 <div class="form-row align-items-center justify-content-end">
       
    <div class="col-lg-2 col-6">
                <input type="hidden" name="p" value="get_proffit" />
                <select class="form-control form-control-sm tcal" name="ts">
                <?
                if ($_GET['ts'] && $_GET['ts']==0) $selected=' selected';
                else $selected='';
                
                echo '<option '.$selected.' value="0">ALL TS</option>';
            
          $selected='';
          $query = 'SELECT * FROM `source`';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            if ($line654['id']==$ts_id) $selected=' selected';
            else $selected='';
            echo '<option '.$selected.' value="'.$line654['id'].'">'.$line654['name'].'</option>';
          }
        
?>
                </select>
            </div>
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
       
              <h5> <?=$camp_name;?> по часам</h5>
          
            <div class="table-responsive">
           <a href="/rtb/?p=hours_camp&cmpid=<?=$_GET['cmpid'];?>">hours_capm</a><br>
         
                <table class="table table-striped table-sm">
                <thead>
                        <tr>
                            <th>Camp</th>
                            <th>Click</th>
                            <th>Leads</th>
                            <th>CPC</th>
                            <th>EPC</th>
                            <th>CPM_ROI70+</th>
                            <th>Cost</th>
                            <th>Rev $</th>
                            <th>Proff</th>
                            <th>ROI</th>
                            <th>SQL</th>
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
           //=============
           if ($_GET['app']==0) $where_find_app='';
           else $where_find_app='app_id="'.$app_id.'" AND ';
          // $date_7 = strtotime(date("Y-m-d", strtotime("-7 day")));
          $total_trial=0;
          $total_api=0;
          $total_active=0;
          $total_paycount=0;
          $total_waitpaycount=0;
          $total_trial_cancel=0;
          $tot_spend_bl=0;
          $tot_proff_wl=0;
          $wl_pub="";
          $bl1_pub="";
          $bl2_pub="";
          $bl3_pub="";
          $bl4_pub="";
          $bl5_pub="";
          $bl6_pub="";
          $bl7_pub="";
          $rev_sum_wl="";
          $cost_sum_wl="";
          //$query = 'SELECT camp_id, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "0000-00-00 00:00:00" GROUP BY `camp_id` order by `click_count` desc';
          $query = 'SELECT token1, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click2` WHERE click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" AND `source_id`="'.$ts_id.'" GROUP BY `token1` having lead_sum > 10 order by `lead_sum` desc';
          echo '<textarea>'.$query.'</textarea>';
         // $query = 'SELECT traffic_offer,SUM(CASE WHEN paymentState = 0 AND sub_update = 1 THEN 1 ELSE 0 END) as trial_waitpay, SUM(CASE WHEN cancelReason = 0  AND sub_update = 1 THEN 1 ELSE 0 END) as trial_cancel, SUM(CASE WHEN paymentState = 2  AND sub_update = 1 AND cancelReason = 5  THEN 1 ELSE 0 END) as trial_active, SUM(CASE WHEN paymentState = 1 THEN 1 ELSE 0 END) as pay_count,SUM(CASE WHEN sub_update = 1 THEN 1 ELSE 0 END) as api,SUM(trial) as t_trial FROM `event_click` WHERE '.$where_find_app.' geo_cc <> "" AND '.$where_find_ts.' data >= "'.$date_from.'" AND data <= "'.$date_to.'" AND trial=1 GROUP BY `traffic_offer` order by `t_trial` desc';
          //echo '<textarea>'.$query.'</textarea>';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            $cpc=round(($line654['cost_sum']/$line654['click_count'])*1000,3);
            $epc=round(($line654['rev_sum']/$line654['click_count'])*1000,3);
            $cpm_roi70=round((($line654['rev_sum']/$line654['click_count'])*1000)/2,3);

            if ($line654['cost_sum']>0) $roi=round((($line654['rev_sum']-$line654['cost_sum'])/$line654['cost_sum'])*100,1);
            else $roi=-100;
            $bg_color='4db8ff';
          

            $prof=round($line654['rev_sum']-$line654['cost_sum'],2);
            echo '<tr style="background-color: #'.$bg_color.' !important;">
              <td>'.$line654['token1'].'</td>
              <td>'.$line654['click_count'].'</td>
              <td>'.$line654['lead_sum'].'</td>
              <td>'.$cpc.'</td>
              <td>'.$epc.'</td>
              <td><b>'.$cpm_roi70.'</b></td>
              <td>'.round($line654['cost_sum'],3).'</td>
              <td>'.round($line654['rev_sum'],3).'</td>
              <td>'.$prof.'</td>
              <td>'.$roi.'%</td>
              <td>-/td>
            </tr>';
            $query_pr = 'SELECT camp_id, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click2` WHERE click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" AND `source_id`="'.$ts_id.'"  AND `token1`="'.$line654['token1'].'" GROUP BY `camp_id` having lead_sum > 0 order by `click_count` desc';
            //$query = 'SELECT traffic_offer,SUM(CASE WHEN paymentState = 0 AND sub_update = 1 THEN 1 ELSE 0 END) as trial_waitpay, SUM(CASE WHEN cancelReason = 0  AND sub_update = 1 THEN 1 ELSE 0 END) as trial_cancel, SUM(CASE WHEN paymentState = 2  AND sub_update = 1 AND cancelReason = 5  THEN 1 ELSE 0 END) as trial_active, SUM(CASE WHEN paymentState = 1 THEN 1 ELSE 0 END) as pay_count,SUM(CASE WHEN sub_update = 1 THEN 1 ELSE 0 END) as api,SUM(trial) as t_trial FROM `event_click` WHERE '.$where_find_app.' geo_cc <> "" AND '.$where_find_ts.' data >= "'.$date_from.'" AND data <= "'.$date_to.'" AND trial=1 GROUP BY `traffic_offer` order by `t_trial` desc';
            //echo '<textarea>'.$query.'</textarea>';
            $result_pr = $conn->query($query_pr);
            if ($result_pr->num_rows > 0) while($line_pr = $result_pr->fetch_assoc()) 
            {
              $cpc_c=round(($line_pr['cost_sum']/$line_pr['click_count'])*1000,3);
              $epc_c=round(($line_pr['rev_sum']/$line_pr['click_count'])*1000,3);
              $cpm_roi75_c=round((($line_pr['rev_sum']/$line_pr['click_count'])*1000)/3,3);
              $query_pr_name = 'SELECT * FROM `campaings` WHERE `id` = '.$line_pr['camp_id'];
              $result_pr_name = $conn->query($query_pr_name);
              if ($result_pr_name->num_rows > 0) while($line_pr_name = $result_pr_name->fetch_assoc()) 
              {
                $name_camp=$line_pr_name['name'];
                $camp_id_jjj=$line_pr_name['id'];
                $offer_id_camp=$line_pr_name['offer_id'];

              }
             
              
              if ($line_pr['cost_sum']>0) $roi2=round((($line_pr['rev_sum']-$line_pr['cost_sum'])/$line_pr['cost_sum'])*100,1);
              else $roi2=-100;
              $prof2=round($line_pr['rev_sum']-$line_pr['cost_sum'],2);
              if ($roi2>=0 && $roi2<=20) $bg_color2='f4ffed';
              if ($roi2>20 && $roi2<=50) $bg_color2='deffc9';
              if ($roi2>50) $bg_color2='c4fca2';
              if ($roi2>-30 && $roi2<0) $bg_color2='faf2f2';
              if ($roi2>-50 && $roi2<-30) $bg_color2='ffdede';
              if ($roi2<-50) $bg_color2='faa7a7';
              $costttt=round($line_pr['cost_sum'],3);
              $revvvvvv=round($line_pr['rev_sum'],3);
             
              $query299 = 'INSERT INTO `proffit_target` (`id`, `pub_name`, `camp_id`, `click`, `leads`, `cpm`, `epm`, `cpm_r70`, `cost`, `rev`, `proff`, `ROI`, `geo`, `offerid`, `full_name`, `status`, `uniq_pub_cmp_id`)
              VALUES (NULL, "'.$line654['token1'].'", "'.$camp_id_jjj.'", "'.$line_pr['click_count'].'", "'.$line_pr['lead_sum'].'", "'.$cpc_c.'", "'.$epc_c.'", "'.$cpm_roi75_c.'", "'.$costttt.'", "'.$revvvvvv.'", "'.$prof2.'", "'.$roi2.'", "", "'.$offer_id_camp.'", "", "0", "'.$line654['token1'].'-'.$camp_id_jjj.'");';
              $result287 = $conn->query($query299);
              echo '<tr style="background-color: #'.$bg_color2.' !important;">
              <td>'.$name_camp.'</td>
              <td>'.$line_pr['click_count'].'</td>
              <td>'.$line_pr['lead_sum'].'</td>
              <td>'.$cpc_c.'</td>
              <td>'.$epc_c.'</td>
              <td><b>'.$cpm_roi75_c.'</b></td>
              <td>'.round($line_pr['cost_sum'],3).'</td>
              <td>'.round($line_pr['rev_sum'],3).'</td>
              <td>'.$prof2.'</td>
              <td>'.$roi2.'%</td>
              <td>'.$result287.'%</td>

            </tr>';



            }
    
            

}
          echo '<tr>
          <td>total:</td>
          <td><b>-</b></td>
          <td><b>-</b></td>
          <td><b>-</b></td>
          <td><b>-</b></td>
          <td><b>-</b></td>
        </tr>';
          ?>
                    </tbody>
                </table>
            </div>
        </div>
        <? 
        $roi_wl=round((($rev_sum_wl-$cost_sum_wl)/$cost_sum_wl)*100,1);
        echo 'Расход по вайтлисту'.$cost_sum_wl.'$<br>';
        echo 'Прибыль по ВайтЛИсту'.$tot_proff_wl.'$ ROI '.$roi_wl.'%<br>';
      echo 'Расход по пабам из блека '.$tot_spend_bl.'$<br>';
      echo 'BL Click > 400, ROI < 20 <textarea>'.$bl1_pub.'</textarea><br>'; 
       echo 'WL ROI > 20 <textarea>'.$wl_pub.'</textarea><br>'; ?>
     
    </div>
    
</div>
</main>