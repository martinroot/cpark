<?php
declare(strict_types=1);

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
date_default_timezone_set('Europe/Moscow');

/**
 * DB
 * теперь работаем с базой push
 */
define('DB_HOST', 'localhost');
define('DB_USER', 'pma');
define('DB_PASS', 'WhoviQuayb4');
define('DB_NAME', 'push');

function db(): mysqli {
    static $m = null;
    if ($m instanceof mysqli) return $m;
    $m = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    try { $m->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"); $m->query("SET SESSION max_execution_time=60000"); $m->query("SET SESSION tmp_table_size=16777216"); $m->query("SET SESSION max_heap_table_size=16777216"); } catch (Throwable $rtbSqlModeEx) { error_log("rtb: session setup failed: ".$rtbSqlModeEx->getMessage()); }
$m->query("SET SESSION time_zone='+03:00'");
    if ($m->connect_error) {
        die('DB error: ' . $m->connect_error);
    }
    $m->set_charset('utf8mb4');
    return $m;
}

/**
 * CONFIG
 * Глобальный Kadam
 */
$KADAM_GLOBAL = [
    'app_id'    => 141381,
    'client_id' => 141381,
    'bearer'    => '<ROTATOR_BEARER>',
];

/**
 * Список кампаний Kadam, с которыми можно работать в этом скрипте.
 * ID кампании = ключ массива.
 * Названия подпишешь как удобно (для заголовка).
 */
$KADAM_CAMPAIGNS = [
    // кадам_id => 'описание'
    849108 => 'ZeyDoo_CPL_Video',
    // 862575 => 'fapa.io GEO bids',
    // и так далее — допишешь свои
];

/**
 * Определяем текущую кампанию по GET ?cid=
 */
$campaignId = isset($_GET['cid']) ? (int)$_GET['cid'] : 0;
if ($campaignId <= 0) {
    $keys = array_keys($KADAM_CAMPAIGNS);
    $campaignId = $keys ? (int)reset($keys) : 0;
}

if ($campaignId <= 0 || !isset($KADAM_CAMPAIGNS[$campaignId])) {
    header('Content-Type: text/plain; charset=utf-8');
    echo "Unknown Kadam campaign id: {$campaignId}\n";
    exit;
}

$CURRENT_TITLE = (string)$KADAM_CAMPAIGNS[$campaignId];

/**
 * Kadam GET helper (на будущее, если захочется статы тянуть)
 */
function kadam_get(string $endpoint, array $params, string $bearer, int $timeout = 30): array {
    $url = 'https://api.kadam.net/' . $endpoint . '?' . http_build_query($params, '', '&');

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [ 'Authorization: Bearer ' . $bearer ],
        CURLOPT_TIMEOUT        => $timeout,
    ]);
    $raw  = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    return [
        'http' => $http,
        'err'  => $err ?: null,
        'raw'  => $raw,
        'json' => json_decode($raw, true),
    ];
}

/**
 * Kadam POST ads.campaigns.update
 */
function kadam_post_update_campaign(array $data, array $cfgKadam, int $timeout = 30): array {
    $url = 'https://api.kadam.net/ads.campaigns.update';

    $fields = [
        'app_id' => $cfgKadam['app_id'],
        'data'   => json_encode($data, JSON_UNESCAPED_UNICODE),
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $cfgKadam['bearer'],
            'Content-Type: application/x-www-form-urlencoded; charset=utf-8'
        ],
        CURLOPT_POSTFIELDS     => http_build_query($fields, '', '&'),
        CURLOPT_TIMEOUT        => $timeout,
    ]);
    $raw  = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    return [
        'http' => $http,
        'err'  => $err ?: null,
        'raw'  => $raw,
        'json' => json_decode($raw, true),
    ];
}

/**
 * ROI background (оставляю, если захочешь потом добавить ROI/спенд)
 */
