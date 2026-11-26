<link rel="stylesheet" type="text/css" href="/rtb/js/calendar/tcal.css" />
<script type="text/javascript" src="/rtb/js/calendar/tcal.js"></script>

<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <?
$app_id_dash=2;
      $date_from=date('Y-m-d', strtotime("-7 day"));
      $date_to=date('Y-m-d', time());
      if ($_GET['date_from'] AND $_GET['date_to'])
      {
        //$_GET['date_from']=$date_from;
        //$_GET['date_to']=$date_today;
        $date_from=$_GET['date_from'];
        $date_to=$_GET['date_to'];
      }
     //  echo $date_7;
     $data_from_title=str_replace("2020-","",$date_from);
     $data_to_title=str_replace("2020-","",$date_to);
       ?>
      
        <h1 class="h2">Сводный отчет Atlant VPN</h1>
        <small>с <?=$data_from_title;?> по <?=$data_to_title;?></small>
      
        

 <div class="contaner">
    <form action="#">
        <div class="form-row">
            <div class="form-group col-md-2">
            <input type="hidden" name="p" value="atlant" />
                <input type="text" name="date_from" class="form-control tcal" value="<?=$date_from;?>" /> </div>
            <div class="form-group col-md-2">
                <input type="text" name="date_to" class="form-control tcal" value="<?=$date_to;?>" /> </div>
            <div class="form-group col-md-2">
                <button type="submit" class="btn btn-outline-dark">Confirm</button>
            </div>
        </div>
    </form>
</div>



<?php
 $date_11 = strtotime("-1 day");
 $date_h1=date('Y-m-d', $date_11);
  $query = 'SELECT data,SUM(install) as t_install,SUM(trial) as t_trial FROM `event_click` WHERE app_id="'.$app_id_dash.'" AND traffic_offer> 0 AND data >= "'.$date_h1.'" GROUP BY `data`';
  //echo '<textarea>'.$query.'</textarea>';
  $result = $conn->query($query);
  $count=0;
  if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
  {
    if ($count==0)
    {
      $trial_dash_yest=$line654['t_trial'];
      $install_dash_yest=$line654['t_install'];
      $cr_dash_yest=round($trial_dash_yest/($install_dash_yest/100),1);
    }
    if ($count==1)
    {
      $trial_dash_today=$line654['t_trial'];
      $install_dash_today=$line654['t_install'];
      $cr_dash_today=round($trial_dash_today/($install_dash_today/100),1);
    }
    $count=$count+1;
  }
