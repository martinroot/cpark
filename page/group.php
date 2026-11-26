<?
$edit_id = 0;
$edit_error = '';
$base_url = '/rtb/?p=group';

// POST handlers
if (!empty($_POST['act'])) {
  // Delete
  if ($_POST['act'] === 'delete') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($id > 0) {
      if ($stmt = $conn->prepare('DELETE FROM `group_cmp` WHERE `id` = ?')) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        if ($affected > 0) {
          header('Location: ' . $base_url . '&msg=deleted');
          exit;
        } else {
          header('Location: ' . $base_url . '&msg=notfound');
          exit;
        }
      } else {
        header('Location: ' . $base_url . '&msg=error');
        exit;
      }
    } else {
      header('Location: ' . $base_url . '&msg=badid');
      exit;
    }
  }
  // Update save
  if ($_POST['act'] === 'update') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    if ($id > 0 && $name !== '') {
      if ($stmt = $conn->prepare('UPDATE `group_cmp` SET `name` = ? WHERE `id` = ?')) {
        $stmt->bind_param('si', $name, $id);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        if ($affected >= 0) {
          header('Location: ' . $base_url . '&msg=updated');
          exit;
        } else {
          header('Location: ' . $base_url . '&msg=error');
          exit;
        }
      } else {
        header('Location: ' . $base_url . '&msg=error');
        exit;
      }
    } else {
      // stay on page and show edit form again
      $edit_id = $id;
      $edit_error = 'Укажите корректное имя.';
    }
  }
  // Show edit form
  if ($_POST['act'] === 'edit') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($id > 0) {
      $edit_id = $id;
    }
  }
}

// Insert (legacy) only when no act specified
if (!empty($_POST['name']) && empty($_POST['act'])) {
  $query2 = 'INSERT INTO `group_cmp` (`id`, `name`) VALUES (NULL, "'.$_POST['name'].'");';
  $result2 = $conn->query($query2);
}
?>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Список групп</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
          
        </div>
      </div>
      <div class="table-responsive">
        <?
        if (!empty($_GET['msg'])) {
          $msg = $_GET['msg'];
          $text = '';
          if ($msg === 'deleted') $text = 'Группа удалена.';
          if ($msg === 'updated') $text = 'Название группы обновлено.';
          if ($msg === 'notfound') $text = 'Запись не найдена.';
          if ($msg === 'badid') $text = 'Некорректный идентификатор.';
          if ($msg === 'error') $text = 'Ошибка выполнения операции.';
          if ($text !== '') {
            echo '<div class="alert alert-info" role="alert" style="margin-top:10px;">'.$text.'</div>';
          }
        }
        if ($edit_error !== '') {
          echo '<div class="alert alert-warning" role="alert" style="margin-top:10px;">'.$edit_error.'</div>';
        }
        ?>
        <table class="table table-striped table-sm">
          <thead>
            <tr>
              <th>id</th>
              <th>name</th>
              <th>Действия</th>
            </tr>
          </thead>
          <tbody>
          <?
          $query = 'SELECT * FROM `group_cmp` ORDER BY `id` desc';
          $result = $conn->query($query);
          if ($result && $result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            $is_edit = ($edit_id && (int)$line654['id'] === (int)$edit_id);
            if ($is_edit) {
              echo '<tr>
                <td>'.$line654['id'].'</td>
                <td>
                  <form method="POST" action="/rtb/?p=group" class="form-inline">
                    <input type="hidden" name="act" value="update">
                    <input type="hidden" name="id" value="'.(int)$line654['id'].'">
                    <input type="text" class="form-control form-control-sm" name="name" value="'.htmlspecialchars($line654['name']).'" style="max-width:300px; display:inline-block; margin-right:8px;">
                    <button type="submit" class="btn btn-primary btn-sm">Сохранить</button>
                    <a href="/rtb/?p=group" class="btn btn-secondary btn-sm" style="margin-left:6px;">Отмена</a>
                  </form>
                </td>
                <td></td>
              </tr>';
            } else {
              echo '<tr>
                <td>'.$line654['id'].'</td>
                <td>'.htmlspecialchars($line654['name']).'</td>
                <td>
                  <div class="btn-group" role="group" aria-label="Actions">
                    <form method="POST" action="/rtb/?p=group" style="display:inline-block; margin-right:6px;">
                      <input type="hidden" name="act" value="edit">
                      <input type="hidden" name="id" value="'.(int)$line654['id'].'">
                      <button type="submit" class="btn btn-outline-primary btn-sm">Редактировать</button>
                    </form>
                    <form method="POST" action="/rtb/?p=group" style="display:inline-block;" onsubmit="return confirm(\'Удалить группу #'.(int)$line654['id'].'?\');">
                      <input type="hidden" name="act" value="delete">
                      <input type="hidden" name="id" value="'.(int)$line654['id'].'">
                      <button type="submit" class="btn btn-outline-danger btn-sm">Удалить</button>
                    </form>
                  </div>
                </td>
              </tr>';
            }
          }
            ?>
          </tbody>
        </table>
        <?
        echo '<form method="POST" action="/rtb/?p=group">
       Название группы: <input type="text" name="name" value="Название группы" /><br>

    <button type="submit" class="btn btn-outline-dark btn-sm">insert</button>
    </form>';
    ?>
      </div>
    </main>