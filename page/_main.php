<link rel="stylesheet" type="text/css" href="/rtb/js/calendar/tcal.css" />
<script type="text/javascript" src="/rtb/js/calendar/tcal.js"></script>

<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Сводный отчет</h1>
      
        

 <div class="contaner">
    <form action="#">
        <div class="form-row">
            <div class="form-group col-md-2">
                <input type="text" name="date_from" class="form-control tcal"/> </div>
            <div class="form-group col-md-2">
                <input type="text" name="date_to" class="form-control tcal"/> </div>
            <div class="form-group col-md-2">
                <button type="submit" class="btn btn-outline-dark">Confirm</button>
            </div>
        </div>
    </form>
</div>



<?php
 $date_11 = strtotime("-1 day");
 $date_h1=date('Y-m-d', $date_11);
  $query = 'SELECT data,SUM(install) as t_install,SUM(trial) as t_trial FROM `event_click` WHERE traffic_offer> 0 AND data >= "'.$date_h1.'" GROUP BY `data`';
  // Defaults to avoid notices if no rows
  $trial_dash_yest = 0;
  $arr_cr_source = '';
  $install_dash_yest = 0;
  $cr_dash_yest = 0;
  $trial_dash_today = 0;
  $install_dash_today = 0; $cr_dash_today = 0;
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

  // ================== ТОП-10 GEO по EPM внутри выбранного оффера ==================
  // Подготовка списка офферов для селектора и данных для графика
  $offer_id = isset($_GET['offer_id']) ? (int)$_GET['offer_id'] : 0;
  $offers = [];
  if ($conn instanceof mysqli) {
      $rsOffers = $conn->query("SELECT id, name FROM offer ORDER BY name ASC");
      if ($rsOffers && $rsOffers->num_rows > 0) {
          while ($row = $rsOffers->fetch_assoc()) {
              $offers[] = $row;
              if ($offer_id === 0) {
                  $offer_id = (int)$row['id'];
              }
          }
      }
  }

  $epm_geo_labels = [];
  $epm_geo_values = [];
  $epm_offer_name = '';
  if ($offer_id > 0 && $conn instanceof mysqli) {
      // Устанавливаем переменную и выполняем регламентированный SQL из ТЗ
      if ($stmtVar = $conn->prepare("SET @offer_id = ?")) {
          $stmtVar->bind_param("i", $offer_id);
          $stmtVar->execute();
          $stmtVar->close();
      }

      // DESCRIBE agg_click_day (mandate SQL) — keep
      if ($__rsDesc = $conn->query("DESCRIBE agg_click_day")) {
          if ($__rsDesc instanceof mysqli_result) { $__rsDesc->close(); }
      }

      $sqlTopGeo = "
SELECT acd.oid AS offer_id, o.name AS offer_name, acd.geo,
       ROUND(1000 * SUM(acd.revenue) / NULLIF(SUM(acd.clicks), 0), 4) AS epm,
       SUM(acd.revenue) AS revenue,
       SUM(acd.clicks) AS clicks
FROM agg_click_day acd
JOIN offer o ON o.id = acd.oid
WHERE acd.oid = @offer_id
  AND acd.day >= CURDATE() - INTERVAL 30 DAY
GROUP BY acd.oid, o.name, acd.geo
HAVING clicks > 0
ORDER BY epm DESC
LIMIT 10;
      ";

      if ($resTop = $conn->query($sqlTopGeo)) {
          while ($r = $resTop->fetch_assoc()) {
              $epm_offer_name = $r['offer_name'];
              $epm_geo_labels[] = $r['geo'];
              $epm_geo_values[] = (float)$r['epm'];
          }
          $resTop->close();
      }
  }
