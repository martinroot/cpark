<?
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$message = '';
$error = '';

$docs_dir = '/var/www/gaka.io/rtb/api_docs';
$docs_web = '/rtb/api_docs';
$doc_files = [];
if (is_dir($docs_dir) && is_readable($docs_dir)) {
    $list = scandir($docs_dir);
    foreach ($list as $f) {
        if ($f === '.' || $f === '..') continue;
        $path = $docs_dir . '/' . $f;
        if (is_file($path) && preg_match('~\.txt$~i', $f)) {
            $doc_files[] = $f;
        }
    }
    sort($doc_files, SORT_NATURAL | SORT_FLAG_CASE);
}

/**
 * Определяем поддержку хранения:
 * - js_percent: столбец source.js_percent или JSON source.config->js_percent
 * - api_token/doc_url/doc_file: отдельные столбцы или JSON source.config
 * При отсутствии — тихо пытаемся добавить столбцы (как и было для js_percent).
 */
$has_js_column = false;
$has_config_column = false;
$has_api_token_column = false;
$has_doc_url_column = false;
$has_doc_file_column = false;

if (isset($conn) && $conn instanceof mysqli) {
    if ($res = $conn->query("SHOW COLUMNS FROM `source` LIKE 'js_percent'")) {
        $has_js_column = ($res && $res->num_rows > 0);
        if ($res) $res->free();
    }
    if ($res = $conn->query("SHOW COLUMNS FROM `source` LIKE 'config'")) {
        $has_config_column = ($res && $res->num_rows > 0);
        if ($res) $res->free();
    }
    if ($res = $conn->query("SHOW COLUMNS FROM `source` LIKE 'api_token'")) {
        $has_api_token_column = ($res && $res->num_rows > 0);
        if ($res) $res->free();
    }
    if ($res = $conn->query("SHOW COLUMNS FROM `source` LIKE 'doc_url'")) {
        $has_doc_url_column = ($res && $res->num_rows > 0);
        if ($res) $res->free();
    }
    if ($res = $conn->query("SHOW COLUMNS FROM `source` LIKE 'doc_file'")) {
        $has_doc_file_column = ($res && $res->num_rows > 0);
        if ($res) $res->free();
    }

    // Пытаемся добавить js_percent, если нет config и нет js_percent
    if (!$has_js_column && !$has_config_column) {
        @$conn->query("ALTER TABLE `source` ADD COLUMN `js_percent` TINYINT(3) UNSIGNED NOT NULL DEFAULT 0");
        if ($res = $conn->query("SHOW COLUMNS FROM `source` LIKE 'js_percent'")) {
            $has_js_column = ($res && $res->num_rows > 0);
            if ($res) $res->free();
        }
    }
    // Если нет config — мягко добавим простые колонки для токена/ссылок
    if (!$has_config_column) {
        if (!$has_api_token_column) {
            @$conn->query("ALTER TABLE `source` ADD COLUMN `api_token` VARCHAR(255) NULL DEFAULT NULL");
            if ($res = $conn->query("SHOW COLUMNS FROM `source` LIKE 'api_token'")) {
                $has_api_token_column = ($res && $res->num_rows > 0);
                if ($res) $res->free();
            }
        }
        if (!$has_doc_url_column) {
            @$conn->query("ALTER TABLE `source` ADD COLUMN `doc_url` VARCHAR(255) NULL DEFAULT NULL");
            if ($res = $conn->query("SHOW COLUMNS FROM `source` LIKE 'doc_url'")) {
                $has_doc_url_column = ($res && $res->num_rows > 0);
                if ($res) $res->free();
            }
        }
        if (!$has_doc_file_column) {
            @$conn->query("ALTER TABLE `source` ADD COLUMN `doc_file` VARCHAR(255) NULL DEFAULT NULL");
            if ($res = $conn->query("SHOW COLUMNS FROM `source` LIKE 'doc_file'")) {
                $has_doc_file_column = ($res && $res->num_rows > 0);
                if ($res) $res->free();
            }
        }
    }
}

