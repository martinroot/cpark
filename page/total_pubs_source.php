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
$date_from=date('Y-m-d', strtotime("-14 day"));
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

// ===================== Обработка массового добавления в BL (ROI < -40) =====================
$action_log='';
$blCols=array();
$tokenCol='';
$canDescribe=false;
// Обязательный SQL по мандату (и для авто-определения схемы)
$descRes = $conn->query("DESCRIBE black_list_ts");
if ($descRes && $descRes->num_rows>0) {
  $canDescribe=true;
  while($d = $descRes->fetch_assoc()){
    $blCols[] = $d['Field'];
  }
  // Определяем поле для токена паблишера
  foreach (array('token1','pub','token','zone_id','zone','publisher','pub_id') as $cand){
    if (in_array($cand,$blCols)) { $tokenCol=$cand; break; }
  }
}

if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['mass_bl_neg40']) && $_POST['mass_bl_neg40']=='1') {
  $act_errors=array();
  $inserted_rows=0;
  $evaluated_pairs=0;

  // Подхват фильтров из POST (если есть), иначе из текущих переменных
  if (!empty($_POST['date_from'])) $date_from=$_POST['date_from'];
  if (!empty($_POST['date_to'])) $date_to=$_POST['date_to'];
  if (isset($_POST['ts'])) $ts_id=intval($_POST['ts']);
  $group_id = isset($_POST['group']) ? intval($_POST['group']) : (isset($_GET['group'])?intval($_GET['group']):0);

  // Условие для источника
  $where_ts = '';
  if ($ts_id && $ts_id!=0 && $ts_id!=999) $where_ts = ' AND cl.`source_id`='.(int)$ts_id.' ';

  // Условие для группы кампаний
  $where_group_camps='';
  if ($group_id>0) {
    $qg='SELECT id FROM `campaings` WHERE `group_id`='.(int)$group_id;
    $rg=$conn->query($qg);
    $ids=array();
    if ($rg && $rg->num_rows>0) { while($r=$rg->fetch_assoc()){ $ids[]=(int)$r['id']; } }
    if (count($ids)>0){
      $where_group_camps = ' AND c.`id` IN ('.implode(',', $ids).') ';
    } else {
      $where_group_camps = ' AND 1=0 '; // группа выбрана, но нет кампаний
    }
  }

  // Определяем, как понять "активные" кампании динамически
  $activeCols=array();
  $rc=$conn->query("DESCRIBE campaings");
  if ($rc && $rc->num_rows>0) while($r=$rc->fetch_assoc()){ $activeCols[]=$r['Field']; }
  $activeWhereParts=array();
  if (in_array('status',$activeCols)) $activeWhereParts[]=' c.`status`=1 ';
  if (in_array('active',$activeCols)) $activeWhereParts[]=' c.`active`=1 ';
  if (in_array('on_off',$activeCols)) $activeWhereParts[]=' c.`on_off`=1 ';
  $where_active = '';
  if (count($activeWhereParts)>0) $where_active = ' AND ('.implode(' OR ', $activeWhereParts).') ';

  // Проверяем наличие ключевого столбца токена в BL
  if (!$canDescribe || $tokenCol=='') {
    $act_errors[]='Не удалось определить структуру black_list_ts или поле токена.';
  } else {
    // Собираем пары camp_id + token1 с ROI < -40, только cost>0
    $sql = "
      SELECT 
        c.id AS camp_id,
        cl.token1 AS token1,
        cl.source_id AS source_id,
        SUM(cl.cpc) AS cost_sum,
        SUM(cl.rev) AS rev_sum
      FROM `click` cl
      JOIN `campaings` c ON c.id = cl.camp_id
      WHERE cl.click_time >= '".$conn->real_escape_string($date_from)."' 
        AND cl.click_time <= '".$conn->real_escape_string($date_to)."' 
        {$where_ts}
        {$where_group_camps}
        {$where_active}
      GROUP BY c.id, cl.token1, cl.source_id
      HAVING cost_sum > 0 AND (((rev_sum - cost_sum)/cost_sum)*100) < -40
      ORDER BY cost_sum DESC
    ";
    $res = $conn->query($sql);
    if (!$res) {
      $act_errors[]='Ошибка выборки: '.$conn->error;
    } else {
      $pairs=array();
      while($row=$res->fetch_assoc()){
        $evaluated_pairs++;
        $pairs[]=$row;
      }
      if (count($pairs)==0) {
        // ничего не нашли — просто лог
        $action_log.='<div class="alert alert-info mt-2">Нет паблишеров с ROI < -40 по текущим фильтрам.</div>';
      } else {
        // Готовим пакетную вставку
        $insCols=array();
        $insCols[]=$tokenCol;
        $hasCampCol = in_array('camp_id',$blCols);
        $hasSourceCol = in_array('source_id',$blCols);
        $hasTsCol = in_array('ts_id',$blCols) || in_array('ts',$blCols); // на всякий случай
        $dateColName = '';
        foreach (array('date_add','created_at','dt_add','add_time','created') as $dc) { if (in_array($dc,$blCols)) { $dateColName=$dc; break; } }
        if ($hasCampCol) $insCols[]='camp_id';
        if ($hasSourceCol) $insCols[]='source_id';
        elseif ($hasTsCol) { $insCols[] = in_array('ts_id',$blCols)?'ts_id':'ts'; }
        if ($dateColName!='') $insCols[]=$dateColName;

        $values=array();
        $maxRowsPerInsert = 500;
        $batch=array();
        $batches=0;

        $doInsertBatch = function() use (&$batch,&$inserted_rows,$conn,$insCols,&$batches){
          if (count($batch)==0) return;
          $sqlIns = "INSERT IGNORE INTO `black_list_ts` (`".implode("`,`",$insCols)."`) VALUES ".implode(",",$batch);
          if ($conn->query($sqlIns)) {
            $inserted_rows += $conn->affected_rows;
          }
          $batch=array();
          $batches++;
        };

        foreach ($pairs as $p) {
          $rowVals=array();
          $rowVals[]="'".$conn->real_escape_string($p['token1'])."'";
          if ($hasCampCol) $rowVals[] = (int)$p['camp_id'];
          if ($hasSourceCol) $rowVals[] = (int)$p['source_id'];
          elseif ($hasTsCol) {
            $rowVals[] = (int)$p['source_id'];
          }
          if ($dateColName!='') $rowVals[] = "NOW()";
          $batch[]='('.implode(',', $rowVals).')';
          if (count($batch)>=$maxRowsPerInsert) $doInsertBatch();
        }
        // последний батч
        $doInsertBatch();

        $action_log.='<div class="alert alert-success mt-2">Обработано пар: '.$evaluated_pairs.'. Добавлено в блек-лист (уникальных): '.$inserted_rows.'.</div>';
      }
    }
  }

  if (count($act_errors)>0) {
    $action_log.='<div class="alert alert-danger mt-2">'.implode('<br>', $act_errors).'</div>';
  }
}
   ?>
    
    