function roi_css($roi): string {
    if ($roi === null) return '';
    $roi = max(-100, min(100, (float)$roi));

    if ($roi < 0) {
        $t = ($roi + 100) / 100.0;
        $r = 255;
        $g = 77 + (255 - 77) * $t;
        $b = 77 + (255 - 77) * $t;
    } else {
        $t = $roi / 100.0;
        $r = 255 - (255 - 77) * $t;
        $g = 255;
        $b = 255 - (255 - 77) * $t;
    }
    return sprintf('background: rgb(%d,%d,%d);', (int)$r, (int)$g, (int)$b);
}

/**
 * DB init + geo map
 */
$db = db();

/**
 * kadam_geolist: kadam_id, cc, title
 */
$geoMapByCc = [];
$resMap = $db->query("SELECT kadam_id, cc, title FROM kadam_geolist");
if ($resMap) {
    while ($r = $resMap->fetch_assoc()) {
        $rid   = (int)$r['kadam_id'];
        $cc    = strtoupper(trim((string)$r['cc']));
        $title = (string)$r['title'];
        if ($rid > 0 && $cc !== '') {
            $geoMapByCc[$cc] = [
                'kadam_id' => $rid,
                'title'    => ($title !== '' ? $title : $cc),
            ];
        }
    }
}

/**
 * Таблица плана ставок по GEO
 * Базовый минимум: без Taco-столбцов, только управление ставками
 */
