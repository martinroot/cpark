<link rel="stylesheet" type="text/css" href="js/calendar/tcal.css" />
<script type="text/javascript" src="js/calendar/tcal.js"></script>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
  <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Рейты гео (Admob)</h1> 
    <?
//error_reporting(E_ALL);
//ini_set('display_errors', 1);
//echo '<h1>'.$ts_id.'</h1>'; 
$date_from=$_GET['did_from'];
$date_to=$_GET['did_to'];
var_dump($_GET);
//echo $date_from.'<br>';
//echo $date_to.'<br>';
   ?>
<!-- Выбор приложения и даты -->
<div class="contaner">
<div class="form-row align-items-center justify-content-end">
            <div class="col-lg-5 d-none d-lg-block">
            <form>
            <input type="hidden" name="p" value="geo_rate" />
            <span>Профитные: <input type="checkbox" id="scales" name="plus" checked></span>
            <span>Убыточные: <input type="checkbox" id="scales" name="minus" checked></span>
            <select style="width: 100px;" class="form-control form-control-sm tcal" name="geo">
                <?
                if ($_GET['geo'] && $_GET['geo']==0) $selected=' selected';
                else $selected='';
                
                echo '<option '.$selected.' value="0">GEO</option>';
            
          $selected='';
          $query = 'SELECT * FROM `etalon_geo_rate` ORDER BY geo';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            if ($line654['id']==$_GET['geo']) $selected=' selected';
            else $selected='';
            echo '<option '.$selected.' value="'.$line654['id'].'">'.$line654['geo'].'</option>';
          }
?>
                </select>
            
            <select style="width: 100px;" class="form-control form-control-sm tcal" name="did_from">
                <?
                if ($_GET['did_from'] && $_GET['did_from']==0) $selected=' selected';
                else $selected='';
                
                echo '<option '.$selected.' value="0">FROM</option>';
            
          $selected='';
          $query = 'SELECT * FROM `report_date`';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            if ($line654['id']==$_GET['did_from']) $selected=' selected';
            else $selected='';
            echo '<option '.$selected.' value="'.$line654['id'].'">'.$line654['date'].'</option>';
          }
?>
                </select>
    </div>
    <div class="col-lg-5 d-none d-lg-block">

    <select style="width: 100px;" class="form-control form-control-sm tcal" name="did_to">
                <?
                if ($_GET['did_to'] && $_GET['did_to']==0) $selected=' selected';
                else $selected='';
                
                echo '<option '.$selected.' value="0">TO</option>';
            
          $selected='';
          $query = 'SELECT * FROM `report_date`';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            if ($line654['id']==$_GET['did_to']) $selected=' selected';
            else $selected='';
            echo '<option '.$selected.' value="'.$line654['id'].'">'.$line654['date'].'</option>';
          }
?>
                </select>
    </div>
    <div class="col-lg-5 d-none d-lg-block">
    <button type="submit" class="btn btn-outline-dark btn-sm">Confirm</button>
    </div>
     </div>
     </div>
    </form>
</div>
<!-- // -->
<!-- Графики -->
    <div class="row">
    <a href="http://pushrtbhub.ru/push/radm.php" target="_blank" >SPEND_REV_ADMOB</a>
    <div class="col-lg-12">
        <div class="ibox3">
      <?php
      $query = 'SELECT * FROM `report_date` order by `id` desc LIMIT 10';
      $result = $conn->query($query);
      if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
      {
        echo '<span>[<a href="http://pushrtbhub.ru/push/?p=geo_rate&did_from='.$line654['id'].'&did_to='.$line654['id'].'">'.$line654['date'].'</a>]</span>';
      }
      echo '<span>[<a href="http://pushrtbhub.ru/push/?p=geo_rate&did_from=1&did_to=999">ALL_TIME</a>]</span>';
    ?>
