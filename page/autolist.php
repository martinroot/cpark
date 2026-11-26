<?
if ($_GET['act']=='delm')
{
  $query_update = 'DELETE FROM `work_module` WHERE `work_module`.`id` = '.intval($_GET['mid']);
  $result_update = $conn->query($query_update);
  echo '<h1>'.$result_update.'</h1>';
}

// Путь к JSON с глобальным интервалом запуска
$autolist_cfg_path = __DIR__ . '/../data/rtb_autolist.json';
$global_run_interval_min = 30; // значение по умолчанию

// Чтение текущего значения интервала из JSON
if (file_exists($autolist_cfg_path)) {
  $cfg_raw = @file_get_contents($autolist_cfg_path);
  if ($cfg_raw !== false) {
    $cfg_json = @json_decode($cfg_raw, true);
    if (is_array($cfg_json) && isset($cfg_json['run_interval_min'])) {
      $global_run_interval_min = intval($cfg_json['run_interval_min']);
    }
  }
}

// Обработка сохранения глобального интервала
if (!empty($_POST['save_interval'])) {
  $new_interval = isset($_POST['run_interval_min']) ? intval($_POST['run_interval_min']) : $global_run_interval_min;
  if ($new_interval < 1) $new_interval = 1;
  @file_put_contents($autolist_cfg_path, json_encode(['run_interval_min' => $new_interval], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
  $global_run_interval_min = $new_interval;
  echo '<div class="alert alert-success mt-3">Интервал запуска сохранен: '.$global_run_interval_min.' мин.</div>';
}

// Обновление run_minut для модуля
if (!empty($_POST['update_run_minut']) && isset($_POST['module_id'])) {
  $mid = intval($_POST['module_id']);
  $run_minut = isset($_POST['run_minut']) ? intval($_POST['run_minut']) : 0;
  if ($run_minut < 1) $run_minut = $global_run_interval_min;
  $q_upd = 'UPDATE `work_module` SET `run_minut` = '.$run_minut.' WHERE `id` = '.$mid;
  $conn->query($q_upd);
  echo '<div class="alert alert-success mt-3">Интервал для модуля #'.$mid.' обновлен до '.$run_minut.' мин.</div>';
}

// Назначение модуля из шаблона для кампании (создание записи в work_module)
if (!empty($_POST['assign_template']) && isset($_POST['camp_id']) && isset($_POST['template_id'])) {
  $camp_id = intval($_POST['camp_id']);
  $template_id = intval($_POST['template_id']);
  if ($camp_id > 0 && $template_id > 0) {
    // Проверим, нет ли уже модуля для кампании
    $chk = $conn->query('SELECT id FROM `work_module` WHERE camp_id = '.$camp_id.' LIMIT 1');
    if ($chk && $chk->num_rows == 0) {
      $run_def = $global_run_interval_min > 0 ? $global_run_interval_min : 30;
      $ins = 'INSERT INTO `work_module` (`camp_id`,`module_id`,`run_minut`,`last_run`) VALUES ('.$camp_id.', '.$template_id.', '.$run_def.', NOW())';
      if ($conn->query($ins)) {
        echo '<div class="alert alert-success mt-3">Модуль назначен для кампании #'.$camp_id.'.</div>';
      } else {
        echo '<div class="alert alert-danger mt-3">Ошибка назначения модуля: '.$conn->error.'</div>';
      }
    } else {
      echo '<div class="alert alert-warning mt-3">Для кампании #'.$camp_id.' уже назначен модуль.</div>';
    }
  }
}
?>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Список кампаний</h1>

        <div class="btn-toolbar mb-2 mb-md-0">
        </div>
      </div>

      <!-- Управление глобальным интервалом запуска -->
      <div class="card mb-3">
        <div class="card-body">
          <h5 class="card-title">Интервал запуска автоматизаций</h5>
          <form method="post" class="form-inline">
            <div class="form-group mr-2">
              <label for="run_interval_min" class="mr-2">Запускать каждые (мин):</label>
              <input type="number" min="1" class="form-control" id="run_interval_min" name="run_interval_min" value="<?=$global_run_interval_min;?>">
            </div>
            <button type="submit" name="save_interval" value="1" class="btn btn-primary">Сохранить</button>
          </form>
          <small class="form-text text-muted mt-2">Сохраняется в data/rtb_autolist.json</small>
        </div>
      </div>

      <!-- Используемые модули: имена файлов и ID -->
      <div class="card mb-3">
        <div class="card-body">
          <h5 class="card-title">Используемые модули</h5>
          <div>
            <?
              $used_modules = [];
              $sql_used = 'SELECT DISTINCT wm.module_id AS mid, COALESCE(m.filename, m.file, m.path, m.name, m.code) AS fname
                           FROM `work_module` wm
                           LEFT JOIN `modules` m ON m.id = wm.module_id
                           ORDER BY mid DESC';
              $res_used = $conn->query($sql_used);
              if ($res_used && $res_used->num_rows > 0) {
                echo '<ul class="mb-0">';
                while ($um = $res_used->fetch_assoc()) {
                  $mid = intval($um['mid']);
                  $fname = isset($um['fname']) && $um['fname'] !== '' ? $um['fname'] : ('module_'.$mid.'.php');
                  echo '<li>'.htmlspecialchars($fname).' (ID: '.$mid.')</li>';
                }
                echo '</ul>';
              } else {
                echo '<em>Нет используемых модулей.</em>';
              }
            ?>
          </div>
        </div>
      </div>

      <div class="table-responsive">
      <h3 class="h2"><a href="?p=autolist&act=autodel">Удалить все модули по которым нет трафа</a></h3>
        <table class="table table-striped table-sm">
          <thead>
            <tr>
            
            <th>modulename</th>
            <th>camp_name</th>
            <th>traff</th>
            <th>last_run</th>
            <th>run_minut</th>
            <th>удалить</th>   
            

            </tr>
          </thead>
          <tbody>
          <?
          //$data['one'] = 1;
          $date_from=date('Y-m-d', time());
          //echo ($date_from);
          $date_from.=' 00:00:00';
          
          $date_to=date('Y-m-d', time());
          $date_to.=' 23:59:00';
          $query_traff = 'SELECT camp_id,COUNT(*) as click_count FROM `click` WHERE  click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" GROUP BY camp_id';
          $result_traff = $conn->query($query_traff);
          if ($result_traff && $result_traff->num_rows > 0) while($line_traff = $result_traff->fetch_assoc()) 
          {
            $data[$line_traff['camp_id']]=$line_traff['click_count'];
          }
          //var_dump($data);
          
          
          $query_auto = 'SELECT * FROM `work_module` ORDER BY id DESC';
          $result_auto = $conn->query($query_auto);
          if ($result_auto && $result_auto->num_rows > 0) while($line_auto = $result_auto->fetch_assoc()) 
          {
              $capm_name='';
              $cid=0;
              $query = 'SELECT * FROM `campaings` WHERE id='.$line_auto['camp_id'];
              $result = $conn->query($query);
              if ($result && $result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
              {
                $capm_name=$line654['name'];
                $cid=intval($line654['id']);
               
              }
              if (isset($_GET['act']) && $_GET['act']=='autodel')
              {
                $clicks_today = isset($data[$cid]) ? intval($data[$cid]) : 0;
                if ($clicks_today<2)
                {
                  $query_update = 'DELETE FROM `work_module` WHERE `work_module`.`id` = '.$line_auto['id'];
                  $result_update = $conn->query($query_update);
                }
                
              }
              $name_module='';
              $query_auto_temp = 'SELECT * FROM `template_module` WHERE id='.$line_auto['module_id'];
              $result_auto_temp = $conn->query($query_auto_temp);
              if ($result_auto_temp && $result_auto_temp->num_rows > 0) while($line_auto_temp = $result_auto_temp->fetch_assoc()) 
              {
                $name_module=$line_auto_temp['name'];
              }
              $last_run=$line_auto['last_run'];
              $run_minut=intval($line_auto['run_minut']);
              $clicks_today = isset($data[$cid]) ? intval($data[$cid]) : 0;

              echo '<tr>
              <td>'.$name_module.'</td>
              <td>'.$capm_name.'</td>
              <td><b>'.$clicks_today.'</b></td>
              <td>'.$last_run.'</td>
              <td>
                <form method="post" class="form-inline mb-0">
                  <input type="hidden" name="module_id" value="'.intval($line_auto['id']).'">
                  <input type="number" name="run_minut" min="1" class="form-control form-control-sm mr-2" style="width:100px" value="'.$run_minut.'">
                  <button type="submit" name="update_run_minut" value="1" class="btn btn-sm btn-outline-primary">OK</button>
                </form>
              </td>
              <td><a href="?p=autolist&act=delm&mid='.$line_auto['id'].'">удалить</a></td>
              </tr>
              ';
          }
            ?>
          </tbody>
        </table>
      </div>

      <?
      // Нижний блок: список РК, у которых сегодня был трафик, но нет автоматизации (work_module)
      // Список шаблонов для назначения
      $templates = [];
      $tpl_q = $conn->query('SELECT id, name FROM `template_module` ORDER BY id DESC');
      if ($tpl_q && $tpl_q->num_rows > 0) {
        while($t = $tpl_q->fetch_assoc()){
          $templates[] = $t;
        }
      }

      // Кампании с сегодняшним трафиком
      $camps_with_traffic = [];
      $q_ct = 'SELECT c.id as camp_id, c.name as camp_name, COUNT(cl.id) as clicks
               FROM `campaings` c
               JOIN `click` cl ON cl.camp_id = c.id
               WHERE cl.click_time >= "'.$date_from.'" AND cl.click_time <= "'.$date_to.'"
               GROUP BY c.id, c.name
               ORDER BY clicks DESC';
      $r_ct = $conn->query($q_ct);
      if ($r_ct && $r_ct->num_rows > 0) {
        while($row = $r_ct->fetch_assoc()){
          $camps_with_traffic[intval($row['camp_id'])] = ['name'=>$row['camp_name'], 'clicks'=>intval($row['clicks'])];
        }
      }

      // Кампании, для которых уже есть модули
      $camps_with_modules = [];
      $r_wm = $conn->query('SELECT DISTINCT camp_id FROM `work_module`');
      if ($r_wm && $r_wm->num_rows > 0) {
        while($wm = $r_wm->fetch_assoc()){
          $camps_with_modules[intval($wm['camp_id'])] = 1;
        }
      }

      // Оставим только те, у кого нет автоматизации
      $camps_no_auto = [];
      foreach ($camps_with_traffic as $cid2 => $info2) {
        if (empty($camps_with_modules[$cid2])) {
          $camps_no_auto[$cid2] = $info2;
        }
      }
      ?>

      <div class="card mt-4 mb-5">
        <div class="card-body">
          <h5 class="card-title">Кампании с трафиком сегодня без автоматизации</h5>
          <div class="table-responsive">
            <table class="table table-sm">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Название</th>
                  <th>Клики сегодня</th>
                  <th>Назначить модуль из шаблона</th>
                </tr>
              </thead>
              <tbody>
                <?
                if (count($camps_no_auto) == 0) {
                  echo '<tr><td colspan="4"><em>Нет кампаний с трафиком за сегодня без назначенного модуля.</em></td></tr>';
                } else {
                  foreach ($camps_no_auto as $cid3 => $info3) {
                    echo '<tr>';
                    echo '<td>'.intval($cid3).'</td>';
                    echo '<td>'.htmlspecialchars($info3['name']).'</td>';
                    echo '<td><b>'.intval($info3['clicks']).'</b></td>';
                    echo '<td>';
                    if (count($templates) == 0) {
                      echo '<span class="text-muted">Нет доступных шаблонов</span>';
                    } else {
                      echo '<form method="post" class="form-inline mb-0">';
                      echo '<input type="hidden" name="camp_id" value="'.intval($cid3).'">';
                      echo '<select name="template_id" class="form-control form-control-sm mr-2">';
                      foreach ($templates as $tpl) {
                        echo '<option value="'.intval($tpl['id']).'">'.htmlspecialchars($tpl['name']).'</option>';
                      }
                      echo '</select>';
                      echo '<button type="submit" name="assign_template" value="1" class="btn btn-sm btn-success">Назначить</button>';
                      echo '</form>';
                    }
                    echo '</td>';
                    echo '</tr>';
                  }
                }
                ?>
              </tbody>
            </table>
          </div>
          <small class="form-text text-muted">Здесь только список и ручное назначение. Автоматических действий не выполняется.</small>
        </div>
      </div>
    </main>