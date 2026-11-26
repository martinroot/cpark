<?
error_reporting(E_ALL);
ini_set('display_errors', 1);
if ($_GET['act']=='clear')
{
  $query_ev = 'TRUNCATE TABLE `apps_log`';
	$result_ev = $conn->query($query_ev);
}
?>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Список кампаний</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-striped table-sm">
          <thead>
            <tr>
            <th>id</th>
            <th>name</th>
            <th>edit</th>
            <th>copy</th>
            <th>stat</th>
            <th>offer</th>
            <th>lp</th>
            <th>cpc</th>
            <th>source</th>
            <th>active</th>
            <th>auto</th>
            <th>CPC</th>
            <th>source_campaing_id</th>
            <th>payout </th>
            <th>wl_bl</th>
            <th>group</th>
            <th>lp_id</th>
            <th>shave_lead_pec</th>
            <th>shave_payout_pec</th>   
            

            </tr>
          </thead>
          <tbody>
          <?
          $query = 'SELECT * FROM `campaings` ORDER BY `id` desc';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {

  

            echo '<tr>
              <td>'.$line654['id'].'</td>
              <td>'.$line654['name'].'</td>
              <td><a href="?p=edit_camp&cmpid='.$line654['id'].'">edit</a></td>
              <td><a href="copy_camp.php?cmpid='.$line654['id'].'">copy</a></td>
              <td><a href="?p=camp_stat_det&cmpid='.$line654['id'].'">stat</a></td>
              <td>'.$line654['offer_id'].'</td>
              <td>'.$line654['lp_type'].'</td>
              <td>'.$line654['cpc'].'</td>
              <td>'.$line654['source_id'].'</td>
              <td>'.$line654['active'].'</td>
              <td>'.$line654['auto'].'</td>
              <td>'.$line654['cpc'].'</td>
              <td>'.$line654['source_campaing_id'].'</td>
              <td>'.$line654['payout'].'</td>
              <td>'.$line654['wl_bl'].'</td>
              <td>'.$line654['group_id'].'</td>
              <td>'.$line654['lp_id'].'</td>  
              <td>'.$line654['shave_lead_pec'].'</td>
              <td>'.$line654['shave_payout'].'</td>             
              
            </tr>';
 


          }
            ?>
          </tbody>
        </table>
      </div>
    </main>