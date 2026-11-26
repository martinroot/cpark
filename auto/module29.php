<?php
// module29.php — Clickadilla: добавление паблишеров в блэк‑лист при ROI < 0
// Требования:
// - Используем уже поднятое окружение/БД/роутинг (если auto.php доступен — подключим, но ничего не ломаем)
// - Вход: $camp_id (ID кампании трекера), $source_camp (ID кампании источника/Clickadilla)
// - Токен: из env CLICKADILLA_TOKEN, при отсутствии — используем дефолт из ТЗ
// - Читаем ROI по пабам из БД трекера (лучшее усилие), fallback: GET/POST bad_pubs
// - Для ROI<0 — отправляем в API Clickadilla на блокировку в рамках кампании $source_camp

if (php_sapi_name() !== 'cli') {
    header('Content-Type: text/html; charset=utf-8');
}

// Возможное окружение
$auto_path = __DIR__ . '/auto.php';
if (file_exists($auto_path)) {
    require_once $auto_path; // не меняем подключения, если уже есть — используем $conn
}

// Helpers
function h29($s){ return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function v29($a,$k,$d=null){ return isset($a[$k]) ? $a[$k] : $d; }
function dt29($ts=null){ if(!$ts)$ts=time(); return date('Y-m-d H:i:s',$ts); }

// Параметры
$camp_id = isset($camp_id) ? (int)$camp_id : (int)v29($_GET,'camp_id', v29($_POST,'camp_id', v29($_GET,'cmpid', v29($_POST,'cmpid', 0))));
$source_camp = isset($source_camp) ? (int)$source_camp : (int)v29($_GET,'source_camp', v29($_POST,'source_camp', 0));

// Временной диапазон (по умолчанию — последние 24 часа)
$from = trim((string)v29($_GET,'from', v29($_POST,'from','')));
$to   = trim((string)v29($_GET,'to',   v29($_POST,'to','')));
if ($from==='') $from = date('Y-m-d H:i:s', time()-86400);
if ($to==='')   $to   = date('Y-m-d H:i:s');

// Порог
$min_clicks = (int)v29($_GET,'min_clicks', v29($_POST,'min_clicks', 1));
if ($min_clicks < 1) $min_clicks = 1;

// Токен Clickadilla
$CLICKADILLA_TOKEN = getenv('CLICKADILLA_TOKEN');
if (!$CLICKADILLA_TOKEN) {
    // fallback из ТЗ
    $CLICKADILLA_TOKEN = '<API_TOKEN>';
}

// Базовый URL Clickadilla (предположение по аналогии с другими SSP)
$CLICKADILLA_BASE = 'https://core.clickadilla.com/api/v1';

// Отладочный вывод по требованию ТЗ
echo 'Переменные окружения<br>';
echo '$camp_id=' . h29($camp_id) . '<br>'; // ИД кампании трекера
echo '$source_camp=' . h29($source_camp) . '<br>'; // ИД кампании источника

// Сбор ROI по пабам
$pubStats = []; // pubId => [clicks=>int, cost=>float, revenue=>float]

// Попытка прочитать из БД (наилучшее усилие, без изменения схемы)
if (isset($conn) && $conn instanceof mysqli) {
    // Кандидаты таблиц/представлений со стандартными именами полей
    // Ищем первую доступную
    $candidates = [
        // Универсальные отчёты (предпочтительны)
        ['table'=>'stats_publishers', 'pub'=>'publisher', 'camp'=>'camp_id', 'dt'=>'dt', 'clicks'=>'clicks', 'cost'=>'cost', 'rev'=>'revenue'],
        ['table'=>'stats_sources',    'pub'=>'pub',       'camp'=>'camp_id', 'dt'=>'dt', 'clicks'=>'clicks', 'cost'=>'cost', 'rev'=>'revenue'],
        ['table'=>'report_sources',   'pub'=>'pub',       'camp'=>'camp_id', 'dt'=>'date','clicks'=>'clicks','cost'=>'cost','rev'=>'revenue'],
        // Клики/конверсии (агрегация на лету)
        // clicks_table: camp_id, pub, cost, created_at
        // conv_table:   camp_id, pub, payout, created_at
        // Если есть обе — агрегируем
    ];

    $chosen = null;
    foreach ($candidates as $cand) {
        $tbl = $conn->real_escape_string($cand['table']);
        $res = $conn->query("SHOW TABLES LIKE '{$tbl}'");
        if ($res && $res->num_rows > 0) { $chosen = $cand; break; }
    }

    if ($chosen) {
        $t = $chosen['table']; $fPub=$chosen['pub']; $fCamp=$chosen['camp']; $fDt=$chosen['dt']; $fClicks=$chosen['clicks']; $fCost=$chosen['cost']; $fRev=$chosen['rev'];
        $campCond = $camp_id ? "AND `$fCamp`=".(int)$camp_id : "";
        $sql = "
            SELECT `$fPub` AS pub, SUM(`$fClicks`) AS clicks, SUM(`$fCost`) AS cost, SUM(`$fRev`) AS revenue
            FROM `$t`
            WHERE `$fDt` >= ? AND `$fDt` <= ? {$campCond}
            GROUP BY `$fPub`
        ";
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param('ss', $from, $to);
            if ($stmt->execute()) {
                $r = $stmt->get_result();
                while ($row = $r->fetch_assoc()) {
                    $pub = (string)$row['pub'];
                    if ($pub === '' || $pub === null) continue;
                    $pubStats[$pub] = [
                        'clicks'  => (int)$row['clicks'],
                        'cost'    => (float)$row['cost'],
                        'revenue' => (float)$row['revenue'],
                    ];
                }
            }
            $stmt->close();
        }
    } else {
        // Попытка агрегировать из сырых кликов/конверсий (наиболее частые имена)
        $hasClicks = $conn->query("SHOW TABLES LIKE 'clicks'");      $hasClicks = ($hasClicks && $hasClicks->num_rows>0);
        $hasConvs  = $conn->query("SHOW TABLES LIKE 'conversions'"); $hasConvs  = ($hasConvs && $hasConvs->num_rows>0);
        if ($hasClicks) {
            // clicks: camp_id, pub, cost, created_at
            $campCond = $camp_id ? "AND camp_id=".(int)$camp_id : "";
            $sqlC = "SELECT pub, COUNT(*) AS clicks, SUM(cost) AS cost FROM clicks WHERE created_at>=? AND created_at<=? {$campCond} GROUP BY pub";
            if ($stmt = $conn->prepare($sqlC)) {
                $stmt->bind_param('ss', $from, $to);
                if ($stmt->execute()) {
                    $r = $stmt->get_result();
                    while ($row = $r->fetch_assoc()) {
                        $pub = (string)$row['pub'];
                        if ($pub === '' || $pub === null) continue;
                        if (!isset($pubStats[$pub])) $pubStats[$pub] = ['clicks'=>0,'cost'=>0.0,'revenue'=>0.0];
                        $pubStats[$pub]['clicks'] += (int)$row['clicks'];
                        $pubStats[$pub]['cost']   += (float)$row['cost'];
                    }
                }
                $stmt->close();
            }
        }
        if ($hasConvs) {
            // conversions: camp_id, pub, payout, created_at
            $campCond = $camp_id ? "AND camp_id=".(int)$camp_id : "";
            $sqlV = "SELECT pub, SUM(payout) AS revenue FROM conversions WHERE created_at>=? AND created_at<=? {$campCond} GROUP BY pub";
            if ($stmt = $conn->prepare($sqlV)) {
                $stmt->bind_param('ss', $from, $to);
                if ($stmt->execute()) {
                    $r = $stmt->get_result();
                    while ($row = $r->fetch_assoc()) {
                        $pub = (string)$row['pub'];
                        if ($pub === '' || $pub === null) continue;
                        if (!isset($pubStats[$pub])) $pubStats[$pub] = ['clicks'=>0,'cost'=>0.0,'revenue'=>0.0];
                        $pubStats[$pub]['revenue'] += (float)$row['revenue'];
                    }
                }
                $stmt->close();
            }
        }
    }
}

