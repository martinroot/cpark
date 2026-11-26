<?php
// Страница списка и редактирования лендингов

// Инициализация среды выполняется в index.php -> include/config.php
// Здесь возможна только логика страницы
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$message = '';
$error = '';

// Определяем наличие/название столбца статуса
$status_col = null;
$status_cols_pref = ['status', 'type', 'active', 'enabled'];

// MANDATED: встроенный SQL
// Пытаемся определить структуру таблицы и выбрать колонку статуса
$describe_ok = false;
if (isset($conn) && $conn instanceof mysqli) {
    if ($res = $conn->query("DESCRIBE lp_list")) {
        $describe_ok = true;
        $cols = [];
        while ($r = $res->fetch_assoc()) {
            $cols[strtolower($r['Field'])] = true;
        }
        foreach ($status_cols_pref as $c) {
            if (isset($cols[$c])) {
                $status_col = $c;
                break;
            }
        }
        $res->free();
    }
}

// Хелперы валидации и экранирования
function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function valid_url_or_path($url) {
    $url = trim($url);
    if ($url === '') return false;
    if (filter_var($url, FILTER_VALIDATE_URL)) {
        return true;
    }
    // Разрешим относительные пути и файлы: /path, path/file.html, ./file, ../file, a-z0-9._-/
    if (preg_match('~^(?:/|\.{0,2}/)?[a-z0-9._/\-]+(?:\?[^\s]*)?$~i', $url)) {
        return true;
    }
    return false;
}
function to_int01($v) {
    return (int)!!((string)$v === '1' || $v === 1 || $v === true || $v === 'on');
}

// Обработка POST: add / update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';

    if (!function_exists('csrf_check') || !csrf_check($token)) {
        $error = 'Ошибка безопасности: неверный CSRF токен.';
    } else {
        if ($action === 'add') {
            $name = isset($_POST['name']) ? trim($_POST['name']) : '';
            $url  = isset($_POST['url']) ? trim($_POST['url']) : '';
            $status = ($status_col !== null) ? to_int01($_POST['status'] ?? 0) : null;

            // Валидация
            if ($name === '') {
                $error = 'Введите название.';
            } elseif (mb_strlen($name) > 255) {
                $error = 'Слишком длинное название (макс. 255).';
            } elseif (!valid_url_or_path($url)) {
                $error = 'Некорректный URL/путь.';
            } elseif (mb_strlen($url) > 1024) {
                $error = 'Слишком длинный URL/путь (макс. 1024).';
            } else {
                // Подготовленный INSERT
                if ($status_col !== null) {
                    $sql = "INSERT INTO `lp_list` (`name`, `url`, `{$status_col}`) VALUES (?, ?, ?)";
                    if ($stmt = $conn->prepare($sql)) {
                        $stmt->bind_param('ssi', $name, $url, $status);
                        if ($stmt->execute()) {
                            $message = 'Лендинг добавлен.';
                        } else {
                            $error = 'Ошибка БД при добавлении.';
                        }
                        $stmt->close();
                    } else {
                        $error = 'Ошибка подготовки запроса.';
                    }
                } else {
                    $sql = "INSERT INTO `lp_list` (`name`, `url`) VALUES (?, ?)";
                    if ($stmt = $conn->prepare($sql)) {
                        $stmt->bind_param('ss', $name, $url);
                        if ($stmt->execute()) {
                            $message = 'Лендинг добавлен.';
                        } else {
                            $error = 'Ошибка БД при добавлении.';
                        }
                        $stmt->close();
                    } else {
                        $error = 'Ошибка подготовки запроса.';
                    }
                }
            }
        } elseif ($action === 'update') {
            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            $name = isset($_POST['name']) ? trim($_POST['name']) : '';
            $url  = isset($_POST['url']) ? trim($_POST['url']) : '';
            $status = ($status_col !== null) ? to_int01($_POST['status'] ?? 0) : null;

            if ($id <= 0) {
                $error = 'Некорректный идентификатор.';
            } elseif ($name === '') {
                $error = 'Введите название.';
            } elseif (mb_strlen($name) > 255) {
                $error = 'Слишком длинное название (макс. 255).';
            } elseif (!valid_url_or_path($url)) {
                $error = 'Некорректный URL/путь.';
            } elseif (mb_strlen($url) > 1024) {
                $error = 'Слишком длинный URL/путь (макс. 1024).';
            } else {
                if ($status_col !== null) {
                    $sql = "UPDATE `lp_list` SET `name` = ?, `url` = ?, `{$status_col}` = ? WHERE `id` = ? LIMIT 1";
                    if ($stmt = $conn->prepare($sql)) {
                        $stmt->bind_param('ssii', $name, $url, $status, $id);
                        if ($stmt->execute()) {
                            if ($stmt->affected_rows >= 0) {
                                $message = 'Изменения сохранены.';
                            } else {
                                $error = 'Не удалось сохранить изменения.';
                            }
                        } else {
                            $error = 'Ошибка БД при сохранении.';
                        }
                        $stmt->close();
                    } else {
                        $error = 'Ошибка подготовки запроса.';
                    }
                } else {
                    $sql = "UPDATE `lp_list` SET `name` = ?, `url` = ? WHERE `id` = ? LIMIT 1";
                    if ($stmt = $conn->prepare($sql)) {
                        $stmt->bind_param('ssi', $name, $url, $id);
                        if ($stmt->execute()) {
                            if ($stmt->affected_rows >= 0) {
                                $message = 'Изменения сохранены.';
                            } else {
                                $error = 'Не удалось сохранить изменения.';
                            }
                        } else {
                            $error = 'Ошибка БД при сохранении.';
                        }
                        $stmt->close();
                    } else {
                        $error = 'Ошибка подготовки запроса.';
                    }
                }
            }
        }
    }
}

