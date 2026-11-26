<style>
.button_v {
  background-color: #4CAF50;
  border: none;
  color: white;
  padding: 20px;
  text-align: center;
  text-decoration: none;
  display: inline-block;
  font-size: 16px;
  margin: 4px 2px;
}
.button_v5 {border-radius: 30px;}

</style>
<link rel="stylesheet" type="text/css" href="/rtb/js/calendar/tcal.css" />
	<script type="text/javascript" src="/rtb/js/calendar/tcal.js"></script> 
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
         <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">A/B тесты</h1> 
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
                <input type="hidden" name="p" value="ab" />
                 <select class="form-control form-control-sm" name="app">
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
                    <option <?=$select_l14d;?> value="l14d">Last 14 Days</option>с  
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
              <th>ID</th>
              <th>название</th>
              <th>визуализация</th>
              <th>install</th>
              <th>trial</th>
              <th>CR %</th>
            </tr>
          </thead>
          <tbody>
          <?
         // $date_7 = strtotime(date("Y-m-d", strtotime("-7 day")));
          $query = 'SELECT dataset_id,SUM(install) as t_install,SUM(trial) as t_trial FROM `event_click` WHERE app_id="'.$app_id.'" AND `dataset_id`> 0 AND data >= "'.$date_from.'" AND data <= "'.$date_to.'" GROUP BY `dataset_id`';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            $cr=round($line654['t_trial']/($line654['t_install']/100),1);
            $query_dataset = 'SELECT * FROM `data_set` WHERE id="'.$line654['dataset_id'].'"ORDER BY `id` desc LIMIT 1000';
            $result_dataset = $conn->query($query_dataset);
            if ($result_dataset->num_rows > 0) while($line654_dataset = $result_dataset->fetch_assoc()) 
            {

              echo '<tr>
                <td>'.$line654_dataset['id'].'</td>
                <td>'.$line654_dataset['name'].'</td>
                <td><h5>'.$line654_dataset['subsExtraText'].'</h5>
                <button style="background-color: '.$line654_dataset['offerButtonHex'].'; color: '.$line654_dataset['offerButtonTitleHex'].';" class="button_v button_v5"><b>'.$line654_dataset['offerButtonTitle'].'</b></button>
               
                </td>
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
    </main>