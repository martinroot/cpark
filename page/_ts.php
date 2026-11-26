<link rel="stylesheet" type="text/css" href="/rtb/js/calendar/tcal.css" />
<script type="text/javascript" src="/rtb/js/calendar/tcal.js"></script>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Источники трафика</h1> </div>
    <?

if ($_GET['app'])
{
  $app_id=$_GET['app'];
}else
{
  $app_id=1;
}
   $date_from=date('Y-m-d', strtotime("-7 day"));
   $date_to=date('Y-m-d', time());
   if ($_GET['date_from'] AND $_GET['date_to'])
   {
     $date_from=$_GET['date_from'];
     $date_to=$_GET['date_to'];
   }
     ?>
    
    
<!-- Выбор приложения и даты -->
 <div class="contaner">
    <form>
        <div class="form-row">
            <div class="form-group col-md-2">
                <input type="hidden" name="p" value="ts" />
                <select class="form-control" name="app">
                    <?php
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
            <div class="form-group col-md-2">
                <input type="text" name="date_from" class="form-control tcal" value="<?=$date_from;?>" /> </div>
            <div class="form-group col-md-2">
                <input type="text" name="date_to" class="form-control tcal" value="<?=$date_to;?>" /> </div>
            <div class="form-group col-md-2">
                <button type="submit" class="btn btn-outline-dark">Confirm</button>
            </div>
        </div>
    </form>
</div>
 <!-- // -->

<!-- Графики -->
    <div class="row">
       
        <div class="col-lg-4">
            <div class="ibox2">
                <canvas id="canvas"></canvas>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="ibox2">
                <canvas id="canvas2"></canvas>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="ibox2">
                <canvas id="canvas3"></canvas>
            </div>
        </div>
    
         <div class="col-lg-12">
        <div class="ibox3">
              <h5>Статистика по источникам трафика</h5>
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
           $arr_install_source = '';
           $arr_cr_source = '';
         // $date_7 = strtotime(date("Y-m-d", strtotime("-7 day")));
          $query = 'SELECT traffic_offer,SUM(install) as t_install,SUM(trial) as t_trial FROM `event_click` WHERE app_id="'.$app_id.'" AND data >= "'.$date_from.'" AND data <= "'.$date_to.'" GROUP BY `traffic_offer` order by `t_trial` desc';
          //cho '<textarea>'.$query.'</textarea>';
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

            if ($arr_install_source=='') $arr_install_source.=$line654['t_install'];
            else $arr_install_source.=', '.$line654['t_install'].'';

          

            $cr=round($line654['t_trial']/($line654['t_install']/100),1);

            if ($arr_cr_source=='') $arr_cr_source.=round($cr,0);
            else $arr_cr_source.=', '.round($cr,0).'';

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
<!-- // --> 
    
    
      <script>
      var chart1 = new Chart(
      document.getElementById("canvas"),
      {
      "type":"bar",
      "data":{"labels":
        [<?=$arr_source;?>],
      "datasets":
        [
          {"label":"Источники / инсталлы","data":[<?=$arr_install_source;?>],
          "fill":false,"backgroundColor":["#307fcd","#bee280","#f1954b","#54b8b3","#f5be41","#ed5a62","#28667e","#54b682","#d76daf","#71dbf0","rgba(54, 162, 235, 0.2)","rgba(153, 102, 255, 0.2)","rgba(201, 203, 207, 0.2),rgba(255, 99, 132, 0.2)","rgba(255, 159, 64, 0.2)","rgba(255, 205, 86, 0.2)","rgba(75, 192, 192, 0.2)","rgba(54, 162, 235, 0.2)","rgba(153, 102, 255, 0.2)","rgba(201, 203, 207, 0.2)"],"borderWidth":1}]},"options":{"scales":{"yAxes":[{"ticks":{"beginAtZero":true}}]}}});
      </script>
      <script>
      var chart2 = new Chart(
      document.getElementById("canvas2"),
      {
      "type":"bar",
      "data":{"labels":
        [<?=$arr_source;?>],
      "datasets":
        [
          {"label":"Источники / триалы","data":[<?=$arr_trial_source;?>],
          "fill":false,"backgroundColor":["#307fcd","#bee280","#f1954b","#54b8b3","#f5be41","#ed5a62","#28667e","#54b682","#d76daf","#71dbf0","rgba(54, 162, 235, 0.2)","rgba(153, 102, 255, 0.2)","rgba(201, 203, 207, 0.2),rgba(255, 99, 132, 0.2)","rgba(255, 159, 64, 0.2)","rgba(255, 205, 86, 0.2)","rgba(75, 192, 192, 0.2)","rgba(54, 162, 235, 0.2)","rgba(153, 102, 255, 0.2)","rgba(201, 203, 207, 0.2)"],"borderWidth":1}]},"options":{"scales":{"yAxes":[{"ticks":{"beginAtZero":true}}]}}});
      </script>
          <script>
      var chart2 = new Chart(
      document.getElementById("canvas3"),
      {
      "type":"bar",
      "data":{"labels":
        [<?=$arr_source;?>],
      "datasets":
        [
          {"label":"CR to Trial %","data":[<?=$arr_cr_source;?>],
          "fill":false,"backgroundColor":["#307fcd","#bee280","#f1954b","#54b8b3","#f5be41","#ed5a62","#28667e","#54b682","#d76daf","#71dbf0","rgba(54, 162, 235, 0.2)","rgba(153, 102, 255, 0.2)","rgba(201, 203, 207, 0.2),rgba(255, 99, 132, 0.2)","rgba(255, 159, 64, 0.2)","rgba(255, 205, 86, 0.2)","rgba(75, 192, 192, 0.2)","rgba(54, 162, 235, 0.2)","rgba(153, 102, 255, 0.2)","rgba(201, 203, 207, 0.2)"],"borderWidth":1}]},"options":{"scales":{"yAxes":[{"ticks":{"beginAtZero":true}}]}}});
      </script>
</main>