<?php
// page/mybid_epm_create.php
// Функции:
// - Форма ввода порога EPM (дефолт 0.05)
// - Загрузка списка GEO по SQL как в rate_epm_admin.php, фильтр по порогу
// - Таблица GEO, у каждого — кнопка "Создать РК"
// - На нажатие делаем POST к MyBid API и ниже печатаем трейс (URL/headers/body + ответ), без утечки API-ключа

@ini_set('display_errors', '0');
@ini_set('log_errors', '1');
@ini_set('error_reporting', (string)E_ALL);

if (!headers_sent()) {
    header('Content-Type: text/html; charset=utf-8');
}

// Подключение окружения и БД
try {
    require_once __DIR__ . '/../include/config.php';
} catch (Throwable $e) {
    // fallback локально, если include недоступен
    try {
        $conn = new mysqli("localhost", "pma", "WhoviQuayb4", "push");
        try { $conn->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"); $conn->query("SET SESSION max_execution_time=60000"); $conn->query("SET SESSION tmp_table_size=16777216"); $conn->query("SET SESSION max_heap_table_size=16777216"); } catch (Throwable $rtbSqlModeEx) { error_log("rtb: session setup failed: ".$rtbSqlModeEx->getMessage()); }
$conn->query("SET SESSION time_zone='+03:00'");
        if ($conn && !$conn->connect_error) {
            $conn->set_charset("utf8");
        }
    } catch (Throwable $e2) {
        // тихо
    }
}

// CSRF
function csrf_token_local() {
    if (function_exists('csrf_token')) return csrf_token();
    if (session_status() === PHP_SESSION_NONE) { @session_start(); }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrf_check_local($t) {
    if (function_exists('csrf_check')) return csrf_check($t);
    if (session_status() === PHP_SESSION_NONE) { @session_start(); }
    return hash_equals($_SESSION['csrf_token'] ?? '', (string)$t);
}

// Безопасное echo
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

// Загрузка MyBid конфига
$mybidCfg = [];
try {
    $cfgPath = __DIR__ . '/../config/mybid.php';
    if (is_file($cfgPath)) {
        $tmp = include $cfgPath;
        if (is_array($tmp)) $mybidCfg = $tmp;
    }
} catch (Throwable $e) {}

// Базовые настройки API
$MYBID_API_BASE = rtrim((string)($mybidCfg['api_base'] ?? 'http://api.mybid.io/gateway/v1/api/'), '/') . '/';
// Ключ берем из ENV (приоритет), затем из локального конфига
$envToken = getenv('MYBID_TOKEN');
$MYBID_TOKEN = (string)($envToken !== false && $envToken !== '' ? $envToken : ($mybidCfg['token'] ?? ''));
$MYBID_TIMEOUT   = (int)($mybidCfg['timeout'] ?? 20);
$MYBID_CREATE_ENDPOINT = ltrim((string)($mybidCfg['create_endpoint'] ?? 'campaigns'), '/');

// HTTP клиент с трейсом
function http_json_request(string $method, string $url, array $headers, $payload = null, int $timeout = 20): array {
    $ch = curl_init();
    $body = $payload !== null ? (is_string($payload) ? $payload : json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) : null;

    $reqHeaders = $headers;
    if ($body !== null) {
        $hasCT = false;
        foreach ($reqHeaders as $h) { if (stripos($h, 'Content-Type:') === 0) { $hasCT = true; break; } }
        if (!$hasCT) $reqHeaders[] = 'Content-Type: application/json; charset=utf-8';
    }

    $respHeaders = [];
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => $timeout,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HEADERFUNCTION => function($ch, $header) use (&$respHeaders) {
            $len = strlen($header);
            $header = trim($header);
            if ($header !== '') $respHeaders[] = $header;
            return $len;
        },
        CURLOPT_HTTPHEADER => $reqHeaders,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }

    $respBody = curl_exec($ch);
    $errno = curl_errno($ch);
    $error = curl_error($ch);
    $info  = curl_getinfo($ch);
    curl_close($ch);

    return [
        'request' => [
            'method' => strtoupper($method),
            'url' => $url,
            'headers' => $reqHeaders,
            'body' => $body,
        ],
        'response' => [
            'http_code' => (int)($info['http_code'] ?? 0),
            'headers' => $respHeaders,
            'body' => $respBody,
        ],
        'error' => $errno ? ('cURL#' . $errno . ' ' . $error) : null,
        'info' => $info,
    ];
}

// Маскирование чувствительных заголовков при выводе
function mask_headers(array $headers): array {
    $masked = [];
    foreach ($headers as $h) {
        if (stripos($h, 'X-Auth-Token:') === 0) {
            $masked[] = 'X-Auth-Token: [hidden]';
        } else {
            $masked[] = $h;
        }
    }
    return $masked;
}

// Значение порога
$threshold = 0.05;
if (isset($_REQUEST['threshold'])) {
    $t = str_replace(',', '.', (string)$_REQUEST['threshold']);
    if (is_numeric($t)) {
        $val = (float)$t;
        if ($val < 0) $val = 0.0;
        if ($val > 1000) $val = 1000.0;
        $threshold = $val;
    }
}

// Загрузка GEO из БД по SQL из rate_epm_admin.php
// Встроенный SQL (MANDATE):
// SELECT TRIM(Code2) AS cc,
//        TRIM(Name) AS country,
//        Impressions,
//        Revenue,
//        ROUND(Revenue / NULLIF(Impressions, 0) * 1000, 4) AS epm
// FROM epmsource_tacoloco_push
// WHERE Impressions > 0
//   AND (Revenue / Impressions * 1000) > 0.05
// ORDER BY epm DESC;
$geoRows = [];
$geoErr = null;

if (!isset($conn) || !($conn instanceof mysqli) || $conn->connect_error) {
    $geoErr = 'Нет соединения с БД';
} else {
    // Делаем параметризованный вариант с подстановкой порога вместо 0.05
    $sql = "
SELECT TRIM(Code2) AS cc,
       TRIM(Name) AS country,
       Impressions,
       Revenue,
       ROUND(Revenue / NULLIF(Impressions, 0) * 1000, 4) AS epm
FROM epmsource_tacoloco_push
WHERE Impressions > 0
  AND (Revenue / Impressions * 1000) > ?
ORDER BY epm DESC
";
    try {
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param('d', $threshold);
            if ($stmt->execute() && ($res = $stmt->get_result())) {
                while ($r = $res->fetch_assoc()) {
                    $cc = strtoupper(trim((string)$r['cc']));
                    if ($cc === '' || !preg_match('/^[A-Z]{2}$/', $cc)) continue;
                    $geoRows[] = [
                        'geo' => $cc,
                        'country' => (string)$r['country'],
                        'epm' => (float)$r['epm'],
                        'revenue' => (float)$r['Revenue'],
                        'impressions' => (int)$r['Impressions'],
                    ];
                }
            } else {
                $geoErr = 'Ошибка SQL выполнения';
            }
            $stmt->close();
        } else {
            $geoErr = 'Ошибка подготовки SQL';
        }
    } catch (Throwable $e) {
        $geoErr = 'SQL ошибка: ' . $e->getMessage();
    }
}

