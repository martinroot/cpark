<?
$query = 'SELECT * FROM `campaings` WHERE `id` = '.$_GET['cmpid'];
$result = $conn->query($query);
if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
{
  $camp_name=$line654['name'];
}
?>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h5 class="h2">Офферы_ленды для <?=$camp_name;?></h5>
       
    
?>
        <div class="btn-toolbar mb-2 mb-md-0">
        </div>
      </div>
      <a href="?p=edit_camp&cmpid=<?=$_GET['cmpid'];?>">Вернуться к редактированию кампании</a>
      <div class="table-responsive">
    
          <? 
if ($_POST['oid'] AND $_GET['act']=='add_oid')
{
  $query2='INSERT INTO `split_offer` (`id`, `camp_id`, `offer_id`, `split_pecent`) VALUES (NULL, "'.$_GET['cmpid'].'", "'.$_POST['oid'].'", "'.$_POST['pec'].'");';
  echo '<textarea>'.$query2.'</textarea>';
  $result2 = $conn->query($query2);
  echo '<h1>INSERT OFFER = '.$result2.'</h1>';
  $res3=file_get_contents('https://gaka.io/rtb/get_url.php');
}
if ($_GET['act']=='del_offer')
{
  $query2='DELETE FROM `split_offer` WHERE `split_offer`.`id` = '.$_GET['offer_id'];
  $result2 = $conn->query($query2);
  echo '<h1>DEL OFFER = '.$result2.'</h1>';
  $res3=file_get_contents('https://gaka.io/rtb/get_url.php');
}
if ($_GET['act']=='del_lp')
{
  $query2='DELETE FROM `split_offer_to_lp` WHERE `split_offer_to_lp`.`id` = '.$_GET['split_id'];
  $result2 = $conn->query($query2);
  echo '<h1>DEL LP = '.$result2.'</h1>';
  $res3=file_get_contents('https://gaka.io/rtb/get_url.php');
}





if ($_GET['act']=='add_lp')
{
  $query2='INSERT INTO `split_offer_to_lp` (`id`, `split_id`, `lp_id`, `PECENT`) VALUES (NULL, "'.$_GET['split_id'].'", "'.$_POST['lpid'].'", "'.$_POST['pec'].'");';
  echo '<textarea>'.$query2.'</textarea>';
  $result2 = $conn->query($query2);
  echo '<b>INSERT LP = '.$result2.'</b>';
  $res3=file_get_contents('https://gaka.io/rtb/get_url.php');
}
$flag_offer_split=0;
          $query = 'SELECT * FROM `split_offer` WHERE `camp_id` = '.$_GET['cmpid'].' ORDER BY `id` DESC';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            $flag_offer_split=1;
            echo '<hr>';
            $query_offer = 'SELECT * FROM `offer` WHERE `id` = '.$line654['offer_id'].' ORDER BY `id` DESC';
            $result_offer = $conn->query($query_offer);
            if ($result_offer->num_rows > 0) while($line_offer = $result_offer->fetch_assoc()) 
            {
              $offer_name=$line_offer['name'];
            }
            echo '<b>========['.$offer_name.']============процент сплита ['.$line654['split_pecent'].']</b>[<a href="/rtb/?p=edit_split&cmpid='.$_GET['cmpid'].'&act=del_offer&offer_id='.$line654['id'].'">удалить</a>]<br>';
            echo '===================> Список LP Для оффера <br>';
            $flag_lp=0;
            $query_lplp = 'SELECT * FROM `split_offer_to_lp` WHERE `split_id` = '.$line654['id'].' ORDER BY `id` DESC';
            $result_lplp = $conn->query($query_lplp);
            if ($result_lplp->num_rows > 0) while($line654_lplp = $result_lplp->fetch_assoc()) 
            {
              $flag_lp=1;
              $query_lp_list = 'SELECT * FROM `lp_list` WHERE `id` = '.$line654_lplp['lp_id'].' ORDER BY `id` DESC';
              $result_lp_list = $conn->query($query_lp_list);
              if ($result_lp_list->num_rows > 0) while($line654_lp_list = $result_lp_list->fetch_assoc()) 
              {
                  echo '<b style="color: green;">=================>['.$line654_lp_list['name'].'] процент сплита ['.$line654_lplp['PECENT'].']</b>[<a href="/rtb/?p=edit_split&cmpid='.$_GET['cmpid'].'&act=del_lp&split_id='.$line654_lplp['id'].'">удалить</a>]<br>';
              }
            }
            if ($flag_lp==0)
            {
              echo '<b style="color: red;">===================>LP для оффера не найденно. Дабавить ниже </b><br>';
            }
            
          
            echo '<form method="POST" action="?p=edit_split&split_id='.$line654['id'].'&act=add_lp&cmpid='.$_GET['cmpid'].'">';
            echo '===================> добавляем новый LP к офферу: <select name="lpid">';
            $selected='';
            $query_ts = 'SELECT * FROM `lp_list`';
            $result_ts = $conn->query($query_ts);
            if ($result_ts->num_rows > 0) while($line654_ts = $result_ts->fetch_assoc()) 
            {
             // if ($line654_ts['id']==$line654['offer_id']) $selected=' selected';
            //  else $selected='';
              echo '<option '.$selected.' value="'.$line654_ts['id'].'">'.$line654_ts['name'].'</option>';
            }
            echo '</select> % показа оффера <input size="3" name="pec" type="text" value="100" >';
     
      echo '<button type="submit" class="btn btn-outline-dark btn-sm">add</button>
      </form>
      ';
            
          }
          if ($flag_offer_split==0)
          {
            echo '<h4 style="color: red;">Офферов не найденно. Дабавить ниже</h4>';
          }
          echo '<br><hr><hr> ДОБАВИТЬ НОВЫЙ ОФФЕР<br>';
          echo '<form method="POST" action="/rtb/?p=edit_split&act=add_oid&cmpid='.$_GET['cmpid'].'">';
          echo '<select name="oid">';
          $selected='';
          $query_ts = 'SELECT * FROM `offer`';
          $result_ts = $conn->query($query_ts);
          if ($result_ts->num_rows > 0) while($line654_ts = $result_ts->fetch_assoc()) 
          {
            if ($line654_ts['id']==$line654['offer_id']) $selected=' selected';
            else $selected='';
            echo '<option '.$selected.' value="'.$line654_ts['id'].'">'.$line654_ts['name'].'</option>';
          }
          echo '</select> % показа оффера <input  size="3" name="pec" type="text" value="100" >';
    ?>
    <button type="submit" class="btn btn-outline-dark btn-sm">ADD</button>
    </form>
      </div>
    </main>