// Fallback: переданные вручную плохие паблишеры (CSV), если БД не дала данных
$bad_pubs_input = trim((string)v29($_GET,'bad_pubs', v29($_POST,'bad_pubs','')));
if (empty($pubStats) && $bad_pubs_input!=='') {
    $list = array_filter(array_map('trim', explode(',', $bad_pubs_input)));
    foreach ($list as $pub) {
        if ($pub==='') continue;
        $pubStats[$pub] = ['clicks'=>0,'cost'=>1,'revenue'=>0]; // ROI = -100% (форсируем в чёрный список)
    }
}

// Отбор ROI < 0
$toBlacklist = [];
foreach ($pubStats as $pub => $st) {
    $clicks = (int)$st['clicks'];
    $cost = (float)$st['cost'];
    $rev = (float)$st['revenue'];
    if ($clicks < $min_clicks) continue; // мало данных
    if ($cost <= 0) continue; // нет затрат — не оцениваем
    $roi = ($rev - $cost) / $cost; // ROI
    if ($roi < 0) {
        $toBlacklist[] = (string)$pub;
    }
}

// Нечего отправлять
if ($source_camp <= 0) {
    echo 'Ошибка: не указан $source_camp (ID кампании Clickadilla).<br>';
    return;
}

if (count($toBlacklist) === 0) {
    echo 'Нет паблишеров с ROI < 0 по заданным условиям.<br>';
    return;
}

