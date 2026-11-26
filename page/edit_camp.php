<?
$campId = intval($_GET['cmpid']);
$query = 'SELECT * FROM `campaings` WHERE `id` = '.$campId;
$result = $conn->query($query);
if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
{
  $camp_name=$line654['name'];
}

function get_offer_by_id($conn,$id)
{
  $query_ts = 'SELECT * FROM `offer` WHERE id='.$id;
  $result_ts = $conn->query($query_ts);
  if ($result_ts->num_rows > 0) while($line654_ts = $result_ts->fetch_assoc()) 
  {
    return $line654_ts['name'];
  }
}
function get_name_lp_by_id($conn,$id)
{
  $query_ts = 'SELECT * FROM `lp_list` WHERE id='.$id;
  $result_ts = $conn->query($query_ts);
  if ($result_ts->num_rows > 0) while($line654_ts = $result_ts->fetch_assoc()) 
  {
    return $line654_ts['name'];
  }
}

// SQL mandate
$conn->query('DESCRIBE split_offer');
?>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    
      
      
      
        <h1 class="h2">Редактирование <?=$camp_name;?></h1>
    
        <div class="btn-toolbar mb-2 mb-md-0">
        </div>
      </div>
      <? echo '<h5><a href="?p=edit_split&cmpid='.$campId.'">РЕДАКТИРОВАТЬ СПЛИТ ОФФЕРОВ / ЛЕНДОВ</a></h5>';?>
      <div class="btn-toolbar mb-2 mb-md-0">
        </div>
        <br>
      <?
        $query = 'SELECT * FROM `split_offer` WHERE `camp_id` = '.$campId.' ORDER BY `id` DESC';
        $result = $conn->query($query);
        if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
        {
          echo '<h4>'.get_offer_by_id($conn,$line654['offer_id']).'['.$line654['split_pecent'].'%]</h4>';
          $query_lp = 'SELECT * FROM `split_offer_to_lp` WHERE `split_id` = '.$line654['id'].' ORDER BY `id` DESC';
          $result_lp = $conn->query($query_lp);
          if ($result_lp->num_rows > 0) while($line654_lp = $result_lp->fetch_assoc()) 
          {
            echo '<h5>==='.get_name_lp_by_id($conn,$line654_lp['lp_id']).'['.$line654_lp['PECENT'].'%]</h5>';
          }
           
        }
      ?>
            
      <div class="table-responsive">
      <form method="POST" action="?p=edit_camp&cmpid=<?=$campId;?>">
        <table class="table table-striped table-sm">
          <thead>
            <tr>
            <th>Описание</th>
            <th>Значение</th>

            </tr>
          </thead>
          <tbody>
          <?
