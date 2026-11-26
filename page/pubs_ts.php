<link rel="stylesheet" type="text/css" href="/rtb/js/calendar/tcal.css" />
<script type="text/javascript" src="/rtb/js/calendar/tcal.js"></script>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Триалы - источники</h1> 
    <?
//error_reporting(E_ALL);
//ini_set('display_errors', 1);
//echo '<h1>'.$ts_id.'</h1>';
   $date_from=date('Y-m-d h:i:s', strtotime("-7 day"));
   $date_to=date('Y-m-d h:i:s', strtotime("+1 day"));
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
       $date_from=date('Y-m-d h:i:s', time());
       $date_to=date('Y-m-d h:i:s', time());
       $select_today=' selected';
   }
   elseif ($_GET['fast_data']=='yesterday')
   {
       $date_from=date('Y-m-d h:i:s', strtotime("-1 day"));
       $date_to=date('Y-m-d h:i:s', strtotime("-1 day"));
       $select_yesterday=' selected';
   }
   elseif ($_GET['fast_data']=='l7d')
   {
       $date_from=date('Y-m-d h:i:s', strtotime("-7 day"));
       $date_to=date('Y-m-d h:i:s', time());
       $select_l7d=' selected';
   }
   elseif ($_GET['fast_data']=='l14d')
   {
       $date_from=date('Y-m-d h:i:s', strtotime("-14 day"));
       $date_to=date('Y-m-d h:i:s', time());
       $select_l14d=' selected';
   }
   elseif ($_GET['fast_data']=='l30d')
   {
       $date_from=date('Y-m-d h:i:s', strtotime("-30 day"));
       $date_to=date('Y-m-d h:i:s', time());
       $select_l30d=' selected';
   }
   elseif ($_GET['fast_data']=='at')
   {
       $date_from=date('Y-m-d h:i:s', strtotime("-365 day"));
       $date_to=date('Y-m-d h:i:s', time());
       $select_at=' selected';
   }
   ?>
    
    
