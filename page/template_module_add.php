<?php
// template_module_add.php
// Добавление записи в таблицу template_module по name и id (или module{ID})
// Поддержка CLI и HTTP. Возвращает JSON. Не перезаписывает существующие записи. Есть dry-run.

// Общий ответ
function respond($httpCode, $data, $exitCode = 0) {
    if (php_sapi_name() !== 'cli' && !headers_sent()) {
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (php_sapi_name() === 'cli') {
        exit($exitCode);
    }
    exit;
}

// Чтение параметров и нормализация
function get_param($name, $default = null) {
    if (php_sapi_name() === 'cli') {
        global $argv;
        foreach ($argv as $arg) {
            if (strpos($arg, "--{$name}=") === 0) {
                return substr($arg, strlen($name) + 3);
            }
            if ($arg === "--{$name}") {
                return '1';
            }
        }
        return $default;
    }
    if (isset($_REQUEST[$name])) return $_REQUEST[$name];
    return $default;
}

// Проверка соединения БД ($conn ожидается из окружения)
if (!isset($conn)) {
    respond(500, [
        'ok' => false,
        'error' => 'DB connection $conn is not available in this context',
        'code' => 'NO_DB_CONN'
    ], 2);
}

// Получаем входные параметры
$rawModule = get_param('module', get_param('short_name')); // например "module33"
$rawId = get_param('id');
$rawName = get_param('name');
$dryRun = filter_var(get_param('dry_run', get_param('dry', '0')), FILTER_VALIDATE_BOOLEAN);

// Извлечение id из module{ID} если нужно
if ($rawModule && !$rawId) {
    if (preg_match('/module\s*([0-9]+)/i', $rawModule, $m)) {
        $rawId = $m[1];
    }
}

// Валидация id
if ($rawId === null || !is_numeric($rawId) || intval($rawId) <= 0) {
    respond(400, [
        'ok' => false,
        'error' => 'Invalid or missing id. Provide ?id=INT>0 or module=module{ID}',
        'code' => 'BAD_ID',
        'hint' => 'Example: ?id=33&name=MyModule or ?module=module33'
    ], 3);
}
$id = intval($rawId);

// Имя
if ($rawName === null || $rawName === '') {
    // Если не задано, используем module{ID}
    $name = "module{$id}";
} else {
    $name = trim($rawName);
}

// short_name по умолчанию module{ID}
$shortName = $rawModule ? trim($rawModule) : "module{$id}";

// Узнаём структуру таблицы
$desc = $conn->query("DESCRIBE `template_module`");
if (!$desc) {
    respond(500, [
        'ok' => false,
        'error' => 'Failed to DESCRIBE `template_module`',
        'code' => 'DESCRIBE_FAIL',
        'db_error' => $conn->error
    ], 4);
}
$columns = [];
while ($row = $desc->fetch_assoc()) {
    $columns[strtolower($row['Field'])] = $row;
}

// Определяем колонки для записи
$idColCandidates = ['id','module_id','tm_id'];
$nameColCandidates = ['name','module_name','title'];
$shortCol = array_key_exists('short_name', $columns) ? 'short_name' : null;

$idCol = null;
foreach ($idColCandidates as $c) {
    if (array_key_exists($c, $columns)) { $idCol = $c; break; }
}
$nameCol = null;
foreach ($nameColCandidates as $c) {
    if (array_key_exists($c, $columns)) { $nameCol = $c; break; }
}

if (!$idCol && !$shortCol) {
    respond(500, [
        'ok' => false,
        'error' => 'Table `template_module` has no suitable id/short_name columns',
        'code' => 'NO_COLUMNS'
    ], 5);
}

// Проверяем существование записи (не перезаписываем)
$exists = false;
if ($idCol) {
    $stmt = $conn->prepare("SELECT 1 FROM `template_module` WHERE `$idCol` = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();
    } else {
        respond(500, [
            'ok' => false,
            'error' => 'Failed to prepare existence check by id',
            'code' => 'PREPARE_FAIL_ID',
            'db_error' => $conn->error
        ], 6);
    }
}
// Если по id не нашли, пробуем по short_name (если есть)
if (!$exists && $shortCol) {
    $stmt = $conn->prepare("SELECT 1 FROM `template_module` WHERE `$shortCol` = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param("s", $shortName);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();
    } else {
        respond(500, [
            'ok' => false,
            'error' => 'Failed to prepare existence check by short_name',
            'code' => 'PREPARE_FAIL_SHORT',
            'db_error' => $conn->error
        ], 7);
    }
}

if ($exists) {
    respond(409, [
        'ok' => false,
        'error' => 'Module already exists, not overwriting',
        'code' => 'ALREADY_EXISTS',
        'id' => $id,
        'name' => $name,
        'short_name' => $shortName
    ], 1);
}

// Формируем сет вставки по имеющимся колонкам
$insertCols = [];
$placeholders = [];
$types = '';
$values = [];

if ($idCol) {
    $insertCols[] = "`$idCol`";
    $placeholders[] = "?";
    $types .= 'i';
    $values[] = $id;
}
if ($nameCol) {
    $insertCols[] = "`$nameCol`";
    $placeholders[] = "?";
    $types .= 's';
    $values[] = $name;
}
if ($shortCol) {
    $insertCols[] = "`$shortCol`";
    $placeholders[] = "?";
    $types .= 's';
    $values[] = $shortName;
}

if (empty($insertCols)) {
    respond(500, [
        'ok' => false,
        'error' => 'No insertable columns resolved',
        'code' => 'NO_INSERT_COLUMNS'
    ], 8);
}

$sql = "INSERT INTO `template_module` (".implode(",", $insertCols).") VALUES (".implode(",", $placeholders).")";

if ($dryRun) {
    respond(200, [
        'ok' => true,
        'dry_run' => true,
        'sql' => $sql,
        'id' => $id,
        'name' => $name,
        'short_name' => $shortName,
        'columns' => $insertCols
    ], 0);
}

$stmt = $conn->prepare($sql);
