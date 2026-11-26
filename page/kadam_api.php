<?php
// Kadam-API: вывод списка активных РК с подгрузкой токенов из модулей API

// Подключаем клиент
$clientFile = __DIR__ . '/../auto/source/kadam_api.php';
if (!is_file($clientFile)) {
    http_response_code(500);
    echo '<div class="container"><h3>Ошибка</h3><p>Файл клиента API не найден.</p></div>';
    exit;
}
require_once $clientFile;

use kadam\KadamApi;

// === Подгружаем токены из модулей API ===
function kadam_load_tokens_from_modules() {
    $tokens = [];
    $modulesDir = dirname(__DIR__, 1) . '/auto/';
    if (!is_dir($modulesDir)) return $tokens;
    foreach (scandir($modulesDir) as $file) {
        if (preg_match('~^module\d+\.php$~', $file)) {
            $path = $modulesDir . $file;
            // Пробуем извлечь токен/ключи из файла
            $src = file_get_contents($path);
            if (!$src) continue;
            // Ищем Kadam API токены/ключи (простые варианты)
            // Пример: $kadamToken = '...'; или $kadamApiToken = '...';
            if (preg_match_all('~\$kadam(Api)?Token\s*=\s*[\'"]([^\'"]+)[\'"]~i', $src, $m)) {
                foreach ($m[2] as $token) {
                    $tokens[] = [
                        'type' => 'token',
                        'token' => $token,
                        'module' => $file,
                    ];
                }
            }
            // Пример: $KADAM_APP_ID = 123; $KADAM_SECRET = '...';
            if (preg_match('~\$KADAM_APP_ID\s*=\s*(\d+)\s*;~i', $src, $m1)
                && preg_match('~\$KADAM_SECRET\s*=\s*[\'"]([^\'"]+)[\'"]~i', $src, $m2)) {
                $tokens[] = [
                    'type' => 'signature',
                    'app_id' => (int)$m1[1],
                    'secret' => $m2[1],
                    'module' => $file,
                ];
            }
            // Пример: массив с ключами
            if (preg_match('~[\'"]kadam[\'"]\s*=>\s*\[\s*[\'"]app_id[\'"]\s*=>\s*(\d+),\s*[\'"]secret[\'"]\s*=>\s*[\'"]([^\'"]+)[\'"]~is', $src, $m3)) {
                $tokens[] = [
                    'type' => 'signature',
                    'app_id' => (int)$m3[1],
                    'secret' => $m3[2],
                    'module' => $file,
                ];
            }
        }
    }
    // Убираем дубли
    $uniq = [];
    foreach ($tokens as $t) {
        $h = md5(json_encode($t));
        if (!isset($uniq[$h])) $uniq[$h] = $t;
    }
    return array_values($uniq);
}

$tokensFromModules = kadam_load_tokens_from_modules();

// Получаем креды из GET или ENV (без внешних зависимостей)
$appId  = isset($_GET['app_id']) ? (int)$_GET['app_id'] : (int)(getenv('KADAM_APP_ID') ?: 0);
$secretIn = isset($_GET['secret']) ? (string)$_GET['secret'] : null;
// Если на форме вернули "********" или пусто — не затираем секрет, берем из ENV
$secret = ($secretIn === null || $secretIn === '' || $secretIn === '********')
    ? (string)(getenv('KADAM_SECRET') ?: '')
    : (string)$secretIn;

$modeIn = isset($_GET['mode']) ? strtolower((string)$_GET['mode']) : strtolower((string)(getenv('KADAM_MODE') ?: ''));
$mode   = ($modeIn === 'bearer' || $modeIn === 'token') ? 'bearer' : 'signature';

// Если выбран токен из модуля
if (isset($_GET['module_token']) && $_GET['module_token'] !== '') {
    $sel = base64_decode($_GET['module_token']);
    foreach ($tokensFromModules as $t) {
        if (base64_encode(json_encode($t)) === $_GET['module_token']) {
            if ($t['type'] === 'token') {
                $appId = 0;
                $secret = $t['token'];
                $mode = 'bearer';
            } elseif ($t['type'] === 'signature') {
                $appId = $t['app_id'];
                $secret = $t['secret'];
                $mode = 'signature';
            }
            break;
        }
    }
}