// Обработка создания РК
$flash = null;
$mybidTrace = null;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'create_campaign') {
    try {
        if (!csrf_check_local($_POST['csrf_token'] ?? '')) {
            $flash = ['type' => 'danger', 'msg' => 'CSRF проверка не пройдена'];
        } else {
            if ($MYBID_TOKEN === '') {
                $flash = ['type' => 'danger', 'msg' => 'API ключ MyBid не задан. Установите переменную окружения MYBID_TOKEN или добавьте token в config/mybid.php'];
            } else {
                $cc = strtoupper(trim((string)($_POST['geo'] ?? '')));
                $epm = (float)($_POST['epm'] ?? 0);
                $impr = (int)($_POST['impressions'] ?? 0);
                $rev = (float)($_POST['revenue'] ?? 0);
                if (!preg_match('/^[A-Z]{2}$/', $cc)) {
                    $flash = ['type' => 'danger', 'msg' => 'Некорректный GEO код'];
                } else {
                    $campaignName = 'Auto EPM ' . $cc . ' ' . date('Y-m-d H:i');
                    $payload = [
                        'name' => $campaignName,
                        'status' => 'paused',
                        'targeting' => [
                            'countries' => [$cc],
                        ],
                        'budget' => [
                            'daily' => 50.0,
                            'total' => 0.0,
                        ],
                        'bid' => $epm,
                        'meta' => [
                            'source' => 'rtb-panel',
                            'note' => 'EPM='.$epm.' impr='.$impr.' rev='.$rev.' geo='.$cc,
                        ],
                    ];
                    $url = $MYBID_API_BASE . $MYBID_CREATE_ENDPOINT;
                    $headers = [
                        'Accept: application/json',
                        'X-Auth-Token: ' . $MYBID_TOKEN,
                    ];

                    $trace = http_json_request('POST', $url, $headers, $payload, $MYBID_TIMEOUT);

                    // Сanitize trace for display (mask token, pretty-print response JSON)
                    $safeTrace = $trace;
                    if (isset($safeTrace['request']['headers']) && is_array($safeTrace['request']['headers'])) {
                        $safeTrace['request']['headers'] = mask_headers($safeTrace['request']['headers']);
                    }
                    if (!empty($safeTrace['response']['body'])) {
                        $decoded = json_decode((string)$safeTrace['response']['body'], true);
                        if (json_last_error() === JSON_ERROR_NONE) {
                            $safeTrace['response']['body'] = $decoded;
                        }
                    }
                    $mybidTrace = $safeTrace;

                    $okHTTP = in_array((int)$trace['response']['http_code'], [200,201], true);
                    $msgSrv = '';
                    $body = (string)$trace['response']['body'];
                    if ($body !== '') {
                        $j = json_decode($body, true);
                        if (is_array($j) && isset($j['message'])) $msgSrv = (string)$j['message'];
                    }
                    if ($trace['error']) {
                        $flash = ['type' => 'danger', 'msg' => 'Ошибка запроса: ' . $trace['error']];
                    } elseif ($okHTTP) {
                        $flash = ['type' => 'success', 'msg' => 'РК создана (или запрос принят). Ответ: ' . ($msgSrv ?: 'OK')];
                    } else {
                        $flash = ['type' => 'warning', 'msg' => 'HTTP ' . (int)$trace['response']['http_code'] . ($msgSrv ? (' — ' . $msgSrv) : '')];
                    }
                }
            }
        }
    } catch (Throwable $e) {
        $flash = ['type' => 'danger', 'msg' => 'Внутренняя ошибка: ' . $e->getMessage()];
    }
}

