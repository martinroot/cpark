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
          $camp_id=$line654['id'];
          $source_id=$line654['source_id'];
        }
          ?>
     
        <h1 class="h2">БлекЛист <?=$camp_id;?></h1> 
    <?
//error_reporting(E_ALL);
//ini_set('display_errors', 1);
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
                <input type="hidden" name="p" value="camp_stat_det" />
                <input type="hidden" name="cmpid" value="<?=$_GET['cmpid'];?>" />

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
       
        <h5> <?=$camp_name;?> - БлекЛист</h5>
        <? include ('menu_camp.php'); ?>
            
       <div class="table-responsive">
       <?
  $query_bl = 'SELECT * FROM `black_list_ts` WHERE `camp_id` = '.$_GET['cmpid'];
  $result_bl = $conn->query($query_bl);

 
  $where_bl="";
  if ($result_bl->num_rows > 0) while($line6_bl = $result_bl->fetch_assoc()) 
  {
    $where_bl.=$line6_bl['pub_name'].'
';
  }
  if ($_GET['action']=='clear')
  {
     $query2 = 'DELETE FROM `black_list_ts` WHERE `camp_id`='.$_GET['cmpid'];
     $result2 = $conn->query($query2);
  }
       ?>
         
              
            </div>
        </div>
        <a class="btn btn-outline-success" href="/rtb/?p=bl_camp&cmpid=<?=$_GET['cmpid'];?>&action=clear" role="button">Очистить БлекЛист</a>

        <? echo '<textarea rows="40" cols="100">'.$where_bl.'</textarea><br>'; ?>      
        <br>
        <? 
        if ($_POST['bl'])
        {
          var_dump($_POST);
          $arr=explode('|',$_POST['bl']);
          foreach ($arr as $el)
          {
            echo $el.'<br>';
            
            $flag_pub=0;
            $query_bl = 'SELECT * FROM `black_list_ts` WHERE `pub_name` = "'.$el.'" AND `camp_id`="'.$_GET['cmpid'].'"';
            $result_bl = $conn->query($query_bl);
            if ($result_bl->num_rows > 0) while($line_bl = $result_bl->fetch_assoc()) 
            {
                $flag_pub=1;
            }
            if ($flag_pub==0)
            {
                $log_bl_count=$log_bl_count+1;
                $query2 = 'INSERT INTO `black_list_ts` (`id`, `pub_name`, `source_id`, `camp_id`, `status_api`) 
                VALUES (NULL, "'.$el.'", "'.$source_id.'", "'.$_GET['cmpid'].'", "0");';
                $result2 = $conn->query($query2);
                $button_bl.=$result2;
            }
          }
        }
        if ($_POST['geo_decode'])
        {
          var_dump($_POST);
          $arr=explode(',',$_POST['geo_decode']);
          $country_list="";
          foreach ($arr as $el)
          {
            echo $el.'<br>';
            $flag_pub=0;
            $query_bl = 'SELECT * FROM `ip2location_db1` WHERE `country_code` = "'.$el.'" LIMIT 1';
            $result_bl = $conn->query($query_bl);
            if ($result_bl->num_rows > 0) while($line_bl = $result_bl->fetch_assoc()) 
            {
              $country_list.=$line_bl['country_name'].', ';
            }
          }
         echo ' <textarea rows="40" name="bl" cols="100">'.$country_list.'</textarea>';
        }
        echo '<hr>ДОБАВЛЯЕМ НОВЫЕ КАМПАНИИ В BL<br>-------------------<br>
        <form method="POST" action="/rtb/?p=bl_camp&cmpid='.$_GET['cmpid'].'">
        <textarea rows="40" name="bl" cols="100"></textarea><br>
    <button type="submit" class="btn btn-outline-dark btn-sm">INSERT BL</button>
    </form>
    <br>-------------------</br>';
    echo '<form method="POST" action="/rtb/?p=bl_camp&cmpid='.$_GET['cmpid'].'">
    <textarea rows="40" name="geo_decode" cols="100"></textarea><br>
<button type="submit" class="btn btn-outline-dark btn-sm">DECODE_CC</button>
</form>';

 
        ?>      
        
    </div>
    
</div>
</main>