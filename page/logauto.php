<?
if (!isset($conn)) { @include_once __DIR__.'/../include/config.php'; }
if (isset($_GET['act']) && $_GET['act']=='clear')
{
  
  $query_ev = 'TRUNCATE TABLE `auto_log`';
	$result_ev = $conn->query($query_ev);
}

// Mandatory: inspect structure (no output needed)
$conn->query('DESCRIBE auto_log');

// Read and sanitize campaign filters
$campaign_id = isset($_GET['campaign_id']) ? intval($_GET['campaign_id']) : 0;
$campaign_name = isset($_GET['campaign_name']) ? trim((string)$_GET['campaign_name']) : '';

// Build WHERE clause
$conds = [];
if ($campaign_id > 0) {
  $conds[] = 'al.`camp_id` = '.$campaign_id;
}
if ($campaign_name !== '') {
  $conds[] = "c.`name` LIKE '%".$conn->real_escape_string($campaign_name)."%'";
}
$where = $conds ? ('WHERE '.implode(' AND ', $conds)) : '';

// Fetch distinct campaigns for filter dropdown
$camp_options = [];
$res_camps = $conn->query('SELECT DISTINCT al.`camp_id`, c.`name` FROM `auto_log` al LEFT JOIN `campaings` c ON c.`id` = al.`camp_id` WHERE al.`camp_id` IS NOT NULL AND al.`camp_id`<>0 ORDER BY al.`camp_id` ASC');
if ($res_camps && $res_camps->num_rows > 0) {
  while ($rowc = $res_camps->fetch_assoc()) {
    $cid = intval($rowc['camp_id']);
    if ($cid > 0) {
      $camp_options[] = [
        'id' => $cid,
        'name' => $rowc['name'] ?? ''
      ];
    }
  }
}
?>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Лог работы автоматизации</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
          
        </div>
      </div>

      <form method="get" class="mb-3">
        <input type="hidden" name="p" value="logauto">
        <div class="form-row align-items-center">
          <div class="col-auto">
            <label for="campaign_id" class="col-form-label">Кампания (ID):</label>
          </div>
          <div class="col-auto">
            <select class="form-control form-control-sm" id="campaign_id" name="campaign_id" onchange="this.form.submit()">
              <option value="0">Все кампании</option>
              <?
              foreach ($camp_options as $co) {
                $cid = intval($co['id']);
                $cname = htmlspecialchars($co['name'] ?? '', ENT_QUOTES, 'UTF-8');
                $sel = ($campaign_id == $cid) ? ' selected' : '';
                $label = 'ID '.$cid.($cname !== '' ? ' — '.$cname : '');
                echo '<option value="'.$cid.'"'.$sel.'>'.$label.'</option>';
              }
              ?>
            </select>
          </div>

          <div class="col-auto">
            <label for="campaign_name" class="col-form-label">Название кампании:</label>
          </div>
          <div class="col-auto">
            <input type="text" class="form-control form-control-sm" id="campaign_name" name="campaign_name" value="<?=htmlspecialchars($campaign_name, ENT_QUOTES, 'UTF-8');?>" placeholder="поиск по названию">
          </div>

          <div class="col-auto">
            <button type="submit" class="btn btn-sm btn-primary">Фильтровать</button>
            <a href="?p=logauto" class="btn btn-sm btn-secondary">Сброс</a>
          </div>
        </div>
      </form>

      <div class="table-responsive">
        <table class="table table-striped table-sm">
          <thead>
            <tr>
              <th>id</th>
              <th>msg</th>
              <th>module</th>
              <th>task_id</th>
              <th>camp_id</th>
              <th>camp_name</th>
              <th>last_run</th>
              <th>error</th>

            </tr>
          </thead>
          <tbody>
          <?
          $query = 'SELECT al.*, c.`name` AS camp_name FROM `auto_log` al LEFT JOIN `campaings` c ON c.`id` = al.`camp_id` '.$where.' ORDER BY al.`id` desc LIMIT 200';
          $result = $conn->query($query);
          if ($result && $result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            echo '<tr>
              <td>'.intval($line654['id']).'</td>
              <td>'.htmlspecialchars($line654['msg'] ?? '', ENT_QUOTES, 'UTF-8').'</td>
              <td>'.htmlspecialchars($line654['module_id'] ?? '', ENT_QUOTES, 'UTF-8').'</td>
              <td>'.htmlspecialchars($line654['task_id'] ?? '', ENT_QUOTES, 'UTF-8').'</td>
              <td>'.htmlspecialchars($line654['camp_id'] ?? '', ENT_QUOTES, 'UTF-8').'</td>
              <td>'.htmlspecialchars($line654['camp_name'] ?? '', ENT_QUOTES, 'UTF-8').'</td>
              <td>'.htmlspecialchars($line654['last_run'] ?? '', ENT_QUOTES, 'UTF-8').'</td>
              <td>'.htmlspecialchars($line654['error'] ?? '', ENT_QUOTES, 'UTF-8').'</td>
            </tr>';
          }
            ?>
          </tbody>
        </table>
      </div>
    </main>