echo 'К отправке в блек-лист: ' . count($toBlacklist) . ' паблишеров<br>';

// HTTP helper с ретраями
function ca_http_request_29($method, $url, $token, $payloadArr = null, $timeout = 30) {
    $attempts = 3;
    $last = ['code'=>0,'body'=>null,'err'=>null,'info'=>null];
    for ($i=1; $i<=$attempts; $i++) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        $headers = [
            'accept: application/json',
            'Authorization: Bearer ' . $token,
        ];
        if ($payloadArr !== null) {
            $json = json_encode($payloadArr);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
            $headers[] = 'Content-Type: application/json';
            $headers[] = 'Content-Length: ' . strlen($json);
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $body = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $info = curl_getinfo($ch);
        curl_close($ch);
        $last = ['code'=>$code,'body'=>$body,'err'=>$err,'info'=>$info];
        if ($err) {
            echo 'HTTP ошибка попытка '.$i.': '.h29($err).'<br>';
        } elseif ($code >= 200 && $code < 300) {
            return $last;
        } elseif ($code == 429 || $code >= 500) {
            echo 'HTTP '.$code.' от Clickadilla, ретрай '.$i.'<br>';
        } else {
            // 4xx (кроме 429) — нет смысла ретраить
            break;
        }
        usleep(300000); // 0.3s между попытками
    }
    return $last;
}

// 1) Получаем текущие настройки кампании (для идемпотентности)
$campaignUrl = rtrim($CLICKADILLA_BASE, '/').'/campaigns/'.$source_camp;
$resp = ca_http_request_29('GET', $campaignUrl, $CLICKADILLA_TOKEN, null, 30);
$existingBlacklist = [];
if ($resp['code'] >= 200 && $resp['code'] < 300 && $resp['body']) {
    $json = json_decode($resp['body'], true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $data = isset($json['data']) ? $json['data'] : $json;
        if (isset($data['targets']['site_target'])) {
            $st = $data['targets']['site_target'];
            // Предположение: для BL accept=false и список site_ids
            if (isset($st['accept']) && $st['accept']===false && isset($st['site_ids']) && is_array($st['site_ids'])) {
                foreach ($st['site_ids'] as $sid) {
                    if ($sid === '' || $sid === null) continue;
                    $existingBlacklist[(string)$sid] = true;
                }
            }
        }
    } else {
        echo 'Предупреждение: не удалось распарсить JSON кампании Clickadilla (GET). Продолжаем с чистым списком.<br>';
    }
} else {
    echo 'Предупреждение: не удалось получить кампанию Clickadilla (GET '.$resp['code'].'). Продолжаем без чтения текущего BL.<br>';
}

// 2) Объединяем существующий BL с новыми кандидатами
foreach ($toBlacklist as $pid) { $existingBlacklist[(string)$pid] = true; }
$finalList = array_values(array_keys($existingBlacklist));
sort($finalList, SORT_NATURAL);

// 3) Отправляем PUT с обновленным target'ом (partial update)
$payload = [
    'targets' => [
        'site_target' => [
            // В интерпретации Clickadilla: accept=false => исключить указанные site_ids (blacklist)
            'accept'   => false,
            'site_ids' => $finalList,
        ],
    ],
];

// Если очень длинный список — попробуем по батчам (на случай лимитов API)
$batchSize = 500;
$batches = array_chunk($finalList, $batchSize);
$okAll = true;
$updatedCount = 0;
foreach ($batches as $idx => $batch) {
    $payload['targets']['site_target']['site_ids'] = $batch;
    $respPut = ca_http_request_29('PUT', $campaignUrl, $CLICKADILLA_TOKEN, $payload, 45);
    if ($respPut['code'] >= 200 && $respPut['code'] < 300) {
        $updatedCount += count($batch);
        echo 'Батч '.($idx+1).'/'.count($batches).': обновлен BL, сайтов: '.count($batch).'<br>';
    } else {
        $okAll = false;
        echo 'Ошибка обновления BL (PUT '.$respPut['code'].') в батче '.($idx+1).': ';
        $bodyShort = is_string($respPut['body']) ? substr($respPut['body'],0,300) : '';
        echo h29($bodyShort).'<br>';
        // При ошибке прекращаем, чтобы не получить частично несогласованные списки
        break;
    }
    usleep(250000); // пауза между батчами
}

if ($okAll) {
    echo 'Готово: в блек-лист кампании Clickadilla #'.h29($source_camp).' отправлено '.count($toBlacklist).' новых паблишеров. Итоговый размер BL (последний батч): '.h29($updatedCount).'<br>';
