<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// init selects to avoid notices
$select_custom = $select_hour = $select_today = $select_yesterday = '';
$select_l7d = $select_l14d = $select_l30d = $select_at = '';

// sanitize helpers
function esc_sql($conn, $str) {
    return mysqli_real_escape_string($conn, $str);
}
?>
<link rel="stylesheet" type="text/css" href="/rtb/js/calendar/tcal.css" />
<script type="text/javascript" src="/rtb/js/calendar/tcal.js"></script>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">

        <h1 class="h2">Статистика по кампании</h1> 
    <?
// Дата по умолчанию
$date_from = date('Y-m-d', strtotime("-90 day")) . ' 00:00:00';
$date_to   = date('Y-m-d', time()) . ' 23:59:00';

$fast_data = isset($_GET['fast_data']) ? $_GET['fast_data'] : 'custom';
if (!in_array($fast_data, ['custom','hour','today','yesterday','l7d','l14d','l30d','at'], true)) {
    $fast_data = 'custom';
}

if (!empty($_GET['date_from']) && !empty($_GET['date_to']) && $fast_data == 'custom') {
    $df = strtotime($_GET['date_from']);
    $dt = strtotime($_GET['date_to']);
    if ($df !== false) $date_from = date('Y-m-d H:i:s', $df);
    if ($dt !== false) $date_to   = date('Y-m-d H:i:s', $dt);
    $select_custom=' selected';
}
elseif ($fast_data=='hour')
{
  $query = 'SELECT CURRENT_TIMESTAMP;';
  $result = $conn->query($query);
  if ($result && $result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
  {
      $result_return=$line654['CURRENT_TIMESTAMP'];
  }
  $date_hour=date('Y-m-d H',  strtotime(isset($result_return)?$result_return:date('Y-m-d H')));
  $date_from=$date_hour.':00:00';
  $date_to=$date_hour.':59:00';
  $select_hour=' selected';
}
elseif ($fast_data=='today')
{
 $date_from=date('Y-m-d', time()).' 00:00:00';
 $date_to=date('Y-m-d', time()).' 23:59:00';
 $select_today=' selected';
}
elseif ($fast_data=='yesterday')
{
    $date_from=date('Y-m-d', strtotime("-1 day")).' 00:00:00';
    $date_to=date('Y-m-d', strtotime("-1 day")).' 23:59:00';
    $select_yesterday=' selected';
}
elseif ($fast_data=='l7d')
{
    $date_from=date('Y-m-d', strtotime("-7 day")).' 00:00:00';
    $date_to=date('Y-m-d', time()).' 23:59:00';
    $select_l7d=' selected';
}
elseif ($fast_data=='l14d')
{
    $date_from=date('Y-m-d', strtotime("-14 day")).' 00:00:00';
    $date_to=date('Y-m-d', time()).' 23:59:00';
    $select_l14d=' selected';
}
elseif ($fast_data=='l30d')
{
    $date_from=date('Y-m-d', strtotime("-30 day")).' 00:00:00';
    $date_to=date('Y-m-d', time()).' 23:59:00';
    $select_l30d=' selected';
}
elseif ($fast_data=='at')
{
    $date_from=date('Y-m-d', strtotime("-365 day")).' 00:00:00';
    $date_to=date('Y-m-d', time()).' 23:59:00';
    $select_at=' selected';
}

// выбор таблицы
$db = 'click';
if (isset($_GET['db']) && in_array($_GET['db'], ['click','click2'], true)) {
    $db = $_GET['db'];
}

// Дополнительные фильтры
$filter_geo = isset($_GET['geo']) ? trim($_GET['geo']) : '';
$filter_oid = isset($_GET['oid']) ? (int)$_GET['oid'] : 0;
$filter_job = isset($_GET['id_job']) ? (int)$_GET['id_job'] : 0;
$filter_min_clicks = isset($_GET['min_clicks']) ? max(0, (int)$_GET['min_clicks']) : 0;
$filter_min_roi = isset($_GET['min_roi']) ? (float)$_GET['min_roi'] : null;

// Выполним обязательный SQL (структура job_sm)
$conn->query("DESCRIBE job_sm");

   ?>


<!-- Фильтры -->
        <form method="get">
 <div class="contaner">
 <div class="form-row align-items-center">
 <input type="hidden" name="p" value="job_list_prof" />
             
 <div class="col-lg-2 col-6 mb-2">
          <select class="form-control form-control-sm" name="db">
            <option value="click" <?=(($db==='click')?'selected':'')?>>Click</option>
            <option value="click2" <?=(($db==='click2')?'selected':'')?>>Click2(backup)</option>
            </select>
          </div>
            <div class="col-lg-2 d-none d-lg-block mb-2">
        <input type="text" name="date_from" class="form-control form-control-sm tcal" value="<?=$date_from;?>" />
    </div>
          <div class="col-lg-2 d-none d-lg-block mb-2">
        <input type="text" name="date_to" class="form-control form-control-sm tcal" value="<?=$date_to;?>" />
    </div>
    <div class="col-lg-2 col-6 mb-2">
        <input type="text" name="geo" class="form-control form-control-sm" placeholder="ГЕО (например US)" value="<?=htmlspecialchars($filter_geo);?>" />
    </div>
    <div class="col-lg-2 col-6 mb-2">
        <input type="number" name="oid" class="form-control form-control-sm" placeholder="Offer ID (oid)" value="<?=$filter_oid ? (int)$filter_oid : '';?>" />
    </div>
    <div class="col-lg-2 col-6 mb-2">
        <input type="number" name="id_job" class="form-control form-control-sm" placeholder="Job ID" value="<?=$filter_job ? (int)$filter_job : '';?>" />
    </div>
    <div class="col-lg-2 col-6 mb-2">
        <input type="number" name="min_clicks" class="form-control form-control-sm" placeholder="Мин. кликов" value="<?=$filter_min_clicks ? (int)$filter_min_clicks : '';?>" />
    </div>
    <div class="col-lg-2 col-6 mb-2">
        <input type="number" step="0.1" name="min_roi" class="form-control form-control-sm" placeholder="Мин. ROI %" value="<?=($filter_min_roi !== null ? htmlspecialchars((string)$filter_min_roi) : '');?>" />
    </div>
                <div class="col-lg-2 col-6 mb-2">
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
    <div class="col-auto mb-2">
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
       
        
            <div class="table-responsive">
          

       

                <table class="table table-striped table-sm">
                <thead>
                        <tr>
                        <th>CAMP_ID</th>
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
                            <th>TYPE</th>
                        </tr>
                    </thead>
                    <tbody>
                       <?
           $arr_source = '';
           $arr_trial_source = '';
           $arr_install_source = '';
           $arr_cr_source = '';
         

      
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
          $bl11_pub="";
          $bl54_pub="";
          $bl151_pub="";
          $bl1_1_push="";
          $bl1_1_push_ctr="";
          $bl2_1_push_ctr="";
          $bl1_2_push="";
          $bl_poker="";
          $bl_move="";
          $rev_good_pub=0;
          $click_good_pub=0;
          $cost_good_pub=0;


//SELECT COUNT(*) as click_count,`id_job`, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum FROM `click` GROUP BY id_job order by `click_count` desc

          // Билдим WHERE на основе фильтров
          $whereParts = [];
          $whereParts[] = "`id_job`<>0";
          // Дата
          $whereParts[] = "click_time >= '".esc_sql($conn, $date_from)."'";
          $whereParts[] = "click_time <= '".esc_sql($conn, $date_to)."'";
          // GEO
          if ($filter_geo !== '') {
              $whereParts[] = "`geo`='".esc_sql($conn, $filter_geo)."'";
          }
          // OID
          if ($filter_oid > 0) {
              $whereParts[] = "`oid`=".(int)$filter_oid;
          }
          // JOB
          if ($filter_job > 0) {
              $whereParts[] = "`id_job`=".(int)$filter_job;
          }
          $whereSQL = implode(' AND ', $whereParts);

          // HAVING для агрегатов
          $having = [];
          if ($filter_min_clicks > 0) {
              $having[] = "click_count >= ".(int)$filter_min_clicks;
          }
          if ($filter_min_roi !== null) {
              $having[] = "(CASE WHEN cost_sum>0 THEN ((rev_sum - cost_sum)/cost_sum)*100 ELSE -100 END) >= ".(float)$filter_min_roi;
          }
          $havingSQL = $having ? (' HAVING '.implode(' AND ', $having)) : '';

          //$query = 'SELECT camp_id, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "0000-00-00 00:00:00" GROUP BY `camp_id` order by `click_count` desc';
          $query = 'SELECT oid,geo,id_job, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(CASE WHEN lp_view= 1 THEN 1 ELSE 0 END) as lp_view_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `'.$db.'` WHERE '.$whereSQL.' GROUP BY `id_job`'.$havingSQL.' order by `rev_sum` desc';

          $result = $conn->query($query);
          if ($result && $result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {

            //$token1=$line654['token1'];
            $oid=$line654['oid'];
            $geo=$line654['geo'];
            $id_job=$line654['id_job'];

            $query_bl777 = 'SELECT * FROM `offer` WHERE `id` = "'.esc_sql($conn, $oid).'"';
            $result_bl77 = $conn->query($query_bl777);
            if ($result_bl77 && $result_bl77->num_rows > 0) while($line_bl77 = $result_bl77->fetch_assoc()) 
            {
              $offer_name=$line_bl77['name'];
            }

            $query_bl777888 = 'SELECT * FROM `job_sm` WHERE `id` = "'.esc_sql($conn, $id_job).'"';
            $result_bl7888887 = $conn->query($query_bl777888);
            if ($result_bl7888887 && $result_bl7888887->num_rows > 0) while($line_bl788877787 = $result_bl7888887->fetch_assoc()) 
            {
              $type_job=$line_bl788877787['type'];
              $auto_id=$line_bl788877787['auto_camp_id'];
            }


            $check_proff=$line654['rev_sum']-$line654['cost_sum'];
            $epc= $line654['click_count']>0 ? round(($line654['rev_sum']/$line654['click_count'])*1000,3) : 0;
            if ($epc>0.3)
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
          
           
             
            if ($bl==1) $button_bl='<span class="badge bg-danger" style="color: #ffffff !important;">BL</span>'; 
            elseif ($wl==1) $button_bl='<span class="badge bg-success" style="color: #ffffff !important;">WL</span>'; 
            else $button_bl='';


            if ($roi>=0 && $roi<=20) $bg_color='f4ffed';
            if ($roi>20 && $roi<=50) $bg_color='deffc9';
            if ($roi>50) $bg_color='c4fca2';

            if ($roi>-30 && $roi<0) $bg_color='faf2f2';
            if ($roi>-50 && $roi<-30) $bg_color='ffdede';
            if ($roi<-50) $bg_color='faa7a7';

            $cr= $line654['click_count']>0 ? round((($line654['lead_sum']/$line654['click_count'])*100),2) : 0;
            $cpi= $line654['lead_sum']>0 ? round($line654['cost_sum']/$line654['lead_sum'],2) : 0;
            $cpc= $line654['click_count']>0 ? round(($line654['cost_sum']/$line654['click_count'])*1000,3) : 0;
            

            $ctr= $line654['click_count']>0 ? round((($line654['lp_view_sum']/$line654['click_count'])*100),2) : 0;
            $prof=round($line654['rev_sum']-$line654['cost_sum'],2);
          
            echo '<tr style="background-color: #'.$bg_color.' !important;">';
            
            if (!empty($auto_id) && $auto_id>0)
            {
              echo '<td><a class="btn btn-outline-dark btn-sm" href="/rtb/?p=camp_job&cmpid='.$auto_id.'" role="button">'.$auto_id.'</a></td>';
            }else echo '<td></td>';
            
              echo '<td><b>['.$id_job.'] '.htmlspecialchars(isset($offer_name)?$offer_name:'').'</b></td>
             
              <td><b>'.htmlspecialchars($geo).'</b></td>
              <td><a class="badge bg-danger text-dark" href="/rtb/make_camp.php?jobid='.$id_job.'&click='.$line654['click_count'].'&cpm='.$cpc.'&epm='.$epc.'" role="button"><b style="color:#fff;">ЗАПУСТИТЬ КАМПАНИЮ</b></a></td>
              
              <td><b>-</b></td>
              <td><b>-</b></td>
              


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
              <td>'.(isset($type_job)?htmlspecialchars($type_job):'').'</td>
              
              
            </tr>';
          


            }


}
if ($total_cost>0) $roi=round((($total_rev-$total_cost)/$total_cost)*100,1);
            else $roi=-100;
$cr= $total_click>0 ? round((($total_lead/$total_click)*100),2) : 0;
$cpi= $total_lead>0 ? round($total_cost/$total_lead,2) : 0;
$cpc= $total_click>0 ? round(($total_cost/$total_click)*1000,3) : 0;
$epc= $total_click>0 ? round(($total_rev/$total_click)*1000,3) : 0;
$ctr= $total_click>0 ? round((($total_lp_view/$total_click)*100),2) : 0;
$proffff=$total_rev-$total_cost;
          echo '<tr>

          <td>-</td>
          <td>total:</td>
          <td>-</td>
          <td>-</td>
          <td>-</td>
          <td>-</td>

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
          <td><b>'.$roi.'%</b></td>
          <td>-</td>

        </tr>';
          ?>
                    </tbody>
                </table>
            </div>
        </div>
<?
$epc= ($click_good_pub>0) ? round($rev_good_pub/$click_good_pub,5) : 0;
$epc30roi= ($click_good_pub>0) ? round((($rev_good_pub/$click_good_pub)/100)*75,5) : 0;
$epm=$epc*1000;

?>

        <h3>EPC=<?=$epc;?> [Используем как CPC для разгона кампании]</h3>
        <h2>EPM=<?=$epm;?> (Доход на 1000 кликов)</h2>

        
    

    </div>
    
</div>
<script>
  setInterval(() => location.reload(), 120000);
  </script>
</main>