$csrf = function_exists('csrf_token') ? csrf_token() : ( $_SESSION['csrf_token'] ?? '' );

// Получение списка
$list = [];
$query = 'SELECT * FROM `lp_list` ORDER BY `id` DESC';
if ($result = $conn->query($query)) {
    while ($row = $result->fetch_assoc()) {
        $list[] = $row;
    }
    $result->free();
}
?>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Список лендингов</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
        </div>
      </div>

      <?php if ($message): ?>
        <div class="alert alert-success" role="alert"><?php echo e($message); ?></div>
      <?php elseif ($error): ?>
        <div class="alert alert-danger" role="alert"><?php echo e($error); ?></div>
      <?php endif; ?>

      <div class="table-responsive">
        <table class="table table-striped table-sm">
          <thead>
            <tr>
              <th>id</th>
              <th>name</th>
              <th>path</th>
              <?php if ($status_col !== null): ?>
                <th>status</th>
              <?php endif; ?>
              <th>actions</th>
            </tr>
          </thead>
          <tbody>
          <?php
          if (!empty($list)) {
              foreach ($list as $line) {
                  $id = (int)$line['id'];
                  $name = e($line['name'] ?? '');
                  $url  = e($line['url'] ?? '');
                  $status_val = 0;
                  if ($status_col !== null && isset($line[$status_col])) {
                      $status_val = (int)$line[$status_col] ? 1 : 0;
                  }
                  echo '<tr>';
                  echo '<td>'. $id .'</td>';
                  echo '<td>';
                  echo '<form method="POST" action="?p=lp_list" class="form-inline">';
                  echo '<input type="hidden" name="csrf_token" value="'. e($csrf) .'">';
                  echo '<input type="hidden" name="action" value="update">';
                  echo '<input type="hidden" name="id" value="'. $id .'">';
                  echo '<input type="text" name="name" value="'. $name .'" class="form-control form-control-sm" style="min-width:200px" required>';
                  echo '</td>';
                  echo '<td>';
                  echo '<input type="text" name="url" value="'. $url .'" class="form-control form-control-sm" style="min-width:260px" required>';
                  echo '</td>';
                  if ($status_col !== null) {
                      echo '<td>';
                      echo '<select name="status" class="form-control form-control-sm">';
                      echo '<option value="1"'.($status_val===1?' selected':'').'>вкл</option>';
                      echo '<option value="0"'.($status_val===0?' selected':'').'>выкл</option>';
                      echo '</select>';
                      echo '</td>';
                  }
                  echo '<td>';
                  echo '<button type="submit" class="btn btn-primary btn-sm">Сохранить</button>';
                  echo '</td>';
                  echo '</form>';
                  echo '</tr>';
              }
          }
          ?>
          </tbody>
        </table>

        <?php
        // Форма добавления
        echo '<form method="POST" action="?p=lp_list" class="mt-3">';
        echo '<input type="hidden" name="csrf_token" value="'. e($csrf) .'">';
        echo '<input type="hidden" name="action" value="add">';
        echo '<div class="form-row">';
        echo '  <div class="form-group col-md-3">';
        echo '    <label for="add_name">Название</label>';
        echo '    <input type="text" id="add_name" name="name" class="form-control form-control-sm" placeholder="Название LP" required>';
        echo '  </div>';
        echo '  <div class="form-group col-md-5">';
        echo '    <label for="add_url">Путь/URL</label>';
        echo '    <input type="text" id="add_url" name="url" class="form-control form-control-sm" placeholder="URL или путь к LP" required>';
        echo '  </div>';
        if ($status_col !== null) {
            echo '  <div class="form-group col-md-2">';
            echo '    <label for="add_status">Статус</label>';
            echo '    <select id="add_status" name="status" class="form-control form-control-sm">';
            echo '      <option value="1">вкл</option>';
            echo '      <option value="0" selected>выкл</option>';
            echo '    </select>';
            echo '  </div>';
        }
        echo '  <div class="form-group col-md-2 d-flex align-items-end">';
        echo '    <button type="submit" class="btn btn-outline-dark btn-sm">Добавить</button>';
        echo '  </div>';
        echo '</div>';
        echo '</form>';
        ?>
      </div>
    </main>