function clamp_percent($v) {
    $v = is_numeric($v) ? (int)$v : 0;
    if ($v < 0) $v = 0;
    if ($v > 100) $v = 100;
    return $v;
}
function sanitize_filename_txt($name) {
    $name = basename($name);
    // Разрешаем латиницу, цифры, дефис, нижнее подчеркивание, точку
    $name = preg_replace('~[^A-Za-z0-9._-]+~', '_', $name);
    // Гарантируем .txt
    if (!preg_match('~\.txt$~i', $name)) {
        $name .= '.txt';
    }
    return $name;
}

// Обработка POST действий: insert, update, delete, upload_doc
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $token_ok = isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);

    if ($action === 'upload_doc') {
        if (!$token_ok) {
            $error = 'Ошибка безопасности (CSRF). Обновите страницу и попробуйте снова.';
        } else {
            if (!isset($_FILES['docfile']) || $_FILES['docfile']['error'] !== UPLOAD_ERR_OK) {
                $error = 'Не удалось получить файл. Код: ' . ($_FILES['docfile']['error'] ?? 'unknown');
            } else {
                $tmp = $_FILES['docfile']['tmp_name'];
                $orig = $_FILES['docfile']['name'] ?? 'doc.txt';
                $size = (int)($_FILES['docfile']['size'] ?? 0);
                if ($size <= 0) {
                    $error = 'Пустой файл.';
                } elseif ($size > 2 * 1024 * 1024) {
                    $error = 'Файл слишком большой. Макс 2MB.';
                } else {
                    $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
                    if ($ext !== 'txt') {
                        $error = 'Допустим только .txt';
                    } else {
                        if (!is_dir($docs_dir)) {
                            @mkdir($docs_dir, 0775, true);
                        }
                        if (!is_writable($docs_dir)) {
                            $error = 'Директория недоступна для записи: ' . $docs_dir;
                        } else {
                            $safe = sanitize_filename_txt($orig);
                            $dest = $docs_dir . '/' . $safe;
                            // Если существует — добавим суффикс времени
                            if (file_exists($dest)) {
                                $nameNoExt = preg_replace('~\.txt$~i', '', $safe);
                                $safe = $nameNoExt . '_' . date('Ymd_His') . '.txt';
                                $dest = $docs_dir . '/' . $safe;
                            }
                            if (@move_uploaded_file($tmp, $dest)) {
                                $message = 'Файл загружен: ' . htmlspecialchars($safe);
                                // Обновим список файлов для селекта
                                $doc_files = [];
                                if (is_dir($docs_dir) && is_readable($docs_dir)) {
                                    $list = scandir($docs_dir);
                                    foreach ($list as $f) {
                                        if ($f === '.' || $f === '..') continue;
                                        $path = $docs_dir . '/' . $f;
                                        if (is_file($path) && preg_match('~\.txt$~i', $f)) {
                                            $doc_files[] = $f;
                                        }
                                    }
                                    sort($doc_files, SORT_NATURAL | SORT_FLAG_CASE);
                                }
                            } else {
                                $error = 'Не удалось сохранить файл.';
                            }
                        }
                    }
                }
            }
        }
    } elseif ($action === 'delete') {
        if (!$token_ok) {
            $error = 'Ошибка безопасности (CSRF). Обновите страницу и попробуйте снова.';
        } else {
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            if ($id > 0) {
                $query_del = 'DELETE FROM `source` WHERE `id` = '.$id.' LIMIT 1';
                if ($conn->query($query_del)) {
                    $message = 'Источник #'.$id.' удален.';
                } else {
                    $error = 'Ошибка удаления: '.$conn->error;
                }
            } else {
                $error = 'Некорректный ID для удаления.';
            }
        }
    } elseif ($action === 'update') {
        if (!$token_ok) {
            $error = 'Ошибка безопасности (CSRF). Обновите страницу и попробуйте снова.';
        } else {
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            $name = isset($_POST['name']) ? trim($_POST['name']) : '';
            $js_percent = clamp_percent($_POST['js_percent'] ?? 0);
            $api_token = trim($_POST['api_token'] ?? '');
            $doc_url = trim($_POST['doc_url'] ?? '');
            $doc_file = trim($_POST['doc_file'] ?? '');

            if ($id > 0 && $name !== '') {
                $name_safe = $conn->real_escape_string($name);
                $api_token_safe = $conn->real_escape_string($api_token);
                $doc_url_safe = $conn->real_escape_string($doc_url);
                $doc_file_safe = $conn->real_escape_string($doc_file);

                if ($has_config_column) {
                    $json_set = 'JSON_SET(IFNULL(`config`, "{}")'
                        . ', "$.js_percent", ' . (int)$js_percent
                        . ', "$.api_token", ' . '"' . $api_token_safe . '"'
                        . ', "$.doc_url", ' . '"' . $doc_url_safe . '"'
                        . ', "$.doc_file", ' . '"' . $doc_file_safe . '"'
                        . ')';
                    $query_upd = 'UPDATE `source` 
                                  SET `name` = "'.$name_safe.'", 
                                      `config` = '.$json_set.'
                                  WHERE `id` = '.$id.' LIMIT 1';
                } else {
                    $sets = ['`name` = "'.$name_safe.'"'];
                    if ($has_js_column) $sets[] = '`js_percent` = '.$js_percent;
                    if ($has_api_token_column) $sets[] = '`api_token` = "'.$api_token_safe.'"';
                    if ($has_doc_url_column) $sets[] = '`doc_url` = "'.$doc_url_safe.'"';
                    if ($has_doc_file_column) $sets[] = '`doc_file` = "'.$doc_file_safe.'"';
                    $query_upd = 'UPDATE `source` SET '.implode(', ', $sets).' WHERE `id` = '.$id.' LIMIT 1';
                }

                if ($conn->query($query_upd)) {
                    $message = 'Источник #'.$id.' обновлен.';
                    if (isset($_GET['edit']) && intval($_GET['edit']) === $id) {
                        unset($_GET['edit']);
                    }
                } else {
                    $error = 'Ошибка обновления: '.$conn->error;
                }
            } else {
                $error = 'Заполните название, некорректный ввод.';
            }
        }
    } elseif ($action === 'insert') {
        if (!$token_ok) {
            $error = 'Ошибка безопасности (CSRF). Обновите страницу и попробуйте снова.';
        } else {
            $name = isset($_POST['name']) ? trim($_POST['name']) : '';
            $js_percent = clamp_percent($_POST['js_percent'] ?? 0);
            $api_token = trim($_POST['api_token'] ?? '');
            $doc_url = trim($_POST['doc_url'] ?? '');
            $doc_file = trim($_POST['doc_file'] ?? '');
            if ($name !== '') {
                $name_safe = $conn->real_escape_string($name);
                $api_token_safe = $conn->real_escape_string($api_token);
                $doc_url_safe = $conn->real_escape_string($doc_url);
                $doc_file_safe = $conn->real_escape_string($doc_file);

                if ($has_config_column) {
                    $query2 = 'INSERT INTO `source` (`name`, `pub_token_id`, `config`) VALUES ("'.$name_safe.'", "1", JSON_OBJECT('
                        . '"js_percent", '.$js_percent
                        . ', "api_token", "'.$api_token_safe.'"'
                        . ', "doc_url", "'.$doc_url_safe.'"'
                        . ', "doc_file", "'.$doc_file_safe.'"'
                        . '))';
                } else {
                    $cols = ['`name`', '`pub_token_id`'];
                    $vals = ['"'.$name_safe.'"', '"1"'];
                    if ($has_js_column) { $cols[] = '`js_percent`'; $vals[] = (string)(int)$js_percent; }
                    if ($has_api_token_column) { $cols[] = '`api_token`'; $vals[] = '"'.$api_token_safe.'"'; }
                    if ($has_doc_url_column) { $cols[] = '`doc_url`'; $vals[] = '"'.$doc_url_safe.'"'; }
                    if ($has_doc_file_column) { $cols[] = '`doc_file`'; $vals[] = '"'.$doc_file_safe.'"'; }
                    $query2 = 'INSERT INTO `source` ('.implode(',', $cols).') VALUES ('.implode(',', $vals).')';
                }

                if ($conn->query($query2)) {
                    $message = 'Источник добавлен.';
                } else {
                    $error = 'Ошибка добавления: '.$conn->error;
                }
            } else {
                $error = 'Укажите название источника.';
            }
        }
    }
}