// UPDATE основных полей кампании
if ($_POST['id'])
{
  $query2='UPDATE `campaings` SET
  `name`="'.$_POST['name'].'",
  `type`="'.$_POST['type'].'",
  `offer_id`="'.$_POST['offer_id'].'",
  `lp_type`="'.$_POST['lp_type'].'",
  `cpc`="'.$_POST['cpc'].'",
  `source_id`="'.$_POST['source_id'].'",
  `active`="'.$_POST['active'].'",
  `auto`="'.$_POST['auto'].'",
  `payout`="'.$_POST['payout'].'",
  `source_campaing_id`="'.$_POST['source_campaing_id'].'",
  `wl_bl`="'.$_POST['wl_bl'].'",
  `group_id`="'.$_POST['group_id'].'",
  `geo`="'.$_POST['geo'].'",
  `lp_id`="'.$_POST['lp_id'].'",
  `shave_lead_pec`="'.$_POST['shave_lead_pec'].'",
  `shave_payout`="'.$_POST['shave_payout'].'",
  `boost_cpi`="'.$_POST['boost_cpi'].'",
  `boost_push`="'.$_POST['boost_push'].'"
  WHERE `campaings`.`id` = '.intval($_POST['id']);
  echo '<textarea>'.$query2.'</textarea>';
  $result2 = $conn->query($query2);
  echo '<h1>UPDATE = '.$result2.'</h1>';
  $res3=file_get_contents('https://velvetflux.click/rtb/get_url.php');
}

        // Обработка разрешённых офферов для ротации (camp_offer_rotate)
        if (isset($_POST['offers_whitelist_processed'])) {
          $selected = array();
          if (isset($_POST['offers_whitelist']) && is_array($_POST['offers_whitelist'])) {
            foreach ($_POST['offers_whitelist'] as $oid) {
              $selected[] = intval($oid);
            }
            $selected = array_values(array_unique($selected));
          }

          // Получаем текущие офферы из camp_offer_rotate
          $existing = array();
          $q_ex = 'SELECT `offer_id` FROM `camp_offer_rotate` WHERE `camp_id` = '.$campId;
          $res_ex = $conn->query($q_ex);
          if ($res_ex && $res_ex->num_rows > 0) {
            while($r = $res_ex->fetch_assoc()){
              $existing[] = intval($r['offer_id']);
            }
          }

          // Определяем что удалить и что добавить
          $to_delete_offer_ids = array_values(array_diff($existing, $selected));
          $to_add_offer_ids = array_values(array_diff($selected, $existing));

          // Удаление
          if (count($to_delete_offer_ids) > 0) {
            $ids_in = implode(',', array_map('intval',$to_delete_offer_ids));
            $q_del = 'DELETE FROM `camp_offer_rotate` WHERE `camp_id` = '.$campId.' AND `offer_id` IN ('.$ids_in.')';
            $conn->query($q_del);
            echo '<textarea>'.$q_del.'</textarea>';
          }

          // Добавление недостающих офферов
          foreach ($to_add_offer_ids as $oid_add) {
            $q_add = 'INSERT INTO `camp_offer_rotate` (`camp_id`, `offer_id`) VALUES ('.$campId.', '.$oid_add.')';
            $conn->query($q_add);
            echo '<textarea>'.$q_add.'</textarea>';
          }

          if (count($to_add_offer_ids) > 0 || count($to_delete_offer_ids) > 0) {
            echo '<h5>Список разрешённых офферов для ротации обновлён.</h5>';
          } else {
            echo '<h5>Изменений нет.</h5>';
          }
        }

          $query = 'SELECT * FROM `campaings` WHERE `id` = '.$campId.' ORDER BY `id` DESC';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            
            echo '<tr><td>ID кампании</td><td><input type="text" size="80" name="id" value="'.$line654['id'].'" /></td></tr>';
            echo '<tr><td>Название кампании:</td><td><input type="text" size="80" name="name" value="'.$line654['name'].'" /></td></tr>';
                    //START OFFER 
            echo '<tr><td>Offer:</td>';
            echo '<td><select name="offer_id">';
             $selected='';
             $query_ts = 'SELECT * FROM `offer`';
             $result_ts = $conn->query($query_ts);
             if ($result_ts->num_rows > 0) while($line654_ts = $result_ts->fetch_assoc()) 
             {
               if ($line654_ts['id']==$line654['offer_id']) $selected=' selected';
               else $selected='';
               echo '<option '.$selected.' value="'.$line654_ts['id'].'">'.$line654_ts['name'].'</option>';
             }
             echo '</select></td>
             </tr>';
             // END OFFER  
            //START TYPE 
            echo '<tr><td>Тип кампании:</td>';
            echo '<td><select name="type">';
             $selected='';
             $query_ts = 'SELECT * FROM `campaings_type`';
             $result_ts = $conn->query($query_ts);
             if ($result_ts->num_rows > 0) while($line654_ts = $result_ts->fetch_assoc()) 
             {
               if ($line654_ts['id']==$line654['type']) $selected=' selected';
               else $selected='';
               echo '<option '.$selected.' value="'.$line654_ts['id'].'">'.$line654_ts['name'].'</option>';
             }
             echo '</select></td>
             </tr>';
             // END OFFER 
            //<td><input type="text" size="80" name="offer_id" value="'.$line654['offer_id'].'" /></td></tr>';
            echo '<tr><td>Тип лендинга (не используется пока)</td><td><input type="text" size="80" name="lp_type" value="'.$line654['lp_type'].'" /></td></tr>';
            echo '<tr><td>цена клика в $, если источник не передает</td><td><input type="text" size="80" name="cpc" value="'.$line654['cpc'].'" /></td></tr>';
           
           // SOURCE 
            echo '<tr><td>Источник</td>';
            echo '<td><select name="source_id">';
            $selected='';
            $query_ts = 'SELECT * FROM `source`';
            $result_ts = $conn->query($query_ts);
            if ($result_ts->num_rows > 0) while($line654_ts = $result_ts->fetch_assoc()) 
            {
              if ($line654_ts['id']==$line654['source_id']) $selected=' selected';
              else $selected='';
              echo '<option '.$selected.' value="'.$line654_ts['id'].'">'.$line654_ts['name'].'</option>';
            }
            echo '</select></td></tr>';
            // END SOURCE 

           // <input type="text" size="80" name="source_id" value="'.$line654['source_id'].'" /></td></tr>';
            echo '<tr><td>Активна 1, Не активна 0</td><td><input type="text" size="80" name="active" value="'.$line654['active'].'" /></td></tr>';
            echo '<tr><td>Автоматизация. 1 вкл, 0 выкл</td><td><input type="text" size="80" name="auto" value="'.$line654['auto'].'" /></td></tr>';
            echo '<tr><td>Выплата за лид (Для автоматизации нужно)</td><td><input type="text" size="80" name="payout" value="'.$line654['payout'].'" /></td></tr>';
            echo '<tr><td>ID кампании в источники (Для автоматизации)</td><td><input type="text" size="80" name="source_campaing_id" value="'.$line654['source_campaing_id'].'" /></td></tr>';
            echo '<tr><td>БлекЛист 1, ВайтЛист 2</td><td><input type="text" size="80" name="wl_bl" value="'.$line654['wl_bl'].'" /></td></tr>';
                      // Группа 
                      echo '<tr><td>Группа</td>';
                      echo '<td><select name="group_id">';
                      if ($line654['group_id']==0) $selected=' selected';
                      else $selected='';
                      echo '<option '.$selected.' value="0">Без группы</option>';
                      $selected='';
                      $query_ts = 'SELECT * FROM `group_cmp`';
                      $result_ts = $conn->query($query_ts);
                      if ($result_ts->num_rows > 0) while($line654_ts = $result_ts->fetch_assoc()) 
                      {
                        if ($line654_ts['id']==$line654['group_id']) $selected=' selected';
                        else $selected='';
                        echo '<option '.$selected.' value="'.$line654_ts['id'].'">'.$line654_ts['name'].'</option>';
                      }
                      echo '</select></td></tr>';
                      // END Группа 
            // echo ' <tr><td>Группа</td><td><input type="text" size="80" name="group_id" value="'.$line654['group_id'].'" /></td></tr>';
            echo ' <tr><td>Список гео, для обновление CPM в источнике автоматизацией</td><td><input type="text" size="80" name="geo" value="'.$line654['geo'].'" /></td></tr>';
           // Лендинг 
           echo '<tr><td>Лендинг</td>';
           echo '<td><select name="lp_id">';
           if ($line654['lp_id']==0) $selected=' selected';
           else $selected='';
           echo '<option '.$selected.' value="0">DIRECT_OFFER</option>';
           $selected='';
           $query_ts = 'SELECT * FROM `lp_list`';
           $result_ts = $conn->query($query_ts);
           if ($result_ts->num_rows > 0) while($line654_ts = $result_ts->fetch_assoc()) 
           {
             if ($line654_ts['id']==$line654['lp_id']) $selected=' selected';
             else $selected='';
             echo '<option '.$selected.' value="'.$line654_ts['id'].'">'.$line654_ts['name'].'</option>';
           }
           echo '</select></td></tr>';
           // END Лендинг 
            // echo '<tr><td>Лендинг</td><td><input type="text" size="80" name="lp_id" value="'.$line654['lp_id'].'" /></td></tr>';
            echo ' <tr><td>Шейвим лиды в %</td><td><input type="text" size="80" name="shave_lead_pec" value="'.$line654['shave_lead_pec'].'" /></td></tr>';
            echo ' <tr><td>Шейвим пейаут в %</td><td><input type="text" size="80" name="shave_payout" value="'.$line654['shave_payout'].'" /></td></tr>';
            echo ' <tr><td>Буст инсталла 1 - исходный. 1.3 +30%. 0.5 В 2 раза ниже. </td><td><input type="text" size="80" name="boost_cpi" value="'.$line654['boost_cpi'].'" /></td></tr>';
            echo ' <tr><td>Буст пушей 1 - исходный. 2 +100%. 0.5 В 2 раза ниже. </td><td><input type="text" size="80" name="boost_push" value="'.$line654['boost_push'].'" /></td></tr>';
  
     
          }
            ?>
          </tbody>
        </table>
        <?
        // Блок выбора разрешённых офферов для ротации (camp_offer_rotate)
        // Получаем список всех офферов
        $offers_all = array();
        $q_all = 'SELECT `id`,`name` FROM `offer` ORDER BY `name`';
        $r_all = $conn->query($q_all);
        if ($r_all && $r_all->num_rows > 0) {
          while($o = $r_all->fetch_assoc()){
            $offers_all[intval($o['id'])] = $o['name'];
          }
        }
        // Текущие офферы кампании из camp_offer_rotate
        $current_offer_ids = array();
        $q_cur = 'SELECT `offer_id` FROM `camp_offer_rotate` WHERE `camp_id` = '.$campId;
        $r_cur = $conn->query($q_cur);
        if ($r_cur && $r_cur->num_rows > 0) {
          while($co = $r_cur->fetch_assoc()){
            $current_offer_ids[] = intval($co['offer_id']);
          }
        }
        // Если в camp_offer_rotate еще нет ни одного оффера — по умолчанию считаем выбранными все
        $default_all_checked = (count($current_offer_ids) == 0);

        echo '<div style="padding:10px; border:1px solid #ccc; margin-bottom:10px;">';
        echo '<h5>Разрешённые офферы для ротации</h5>';
        echo '<input type="hidden" name="offers_whitelist_processed" value="1" />';
        if (count($offers_all) > 0) {
          echo '<div style="margin-bottom:8px;">';
          echo '<button type="button" class="btn btn-outline-primary btn-sm" onclick="selectAllOffers(true)">Выбрать все</button> ';
          echo '<button type="button" class="btn btn-outline-secondary btn-sm" onclick="selectAllOffers(false)">Снять все</button>';
          echo '</div>';
          echo '<div style="max-height:300px; overflow:auto; border:1px dashed #ddd; padding:8px;">';
          foreach ($offers_all as $oid => $oname) {
            $checked = '';
            if ($default_all_checked || in_array($oid, $current_offer_ids)) $checked = ' checked';
            echo '<div style="margin-bottom:4px;"><label><input type="checkbox" class="offer-checkbox" name="offers_whitelist[]" value="'.$oid.'"'.$checked.'> '.$oname.' [ID '.$oid.']</label></div>';
          }
          echo '</div>';
          echo '<small>Если ничего не отмечено — это трактуется как “все”. Снятие галочки удалит оффер из ротации этой кампании.</small>';
        } else {
          echo '<div>Нет доступных офферов.</div>';
        }
        echo '</div>';
        echo '
        <script>
        function selectAllOffers(val) {
          var boxes = document.querySelectorAll(".offer-checkbox");
          for (var i = 0; i < boxes.length; i++) {
            boxes[i].checked = val;
          }
        }
        </script>

    <button type="submit" class="btn btn-outline-dark btn-sm">UPDATE</button>
    </form>';
    ?>
      </div>
    </main>