?> 
    </div>
    <div class="wrapper wrapper-content">
        <div class="row">
            <div class="col-lg-4">
                <div class="ibox float-e-margins">
                    <div class="ibox-title green">
                        <h5>Триалов за сегодня</h5> </div>
                    <div class="ibox-content">
                        <h1 class="no-margins"><?=$trial_dash_today;?></h1> <small>Суммарно по всем VPN</small> </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="ibox float-e-margins">
                    <div class="ibox-title blue">
                        <h5>Триалов за вчера</h5> </div>
                    <div class="ibox-content">
                        <h1 class="no-margins"><?=$trial_dash_yest;?></h1> <small>Суммарно по всем VPN</small> </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="ibox float-e-margins">
                    <div class="ibox-title orange">
                        <h5>CR за вчера</h5> </div>
                    <div class="ibox-content">
                        <h1 class="no-margins"><?=$cr_dash_yest;?>%</h1> <small>Суммарно по всем VPN</small> </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-lg-6">
            <div class="ibox2">
                <canvas id="canvas4"></canvas>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="ibox2">
                <canvas id="canvas"></canvas>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="ibox2">
                <canvas id="canvas2"></canvas>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="ibox2">
                <canvas id="canvas3"></canvas>
            </div>
        </div>
    </div>
   
        <div class="row">
            <div class="col-lg-6">
                <div class="ibox3">
                    <h5>Триалы по дням (без органики)</h5>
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
          $arr_cr_source = '';
          $arr_data = '';
          $arr_install = '';
          $arr_trial = '';

         // $date_7 = strtotime(date("Y-m-d", strtotime("-7 day")));
         $query = 'SELECT data,SUM(install) as t_install,SUM(trial) as t_trial FROM `event_click` WHERE app_id="'.$app_id_dash.'" AND traffic_offer> 0 AND data >= "'.$date_from.'" AND data <= "'.$date_to.'" GROUP BY `data`';
         $result = $conn->query($query);
         if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
         {
            if ($arr_data=='') $arr_data.='"'.$line654['data'].'"';
            else $arr_data.=', "'.$line654['data'].'"';
            //==============
            if ($arr_install=='') $arr_install.=$line654['t_install'];
            else $arr_install.=', '.$line654['t_install'];
            //==============
            if ($arr_trial=='') $arr_trial.=$line654['t_trial'];
            else $arr_trial.=', '.$line654['t_trial'].'';

            $cr=round($line654['t_trial']/($line654['t_install']/100),1);

            if ($arr_cr_source=='') $arr_cr_source.=round($cr,0);
            else $arr_cr_source.=', '.round($cr,0).'';
         }

          $query = 'SELECT data,SUM(install) as t_install,SUM(trial) as t_trial FROM `event_click` WHERE app_id="'.$app_id_dash.'" AND traffic_offer> 0 AND data >= "'.$date_from.'" AND data <= "'.$date_to.'" GROUP BY `data` order by `data` desc';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            //==============
            $cr=round($line654['t_trial']/($line654['t_install']/100),1);
            echo '<tr>
              <td>'.$line654['data'].'</td>
              <td>'.$line654['t_install'].'</td>

              <td>'.$line654['t_trial'].'</td>
              <td>'.$cr.'%</td>
            </tr>';
          }

          ?>
                                    <?
      $date_ = strtotime("-7 day");
      $date_7=date('Y-m-d', $date_);
   
       ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
       
            <div class="col-lg-6">
                <div class="ibox3">
                    <h5>Источники</h5>
                    <div class="table-responsive">
                        <table class="table table-striped table-sm">
                            <thead>
                                <tr>
                                    <th>Источник</th>
                                    <th>Install</th>
                                    <th>Trial</th>
                                    <th>CR</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?
             $arr_source = '';
             $arr_trial_source = '';
        
         // $date_7 = strtotime(date("Y-m-d", strtotime("-7 day")));
          $query = 'SELECT traffic_offer,SUM(install) as t_install,SUM(trial) as t_trial FROM `event_click` WHERE app_id="'.$app_id_dash.'" AND data >= "'.$date_from.'" AND data <= "'.$date_to.'" GROUP BY `traffic_offer` order by `t_trial` desc';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {

            $query_name = 'SELECT * FROM `offer` WHERE id="'.$line654['traffic_offer'].'"';
            $result_name = $conn->query($query_name);
            if ($result_name->num_rows > 0) while($line_name = $result_name->fetch_assoc()) 
            {
              $offer_name=$line_name['name'];
              if ($arr_source=='') $arr_source.='"'.$offer_name.'"';
              else $arr_source.=', "'.$offer_name.'"';
            }
            
            
            if ($arr_trial_source=='') $arr_trial_source.=$line654['t_trial'];
            else $arr_trial_source.=', '.$line654['t_trial'].'';



            $cr=round($line654['t_trial']/($line654['t_install']/100),1);
            echo '<tr>
              <td>'.$offer_name.'</td>
              <td>'.$line654['t_install'].'</td>
              <td>'.$line654['t_trial'].'</td>
              <td>'.$cr.'%</td>
            </tr>';
          }
          ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-lg-12">
                <div class="ibox3">
                    <h5>Страны (без органики)</h5>
                    <div class="table-responsive">
                        <table class="table table-striped table-sm">
                            <thead>
                                <tr>
                                    <th>Код страны</th>
                                    <th>Install</th>
                                    <th>Trial</th>
                                    <th>CR</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?
            $arr_country = '';
            $arr_install_country = '';
         // $date_7 = strtotime(date("Y-m-d", strtotime("-7 day")));
          $query = 'SELECT geo_cc,SUM(install) as t_install,SUM(trial) as t_trial FROM `event_click` WHERE app_id="'.$app_id_dash.'" AND geo_cc <> "" AND data > "'.$date_7.'" GROUP BY `geo_cc`  order by `t_install` desc';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
           
            if ($line654['t_install']>70)
            {

            
            if ($arr_country=='') $arr_country.='"'.$line654['geo_cc'].'"';
            else $arr_country.=', "'.$line654['geo_cc'].'"';

            if ($arr_install_country=='') $arr_install_country.=$line654['t_install'];
            else $arr_install_country.=', '.$line654['t_install'].'';
            $cr=round($line654['t_trial']/($line654['t_install']/100),1);
            echo '<tr>
              <td>'.$line654['geo_cc'].'</td>
              <td>'.$line654['t_install'].'</td>
              <td>'.$line654['t_trial'].'</td>
              <td>'.$cr.'%</td>
            </tr>';
          }
          }
          ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?=$arr_cr_source;?>