</div>
</div> 
    
    <div class="col-lg-12">
        <div class="ibox3">
              <h5>потоки</h5>
            <div class="table-responsive">
           
         <?
         $actual_link = 'https://'.$_SERVER['HTTP_HOST'].$_SERVER['PHP_SELF'];
        // echo $actual_link;
         if (strpos('?',$actual_link)===false)
         {
           $url_sort_click=$actual_link.'?sort=click_count';
           $url_sort_lead=$actual_link.'?sort=lead_sum';
           $url_sort_cost=$actual_link.'?sort=cost_sum';
         }else
         {
          $url_sort_click=$actual_link.'&sort=click_count';
          $url_sort_lead=$actual_link.'&sort=lead_sum';
          $url_sort_cost=$actual_link.'&sort=cost_sum';
         }


         ?>
                <table class="table table-striped table-sm">
                <thead>
                        <tr>
                            <th>GEO</th>           
                            <th>cost(CRM)</th>
                            <th>rev(admob)</th>
                            <th>proff</th>
                            <th>ROI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?

          
          
          // $date_7 = strtotime(date("Y-m-d", strtotime("-7 day")));
         $total_click=0;
         $total_leads=0;
         $total_spend=0;
         $total_rev=0;


         $query = 'SELECT geo,SUM(cost_count) as crm_cost, SUM(lead_count) as crm_leads,SUM(revenue_admob) as admob_rev,SUM(ecpm_admob) as ecpm_sum FROM report_geo_day WHERE date_id>="'.$date_from.'" AND date_id<="'.$date_to.'" GROUP BY geo ORDER BY crm_cost DESC';
         echo '<textarea>'.$query.'</textarea>';
         $result = $conn->query($query);
         if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
         { 
            $geo_name=$line654['geo'];


          $line654['crm_cost']=round($line654['crm_cost'],3);
          $line654['crm_leads']=round($line654['crm_leads'],0);
          $line654['admob_rev']=round($line654['admob_rev'],3);


          $rate_base=round($line654['crm_cost']/$line654['crm_leads'],3);
          $rate_admob=round($line654['admob_rev']/$line654['crm_leads'],3);
          if ($line654['crm_cost']>0) $roi=round((($line654['admob_rev']-$line654['crm_cost'])/$line654['crm_cost'])*100,1);
          else $roi=-100;

          if ($roi>=0 && $roi<=20) $bg_color='f4ffed';
          if ($roi>20 && $roi<=50) $bg_color='deffc9';
          if ($roi>50) $bg_color='c4fca2';

          if ($roi>-30 && $roi<0) $bg_color='faf2f2';
          if ($roi>-50 && $roi<-30) $bg_color='ffdede';
          if ($roi<-50) $bg_color='faa7a7';

          if ($date_from==$date_to) $ecpm_sum_out=$line654['ecpm_sum'];
          else $ecpm_sum_out=round($line654['ecpm_sum']/($date_to-$date_from),4);
          $prof=round($line654['admob_rev']-$line654['crm_cost'],3);


          echo '<tr style="background-color: #'.$bg_color.' !important;">
          <td><b>'.$geo_name.'</b></td>
          <td><b>'.$line654['crm_cost'].'$</b></td>
          <td><b>'.$line654['admob_rev'].'$</b></td>
          <td><b>'.$prof.'$</b></td>
          <td><b>'.$roi.'%</b></td>
          
       
          </tr>';
          if ($_GET['rup']=='1')
          {
            if ($rate_admob<0.006) $rate_admob=0.01;
            $query_u = 'UPDATE `etalon_geo_rate` SET `rate` = "'.$rate_admob.'" WHERE `geo` = "'.$geo_name.'"';
            $result_u = $conn->query($query_u);
          }
           
         }
/*
          $query = 'SELECT postback_id, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cost) as cost_sum FROM `click` WHERE click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" GROUP BY `postback_id` order by `click_count` desc';

       //echo '<textarea>'.$query.'</textarea>';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          { 
            if ($line654['postback_id']!=0 &&  $line654['postback_id']!='')
            {
              $view=0;
            $query_name = 'SELECT * FROM `postback-list` WHERE id="'.$line654['postback_id'].'"';
            $result_name = $conn->query($query_name);
            if ($result_name->num_rows > 0) while($line_name = $result_name->fetch_assoc()) 
            {
              $name=$line_name['name'];
              $type=$line_name['type'];
            }

            if  ($type==1) $button='<span class="badge bg-info text-dark" style="color: #ffffff !important;">CPM</span>';
            if  ($type==2) $button='<span class="badge bg-warning text-dark" style="color:#fff;">ПП</span>';
            if  ($type==3) $button='<span class="badge bg-success text-white" style="color:#000;">CPA</span>';

          
            $total_click=$total_click+$line654['click_count'];
            $total_leads=$total_leads+$line654['lead_sum'];
            $total_spend=$total_spend+$line654['cost_sum'];
           
            $cr=round((($line654['lead_sum']/$line654['click_count'])*100),2);
            $cpi=round($line654['cost_sum']/$line654['lead_sum'],2);
            $cpc=round(($line654['cost_sum']/$line654['click_count'])*1000,3);
            

            
            echo '<tr>
            <td>'.$button.'</td>
          
            <td><a style="color: #000;" href="/?p=camp_stat_det&cmpid='.$line654['postback_id'].'">'.$name.'</a></td>
              <td><a href="/?p=edit_camp&cmpid='.$line654['camp_id'].'">edit</a></td>
              <td>'.$line654['click_count'].'</td>
              <td>0%</td>
              <td>'.$line654['lead_sum'].'</td>
              <td>'.round($line654['cost_sum'],3).'</td>
              <td>'.$cr.'%</td>
              <td>'.$cpi.'</td>
            </tr>';

            }     
            
          }
          */
  
        
          echo '<tr>
       
          <td>total:</td>
          <td></td>
          <td><b>'.$total_click.'</b></td>
          <td><b>'.$total_leads.'</b></td>
          <td><b>'.round($total_spend,3).'</b></td>
          <td>-</td>
          <td>-</td>
          <td>-</td>
          <td>-</td>
          <td>-</td>
          <td>-</td>
        </tr>';
          ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
</div>
</main>