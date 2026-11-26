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
<link href="demo.css" rel="stylesheet" type="text/css" media="all">
<link href="js/bootstrap.colorpickersliders.css" rel="stylesheet" type="text/css" media="all">

<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Наборы данных для приложений</h1>
      </div>
      <div class="table-responsive">
      <?
       if ($_POST['act']=='insert')
       {
           //var_dump($_POST);
           $query_update = 'INSERT INTO `data_set` (`id`, `name`, `showSecureOffer`, `subsExtraText`, `offerButtonTitle`, `offerButtonHex`, `offerButtonTitleHex`, `app_id`) 
           VALUES (NULL, "'.$_POST['name'].'", "'.$_POST['showSecureOffer'].'", "'.$_POST['subsExtraText'].'", "'.$_POST['offerButtonTitle'].'","'.$_POST['offerButtonHex'].'", "'.$_POST['offerButtonTitleHex'].'", "'.$_POST['app_id'].'");';
           //echo '<textarea>'.$query_update.'</textarea>';
           $result_update = $conn->query($query_update);
           //echo $result_update;
       }
       if ($_POST['act']=='update')
       {
           //var_dump($_POST);
           $query_update = 'UPDATE `data_set` SET name="'.$_POST['name'].'", showSecureOffer="'.$_POST['showSecureOffer'].'", subsExtraText = "'.$_POST['subsExtraText'].'", offerButtonHex="'.$_POST['offerButtonHex'].'", offerButtonTitle="'.$_POST['offerButtonTitle'].'",offerButtonTitleHex="'.$_POST['offerButtonTitleHex'].'",app_id="'.$_POST['app_id'].'" WHERE id = "'.$_POST['id'].'"';
           $result_update = $conn->query($query_update);
           echo $result_update;
       }
       if ($_GET['act']=='del')
       {
           //var_dump($_POST);
           $query_update ='DELETE FROM `data_set` WHERE `id` = "'.$_GET['id'].'"';
           $result_update = $conn->query($query_update);
           echo $result_update;
       }
      if ($_GET['act']=='edit')
      {
        $query = 'SELECT * FROM `data_set` WHERE id='.$_GET['id'];
        $result = $conn->query($query);
        if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
        {
           echo '<form action="index.php?p=dataset" method="POST">
           <p> 
           <input type="text" name="name" value="'.$line654['name'].'"> Название<br>
           <input type="text" name="showSecureOffer" value="'.$line654['showSecureOffer'].'"> showSecureOffer<br>
           <input type="text" name="subsExtraText" value="'.$line654['subsExtraText'].'"> текст над кнопкой<br>
           <input type="color" name="offerButtonHex" value="'.$line654['offerButtonHex'].'"> Цвет кнопки<br>
           <input type="text" name="offerButtonTitle" value="'.$line654['offerButtonTitle'].'"> Текст кнопки <br>
           <input type="color" name="offerButtonTitleHex" value="'.$line654['offerButtonTitleHex'].'"> Цвет текста в кнопке <br>
           <input type="text" name="app_id" value="'.$line654['app_id'].'"> ID приложения </p>
           <input type="hidden" name="id" value="'.$line654['id'].'">
           <input type="hidden" name="act" value="update">
           <p><input type="submit" value="Сохранить"></p>
           </form>';
        }
      }
      ?>
        <!-- Выбор приложения и даты -->
 <div class="contaner">
    <form>
        <div class="form-row">
            <div class="form-group col-md-2">
                <input type="hidden" name="p" value="dataset" />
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
                <button type="submit" class="btn btn-outline-dark">Confirm</button>
            </div>
        </div>
    </form>
</div>
 <!-- // -->
<?
$where_select=0;
if ($_GET['app'])
{
  $where_select='WHERE app_id="'.$_GET['app'].'"';
}else
{
  $where_select='WHERE app_id="1"';
}
?>

        <table class="table table-striped table-sm">
          <thead>
          <tr>
          <th>id</th>
          <th>name</th>
          <th>Визуализация</th>
          <th>showSecureOffer</th>
          <th>subsExtraText</th>
          <th>offerButtonTitle</th>
          <th>offerButtonHex</th>
          <th>offerButtonTitleHex</th>
          <th>app_id</th>
          <th>edit</th>         
          </tr>
          </thead>
          <tbody>
          <?
          $query = 'SELECT * FROM `data_set` '.$where_select.' ORDER BY `id` desc LIMIT 1000';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            echo '<tr>
              <td>'.$line654['id'].'</td>
              <td>'.$line654['name'].'</td>
              <td><center><h5>'.$line654['subsExtraText'].'</h5>
              <button style="background-color: '.$line654['offerButtonHex'].'; color: '.$line654['offerButtonTitleHex'].';" class="button_v button_v5"><b>'.$line654['offerButtonTitle'].'</b></button>
              </center>
              </td>
              <td>'.$line654['showSecureOffer'].'</td>
              <td>'.$line654['subsExtraText'].'</td>
              <td>'.$line654['offerButtonTitle'].'</td>
              <td>'.$line654['offerButtonHex'].'</td>
              <td>'.$line654['offerButtonTitleHex'].'</td>
              <td>'.$line654['app_id'].'</td>
              <td><a href="?p=dataset&act=edit&id='.$line654['id'].'"><b>EDIT</b></td>
              <td><a href="?p=dataset&act=del&id='.$line654['id'].'"><b>DEL</b></td>
            </tr>';
          }
            ?>
          </tbody>
        </table>
        <h4>Добавить новый набор</h4>
       <? 
       echo '<form action="index.php?p=dataset" method="POST">
           <p> 
           <input type="text" name="name" value="dataset_"> Название набора<br>
           <input type="text" name="showSecureOffer" value="1"> showSecureOffer<br>
           <input type="text" name="subsExtraText" value="Limited Time Only!"> текст над кнопкой<br>
           <input type="color" name="offerButtonHex" value="#00a3d8"> Цвет кнопки<br>
           <input type="text" name="offerButtonTitle" value="START FREE NOW"> Текст кнопки <br>
           <input type="color" name="offerButtonTitleHex" value="#ffffff"> Цвет текста в кнопке <p>
           <input type="text" name="app_id" value="1"> ID приложения <p>
           <input type="hidden" name="act" value="insert">
           <p><input type="submit" value="Сохранить"></p>
           </form>
           ';
           ?>
      </div>
    </main>