// HTML
?><!DOCTYPE html>
<html lang="ru">
<?php include __DIR__ . '/../head.php'; ?>
<body>
<div class="container-fluid">
  <div class="row">
    <?php if (is_file(__DIR__ . '/../menu.php')) { include __DIR__ . '/../menu.php'; } ?>
    <main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">MyBid: GEO по EPM и создание кампаний</h1>
      </div>

      <?php if ($flash): ?>
        <div class="alert alert-<?php echo h($flash['type']); ?>"><?php echo h($flash['msg']); ?></div>
      <?php endif; ?>

      <form method="get" class="row g-3 mb-3">
        <div class="col-auto">
          <label for="threshold" class="col-form-label">Порог EPM, >:</label>
        </div>
        <div class="col-auto">
          <input type="number" step="0.000001" min="0" class="form-control" id="threshold" name="threshold" value="<?php echo h($threshold); ?>">
        </div>
        <div class="col-auto">
          <button type="submit" class="btn btn-primary">Применить</button>
        </div>
        <div class="col-auto align-self-center text-muted">
          Ключ авторизации: <?php echo $MYBID_TOKEN !== '' ? 'установлен' : 'не задан'; ?>
        </div>
      </form>

      <?php if ($geoErr): ?>
        <div class="alert alert-danger"><?php echo h($geoErr); ?></div>
      <?php endif; ?>

      <div class="table-responsive">
        <table class="table table-striped table-hover table-sm align-middle">
          <thead>
            <tr>
              <th>#</th>
              <th>GEO</th>
              <th>Country</th>
              <th>EPM</th>
              <th>Revenue</th>
              <th>Impressions</th>
              <th>Действие</th>
            </tr>
          </thead>
          <tbody>
          <?php if (!$geoErr && $geoRows): ?>
            <?php foreach ($geoRows as $i => $r): ?>
              <tr>
                <td><?php echo $i + 1; ?></td>
                <td><?php echo h($r['geo']); ?></td>
                <td><?php echo h($r['country']); ?></td>
                <td><?php echo h(number_format($r['epm'], 4, '.', '')); ?></td>
                <td><?php echo h(number_format($r['revenue'], 4, '.', '')); ?></td>
                <td><?php echo h(number_format($r['impressions'], 0, '.', ' ')); ?></td>
                <td>
                  <form method="post" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?php echo h(csrf_token_local()); ?>">
                    <input type="hidden" name="action" value="create_campaign">
                    <input type="hidden" name="geo" value="<?php echo h($r['geo']); ?>">
                    <input type="hidden" name="threshold" value="<?php echo h($threshold); ?>">
                    <input type="hidden" name="epm" value="<?php echo h($r['epm']); ?>">
                    <input type="hidden" name="revenue" value="<?php echo h($r['revenue']); ?>">
                    <input type="hidden" name="impressions" value="<?php echo h($r['impressions']); ?>">
                    <button type="submit" class="btn btn-sm btn-success" <?php echo $MYBID_TOKEN === '' ? 'disabled' : ''; ?>>Создать РК</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
              <tr><td colspan="7" class="text-center text-muted">Нет данных</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>

      <?php if ($mybidTrace): ?>
        <h5 class="mt-4">Трейс запроса/ответа MyBid</h5>
        <pre class="p-3 bg-light border rounded" style="white-space:pre-wrap; word-break:break-word;"><?php
          echo h(json_encode($mybidTrace, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        ?></pre>
      <?php endif; ?>

      <div class="mb-5"></div>
    </main>
  </div>
</div>
</body>
</html>