?> 
    </div>

    <!-- ТОП-10 GEO по EPM для выбранного оффера -->
    <div class="row">
        <div class="col-lg-12">
            <div class="ibox2">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 style="margin-bottom: 0;">ТОП-10 GEO по EPM за 30 дней<?= $epm_offer_name ? ' — ' . htmlspecialchars($epm_offer_name) : ''; ?></h5>
                    <form method="get" class="form-inline" style="gap: 8px;">
                        <label for="offer_id" class="mr-2">Оффер:</label>
                        <select id="offer_id" name="offer_id" class="form-control" onchange="this.form.submit()">
                            <?php foreach ($offers as $of): ?>
                                <option value="<?=$of['id'];?>" <?=((int)$of['id']===$offer_id)?'selected':'';?>><?=htmlspecialchars($of['name']);?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php
                        // Пробрасываем прочие GET-параметры, если были
                        foreach ($_GET as $k=>$v) {
                            if ($k === 'offer_id') continue;
                            if (is_array($v)) continue;
                            echo '<input type="hidden" name="'.htmlspecialchars($k).'" value="'.htmlspecialchars($v).'">';
                        }
                        ?>
                        <noscript><button type="submit" class="btn btn-outline-dark btn-sm">Показать</button></noscript>
                    </form>
                </div>
                <div style="margin-top: 10px;">
                    <canvas id="epmGeoChart" height="120"></canvas>
                </div>
                <?php if (empty($epm_geo_labels)): ?>
                    <div class="text-muted" style="padding: 8px 0;">Нет данных для отображения</div>
                <?php endif; ?>
            </div>
        </div>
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

    <!-- Блок с графиком трафика по минутам за последние 2 часа -->
    <div class="row">
        <div class="col-lg-12">
            <div class="ibox2">
                <h5>Трафик по минутам (последние 2 часа)</h5>
                <canvas id="trafficMinuteChart"></canvas>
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
    <?
      $date_ = strtotime("-7 day");
      $date_from=date('Y-m-d', $date_);

      $date_today=date('Y-m-d', time());
      if (!empty($_GET['date_from']) && !empty($_GET['date_to']))
      {
        $_GET['date_from']=$date_from;
        $_GET['date_to']=$date_today;
        //$date_from=$date_7;
        $date_to=$date_today;
      }else
      {
        //$date_from=$date_7;
        $date_to=$date_today;
      }
     //  echo $date_7;
       ?>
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
          $arr_data = '';
          $arr_install = '';
          $arr_trial = '';

         // $date_7 = strtotime(date("Y-m-d", strtotime("-7 day")));
          $query = 'SELECT data,SUM(install) as t_install,SUM(trial) as t_trial FROM `event_click` WHERE traffic_offer> 0 AND data >= "'.$date_from.'" AND data <= "'.$date_to.'" GROUP BY `data`';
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
    
            
            //==============
            $cr=round($line654['t_trial']/($line654['t_install']/100),1);

            if ($arr_cr_source=='') $arr_cr_source.=round($cr,0);
            else $arr_cr_source.=', '.round($cr,0).'';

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
          $query = 'SELECT traffic_offer,SUM(install) as t_install,SUM(trial) as t_trial FROM `event_click` WHERE data >= "'.$date_from.'" AND data <= "'.$date_to.'" GROUP BY `traffic_offer` order by `t_trial` desc';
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
          $query = 'SELECT geo_cc,SUM(install) as t_install,SUM(trial) as t_trial FROM `event_click` WHERE geo_cc <> "" AND data > "'.$date_7.'" GROUP BY `geo_cc`  order by `t_install` desc';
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
// ТОП-10 GEO по EPM (бар-чарт)
(function(){
    var el = document.getElementById('epmGeoChart');
    if (!el || typeof Chart === 'undefined') return;

    var labels = <?=json_encode($epm_geo_labels, JSON_UNESCAPED_UNICODE);?>;
    var data = <?=json_encode($epm_geo_values, JSON_UNESCAPED_UNICODE);?>;

    // Подбор цветов
    var colors = [
        "#307fcd","#bee280","#f1954b","#54b8b3","#f5be41",
        "#ed5a62","#28667e","#54b682","#d76daf","#71dbf0"
    ];

    new Chart(el.getContext('2d'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'EPM ($/1000 кликов)',
                data: data,
                backgroundColor: labels.map(function(_, i){ return colors[i % colors.length]; }),
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                yAxes: [{
                    ticks: { beginAtZero: true },
                    scaleLabel: { display: true, labelString: 'EPM ($)' }
                }],
                xAxes: [{
                    ticks: { autoSkip: false, maxRotation: 45, minRotation: 0 }
                }]
            },
            legend: {
                labels: { fontColor: '#003b61' }
            },
            tooltips: {
                callbacks: {
                    label: function(tooltipItem) {
                        return 'EPM: ' + (tooltipItem.yLabel ?? tooltipItem.value);
                    }
                }
            }
        }
    });
})();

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