// Хелпер: получить js_percent/api_token/doc_url/doc_file из строки source
function get_js_percent_from_row($row) {
    if (isset($row['js_percent'])) {
        $v = (int)$row['js_percent'];
        if ($v < 0) $v = 0;
        if ($v > 100) $v = 100;
        return $v;
    }
    if (isset($row['config']) && $row['config'] !== null && $row['config'] !== '') {
        $cfg = json_decode($row['config'], true);
        if (is_array($cfg) && isset($cfg['js_percent'])) {
            $v = (int)$cfg['js_percent'];
            if ($v < 0) $v = 0;
            if ($v > 100) $v = 100;
            return $v;
        }
    }
    return 0;
}
function get_field_from_row($row, $field) {
    if (isset($row[$field]) && $row[$field] !== null) return (string)$row[$field];
    if (isset($row['config']) && $row['config'] !== null && $row['config'] !== '') {
        $cfg = json_decode($row['config'], true);
        if (is_array($cfg) && array_key_exists($field, $cfg)) {
            return (string)$cfg[$field];
        }
    }
    return '';
}

// Подготовка данных для формы редактирования (если запрошено)
$edit_item = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    if ($edit_id > 0) {
        $q_edit = 'SELECT * FROM `source` WHERE `id` = '.$edit_id.' LIMIT 1';
        $r_edit = $conn->query($q_edit);
        if ($r_edit && $r_edit->num_rows > 0) {
            $edit_item = $r_edit->fetch_assoc();
            $edit_item['js_percent_effective'] = get_js_percent_from_row($edit_item);
            $edit_item['api_token_effective'] = get_field_from_row($edit_item, 'api_token');
            $edit_item['doc_url_effective'] = get_field_from_row($edit_item, 'doc_url');
            $edit_item['doc_file_effective'] = get_field_from_row($edit_item, 'doc_file');
        } else {
            $error = $error ?: 'Источник для редактирования не найден.';
        }
        if ($r_edit) $r_edit->free();
    }
}

