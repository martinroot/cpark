<link rel="stylesheet" type="text/css" href="/rtb/js/calendar/tcal.css" />
<script type="text/javascript" src="/rtb/js/calendar/tcal.js"></script>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">По часам</h1> 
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

   /* Фильтр по гео. Принимаем список через запятую или пробел: "GB", "GB,DE US".
      В запрос подставляем ТОЛЬКО двухбуквенные коды из собственного разбора —
      значение из адреса в SQL не попадает ни при каком вводе. */
   $geo_raw  = isset($_GET['geo']) ? (string)$_GET['geo'] : '';
   $geo_list = [];
   foreach (preg_split('/[^A-Za-z]+/', strtoupper($geo_raw), -1, PREG_SPLIT_NO_EMPTY) as $g)
       if (strlen($g) === 2 && !in_array($g, $geo_list, true)) $geo_list[] = $g;
   $geo_list = array_slice($geo_list, 0, 50);
   $where_geo = $geo_list ? ' geo IN ("' . implode('","', $geo_list) . '") AND ' : '';
   $geo_show  = implode(',', $geo_list);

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
                <input type="hidden" name="p" value="hours_camp" />
                <input type="hidden" name="cmpid" value="<?=$_GET['cmpid'];?>" />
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
          <div class="col-lg-1 col-4">
        <input type="text" name="geo" class="form-control form-control-sm"
               placeholder="GEO" title="Гео через запятую, например GB или GB,DE. Пусто — все."
               value="<?=htmlspecialchars($geo_show, ENT_QUOTES);?>" />
    </div>
                <div class="col-lg-2 col-4">
    <select onchange="this.form.submit()" class="form-control  form-control-sm" name="fast_data" id="exampleFormControlSelect1">
    <option <?=$select_custom;?> value="custom">Custom date</option>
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
        <?
        $query = 'SELECT * FROM `campaings` WHERE `id` = '.$_GET['cmpid'];
        $result = $conn->query($query);
        if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
        {
          $camp_name=$line654['name'];
        }
          ?>
              <h5><?=$camp_name;?> по часам</h5>
              <? include ('menu_camp.php'); ?>
            <div class="table-responsive">
           
         <?
      

         ?>
                <table class="table table-striped table-sm">
                <thead>
                        <tr>
                            <th>Camp</th>
                            <th>Click</th>
                            <th>Leads</th>
                            <th>CR</th>
                            <th>CPI</th>
                            <th>CPC</th>
                            <th>EPC</th>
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



           if ($ts_id==0) $where_find_ts='';
           else $where_find_ts='`source_id` = '.$ts_id.' AND ';


          // $date_7 = strtotime(date("Y-m-d", strtotime("-7 day")));
         $total_click=0;
         $total_leads=0;
         $total_spend=0;
         $total_rev=0;
         
          //$query = 'SELECT camp_id, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "0000-00-00 00:00:00" GROUP BY `camp_id` order by `click_count` desc';
          $query = 'SELECT click_time, hour(click_time) as h,COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE '.$where_find_ts.$where_geo.' click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" AND camp_id='.$_GET['cmpid'].' GROUP BY hour(click_time) order by `h` desc';
          //echo '<textarea>'.$query.'</textarea>';
          //$query = 'SELECT traffic_offer,SUM(CASE WHEN paymentState = 0 AND sub_update = 1 THEN 1 ELSE 0 END) as trial_waitpay, SUM(CASE WHEN cancelReason = 0  AND sub_update = 1 THEN 1 ELSE 0 END) as trial_cancel, SUM(CASE WHEN paymentState = 2  AND sub_update = 1 AND cancelReason = 5  THEN 1 ELSE 0 END) as trial_active, SUM(CASE WHEN paymentState = 1 THEN 1 ELSE 0 END) as pay_count,SUM(CASE WHEN sub_update = 1 THEN 1 ELSE 0 END) as api,SUM(trial) as t_trial FROM `event_click` WHERE '.$where_find_app.' geo_cc <> "" AND '.$where_find_ts.' data >= "'.$date_from.'" AND data <= "'.$date_to.'" AND trial=1 GROUP BY `traffic_offer` order by `t_trial` desc';
          //echo '<textarea>'.$query.'</textarea>';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            $view=0;
            $query_name = 'SELECT * FROM `campaings` WHERE id="'.$line654['camp_id'].'"';
            $result_name = $conn->query($query_name);
            if ($result_name->num_rows > 0) while($line_name = $result_name->fetch_assoc()) 
            {
              $camp_name=$line_name['name'];
              $status_camp_bd=$line_name['active'];
            }
            if ($active=='1' && $status_camp_bd=='1') $view=1;
            if ($active=='2'  && $status_camp_bd=='0')  $view=1;
            if ($active=='0')  $view=1;
            
           
            if ($view==1)
            {
              $total_click=$total_click+$line654['click_count'];
            $total_leads=$total_leads+$line654['lead_sum'];
            $total_spend=$total_spend+$line654['cost_sum'];
            $total_rev=$total_rev+$line654['rev_sum'];
            if ($line654['cost_sum']>0) $roi=round((($line654['rev_sum']-$line654['cost_sum'])/$line654['cost_sum'])*100,1);
            else $roi=-100;
            $cr = ($line654['click_count']>0) ? round((($line654['lead_sum']/$line654['click_count'])*100),2) : 0;
            $cpi = ($line654['lead_sum']>0) ? round($line654['cost_sum']/$line654['lead_sum'],3) : 0;
            $cpc = ($line654['click_count']>0) ? round(($line654['cost_sum']/$line654['click_count']),4) : 0;
            $epc = ($line654['click_count']>0) ? round(($line654['rev_sum']/$line654['click_count']),4) : 0;


            if ($roi>=0 && $roi<=20) $bg_color='f4ffed';
            if ($roi>20 && $roi<=50) $bg_color='deffc9';
            if ($roi>50) $bg_color='c4fca2';

            if ($roi>-30 && $roi<0) $bg_color='faf2f2';
            if ($roi>-50 && $roi<-30) $bg_color='ffdede';
            if ($roi<-50) $bg_color='faa7a7';

            echo '<tr style="background-color: #'.$bg_color.' !important;">
              <td>'.$line654['h'].':00</td>
              <td>'.$line654['click_count'].'</td>
              <td>'.$line654['lead_sum'].'</td>
              <td>'.$cr.'</td>
              <td>'.$cpi.'</td>
              <td>'.$cpc.'</td>
              <td>'.$epc.'</td>
              <td>'.round($line654['cost_sum'],3).'</td>
              <td>'.round($line654['rev_sum'],3).'</td>
              <td>'.round($line654['rev_sum']-$line654['cost_sum'],3).'</td>
              <td>'.$roi.'%</td>
            
            </tr>';
            }
            
          }
         
          if ($total_spend>0)  $roi_total=round((($total_rev-$total_spend)/$total_spend)*100,1);
          else $roi_total=-100;

        

          echo '<tr>
          <td>total:</td>
          <td><b>'.$total_click.'</b></td>
          <td><b>'.$total_leads.'</b></td>
          <td><b>-</b></td>
          <td><b>-</b></td>
          <td><b>-</b></td>
          <td><b>-</b></td>
          <td><b>'.round($total_spend,3).'</b></td>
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