<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ожидаем, что подключение к БД ($conn) уже инициализировано окружением приложения

// CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

$errors = [];
$notice = '';

$id = 0;
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
}
if (isset($_POST['id'])) {
    $id = (int)$_POST['id'];
}

// Обработка сохранения
if (!empty($_POST['act']) && $_POST['act'] === 'update') {
    // Проверка CSRF
    if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = 'Ошибка безопасности: неверный CSRF токен.';
    }

    $name = isset($_POST['name']) ? trim($_POST['name']) : '';

    if ($id <= 0) {
        $errors[] = 'Некорректный идентификатор записи.';
    }
    if ($name === '') {
        $errors[] = 'Поле "Название" обязательно для заполнения.';
    }

    if (!$errors) {
        $name_esc = $conn->real_escape_string($name);
        $query_update = 'UPDATE `source` SET `name` = "'.$name_esc.'" WHERE `id` = '.$id.' LIMIT 1;';
        $res = $conn->query($query_update);
        if ($res) {
            // Обновим CSRF, чтобы не было повторной отправки
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: ?p=ts_list&msg=updated');
            exit;
        } else {
            $errors[] = 'Не удалось сохранить изменения: '.$conn->error;
        }
    }
}

// Загрузка записи для формы
$source = null;
if ($id > 0) {
    $q = 'SELECT * FROM `source` WHERE `id` = '.$id.' LIMIT 1;';
    $r = $conn->query($q);
    if ($r && $r->num_rows > 0) {
        $source = $r->fetch_assoc();
    } else {
        $errors[] = 'Запись не найдена.';
    }
} else {
    $errors[] = 'Не указан идентификатор источника.';
}
?>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Редактирование источника траффика</h1>
    </div>

    <?php if ($errors): ?>
        <div class="alert alert-danger" role="alert">
            <?php foreach ($errors as $e): ?>
                <div><?php echo htmlspecialchars($e); ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($source): ?>
    <form method="post" action="?p=ts_edit&id=<?php echo (int)$id; ?>">
        <input type="hidden" name="act" value="update">
        <input type="hidden" name="id" value="<?php echo (int)$id; ?>">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">

        <div class="form-group">
            <label for="name">Название</label>
            <input type="text" class="form-control" id="name" name="name" value="<?php
                echo htmlspecialchars(isset($_POST['name']) ? $_POST['name'] : $source['name']);
            ?>" required>
        </div>

        <div class="mt-3">
            <button type="submit" class="btn btn-primary">Сохранить</button>
            <a href="?p=ts_list" class="btn btn-secondary">Отмена</a>
        </div>
    </form>
    <?php endif; ?>
</main>