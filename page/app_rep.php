<link rel="stylesheet" type="text/css" href="/rtb/js/calendar/tcal.css" />
	<script type="text/javascript" src="/rtb/js/calendar/tcal.js"></script> 
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
       <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Приложения по дням</h1> 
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
                <input type="hidden" name="p" value="app_rep" />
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
    
<div class="row">
        <div class="col-lg-12">
            <div class="ibox2">
                <canvas id="canvas4"></canvas>
            </div>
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

          $arr_data = '';
          $arr_trial_optima = '';
          $arr_trial_keito = '';
          $arr_trial_atlant = '';

         // $date_7 = strtotime(date("Y-m-d", strtotime("-7 day")));
         /*
         $query = 'SELECT data,SUM(install) as t_install,SUM(trial) as t_trial FROM `event_click` WHERE '.$where_app.'traffic_offer> 0 AND data >= "'.$date_from.'" AND data <= "'.$date_to.'" GROUP BY `data`';
         $result = $conn->query($query);
         if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
         {
            if ($arr_data=='') $arr_data.='"'.$line654['data'].'"';
            else $arr_data.=', "'.$line654['data'].'"';
          
            //==============
         

            $cr=round($line654['t_trial']/($line654['t_install']/100),1);

          
         }*/

         // Вывод графика в правильном порядке
         $query = 'SELECT data,SUM(install) as t_install,SUM(trial) as t_trial FROM `event_click` WHERE '.$where_app.'traffic_offer> 0 AND data >= "'.$date_from.'" AND data <= "'.$date_to.'" GROUP BY `data` order by `data`';
         $result = $conn->query($query);
         if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
         {
            $flag_optima=0;
            $flag_atlant=0;
            $flag_keito=0;
           //==============
           if ($arr_data=='') $arr_data.='"'.$line654['data'].'"';
           else $arr_data.=', "'.$line654['data'].'"';
           $cr=round($line654['t_trial']/($line654['t_install']/100),1);
          

           // Если приложение не выбранно, то делаем в днях детализацию по приложениям
           if ($where_app=='')
           {
               $query_details = 'SELECT app_id,SUM(install) as t_install,SUM(trial) as t_trial FROM `event_click` WHERE traffic_offer > 0 AND data = "'.$line654['data'].'" GROUP BY `app_id` order by `t_trial` desc';
               $result_details = $conn->query($query_details);
               if ($result_details->num_rows > 0) while($line_details = $result_details->fetch_assoc()) 
               { 
                   $query_app = 'SELECT * FROM `apps` WHERE id='.$line_details['app_id'];
                   $result_app = $conn->query($query_app);
                   if ($result_app->num_rows > 0) while($line_app = $result_app->fetch_assoc()) 
                   {
                       $name_app=$line_app['name'];
                   }
                   if ($line_details['app_id']==1)
                   {  
                       $flag_optima=1;
                       if ($arr_trial_optima=='') $arr_trial_optima.=$line_details['t_trial'];
                       else $arr_trial_optima.=', '.$line_details['t_trial'].'';
                   }
                   if ($line_details['app_id']==2)
                   {  
                       $flag_atlant=1;
                       if ($arr_trial_atlant=='') $arr_trial_atlant.=$line_details['t_trial'];
                       else $arr_trial_atlant.=', '.$line_details['t_trial'].'';
                   }
                   if ($line_details['app_id']==4)
                   {  
                      // echo '<b>---------'.$line654['data'].'-------------</b>';
                       $flag_keito=1;
                       if ($arr_trial_keito=='') $arr_trial_keito.=$line_details['t_trial'];
                       else $arr_trial_keito.=', '.$line_details['t_trial'].'';
                   }
                   $cr=round($line_details['t_trial']/($line_details['t_install']/100),1);
               }
           }
           if ($flag_keito==0)
           {
            if ($arr_trial_keito=='') $arr_trial_keito.='0';
            else $arr_trial_keito.=', 0';
           }
           if ($flag_optima==0)
           {
            if ($arr_trial_optima=='') $arr_trial_optima.='0';
            else $arr_trial_optima.=', 0';
           }
           if ($flag_atlant==0)
           {
            if ($arr_trial_atlant=='') $arr_trial_atlant.='0';
            else $arr_trial_atlant.=', 0';
           }
         }


          $query = 'SELECT data,SUM(install) as t_install,SUM(trial) as t_trial FROM `event_click` WHERE '.$where_app.'traffic_offer> 0 AND data >= "'.$date_from.'" AND data <= "'.$date_to.'" GROUP BY `data` order by `data` desc';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            //==============
           // if ($arr_data=='') $arr_data.='"'.$line654['data'].'"';
            //else $arr_data.=', "'.$line654['data'].'"';
            $cr=round($line654['t_trial']/($line654['t_install']/100),1);
            echo '<tr>
              <td>'.$line654['data'].'</td>
              <td>'.$line654['t_install'].'</td>

              <td>'.$line654['t_trial'].'</td>
              <td>'.$cr.'%</td>
            </tr>';
            // Если приложение не выбранно, то делаем в днях детализацию по приложениям
            if ($where_app=='')
            {
                $query_details = 'SELECT app_id,SUM(install) as t_install,SUM(trial) as t_trial FROM `event_click` WHERE traffic_offer > 0 AND data = "'.$line654['data'].'" GROUP BY `app_id` order by `t_trial` desc';
                $result_details = $conn->query($query_details);
                if ($result_details->num_rows > 0) while($line_details = $result_details->fetch_assoc()) 
                {
                    
                    $query_app = 'SELECT * FROM `apps` WHERE id='.$line_details['app_id'];
                    $result_app = $conn->query($query_app);
                    if ($result_app->num_rows > 0) while($line_app = $result_app->fetch_assoc()) 
                    {
                        $name_app=$line_app['name'];
                    }                    

                    $cr=round($line_details['t_trial']/($line_details['t_install']/100),1);
                    echo '<tr>
                    <td><small style="color: #003b61">&emsp;'.$name_app.'</small></td>
                    <td><small style="color: #003b61">'.$line_details['t_install'].'</small></td>
      
                    <td><small style="color: #003b61">'.$line_details['t_trial'].'</small></td>
                    <td><small style="color: #003b61">'.$cr.'%</td>
                  </tr>';

                }
            }            
          }

          ?>
                                    <?
      $date_ = strtotime("-7 day");
      $date_7=date('Y-m-d', $date_);
   
       ?>
                            </tbody>
                        </table>
                    </div>
                    <?
                    echo $arr_trial_atlant.'<br>';
                    echo $arr_trial_keito.'<br>';
                    ?>
    </main>
    <script>
    var ctx5 = document.getElementById('canvas4').getContext('2d');
var chart = new Chart(ctx5, {
    // The type of chart we want to create
    type: 'line',
    // The data for our dataset
    data: {
        labels: [<?=$arr_data;?>],
        datasets: [{
            label: 'Optima',
            data: [<?=$arr_trial_optima;?>],
            fill: false,
            borderColor: '#317fc6',
            backgroundColor: 'transparent',
        },{
            label: 'Atlant',
            data: [<?=$arr_trial_atlant;?>],
            fill: false,
            borderColor: '#87c03b',
            backgroundColor: 'transparent',
        },{
            label: 'Keito',
            data: [<?=$arr_trial_keito;?>],
            fill: false,
            borderColor: '#17c06b',
            backgroundColor: 'transparent',
        }
        ]
    },
    // Configuration options go here
  options: {
        legend: {
            labels: {
                fontColor: '#003b61'
            }
        }
    }
});
	
</script>