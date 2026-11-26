<?
if ($_GET['act']=='clear')
{
  
  $query_ev = 'TRUNCATE TABLE `temp_click`';
	$result_ev = $conn->query($query_ev);
}
?>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Log Temp_click (1000 кликов)</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
          <div class="btn-group mr-2">
            <a href="?p=clicklog&act=clear" class="btn btn-sm btn-outline-secondary">Очистить</a>
            <a href="?p=clicklog" class="btn btn-sm btn-outline-secondary">Обновить</a>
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
              <th>datetime_click</th>
            </tr>
          </thead>
          <tbody>
          <?
          $query = 'SELECT * FROM `temp_click` ORDER BY `id` desc LIMIT 1000';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
              if ($line654['datetime_click']==0) $ts_name="Organic";
            echo '<tr>
              <td>'.$line654['id'].'</td>
              <td>'.$line654['user_ip'].'</td>
              <td>'.$line654['user_resolution'].'</td>
              <td>'.$line654['user_version_ios'].'</td>
              <td>'.$line654['click_id'].'</td>
              <td>'.$line654['geo_cc'].'</td>
              <td>'.$ts_name.'</td>
              <td>'.$line654['datetime_click'].'</td>
            </tr>';
          }
            ?>
          </tbody>
        </table>
      </div>
    </main>