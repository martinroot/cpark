<link rel="stylesheet" type="text/css" href="/rtb/js/calendar/tcal.css" />
<script type="text/javascript" src="/rtb/js/calendar/tcal.js"></script>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Инсталлы -> Триалы -> источники</h1> 
    <?

if ($_GET['app'])
{
  $app_id=$_GET['app'];
}
else
{
  $app_id=6;
}

//================
if ($_GET['ts'])
{
  $ts_id=$_GET['ts'];
}elseif ($_GET['app']=='0')
{
  $ts_id='0';
}else
{
  $ts_id='999';
}
//echo '<h1>'.$ts_id.'</h1>';
   $date_from=date('Y-m-d', strtotime("-7 day"));
   $date_to=date('Y-m-d', time());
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
       $date_to=date('Y-m-d', time());
       $select_today=' selected';
   }
   elseif ($_GET['fast_data']=='yesterday')
   {
       $date_from=date('Y-m-d', strtotime("-1 day"));
       $date_to=date('Y-m-d', strtotime("-1 day"));
       $select_yesterday=' selected';
   }
   elseif ($_GET['fast_data']=='l7d')
   {
       $date_from=date('Y-m-d', strtotime("-7 day"));
       $date_to=date('Y-m-d', time());
       $select_l7d=' selected';
   }
   elseif ($_GET['fast_data']=='l14d')
   {
       $date_from=date('Y-m-d', strtotime("-14 day"));
       $date_to=date('Y-m-d', time());
       $select_l14d=' selected';
   }
   elseif ($_GET['fast_data']=='l30d')
   {
       $date_from=date('Y-m-d', strtotime("-30 day"));
       $date_to=date('Y-m-d', time());
       $select_l30d=' selected';
   }
   elseif ($_GET['fast_data']=='at')
   {
       $date_from=date('Y-m-d', strtotime("-365 day"));
       $date_to=date('Y-m-d', time());
       $select_at=' selected';
   }
   ?>
    
    
<!-- Выбор приложения и даты -->
        <form>
 <div class="contaner">
 <div class="form-row align-items-center justify-content-end">
       
    <div class="col-lg-2 col-6">
                <input type="hidden" name="p" value="sub_cpi_source_rep" />
                <select class="form-control form-control-sm tcal" name="app">
                <?
                if ($_GET['app'] && $_GET['app']==0) $selected=' selected';
                else $selected='';
                
                echo '<option '.$selected.' value="0">ALL APPS</option>';
            
          $selected='';
          $query = 'SELECT * FROM `apps`';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            if ($line654['id']==$app_id) $selected=' selected';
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
              <h5>Подписки по источника</h5>
         
            <div class="table-responsive">
                <table class="table table-striped table-sm">
                <thead>
                        <tr>
                            <th>TS</th>
                            <th>Install</th>
                            <th>CR to trial</th>
                            <th>Trial</th>
                            <th>Check_API</th>
                            <th>Open trial</th>
                            <th>Pay</th>
                            <th>Rev $</th>
                            <th>EPT</th>
                            <th>EPI</th>
                            <th>Wait Pay</th>
                            <th>Wait Rev</th>
                            <th>Cancel</th>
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

          $query = 'SELECT traffic_offer, SUM(CASE WHEN trial= 1 AND paymentState = 0 AND sub_update = 1 THEN 1 ELSE 0 END) as trial_waitpay, SUM(CASE WHEN trial= 1 AND cancelReason = 0  AND sub_update = 1 THEN 1 ELSE 0 END) as trial_cancel, SUM(CASE WHEN trial= 1 AND paymentState = 2  AND sub_update = 1 AND cancelReason = 5  THEN 1 ELSE 0 END) as trial_active, SUM(CASE WHEN trial= 1 AND paymentState = 1 THEN 1 ELSE 0 END) as pay_count,SUM(CASE WHEN trial= 1 AND sub_update = 1 THEN 1 ELSE 0 END) as api,SUM(trial) as t_trial, SUM(install) as t_install FROM `event_click` WHERE '.$where_find_app.' geo_cc <> "" AND '.$where_find_ts.' data >= "'.$date_from.'" AND data <= "'.$date_to.'" AND install=1 GROUP BY `traffic_offer` order by `t_trial` desc';
          //echo '<textarea>'.$query.'</textarea>';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            $query_name = 'SELECT * FROM `offer` WHERE id="'.$line654['traffic_offer'].'"';
            $result_name = $conn->query($query_name);
            if ($result_name->num_rows > 0) while($line_name = $result_name->fetch_assoc()) 
            {
              $offer_name=$line_name['name'];
            }
            $cr=round($line654['t_trial']/($line654['t_install']/100),1);
            if ($arr_cr_source=='') $arr_cr_source.=round($cr,0);
            else $arr_cr_source.=', '.round($cr,0).'';
            $cr_to_trial=round($line654['t_trial']/($line654['t_install']/100),0);
            $summ_rev=$line654['pay_count']*30;
            $summ_rev_wait=$line654['trial_waitpay']*30;
            $ept=round($summ_rev/$line654['api'],2);
            $epi=round($summ_rev/$line654['t_install'],2);
            $pec_trial_active=round($line654['trial_active']/($line654['api']/100),0);
            $pec_pay_count=round($line654['pay_count']/($line654['api']/100),0);
            $pec_trial_waitpay=round($line654['trial_waitpay']/($line654['api']/100),0);
            $pec_trial_cancel=round($line654['trial_cancel']/($line654['api']/100),0);

            $total_install=$total_trial+$line654['t_install'];
            $total_trial=$total_trial+$line654['t_trial'];
            $total_api=$total_api+$line654['api'];
            $total_active=$total_active+$line654['trial_active'];
            $total_paycount=$total_paycount+$line654['pay_count'];
            $total_rev=$total_rev+$summ_rev;
            $total_waitpaycount=$total_paycount+$line654['trial_waitpay'];
            $total_trial_cancel=$total_trial_cancel+$line654['trial_cancel'];
            echo '<tr>
    
              <td>'.$offer_name.'</td>
              <td>'.$line654['t_install'].'</td>
              <td>'.$cr_to_trial.'%</td>
              <td>'.$line654['t_trial'].'</td>
              <td>'.$line654['api'].'</td>
              <td>'.$line654['trial_active'].'&nbsp<b>['.$pec_trial_active.'%]</b></td>
              <td>'.$line654['pay_count'].'&nbsp<b>['.$pec_pay_count.'%]</b></td>
              <td>'.$summ_rev.'</td>
              <td>'.$ept.'$</td>
              <td>'.$epi.'$</td>
              <td>'.$line654['trial_waitpay'].'&nbsp<b>['.$pec_trial_waitpay.'%]</b></td>
              <td>'.$summ_rev_wait.'</td>
              <td>'.$line654['trial_cancel'].'&nbsp<b>['.$pec_trial_cancel.'%]</b></td>
            </tr>';
          }
          echo '<tr>
          <td>total:</td>
          <td><b>'.$total_install.'</b></td>
          <td><b>-</b></td>
          <td><b>'.$total_trial.'</b></td>
          <td><b>'.$total_api.'</b></td>
          <td><b>'.$total_active.'</b></td>
          <td><b>'.$total_paycount.'</b></td>
          <td><b>'.$total_rev.'</b></td>
          <td>-</td>
          <td>-</td>
          <td><b>'.$total_waitpaycount.'</b></td>
          <td>-</td>
          <td><b>'.$total_trial_cancel.'</b></td>
        </tr>';
          ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
</div>
</main>