// UI helpers
if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
}

// Проверка конфигурации
$configError = '';
if (($mode === 'signature' && ($appId <= 0 || $secret === '')) ||
    ($mode === 'bearer' && $secret === '')) {
    $configError = 'Не заданы параметры доступа к Kadam API. Укажите их через переменные окружения KADAM_APP_ID и KADAM_SECRET или выберите токен из модулей ниже.';
}

$campaigns = [];
$errorMsg = '';
$debugInfo = [];

if ($configError === '') {
    try {
        // В некоторых окружениях могут быть длинные ответы — увеличим таймауты слегка
        if (function_exists('ini_set')) {
            @ini_set('default_socket_timeout', '20');
        }

        $api = new KadamApi($appId, $secret, $mode === 'bearer' ? KadamApi::MODE_BEARER : KadamApi::MODE_SIGNATURE);

        // Параметры запроса: только активные кампании
        $params = ['status' => 'active'];

        $response = null;
        $usedMethod = null;

        // Попытка 1: campaign.list
        if (method_exists($api, 'request')) {
            $usedMethod = 'campaign.list';
            $response = $api->request('campaign', 'list', $params);
        } else {
            // Фоллбек на возможные прямые методы
            if (method_exists($api, 'campaignList')) {
                $usedMethod = 'campaignList';
                $response = $api->campaignList($params);
            }
        }

        // Если не удалось, пробуем альтернативный метод
        if ($response === null) {
            if (method_exists($api, 'request')) {
                $usedMethod = 'campaign.getList';
                $response = $api->request('campaign', 'getList', $params);
            } elseif (method_exists($api, 'campaignGetList')) {
                $usedMethod = 'campaignGetList';
                $response = $api->campaignGetList($params);
            }
        }

        $debugInfo['used_method'] = $usedMethod;

        // Нормализация ответа
        $list = [];
        if (is_array($response)) {
            if (isset($response['data']) && is_array($response['data'])) {
                $list = $response['data'];
            } elseif (isset($response['result']) && is_array($response['result'])) {
                $list = $response['result'];
            } else {
                // возможно, сразу массив кампаний
                $list = $response;
            }
        } else {
            $errorMsg = 'Неожиданный формат ответа от API.';
            error_log('[Kadam-API] Unexpected response format: ' . gettype($response));
        }

        // Фильтруем на стороне приложения, на случай если API не применил фильтр
        $campaigns = array_values(array_filter($list, function ($c) {
            if (!is_array($c)) return false;
            $status = '';
            if (isset($c['status'])) {
                $status = strtolower((string)$c['status']);
            } elseif (isset($c['state'])) {
                $status = strtolower((string)$c['state']);
            }
            // возможные варианты "active"
            return in_array($status, ['active', 'running', 'on'], true);
        }));
    } catch (\Throwable $e) {
        $errorMsg = 'Ошибка обращения к Kadam API: ' . $e->getMessage();
        error_log('[Kadam-API] ' . $e->getMessage());
    }
}
?>
<div class="container-fluid">
  <div class="row">
    <main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Kadam-API: Активные кампании</h1>
      </div>

      <?php if ($configError): ?>
        <div class="alert alert-warning" role="alert">
          <?php echo e($configError); ?>
        </div>
      <?php endif; ?>

      <?php if ($errorMsg && !$configError): ?>
        <div class="alert alert-danger" role="alert">
          <?php echo e($errorMsg); ?>
        </div>
      <?php endif; ?>

      <?php if (!$configError): ?>
        <div class="card mb-3">
          <div class="card-body">
            <form class="form-inline" method="get">
              <div class="form-group mr-2">
                <label for="app_id" class="mr-2">App ID</label>
                <input type="number" class="form-control" id="app_id" name="app_id" value="<?php echo e($appId); ?>" placeholder="KADAM_APP_ID">
              </div>
              <div class="form-group mr-2">
                <label for="secret" class="mr-2">Secret/Token</label>
                <input type="text" class="form-control" id="secret" name="secret" value="<?php echo e($secret ? '********' : ''); ?>" placeholder="KADAM_SECRET" autocomplete="off"
                       onfocus="if(this.value==='********')this.value='';">
              </div>
              <div class="form-group mr-2">
                <label for="mode" class="mr-2">Auth</label>
                <select class="form-control" id="mode" name="mode">
                  <option value="" <?php echo $mode !== 'bearer' ? 'selected' : ''; ?>>signature</option>
                  <option value="bearer" <?php echo $mode === 'bearer' ? 'selected' : ''; ?>>bearer</option>
                </select>
              </div>
              <?php if (!empty($tokensFromModules)): ?>
                <div class="form-group mr-2">
                  <label for="module_token" class="mr-2">Из модулей</label>
                  <select class="form-control" id="module_token" name="module_token" onchange="this.form.submit()">
                    <option value="">-- выбрать --</option>
                    <?php foreach ($tokensFromModules as $t): ?>
                      <?php
                        $label = '';
                        if ($t['type'] === 'token') {
                            $label = 'Bearer: ' . substr($t['token'], 0, 8) . '... (' . $t['module'] . ')';
                        } elseif ($t['type'] === 'signature') {
                            $label = 'AppID: ' . $t['app_id'] . ' (' . $t['module'] . ')';
                        }
                        $val = base64_encode(json_encode($t));
                        $selected = (isset($_GET['module_token']) && $_GET['module_token'] === $val) ? 'selected' : '';
                      ?>
                      <option value="<?php echo e($val); ?>" <?php echo $selected; ?>><?php echo e($label); ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
              <?php endif; ?>
              <button type="submit" class="btn btn-primary">Обновить</button>
            </form>
            <?php if (!empty($debugInfo['used_method'])): ?>
              <div class="text-muted small mt-2">Метод API: <?php echo e($debugInfo['used_method']); ?></div>
            <?php endif; ?>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table table-striped table-sm">
            <thead>
              <tr>
                <th style="width:120px;">ID</th>
                <th>Название</th>
                <th style="width:160px;">Статус</th>
              </tr>
            </thead>
            <tbody>
            <?php if (empty($campaigns)): ?>
              <tr><td colspan="3" class="text-muted">Список пуст. Активных РК не найдено.</td></tr>
            <?php else: ?>
              <?php foreach ($campaigns as $c): ?>
                <?php
                  $id = $c['id'] ?? ($c['campaign_id'] ?? '');
                  $name = $c['name'] ?? ($c['title'] ?? '');
                  $status = $c['status'] ?? ($c['state'] ?? '');
                ?>
                <tr>
                  <td><?php echo e($id); ?></td>
                  <td><?php echo e($name); ?></td>
                  <td><?php echo e($status); ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php if (!empty($campaigns)): ?>
          <div class="mt-2 text-muted">Всего активных кампаний: <?php echo e(count($campaigns)); ?></div>
        <?php endif; ?>
      <?php endif; ?>

      <?php if (!empty($tokensFromModules)): ?>
        <div class="card mt-4">
          <div class="card-header">Токены Kadam из модулей</div>
          <div class="card-body">
            <ul class="mb-0">
              <?php foreach ($tokensFromModules as $t): ?>
                <li>
                  <?php if ($t['type'] === 'token'): ?>
                    <b>Bearer</b>: <span class="text-monospace"><?php echo e(substr($t['token'], 0, 16)); ?>...</span>
                  <?php elseif ($t['type'] === 'signature'): ?>
                    <b>AppID</b>: <?php echo e($t['app_id']); ?>, <b>Secret</b>: <span class="text-monospace"><?php echo e(substr($t['secret'], 0, 8)); ?>...</span>
                  <?php endif; ?>
                  <span class="text-muted small ml-2">(<?php echo e($t['module']); ?>)</span>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
      <?php endif; ?>
    </main>
  </div>
</div>