<!-- Выбор приложения и даты -->
        <form>
 <div class="contaner">
 <div class="form-row align-items-center justify-content-end">
       
    <div class="col-lg-2 col-6">
                <input type="hidden" name="p" value="total_pubs_source" />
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
  <div class="col-lg-2 col-6">
                <input type="hidden" name="p" value="total_pubs_source" />
               
                
                <select onchange="this.form.submit()"  class="form-control form-control-sm tcal" name="group">
                <?
                if ($_GET['group'] && $_GET['group']==0) $selected=' selected';
                else $selected='';
                echo '<option '.$selected.' value="0">all_group</option>';
          $selected='';
          $query = 'SELECT * FROM `group_cmp`';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc())
          {
            if ($line654['id']==$_GET['group']) $selected=' selected';
            else $selected='';
            echo '<option '.$selected.' value="'.$line654['id'].'">'.$line654['name'].'</option>';
          }
?>
                </select>
            </div>
           
    <div class="col-auto">
      <button type="submit" class="btn btn-outline-dark btn-sm">Confirm</button>
    </div>
     </div>
     </div>
    </form>

    <? if (!empty($action_log)) echo $action_log; ?>

    <form method="post" onsubmit="return confirm('Добавить в блек-лист всех паблишеров с ROI < -40 по активным РК в рамках текущих фильтров? Действие идемпотентно (дубликаты игнорируются).');" class="mt-2">
      <input type="hidden" name="mass_bl_neg40" value="1">
      <input type="hidden" name="p" value="total_pubs_source">
      <input type="hidden" name="date_from" value="<?=$date_from;?>">
      <input type="hidden" name="date_to" value="<?=$date_to;?>">
      <input type="hidden" name="ts" value="<?=$ts_id;?>">
      <input type="hidden" name="group" value="<?=intval($_GET['group']);?>">
      <button type="submit" class="btn btn-danger btn-sm">Добавить пабов ROI < -40 (все активные РК)</button>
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
           
   if ($_GET['group']) $group_id=$_GET['group'];
   else $group_id=0;
           if ($group_id==0) $where_find_group='';
           else 
           {
              //=============================
              $query_name = 'SELECT * FROM `campaings` WHERE `group_id` ="'.$group_id.'"';
              $result_name = $conn->query($query_name);
              $where_find_group='(';
              if ($result_name->num_rows > 0) while($line_name = $result_name->fetch_assoc()) 
              {
                if ($where_find_group=='(') $where_find_group.='`camp_id` = '.$line_name['id'];
                else  $where_find_group.=' OR `camp_id` = '.$line_name['id'];                
              }
              $where_find_group.=') AND ';
           }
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
          $query = 'SELECT token1, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE  '.$where_find_group.' click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" AND `source_id`="'.$ts_id.'" GROUP BY `token1` having click_count > 0 order by `click_count` desc';
          echo '<textarea>'.$query.'</textarea>';
         // $query = 'SELECT traffic_offer,SUM(CASE WHEN paymentState = 0 AND sub_update = 1 THEN 1 ELSE 0 END) as trial_waitpay, SUM(CASE WHEN cancelReason = 0  AND sub_update = 1 THEN 1 ELSE 0 END) as trial_cancel, SUM(CASE WHEN paymentState = 2  AND sub_update = 1 AND cancelReason = 5  THEN 1 ELSE 0 END) as trial_active, SUM(CASE WHEN paymentState = 1 THEN 1 ELSE 0 END) as pay_count,SUM(CASE WHEN sub_update = 1 THEN 1 ELSE 0 END) as api,SUM(trial) as t_trial FROM `event_click` WHERE '.$where_find_app.' geo_cc <> "" AND '.$where_find_ts.' data >= "'.$date_from.'" AND data <= "'.$date_to.'" AND trial=1 GROUP BY `traffic_offer` order by `t_trial` desc';
          //echo '<textarea>'.$query.'</textarea>';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            if ($line654['cost_sum']>0) $roi=round((($line654['rev_sum']-$line654['cost_sum'])/$line654['cost_sum'])*100,1);
            else $roi=-100;
            if ($roi>=0 && $roi<=20) $bg_color='f4ffed';
            if ($roi>20 && $roi<=50) $bg_color='deffc9';
            if ($roi>50) $bg_color='c4fca2';
            if ($roi>-30 && $roi<0) $bg_color='faf2f2';
            if ($roi>-50 && $roi<-30) $bg_color='ffdede';
            if ($roi<-50) $bg_color='faa7a7';

            $prof=round($line654['rev_sum']-$line654['cost_sum'],2);
            echo '<tr style="background-color: #'.$bg_color.' !important;">
              <td>'.$line654['token1'].'</td>
              <td>'.$line654['click_count'].'</td>
              <td>'.$line654['lead_sum'].'</td>
              <td>'.round($line654['cost_sum'],3).'</td>
              <td>'.round($line654['rev_sum'],3).'</td>
              <td>'.$prof.'</td>
              <td>'.$roi.'%</td>
            </tr>';
            if ($roi>20) 
            {
              $tot_proff_wl=$tot_proff_wl+$prof;
              $rev_sum_wl=$rev_sum_wl+round($line654['rev_sum'],3);
              $cost_sum_wl=$cost_sum_wl+round($line654['cost_sum'],3);
              $wl_pub.=$line654['token1'].'
';              
            }
            if ($line654['click_count']>400 && $roi<20) $bl1_pub.=$line654['token1'].'
';
if ($line654['click_count']>100 && $roi<-20) $bl13_pub.=$line654['token1'].'
';
if ($line654['click_count']>500 && $roi<-60) $bl12_pub.=$line654['token1'].'|';
if ($line654['click_count']>500 && $roi<-60) $bl14_pub.=$line654['token1'].'
';
$tot_spend_bl=$tot_spend_bl+$line654['cost_sum'];
            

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
      echo 'BL Click > 500, ROI < -60 <textarea>'.$bl12_pub.'</textarea><br>';
      echo 'BL Click > 500, ROI < -60 <textarea>'.$bl14_pub.'</textarea><br>';
      
      echo 'BL Click > 100, ROI < -50 <textarea>'.$bl13_pub.'</textarea><br>'; 
       echo 'WL ROI > 20 <textarea>'.$wl_pub.'</textarea><br>'; ?>
     
    </div>
    
</div>
</main>