// Статистика кликов по источникам за сегодня (таймзона +03:00)
$stats_rows = [];
if (isset($conn) && $conn instanceof mysqli) {
    $sql_stats = "SELECT c.source_id, s.name AS source_name, COUNT(*) AS clicks
FROM click AS c
LEFT JOIN source AS s ON s.id = c.source_id
WHERE CONVERT_TZ(c.click_time, '+03:00', '+03:00') >= DATE_FORMAT(CONVERT_TZ(NOW(), '+00:00', '+03:00'), '%Y-%m-%d 00:00:00')
  AND CONVERT_TZ(c.click_time, '+03:00', '+03:00') <  DATE_FORMAT(CONVERT_TZ(NOW(), '+00:00', '+03:00'), '%Y-%m-%d 23:59:59')
GROUP BY c.source_id, s.name
ORDER BY clicks DESC";
    if ($res = $conn->query($sql_stats)) {
        while ($r = $res->fetch_assoc()) {
            $stats_rows[] = $r;
        }
        $res->free();
    }
}
?>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Источники траффика</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
        </div>
      </div>

      <? if (!empty($message)) { ?>
        <div class="alert alert-success" role="alert"><?=htmlspecialchars($message)?></div>
      <? } ?>
      <? if (!empty($error)) { ?>
        <div class="alert alert-danger" role="alert"><?=htmlspecialchars($error)?></div>
      <? } ?>

      <? if ($edit_item) { ?>
        <div class="card mb-3">
          <div class="card-body">
            <h5 class="card-title">Редактирование источника #<?=intval($edit_item['id'])?></h5>
            <form method="POST" action="/rtb/?p=ts_list">
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="id" value="<?=intval($edit_item['id'])?>">
              <input type="hidden" name="csrf_token" value="<?=$csrf_token?>">
              <div class="form-group">
                <label for="edit_name">Название</label>
                <input type="text" class="form-control" id="edit_name" name="name" value="<?=htmlspecialchars($edit_item['name'])?>" required>
              </div>
              <div class="form-group">
                <label for="edit_js_percent">JS % (доля трафика на JS-прокладку, 0-100)</label>
                <input type="number" min="0" max="100" step="1" class="form-control" id="edit_js_percent" name="js_percent" value="<?=intval($edit_item['js_percent_effective'] ?? 0)?>">
                <small class="form-text text-muted">Например: MyBid — 100, Kadam — 5</small>
              </div>
              <div class="form-group">
                <label for="edit_api_token">API токен</label>
                <input type="text" class="form-control" id="edit_api_token" name="api_token" value="<?=htmlspecialchars($edit_item['api_token_effective'] ?? '')?>" placeholder="API token">
              </div>
              <div class="form-group">
                <label for="edit_doc_url">Ссылка на доку (URL)</label>
                <input type="url" class="form-control" id="edit_doc_url" name="doc_url" value="<?=htmlspecialchars($edit_item['doc_url_effective'] ?? '')?>" placeholder="https://...">
              </div>
              <div class="form-group">
                <label for="edit_doc_file">Файл доки (из api_docs)</label>
                <select class="form-control" id="edit_doc_file" name="doc_file">
                  <option value="">— не выбрано —</option>
                  <? $cur_doc = (string)($edit_item['doc_file_effective'] ?? ''); foreach ($doc_files as $f) { ?>
                    <option value="<?=htmlspecialchars($f)?>" <?=(strcasecmp($cur_doc, $f)===0?'selected':'')?>><?=htmlspecialchars($f)?></option>
                  <? } ?>
                </select>
                <? if (!empty($cur_doc)) { ?>
                  <small class="form-text">
                    Текущая дока: <a href="<?=htmlspecialchars($docs_web.'/'.$cur_doc)?>" target="_blank" rel="noopener"><?=htmlspecialchars($cur_doc)?></a>
                  </small>
                <? } ?>
              </div>
              <button type="submit" class="btn btn-primary btn-sm">Сохранить</button>
              <a href="/rtb/?p=ts_list" class="btn btn-secondary btn-sm">Отмена</a>
            </form>
          </div>
        </div>
      <? } ?>

      <? if (!empty($stats_rows)) { ?>
        <div class="card mb-3">
          <div class="card-body">
            <h5 class="card-title">Клики по источникам (сегодня, UTC+3)</h5>
            <div class="table-responsive">
              <table class="table table-sm table-bordered mb-0">
                <thead>
                  <tr>
                    <th>source_id</th>
                    <th>Источник</th>
                    <th>Клики</th>
                  </tr>
                </thead>
                <tbody>
                  <? foreach ($stats_rows as $sr) { ?>
                    <tr>
                      <td><?=intval($sr['source_id'])?></td>
                      <td><?=htmlspecialchars($sr['source_name'] ?? '')?></td>
                      <td><?=intval($sr['clicks'])?></td>
                    </tr>
                  <? } ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      <? } ?>

      <div class="table-responsive">
        <table class="table table-striped table-sm">
          <thead>
            <tr>
              <th>id</th>
              <th>name</th>
              <th>JS %</th>
              <th>API токен</th>
              <th>Ссылка на доку</th>
              <th>Файл доки</th>
              <th>Действия</th>
            </tr>
          </thead>
          <tbody>
          <?
          $query = 'SELECT * FROM `source` ORDER BY `id` desc';
          $result = $conn->query($query);
          if ($result && $result->num_rows > 0) {
            while($line654 = $result->fetch_assoc()) {
              $id = intval($line654['id']);
              $name = htmlspecialchars($line654['name']);
              $js_percent_effective = get_js_percent_from_row($line654);
              $api_token_eff = htmlspecialchars(get_field_from_row($line654, 'api_token'));
              $doc_url_eff_raw = get_field_from_row($line654, 'doc_url');
              $doc_url_eff = htmlspecialchars($doc_url_eff_raw);
              $doc_file_eff = get_field_from_row($line654, 'doc_file');
              $doc_file_disp = htmlspecialchars($doc_file_eff);
              $doc_file_link = $doc_file_eff ? $docs_web.'/'.rawurlencode($doc_file_eff) : '';
              echo '<tr>
                <td>'.$id.'</td>
                <td>'.$name.'</td>
                <td>'.intval($js_percent_effective).'%</td>
                <td style="max-width:220px;overflow:hidden;text-overflow:ellipsis;">'.$api_token_eff.'</td>
                <td>';
              if (!empty($doc_url_eff_raw)) {
                  echo '<a href="'.$doc_url_eff.'" target="_blank" rel="noopener">ссылка</a>';
              } else {
                  echo '';
              }
              echo '</td>
                <td>';
              if (!empty($doc_file_eff)) {
                  echo '<a href="'.htmlspecialchars($doc_file_link).'" target="_blank" rel="noopener">'.$doc_file_disp.'</a>';
              } else {
                  echo '';
              }
              echo '</td>
                <td class="text-nowrap">
                  <a class="btn btn-sm btn-outline-primary" href="/rtb/?p=ts_list&edit='.$id.'">Редактировать</a>
                  <form method="POST" action="/rtb/?p=ts_list" style="display:inline-block;margin-left:6px;" onsubmit="return confirm(\'Удалить источник #'.$id.'?\');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="'.$id.'">
                    <input type="hidden" name="csrf_token" value="'.$csrf_token.'">
                    <button type="submit" class="btn btn-sm btn-outline-danger">Удалить</button>
                  </form>
                </td>
              </tr>';
            }
          }
          if ($result) $result->free();
            ?>
          </tbody>
        </table>
        <div class="card mt-3">
          <div class="card-body">
            <h5 class="card-title">Добавить источник</h5>
            <form method="POST" action="/rtb/?p=ts_list">
              <input type="hidden" name="action" value="insert">
              <input type="hidden" name="csrf_token" value="<?=$csrf_token?>">
              <div class="form-group">
                <label for="new_name">Название источника</label>
                <input type="text" class="form-control" id="new_name" name="name" value="" placeholder="Название источника" required>
              </div>
              <div class="form-group">
                <label for="new_js_percent">JS % (0-100)</label>
                <input type="number" min="0" max="100" step="1" class="form-control" id="new_js_percent" name="js_percent" value="0" placeholder="0">
              </div>
              <div class="form-group">
                <label for="new_api_token">API токен</label>
                <input type="text" class="form-control" id="new_api_token" name="api_token" value="" placeholder="API token">
              </div>
              <div class="form-group">
                <label for="new_doc_url">Ссылка на доку (URL)</label>
                <input type="url" class="form-control" id="new_doc_url" name="doc_url" value="" placeholder="https://...">
              </div>
              <div class="form-group">
                <label for="new_doc_file">Файл доки (из api_docs)</label>
                <select class="form-control" id="new_doc_file" name="doc_file">
                  <option value="">— не выбрано —</option>
                  <? foreach ($doc_files as $f) { ?>
                    <option value="<?=htmlspecialchars($f)?>"><?=htmlspecialchars($f)?></option>
                  <? } ?>
                </select>
                <small class="form-text text-muted">Нужного файла нет? Загрузите .txt ниже.</small>
              </div>
              <button type="submit" class="btn btn-outline-dark btn-sm">Добавить</button>
            </form>
          </div>
        </div>

        <div class="card mt-3 mb-5">
          <div class="card-body">
            <h5 class="card-title">Загрузка новой TXT-документации</h5>
            <form method="POST" action="/rtb/?p=ts_list" enctype="multipart/form-data">
              <input type="hidden" name="action" value="upload_doc">
              <input type="hidden" name="csrf_token" value="<?=$csrf_token?>">
              <div class="form-group">
                <label for="docfile">Выберите .txt файл</label>
                <input type="file" class="form-control-file" id="docfile" name="docfile" accept=".txt" required>
                <small class="form-text text-muted">Файл будет сохранен в <?=$docs_dir?></small>
              </div>
              <button type="submit" class="btn btn-success btn-sm">Загрузить</button>
            </form>
          </div>
        </div>

      </div>
    </main>