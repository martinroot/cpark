<link rel="stylesheet" type="text/css" href="/rtb/js/calendar/tcal.css" />
<script type="text/javascript" src="/rtb/js/calendar/tcal.js"></script>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Прогноз прибыли</h1> 
    <?
//error_reporting(E_ALL);
//ini_set('display_errors', 1);
//echo '<h1>'.$ts_id.'</h1>';
   $date_from=date('Y-m-d', time());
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

   if ($_GET['ts']) $ts_id=$_GET['ts'];
   else $ts_id=0;

   if ($_GET['active']) $active=$_GET['active'];
   else $active=0;

   if ($_GET['sort']) $sort=$_GET['sort'];
   else $sort='click_count';

   ?>
    
  
<!-- Выбор приложения и даты -->
        <form>
 <div class="contaner">
 <div class="form-row align-items-center justify-content-end">
 <div class="col-lg-2 col-6">
          <select class="form-control form-control-sm tcal" name="active">
            <option value="0">Все</option>';
            <option value="1">Вкл</option>';
            <option value="2">Выкл</option>';
                </select>
            </div>
    <div class="col-lg-2 col-6">
                <input type="hidden" name="p" value="calc_profit" />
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
              <h5>Кампании</h5>
         
            <div class="table-responsive">
           
         <?
         $actual_link = 'https://'.$_SERVER['HTTP_HOST'].$_SERVER['PHP_SELF'];
        // echo $actual_link;
         if (strpos('?',$actual_link)===false)
         {
           $url_sort_click=$actual_link.'?sort=click_count';
           $url_sort_lead=$actual_link.'?sort=lead_sum';
           $url_sort_cost=$actual_link.'?sort=cost_sum';
         }else
         {
          $url_sort_click=$actual_link.'&sort=click_count';
          $url_sort_lead=$actual_link.'&sort=lead_sum';
          $url_sort_cost=$actual_link.'&sort=cost_sum';
         }


     

         ?>
                <table class="table table-striped table-sm">
                <thead>
                        <tr>
                            <th>type</th>
                            <th>auto</th>
                            <th>Camp</th>
                            <th>edit</th>
                            <th><a href="<?=$url_sort_click;?>">Click</a></th>
                            <th><a href="<?=$url_sort_lead;?>">Leads</a></th>
                            <th><a href="<?=$url_sort_cost;?>">Cost</a></th>
                            <th>CR</th>
                            <th>CPI</th>
                            <th>CPM</th>
                            <th>EPM</th>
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



           if ($ts_id==0) $where_find_ts='';
           else $where_find_ts='`source_id` = '.$ts_id.' AND ';


          // $date_7 = strtotime(date("Y-m-d", strtotime("-7 day")));
         $total_click=0;
         $total_leads=0;
         $total_spend=0;
         $total_rev=0;
         
          //$query = 'SELECT camp_id, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "0000-00-00 00:00:00" GROUP BY `camp_id` order by `click_count` desc';
          $query = 'SELECT 
          camp_id,
          token1,
          COUNT(*) as click_count, 
          SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, 
          SUM(cpc) as cost_sum, SUM(rev) as rev_sum
          FROM 
          `click` as t1
          WHERE
          '.$where_find_ts.' click_time >= "'.$date_from.'" 
          AND click_time <= "'.$date_to.'" 
          GROUP BY `camp_id`,token1
          HAVING
          (rev_sum-cost_sum)>0
          order by camp_id desc';
          //echo '<textarea>'.$query.'</textarea>';
          //$query = 'SELECT traffic_offer,SUM(CASE WHEN paymentState = 0 AND sub_update = 1 THEN 1 ELSE 0 END) as trial_waitpay, SUM(CASE WHEN cancelReason = 0  AND sub_update = 1 THEN 1 ELSE 0 END) as trial_cancel, SUM(CASE WHEN paymentState = 2  AND sub_update = 1 AND cancelReason = 5  THEN 1 ELSE 0 END) as trial_active, SUM(CASE WHEN paymentState = 1 THEN 1 ELSE 0 END) as pay_count,SUM(CASE WHEN sub_update = 1 THEN 1 ELSE 0 END) as api,SUM(trial) as t_trial FROM `event_click` WHERE '.$where_find_app.' geo_cc <> "" AND '.$where_find_ts.' data >= "'.$date_from.'" AND data <= "'.$date_to.'" AND trial=1 GROUP BY `traffic_offer` order by `t_trial` desc';
          //echo '<textarea>'.$query.'</textarea>';
          $result = $conn->query($query);
          $prev=0;
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            if ($prev==0) $prev=$line654['camp_id'];
            if ($prev==$line654['camp_id'])
            {
              $lead_sum=$lead_sum+$line654['lead_sum'];
              $click_count=$click_count+$line654['click_count'];
              $cost_sum=$cost_sum+$line654['cost_sum'];
              $rev_sum=$rev_sum+$line654['rev_sum'];
            }else
            {
              if ($lead_sum==0) $lead_sum=$line654['lead_sum'];
              if ($click_count==0) $click_count=$line654['click_count'];
              if ($cost_sum==0) $cost_sum=$line654['cost_sum'];
              if ($rev_sum==0) $rev_sum=$line654['rev_sum'];
              $query_name = 'SELECT * FROM `campaings` WHERE id="'.$prev.'"';
              $result_name = $conn->query($query_name);
            if ($result_name->num_rows > 0) while($line_name = $result_name->fetch_assoc()) 
            {
              $camp_name=$line_name['name'];
              $status_camp_bd=$line_name['active'];
              $cpm_type=$line_name['type'];
              $cpm_auto=$line_name['auto'];
            }

            if  ($cpm_type==1) $button='<span class="badge bg-info text-dark" style="color: #ffffff !important;">CPM</span>';
            if  ($cpm_type==2) $button='<span class="badge bg-warning text-dark" style="color:#fff;">SCPA</span>';

            if  ($cpm_auto==1) $button_auto='<span class="badge bg-success" style="color: #ffffff !important;">auto</span>';
            else $button_auto='';
              $total_click=$total_click+$click_count;
              $total_leads=$total_leads+$lead_sum;
              $total_spend=$total_spend+$cost_sum;
              $total_rev=$total_rev+$rev_sum;
              if ($cost_sum>0) $roi=round((($rev_sum-$cost_sum)/$cost_sum)*100,1);
              else $roi=-100;

            if ($roi>=0 && $roi<=20) $bg_color='f4ffed';
            if ($roi>20 && $roi<=50) $bg_color='deffc9';
            if ($roi>50) $bg_color='c4fca2';

            if ($roi>-30 && $roi<0) $bg_color='faf2f2';
            if ($roi>-50 && $roi<-30) $bg_color='ffdede';
            if ($roi<-50) $bg_color='faa7a7';
            $cr=round((($lead_sum/$click_count)*100),2);
            $cpi=round($cost_sum/$lead_sum,2);
            $cpc=round(($cost_sum/$click_count)*1000,3);
            $epc=round(($rev_sum/$click_count)*1000,3);
            
            echo '<tr style="background-color: #'.$bg_color.' !important;">
            <td>'.$button.'</td>
            <td>'.$button_auto.'</td>
            <td><a style="color: #000;" href="https://martinroot.ru/?p=camp_stat_det&cmpid='.$line654['camp_id'].'">'.$camp_name.'</a></td>
              <td><a href="https://martinroot.ru/?p=edit_camp&cmpid='.$line654['camp_id'].'">edit</a></td>
              <td>'.$click_count.'</td>
              <td>'.$lead_sum.'</td>
              <td>'.round($cost_sum,3).'</td>
              <td>'.$cr.'%</td>
              <td>'.$cpi.'</td>
              <td>'.$cpc.'</td>
              <td>'.$epc.'</td>
              <td>'.round($rev_sum,3).'</td>
              <td>'.round($rev_sum-$cost_sum,3).'</td>
              <td>'.$roi.'%</td>
              
            </tr>';
              $prev=$line654['camp_id'];
              $lead_sum=0;
              $click_count=0;
              $cost_sum=0;
              $rev_sum=0;

            }


            
          }
    //      <th>CR</th>
   //       <th>CPI</th>
    //      <th>CPC/th>
   //       <th>EPC</th>
          if ($total_spend>0)  $roi_total=round((($total_rev-$total_spend)/$total_spend)*100,1);
          else $roi_total=-100;
          echo '<tr>
          <td></td>
          <td></td>
          <td>total:</td>
          <td></td>
          <td><b>'.$total_click.'</b></td>
          <td><b>'.$total_leads.'</b></td>
          <td><b>'.round($total_spend,3).'</b></td>
          <td>-</td>
          <td>-</td>
          <td>-</td>
          <td>-</td>
          <td><b>'.round($total_rev,3).'</b></td>
          <td><b>'.round($total_rev-$total_spend,3).'</b></td>
          <td>'.$roi_total.'%</td>
        </tr>';
          ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
</div>
</main>