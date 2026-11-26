<?
if ($_GET['act']=='clear')
{
  
  $query_ev = 'TRUNCATE TABLE `event_click`';
	$result_ev = $conn->query($query_ev);
}
?>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Отчет по event_click (install + trial)</h1>
        <div class="btn-toolbar mb-1 mb-md-0">
          <div class="btn-group mr-1">
            <a href="?p=eventlog" class="btn btn-sm btn-outline-secondary">Обновить</a>
          </div>
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-striped table-sm">
          <thead>
          <tr>
          <th>id</th>
          <th>user_ip</th>
          <th>user_resolution</th>
          <th>user_version_ios</th>
          <th>click_id</th>
          <th>geo_cc</th>
          <th>traffic_offer</th>
          <th>timeclick</th>
          <th>timeinstall</th>
          <th>token1</th>
          <th>token2</th>
          <th>token3</th>
          <th>token4</th>
          <th>token5</th>
          <th>install</th>
          <th>trial</th>
          <th>postback</th>
          
          </tr>
          </thead>
          <tbody>
          <?
          $query = 'SELECT * FROM `event_click` ORDER BY `id` desc LIMIT 1000';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            $ts_name="";
            if ($line654['traffic_offer']==0)
            {
              $ts_name='Organic';
            }
            $query_offer = 'SELECT * FROM `offer` WHERE `id`="'.$line654['traffic_offer'].'"';
            $result_offer = $conn->query($query_offer);
            if ($result_offer->num_rows > 0) while($line_offer = $result_offer->fetch_assoc()) 
            {
               $ts_name=$line_offer['name'];
            }
            echo '<tr>
              <td>'.$line654['id'].'</td>
              <td>'.$line654['user_ip'].'</td>
              <td>'.$line654['user_resolution'].'</td>
              <td>'.$line654['user_version_ios'].'</td>
              <td>'.$line654['click_id'].'</td>
              <td>'.$line654['geo_cc'].'</td>
              <td>'.$ts_name.'</td>
              <td>'.$line654['timeclick'].'</td>
              <td>'.$line654['timeinstall'].'</td>
              <td>'.$line654['token1'].'</td>
              <td>'.$line654['token2'].'</td>
              <td>'.$line654['token3'].'</td>
              <td>'.$line654['token4'].'</td>
              <td>'.$line654['token5'].'</td>
              <td>'.$line654['install'].'</td>
              <td>'.$line654['trial'].'</td>
              <td>'.$line654['postback'].'</td>
            </tr>';
          }
            ?>
          </tbody>
        </table>
      </div>
    </main>