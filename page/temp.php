<link rel="stylesheet" type="text/css" href="/rtb/js/calendar/tcal.css" />
<script type="text/javascript" src="/rtb/js/calendar/tcal.js"></script>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
     <?
//     error_reporting(E_ALL);
// ini_set('display_errors', 1);
        $query = 'SELECT * FROM `campaings` WHERE `id` = '.$_GET['cmpid'];
        $result = $conn->query($query);
        if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
        {
          $camp_name=$line654['name'];
        }
        if ($_GET['type']=='cpcupdate')
        {
          $query2 = 'UPDATE `click` SET `cpc` = "'.$_GET['cpc'].'" WHERE `click`.`camp_id` = '.$_GET['cmpid'].';';
          $result2 = $conn->query($query2);
        }
          ?>
     
        <h1 class="h2">Редактирование <?=$camp_name;?></h1> 
   
    
<!-- Выбор приложения и даты -->
        <form>
 <div class="contaner">
 <div class="form-row align-items-center justify-content-end">
    
    <div class="col-lg-2 col-6">
                <input type="hidden" name="p" value="edit_camp" />
                <input type="hidden" name="cmpid" value="<?=$_GET['cmpid'];?>"/>
                <input type="text" name="cpc" value="0.0001" />
               <button type="submit">cpc_update</button>
            </div>
            <div class="col-lg-2 d-none d-lg-block">
        <input type="text" name="date_from" class="form-control form-control-sm tcal" value="<?=$date_from;?>" />
    </div>

           
    <div class="col-auto">
      <button type="submit" class="btn btn-outline-dark btn-sm">Confirm</button>
    </div>
     </div>
     </div>
    </form>

</div>
 <!-- // -->

<!-- Графики -->

    <div class="row">
         <div class="col-lg-12">
        <div class="ibox3">
              <h5>Редактирование <?=$camp_name;?></h5>
              <?
              //  var_dum($_POST);
if ($_POST['action']=='edit_camp_save')
        {
         // var_dump($_POST);
          $query2 = 'UPDATE `campaings` SET 
          `name` = "'.$_POST['name'].'",
          `type` = "'.$_POST['type'].'",
          `offer_id` = "'.$_POST['offer_id'].'",
          `lp_type` = "'.$_POST['lp_type'].'",
          `cpc` = "'.$_POST['cpc'].'",
          `source_id` = "'.$_POST['source_id'].'",
          `active` = "'.$_POST['active'].'"
          WHERE `campaings`.`id` = '.$_POST['cmpid'].';';
  //        echo '<textarea>'.$query2.'</textarea>';
          $result2 = $conn->query($query2);
//echo '<h1>RES='.$result2.'</h1>';

        }
        $actual_link = $_SERVER['REQUEST_URI'];
        ?>
          <div class="col-lg-2 col-6">
          <form method="POST" action="<?=$actual_link;?>">
          <?
          $query = 'SELECT * FROM `campaings` WHERE `id` = '.$_GET['cmpid'];
        $result = $conn->query($query);
        if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
        {
           echo    '<input type="hidden" name="p" value="edit_camp" />
           <input type="hidden" name="action" value="edit_camp_save" />
           
                  <input type="hidden" name="cmpid" value="'.$_GET['cmpid'].'"/>
               
                  <span>name <input type="text" name="name" value="'.$line654['name'].'" /></span>
                  type <input type="text" name="type" value="'.$line654['type'].'"/>
                  offer_id <input type="text" name="offer_id" value="'.$line654['offer_id'].'" />
                  lp_type  <input type="text" name="lp_type" value="'.$line654['lp_type'].'" />
                  cpc  <input type="text" name="cpc" value="'.$line654['cpc'].'" />
                  source_id <input type="text" name="source_id" value="'.$line654['source_id'].'" />
                  active <input type="text" name="active" value="'.$line654['active'].'" />
                    <button type="submit">SAVE</button>';
        }
?>
                  </form>
          </div>


        </div>
    </div>
    
</div>
</main>