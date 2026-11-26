<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
      <? if ($_GET['app'])
      {
        $app_id=$_GET['app'];
        if ($_GET['app']==1) $title="OptimaVPN";
        if ($_GET['app']==2) $title="AtlantVPN";
      }else
      {
        $title="OptimaVPN";
        $app_id=1;
      }
      ?>
      
        <h1 class="h2">Трекинг ссылки (<?=$title;?>)</h1>
      </div>
    <div class="contaner">
    <form>
        <div class="form-row">
            <div class="form-group col-md-2">
                <input type="hidden" name="p" value="offer_link" />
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
      <div class="table-responsive">
      <table class="table table-striped table-sm">
          <thead>
          <tr>
          <th>id</th>
          <th>Источник</th>
          <th>название в трекер</th>
          <th>Ссылка в трекер</th>
          </tr>
          </thead>
          <tbody>
          <?
          $query = 'SELECT * FROM `offer` LIMIT 1000';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            
            echo '<tr>
              <td>'.$line654['id'].'</td>
              <td>'.$line654['name'].'</td>
              <td><input type="text" size="30"  value="'.$title.' - '.$line654['name'].' | Singlead CRM"></td>
              <td><input type="text" size="110" value="https://guardapl.com/crm/click.php?click_id={clickid}&os_version={os_version}&country_code={country_code}&ip={ip}&ts_offer='.$line654['id'].'&aid='.$app_id.'&resolution={resolution}"></td>
            </tr>';
          }
            ?>
          </tbody>
        </table>
      </div>
    </main>