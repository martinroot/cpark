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
        }
          ?>
     
        <h1 class="h2">БлекЛист <?=$camp_id;?></h1> 
    <?

//var_dump ($_GET);
//var_dump ($_POST);
//error_reporting(E_ALL);
//ini_set('display_errors', 1);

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
      
    </div>
          <div class="col-lg-2 d-none d-lg-block">
      
    </div>
                <div class="col-lg-2 col-4">
  
  </div>
  
           
    <div class="col-auto">
  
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
       
        <h5> <?=$camp_name;?> - Конструктор автоматизации</h5>
        <? include ('menu_camp.php'); ?>
        
       <div class="table-responsive">
       <div class="input-group">
       <form>
       <input type="hidden" name="p" value="auto_camp" />
                <input type="hidden" name="cmpid" value="<?=$_GET['cmpid'];?>" />
                <input type="hidden" name="action" value="insert_temp" />
           
  <select class="form-select" name="temp_id" id="inputGroupSelect04" aria-label="Example select with button addon">
  <option selected>Выбрать модуль</option>
  <?
            $query_bl = 'SELECT * FROM `template_module`';
            $result_bl = $conn->query($query_bl);
            if ($result_bl->num_rows > 0) while($line_bl = $result_bl->fetch_assoc()) 
            {
                $name_out=str_replace('%v1%',$line_bl['v1'],$line_bl['short_name']);
                $name_out=str_replace('%v2%',$line_bl['v2'],$name_out);
                $name_out=str_replace('%v3%',$line_bl['v3'],$name_out);
                $name_out=str_replace('%v4%',$line_bl['v4'],$name_out);    
                echo '<option value="'.$line_bl['id'].'">'.$name_out.'</option>';
            }
            ?>
</select>
<button class="btn btn-outline-secondary" type="submit">Добавить</button>
</form>
<div>
<span role="button" tabindex="0"><hr></span>
<?



if ($_GET['action']=='insert_temp')
{


    $query2 = 'INSERT INTO `work_module` (
    `id`, 
    `module_id`,
    `v1`,
    `v2`,
    `v3`,
    `v4`,
    `last_run`,
    `camp_id`,
    `run_minut`,
    `step`,
    `last_mod`,
    `time_change`
    ) VALUES (NULL, "'.$_GET['temp_id'].'", "5", "0", "0", "0", "2021-03-24 19:27:18", "'.$_GET['cmpid'].'","20",0,"2021-03-24 19:27:18","0");';
    //echo '<textarea>'.$query2.'</textarea>';
    $result2 = $conn->query($query2);
}
if ($_GET['action']=='save_module' AND $_GET['butt']=="save")
{
   // var_dump($_GET);
   $query2 = 'UPDATE `work_module` SET `v1` = "'.$_GET['v1'].'",`v2` = "'.$_GET['v2'].'",`v3` = "'.$_GET['v3'].'",`v4` = "'.$_GET['v4'].'" WHERE `work_module`.`id` = '.$_GET['module_id'].';';
    $result2 = $conn->query($query2);
   
}
if ($_GET['action']=='save_module' AND $_GET['butt']=="del")
{
    var_dump($_GET);
}
$query_wm = 'SELECT * FROM `work_module` WHERE `camp_id` ='.$_GET['cmpid'];
            $result_wm = $conn->query($query_wm);
            if ($result_wm->num_rows > 0) while($line_wm = $result_wm->fetch_assoc()) 
            {
                $query_bl = 'SELECT * FROM `template_module` WHERE id='.$line_wm['module_id'];
                $result_bl = $conn->query($query_bl);
                if ($result_bl->num_rows > 0) while($line_bl = $result_bl->fetch_assoc()) 
                {
                    $text_module=$line_bl['name'];
                }

                $text_module=str_replace('%v1%','<input type="text" name="v1" size=3 value="'.$line_wm['v1'].'"/>',$text_module);
                $text_module=str_replace('%v2%','<input type="text" name="v2" size=3 value="'.$line_wm['v2'].'"/>',$text_module);
                $text_module=str_replace('%v3%','<input type="text" name="v3" size=3 value="'.$line_wm['v3'].'"/>',$text_module);
                $text_module=str_replace('%v4%','<input type="text" name="v4" size=3 value="'.$line_wm['v4'].'"/>',$text_module);

                echo  '<div class="alert alert-primary" role="alert">
                <form>
                <h6>
                '.$text_module.'
                <input type="hidden" name="p" value="auto_camp" />
                <input type="hidden" name="cmpid" value="'.$_GET['cmpid'].'" />
                <input type="hidden" name="action" value="save_module" />
                <input type="hidden" name="module_id" value="'.$line_wm['id'].'" />
                </h6>
                <button type="submit" value="save" name="butt" class="btn btn-danger btn-sm">Save</button>
                <button type="submit" value="del" name="butt" class="btn btn-danger btn-sm">Delete</button>
                </form>
                
                </div>
                ';
                echo  '<span role="button" tabindex="0"><hr></span>';
            }

            ?>


  
            </div>
        </div>
      
        <? echo '<textarea>'.($bl1_pub ?? '').'</textarea><br>'; ?>   
        <a href="https://velvetflux.click/rtb/auto.php?campid=<?=$_GET['cmpid'];?>"><h3>START AUTO NOW</h3></a>
    </div>
    
</div>
</main>