$db->query("
    CREATE TABLE IF NOT EXISTS kadam_geo_auto_1269 (
        campaign_id   INT         NOT NULL,
        cc            VARCHAR(5)  NOT NULL,
        label         VARCHAR(64) NOT NULL,
        base_bid      DECIMAL(12,6) NOT NULL DEFAULT 0,
        current_bid   DECIMAL(12,6) NOT NULL DEFAULT 0,
        status        ENUM('ON','OFF','LIMIT') NOT NULL DEFAULT 'OFF',
        updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (campaign_id, cc)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");
$db->query("
    ALTER TABLE kadam_geo_auto_1269
    MODIFY COLUMN status ENUM('ON','OFF','LIMIT') NOT NULL DEFAULT 'OFF'
");

$addGeoMessage    = null;
$massActionMessage = null;
$kadamUpdateResult = null;

/**
 * Inline AJAX-обновление:
 *  - base_bid
 *  - status
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['mode'])
    && $_POST['mode'] === 'inline_update'
) {
    header('Content-Type: application/json; charset=utf-8');

    $cc    = strtoupper(trim((string)($_POST['cc'] ?? '')));
    $field = (string)($_POST['field'] ?? '');
    $value = $_POST['value'] ?? null;

    if ($cc === '' || $field === '') {
        echo json_encode(['ok' => false, 'error' => 'empty cc/field']);
        exit;
    }

    try {
        switch ($field) {
            case 'base_bid':
                $v = (float)str_replace(',', '.', (string)$value);
                if ($v < 0) $v = 0.0;

                $sql = sprintf(
                    "UPDATE kadam_geo_auto_1269
                     SET base_bid=%.6f,
                         updated_at=NOW()
                     WHERE campaign_id=%d AND cc='%s'",
                    $v,
                    $campaignId,
                    $db->real_escape_string($cc)
                );
                $db->query($sql);
                break;

            case 'status':
                $v = strtoupper(trim((string)$value));
                if (!in_array($v, ['ON','OFF','LIMIT'], true)) {
                    throw new RuntimeException('Invalid status');
                }
                $sql = sprintf(
                    "UPDATE kadam_geo_auto_1269
                     SET status='%s', updated_at=NOW()
                     WHERE campaign_id=%d AND cc='%s'",
                    $db->real_escape_string($v),
                    $campaignId,
                    $db->real_escape_string($cc)
                );
                $db->query($sql);
                break;

            default:
                throw new RuntimeException('Unknown field');
        }

        if ($db->error) {
            throw new RuntimeException($db->error);
        }

        echo json_encode(['ok' => true]);
    } catch (Throwable $e) {
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

/**
 * Добавить GEO вручную (форма сверху)
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_geo'])) {
    $newCc = strtoupper(trim((string)($_POST['new_cc'] ?? '')));
    if ($newCc === '') {
        $addGeoMessage = 'Не указан CC.';
    } else {
        // проверяем, что такого GEO ещё нет в плане
        $q = sprintf(
            "SELECT 1 FROM kadam_geo_auto_1269 WHERE campaign_id=%d AND cc='%s' LIMIT 1",
            $campaignId,
            $db->real_escape_string($newCc)
        );
        $res = $db->query($q);
        if ($res && $res->num_rows > 0) {
            $addGeoMessage = 'GEO уже есть в плане: ' . htmlspecialchars($newCc);
        } else {
            // ищем в kadam_geolist для подписи
            if (isset($geoMapByCc[$newCc])) {
                $label = $geoMapByCc[$newCc]['title'];
            } else {
                $label = $newCc;
            }

            $sql = sprintf(
                "INSERT INTO kadam_geo_auto_1269
                   (campaign_id, cc, label, base_bid, current_bid, status, updated_at)
                 VALUES (%d, '%s', '%s', 0, 0, 'OFF', NOW())",
                $campaignId,
                $db->real_escape_string($newCc),
                $db->real_escape_string($label)
            );
            $db->query($sql);
            if ($db->error) {
                $addGeoMessage = 'Ошибка добавления GEO: ' . $db->error;
            } else {
                $addGeoMessage = 'GEO ' . htmlspecialchars($newCc) . ' добавлен (status=OFF, base_bid=0).';
            }
        }
    }
}

/**
 * Нажатие кнопки "Обновить Kadam" (массовое применение ставок)
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_kadam'])) {
    // читаем все строки по кампании
    $planRows = [];
    $resPlan = $db->query(
        "SELECT * FROM kadam_geo_auto_1269 WHERE campaign_id=" . $campaignId . " ORDER BY cc ASC"
    );
    if ($resPlan) {
        while ($r = $resPlan->fetch_assoc()) {
            $planRows[] = $r;
        }
    }

    $countryTarget = [];
    foreach ($planRows as $row) {
        $cc        = strtoupper($row['cc']);
        $status    = (string)$row['status'];
        $baseBid   = (float)$row['base_bid'];

        if ($status !== 'ON') {
            continue;
        }
        if ($baseBid <= 0) {
            continue;
        }
        if (!isset($geoMapByCc[$cc])) {
            // нет маппинга CC -> kadam_id, пропускаем
            continue;
        }

        $kid = (int)$geoMapByCc[$cc]['kadam_id'];
        if ($kid <= 0) continue;

        // в Kadam идёт только Base BID
        $countryTarget[$kid] = [
            'bid'      => $baseBid,
            'leadCost' => 0.01,
        ];
    }

    if ($countryTarget) {
        // обновляем current_bid в плане = base_bid для отправленных GEO
        foreach ($countryTarget as $kid => $cfg) {
            // надо найти CC по kid, пробежимся по geoMapByCc
            foreach ($geoMapByCc as $cc => $g) {
                if ((int)$g['kadam_id'] === (int)$kid) {
                    $sql = sprintf(
                        "UPDATE kadam_geo_auto_1269
                         SET current_bid=%.6f, updated_at=NOW()
                         WHERE campaign_id=%d AND cc='%s'",
                        (float)$cfg['bid'],
                        $campaignId,
                        $db->real_escape_string($cc)
                    );
                    $db->query($sql);
                }
            }
        }

        $payload = [
            'client_id'     => $KADAM_GLOBAL['client_id'],
            'campaign_id'   => $campaignId,
            'countryTarget' => $countryTarget,
        ];
        $kadamUpdateResult = kadam_post_update_campaign($payload, $KADAM_GLOBAL);
        $massActionMessage = 'Обновление ставок отправлено в Kadam.';
    } else {
        $massActionMessage = 'Нет ни одного GEO со статусом ON и base_bid > 0 для отправки в Kadam.';
    }
}

/**
 * Читаем текущий план (для отрисовки таблицы)
 */
$planRows = [];
$resPlan = $db->query(
    "SELECT * FROM kadam_geo_auto_1269 WHERE campaign_id=" . $campaignId . " ORDER BY cc ASC"
);
if ($resPlan) {
    while ($r = $resPlan->fetch_assoc()) {
        $planRows[] = $r;
    }
}

/* ---------- HTML ---------- */

header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<title>Kadam GEO Manual — кампания #<?=htmlspecialchars((string)$campaignId)?> — <?=htmlspecialchars($CURRENT_TITLE)?></title>
<style>
  body{font:14px/1.35 -apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Arial,sans-serif;margin:24px;}
  h1,h2{margin:0 0 8px 0;}
  .meta{color:#555;margin:0 0 16px 0;font-size:13px;}
  table{border-collapse:collapse;margin:12px 0 28px 0;min-width:700px;}
  th,td{border:1px solid #ddd;padding:6px 8px;text-align:right;font-variant-numeric:tabular-nums;}
  th:first-child,td:first-child{text-align:left;}
  thead tr{background:#f3f5f7;font-weight:600;}
  .bid-input{width:90px;text-align:right;}
  .status-select{width:90px;}
  .btn{display:inline-block;margin-right:10px;padding:6px 10px;border-radius:4px;border:1px solid #999;background:#f5f5f5;cursor:pointer;font-size:13px;}
  .btn:hover{background:#e7e7e7;}
  .msg-ok{color:#0a0;font-size:13px;margin-top:4px;}
  .msg-err{color:#c00;font-size:13px;margin-top:4px;}
  pre{background:#111;color:#eee;padding:10px;font-size:11px;overflow:auto;max-height:280px;}
  .inline-edit{transition:box-shadow .15s ease,background-color .15s ease;}
  .inline-saved{box-shadow:0 0 0 2px rgba(0,180,0,0.4);background:#f3fff3;}
  .inline-error{box-shadow:0 0 0 2px rgba(220,0,0,0.5);background:#fff2f2;}
  .add-geo-form input[type="text"]{width:80px;text-transform:uppercase;}
</style>
</head>
<body>

<h1>Kadam GEO Manual — кампания #<?=htmlspecialchars((string)$campaignId)?> — <?=htmlspecialchars($CURRENT_TITLE)?></h1>

<div class="meta">
  Этот скрипт работает <b>только с базой push</b> и управляет <b>ставками по GEO в Kadam</b> в ручном режиме.<br>
  Сверху можно <b>добавить GEO</b> по коду страны (CC). В таблице редактируешь <b>Base BID</b> и <b>Status</b> (ON/OFF/LIMIT).<br>
  При нажатии <b>«Обновить Kadam»</b> скрипт отправит <code>ads.campaigns.update</code> для всех GEO со статусом <b>ON</b> и <b>base_bid &gt; 0</b>.<br>
  Маппинг CC → region_id Kadam берётся из таблицы <code>kadam_geolist</code> в базе <code>push</code>.<br>
  Пример cron: <code>php /var/www/your-site/kadam_geo_manual.php cid=<?=htmlspecialchars((string)$campaignId)?>>/dev/null 2>&1</code>
</div>

<form method="post" class="add-geo-form" style="margin-bottom:10px;">
  <label>Добавить GEO (CC): 
    <input type="text" name="new_cc" maxlength="5" required>
  </label>
  <button type="submit" name="add_geo" value="1" class="btn">Добавить</button>
</form>

<?php if ($addGeoMessage): ?>
  <div class="<?=strpos($addGeoMessage, 'Ошибка') !== false ? 'msg-err' : 'msg-ok'?>"><?= $addGeoMessage ?></div>
<?php endif; ?>

<form method="post" style="margin:8px 0 12px 0;">
  <button type="submit" name="update_kadam" value="1" class="btn">
    Обновить Kadam (отправить все ON GEO)
  </button>
</form>

<?php if ($massActionMessage): ?>
  <div class="msg-ok"><?=htmlspecialchars($massActionMessage)?></div>
<?php endif; ?>

<h2>GEO-план по кампании #<?=htmlspecialchars((string)$campaignId)?></h2>

<table>
  <thead>
    <tr>
      <th>CC</th>
      <th>Label</th>
      <th>Base BID (план)</th>
      <th>Current BID (последний отправленный)</th>
      <th>Status (ON/OFF/LIMIT)</th>
      <th>Есть в kadam_geolist?</th>
      <th>Kadam region_id</th>
    </tr>
  </thead>
  <tbody>
<?php foreach ($planRows as $r):
    $cc        = strtoupper($r['cc']);
    $label     = (string)$r['label'];
    $baseBid   = (float)$r['base_bid'];
    $curBid    = (float)$r['current_bid'];
    $status    = (string)$r['status'];

    $hasMap    = isset($geoMapByCc[$cc]);
    $kid       = $hasMap ? (int)$geoMapByCc[$cc]['kadam_id'] : 0;
?>
    <tr>
      <td><?=htmlspecialchars($cc)?></td>
      <td><?=htmlspecialchars($label)?></td>
      <td>
        <input
          type="number"
          class="bid-input inline-edit"
          data-cc="<?=htmlspecialchars($cc)?>"
          data-field="base_bid"
          value="<?=htmlspecialchars(number_format($baseBid, 5, '.', ''))?>"
          step="0.00001" min="0"
        >
      </td>
      <td><?=number_format($curBid, 5, '.', '')?></td>
      <td>
        <select
          class="status-select inline-edit"
          data-cc="<?=htmlspecialchars($cc)?>"
          data-field="status"
        >
          <option value="ON" <?=$status==='ON'?'selected':''?>>ON</option>
          <option value="OFF"<?=$status==='OFF'?'selected':''?>>OFF</option>
          <option value="LIMIT"<?=$status==='LIMIT'?'selected':''?>>LIMIT</option>
        </select>
      </td>
      <td><?= $hasMap ? 'OK' : 'NO' ?></td>
      <td><?= $hasMap ? (int)$kid : '-' ?></td>
    </tr>
<?php endforeach; ?>
  </tbody>
</table>

<h2>Ответ Kadam (последний ads.campaigns.update)</h2>
<pre><?php
echo htmlspecialchars(json_encode($kadamUpdateResult, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
?></pre>

<script>
(function(){
  function sendInlineUpdate(el) {
    if (!el) return;
    var cc    = el.getAttribute('data-cc') || '';
    var field = el.getAttribute('data-field') || '';
    if (!cc || !field) return;

    var value = el.value;

    var params = new URLSearchParams();
    params.append('mode','inline_update');
    params.append('cc', cc);
    params.append('field', field);
    params.append('value', value);

    fetch(window.location.href, {
      method: 'POST',
      headers: {'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},
      body: params.toString()
    })
    .then(function(res){ return res.json(); })
    .then(function(data){
      el.classList.remove('inline-error');
      if (data && data.ok) {
        el.classList.add('inline-saved');
        setTimeout(function(){ el.classList.remove('inline-saved'); }, 600);
      } else {
        el.classList.add('inline-error');
        console.error('Save error', data && data.error);
      }
    })
    .catch(function(err){
      el.classList.add('inline-error');
      console.error('AJAX error', err);
    });
  }

  document.addEventListener('change', function(e){
    var el = e.target;
    if (el && el.classList.contains('inline-edit')) {
      sendInlineUpdate(el);
    }
  });
})();
</script>

</body>
</html>