</main>
    

    
<!-- Вывод графиков -->

<script>
var ctx = document.getElementById('canvas').getContext('2d');
var chart = new Chart(ctx, {
    // The type of chart we want to create
    type: 'line',

    // The data for our dataset
    data: {
        labels: [<?=$arr_data;?>],
        datasets: [{
            label: 'CR ИЗ ИНСТАЛЛОВ В ТРИАЛЫ',
            data: [<?=$arr_cr_source;?>],
            fill: false,
            borderColor: '#87c03b',
            backgroundColor: 'transparent'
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

var ctx5 = document.getElementById('canvas4').getContext('2d');
var chart = new Chart(ctx5, {
    // The type of chart we want to create
    type: 'line',
    // The data for our dataset
    data: {
        labels: [<?=$arr_data;?>],
        datasets: [{
            label: 'ТРИАЛЫ',
            data: [<?=$arr_trial;?>],
            fill: false,
            borderColor: '#317fc6',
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

var chart2 = new Chart(
  document.getElementById("canvas2"),
    {
      "type":"bar",
      "data":{"labels":
        [<?=$arr_source;?>],
      "datasets":
        [
          {"label":"ИСТОЧНИКИ / ТРИАЛЫ", "data":[<?=$arr_trial_source;?>],
          "fill":false,"backgroundColor":["#307fcd","#bee280","#f1954b","#54b8b3","#f5be41","#ed5a62","#28667e","#54b682","#d76daf","#71dbf0","rgba(54, 162, 235, 0.2)","rgba(153, 102, 255, 0.2)","rgba(201, 203, 207, 0.2),rgba(255, 99, 132, 0.2)","rgba(255, 159, 64, 0.2)","rgba(255, 205, 86, 0.2)","rgba(75, 192, 192, 0.2)","rgba(54, 162, 235, 0.2)","rgba(153, 102, 255, 0.2)","rgba(201, 203, 207, 0.2)"],"borderWidth":1}]},"options":{"scales":{"yAxes":[{"ticks":{"beginAtZero":true}}]}},  options: {
        legend: {
            labels: {
                fontColor: '#003b61'
            }
        }
    }});


var chart3 = new Chart(
  document.getElementById("canvas3"),
    {
      "type":"bar",
      "data":{"labels":
        [<?=$arr_country;?>],
      "datasets":
        [
          {"label":"СТРАНЫ / ИНСТАЛЛЫ","data":[<?=$arr_install_country;?>],
          "fill":false,"backgroundColor":["#307fcd","#bee280","#f1954b","#54b8b3","#f5be41","#ed5a62","#28667e","#54b682","#d76daf","#71dbf0","rgba(54, 162, 235, 0.2)","rgba(153, 102, 255, 0.2)","rgba(201, 203, 207, 0.2),rgba(255, 99, 132, 0.2)","rgba(255, 159, 64, 0.2)","rgba(255, 205, 86, 0.2)","rgba(75, 192, 192, 0.2)","rgba(54, 162, 235, 0.2)","rgba(153, 102, 255, 0.2)","rgba(201, 203, 207, 0.2)"],"borderWidth":1}]},"options":{"scales":{"yAxes":[{"ticks":{"beginAtZero":true}}]}},  options: {
        legend: {
            labels: {
                fontColor: '#003b61'
            }
        }
    }});

	</script>