<!-- Выбор приложения и даты -->
        <form>
 <div class="contaner">
 <div class="form-row align-items-center justify-content-end">
       
    <div class="col-lg-2 col-6">
                <input type="hidden" name="p" value="pubs_ts" />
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
              <h5>Кампании</h5>
         
            <div class="table-responsive">
           
         
                <table class="table table-striped table-sm">
                <thead>
                        <tr>
                        <th>pid</th>
                            <th>pub_n</th>
                            <th>Click</th>
                            <th>Leads</th>
                            <th>Cost</th>
                            <th>Rev $</th>
                            <th>Test</th>
                            <th>Or1</th>
                            <th>Or2</th>
                            <th>Mv</th>
                            <th>Fc</th>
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
          $list_prop="";
          $list_kadam="";
          //$query = 'SELECT camp_id, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "0000-00-00 00:00:00" GROUP BY `camp_id` order by `click_count` desc';
          $query = 'SELECT token1, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" GROUP BY `token1` order by `click_count` desc';
          //echo '<textarea>'.$query.'</textarea>';
         // $query = 'SELECT traffic_offer,SUM(CASE WHEN paymentState = 0 AND sub_update = 1 THEN 1 ELSE 0 END) as trial_waitpay, SUM(CASE WHEN cancelReason = 0  AND sub_update = 1 THEN 1 ELSE 0 END) as trial_cancel, SUM(CASE WHEN paymentState = 2  AND sub_update = 1 AND cancelReason = 5  THEN 1 ELSE 0 END) as trial_active, SUM(CASE WHEN paymentState = 1 THEN 1 ELSE 0 END) as pay_count,SUM(CASE WHEN sub_update = 1 THEN 1 ELSE 0 END) as api,SUM(trial) as t_trial FROM `event_click` WHERE '.$where_find_app.' geo_cc <> "" AND '.$where_find_ts.' data >= "'.$date_from.'" AND data <= "'.$date_to.'" AND trial=1 GROUP BY `traffic_offer` order by `t_trial` desc';
          //echo '<textarea>'.$query.'</textarea>';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            $total_orient1=0;
            $total_orient2=0;
            $total_move=0;
            $total_focus=0;
            $pec_orient1=0;
            $pec_orient2=0;
            $pec_move=0;
            $pec_focus=0;
            $query_pubs = 'SELECT * FROM `source_pubs` WHERE `name` = "'.$line654['token1'].'" ORDER BY `name` ASC';
            $result_pubs = $conn->query($query_pubs);
            if ($result_pubs->num_rows > 0) while($line_pubs = $result_pubs->fetch_assoc()) 
            {
              $orient_phone_limit=$line_pubs['orient_phone_limit'];
              $orient_phone_test=$line_pubs['orient_phone_test'];

              if ($line_pubs['orient_phone_limit']==$line_pubs['orient_phone_test'] && $line_pubs['orient_phone_result']==0 && $line_pubs['visible_result']==0)
              {
                $total_pub_id=$line_pubs['id'];
               
                $query_calc = 'SELECT * FROM `click_temp` WHERE `pid` = '.$line_pubs['id'];
                $result_calc = $conn->query($query_calc);
                if ($result_calc->num_rows > 0) while($line_calc = $result_calc->fetch_assoc()) 
                {
                  
                  if ($line_calc['value_orient']!='0' && $line_calc['value_orient']!='null') $total_orient1=$total_orient1+1;
                  if ($line_calc['value_orient2']!='0' && $line_calc['value_orient2']!='null') $total_orient2=$total_orient2+1;
                  if (
                    $line_calc['value_orient']!='0' &&
                    $line_calc['value_orient']!='null' &&
                    $line_calc['value_orient2']!='null' &&
                    $line_calc['value_orient2']!='0' &&
                    $line_calc['value_orient']!=$line_calc['value_orient2']
                  ) $total_move=$total_move+1;
                  if ( $line_calc['focus']==2) $total_focus=$total_focus+1;
                  $line_pubs_ts=$line_pubs['source_id'];
                }
                $pec_orient1=round($total_orient1/($line_pubs['orient_phone_limit']/100),1);
                $pec_orient2=round($total_orient2/($line_pubs['orient_phone_limit']/100),1);
                $pec_move=round($total_move/($line_pubs['orient_phone_limit']/100),1);
                $pec_focus=round($total_focus/($line_pubs['orient_phone_limit']/100),1);

                if (($line_pubs_ts==2 && $pec_focus<10 && $line654['lead_sum']==0))
                {
                  $list_prop.=$line654['token1'].', ';
                }
                if (($line_pubs_ts==1 && $pec_focus<10 && $line654['lead_sum']==0))
                {
                  $list_kadam.=$line654['token1'].'
';
                }
              }

            }
           


            echo '<tr>
            
            <td>'.$total_pub_id.'</td>
              <td>'.$line654['token1'].'</td>
              <td>'.$line654['click_count'].'</td>
              <td>'.$line654['lead_sum'].'</td>
              <td>'.round($line654['cost_sum'],3).'</td>
              <td>'.round($line654['rev_sum'],3).'</td>
              <td>'.$orient_phone_limit.'/'.$orient_phone_test.'</td>
              <td>'.$pec_orient1.'%</td>
              <td>'.$pec_orient2.'%</td>
              <td>'.$pec_move.'%</td>
              <td>'.$pec_focus.'%</td>
            </tr>';
          }
          echo '<tr>
          <td>total:</td>
          <td><b>-</b></td>
          <td><b>-</b></td>
          <td><b>-</b></td>
          <td><b>-</b></td>
        </tr>';
        echo '<textarea>'.$list_prop.'</textarea>';
        echo '<textarea>'.$list_kadam.'</textarea>';
        
          ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
</div>
</main>