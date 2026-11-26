<link rel="stylesheet" type="text/css" href="/rtb/js/calendar/tcal.css" />
	<script type="text/javascript" src="/rtb/js/calendar/tcal.js"></script> 
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
       <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Отчет CR по дням</h1> 
    <?

if ($_GET['app'])
{
  $app_id=$_GET['app'];
}else
{
  $app_id=0;
}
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
<div class="contaner">
    <form>
        <div class="form-row align-items-center justify-content-end">
            <div class="col-lg-3 col-5">
                <input type="hidden" name="p" value="cr" />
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
                <input type="text" name="date_from" class="form-control form-control-sm tcal" value="<?=$date_from;?>" /> </div>
            <div class="col-lg-2 d-none d-lg-block">
                <input type="text" name="date_to" class="form-control form-control-sm tcal" value="<?=$date_to;?>" /> </div>
            <div class="col-lg-3 col-4">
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
    </form>
</div>
</div>
<!-- // -->
 
 
      <div class="table-responsive">
        <table class="table table-striped table-sm">
          <thead>
            <tr>
              <th>Дата</th>
              <th>Install</th>
              <th>Trial</th>
              <th>CR</th>
            </tr>
          </thead>
          <tbody>
          <?
         // $date_7 = strtotime(date("Y-m-d", strtotime("-7 day")));
         if ($_GET['app']==0) $where_find_app='';
         else $where_find_app='app_id="'.$app_id.'" AND ';
          $query = 'SELECT data,SUM(install) as t_install,SUM(trial) as t_trial FROM `event_click` WHERE  '.$where_find_app.'  data >= "'.$date_from.'" AND data <= "'.$date_to.'" GROUP BY `data` order by `data` desc';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            $cr=round($line654['t_trial']/($line654['t_install']/100),1);
            echo '<tr>
              <td>'.$line654['data'].'</td>
              <td>'.$line654['t_install'].'</td>

              <td>'.$line654['t_trial'].'</td>
              <td>'.$cr.'%</td>
            </tr>';
          }
          ?>   
          </tbody>
        </table>
      </div>
    </main>