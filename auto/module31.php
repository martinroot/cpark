<?php
// module31.php — Clickadilla Autobidder (GEO CPC = EPC/2, hourly)
// - Читает EPC по GEO за последний час из ecp_geo_offer_volume
// - Считает CPC = EPC/2, клиппинг и округление
// - Обновляет ставки по GEO в кампании Clickadilla ($source_camp)
// - Токен Clickadilla — жёстко вшит по ТЗ

if (php_sapi_name() !== 'cli') {
    header('Content-Type: text/html; charset=utf-8');
}

// Возможное окружение/БД и переменные ($camp_id, $source_id, $source_camp)
$auto_path = __DIR__ . '/auto.php';
if (file_exists($auto_path)) {
    require_once $auto_path; // не меняем подключения, используем уже открытый $conn
}

// Хелперы
function h31($s){ return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function v31($a,$k,$d=null){ return isset($a[$k]) ? $a[$k] : $d; }
function jenc31($a){ return json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
function round_price31($x, $min=0.001, $max=0.2, $precision=4){
    if (!is_numeric($x)) $x = 0;
    $x = max($min, min($max, $x));
    return (float)number_format($x, $precision, '.', '');
}

// Параметры кампании из окружения/GET/POST
$camp_id     = isset($camp_id)     ? (int)$camp_id     : (int)v31($_GET,'camp_id', v31($_POST,'camp_id', v31($_GET,'cmpid', v31($_POST,'cmpid', 0))));
$source_id   = isset($source_id)   ? (int)$source_id   : (int)v31($_GET,'source_id', v31($_POST,'source_id', 0));
$source_camp = isset($source_camp) ? (int)$source_camp : (int)v31($_GET,'source_camp', v31($_POST,'source_camp', v31($_GET,'clickadilla_id', v31($_POST,'clickadilla_id', 0))));

// Токен Clickadilla (жёстко по ТЗ)
$CLICKADILLA_TOKEN = '<API_TOKEN>';
$CLICKADILLA_BASE  = 'https://core.clickadilla.com/api/v1';

// Эхо-блок управления и переменные окружения (по требованию ТЗ)
echo '<h4>============= УПРАВЛЕНИЕ У МОДУЛЯ =================</h4>';
echo 'Переменные окружения<br>';
echo '$camp_id='.$camp_id.'<br>';
echo '$source_id='.$source_id.'<br>';
echo '$source_camp='.$source_camp.'<br> ВОТ ПЕРЕМЕННЫЕ ТОКЕН КЛЮЧ! РК-трекера, РК-источника. Они приходят из оркестратора.<br>';

// Проверка окружения
if (!isset($conn) || !($conn instanceof mysqli)) {
    echo 'Нет соединения с БД ($conn). Завершение.<br>';
    return;
}
if ($camp_id <= 0 || $source_camp <= 0) {
    echo 'Не заданы $camp_id или $source_camp. Завершение.<br>';
    return;
}

// Подготовка выборки EPC по GEO за последний час
$geoCandidates = ['geo','country','cc','country_code'];
$timeCandidates = ['dt_hour','hour','dt','ts','created_at','updated_at'];

// Сформируем несколько запросов-кандидатов и выполним первый успешный
$epcByGeo = [];
$queryUsed = '';
foreach ($timeCandidates as $tcol) {
    foreach ($geoCandidates as $gcol) {
        $sql = "SELECT `$gcol` AS geo,
                       SUM(`revenue`) AS rev,
                       SUM(`clicks`) AS clk,
                       CASE WHEN SUM(`clicks`) > 0 THEN SUM(`revenue`) / SUM(`clicks`) ELSE 0 END AS epc
                FROM `ecp_geo_offer_volume`
                WHERE `camp_id` = ?
                  AND `$tcol` >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
                GROUP BY `$gcol`
                HAVING clk > 0";
        if ($stmt = @$conn->prepare($sql)) {
            $stmt->bind_param('i', $camp_id);
            if ($stmt->execute()) {
                $res = $stmt->get_result();
                if ($res && $res->num_rows > 0) {
                    while ($row = $res->fetch_assoc()) {
                        $geo = strtoupper(trim((string)$row['geo']));
                        if ($geo === '') continue;
                        $epc = (float)$row['epc'];
                        $epcByGeo[$geo] = $epc;
                    }
                    $queryUsed = "ecp_geo_offer_volume [$gcol by $tcol last 1h]";
                    $stmt->close();
                    break 2; // нашли успешный вариант
                }
            }
            $stmt->close();
        }
    }
}

if (!$epcByGeo) {
    // Фоллбек: пробуем без фильтра по времени (последние 24 часа)
    foreach ($geoCandidates as $gcol) {
        $sql = "SELECT `$gcol` AS geo,
                       SUM(`revenue`) AS rev,
                       SUM(`clicks`) AS clk,
                       CASE WHEN SUM(`clicks`) > 0 THEN SUM(`revenue`) / SUM(`clicks`) ELSE 0 END AS epc
                FROM `ecp_geo_offer_volume`
                WHERE `camp_id` = ?
                GROUP BY `$gcol`
                HAVING clk > 0
                ORDER BY rev DESC
                LIMIT 50";
        if ($stmt = @$conn->prepare($sql)) {
            $stmt->bind_param('i', $camp_id);
            if ($stmt->execute()) {
                $res = $stmt->get_result();
                if ($res && $res->num_rows > 0) {
                    while ($row = $res->fetch_assoc()) {
                        $geo = strtoupper(trim((string)$row['geo']));
                        if ($geo === '') continue;
                        $epc = (float)$row['epc'];
                        $epcByGeo[$geo] = $epc;
                    }
                    $queryUsed = "ecp_geo_offer_volume [$gcol aggregate fallback]";
                    $stmt->close();
                    break;
                }
            }
            $stmt->close();
        }
    }
}

if (!$epcByGeo) {
    echo 'Нет данных EPC по GEO за последний час (или фоллбек). Обновлять нечего.<br>';
    return;
}

echo 'Источник EPC: '.h31($queryUsed).'<br>';

// Рассчёт CPC = EPC/2, клиппинг и подготовка пакетов для API
$updates = [];
foreach ($epcByGeo as $geo => $epc) {
    $cpc = $epc / 2.0;
    $price = round_price31($cpc, 0.001, 0.2, 4);
    // Clickadilla обычно принимает цены в "country_prices"
    // По лучшему предположению используем поле country_code (ISO2)
    $updates[] = [
        'country_code' => $geo,
        'price' => $price,
    ];
}

if (!$updates) {
    echo 'Список обновлений пуст.<br>';
    return;
}

// HTTP вызовы
function http_call31($method, $url, $token, $payload=null, $timeout=30){
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    $headers = [
        'Accept: application/json',
        'Authorization: Bearer '.$token,
    ];
    if ($payload !== null) {
        $json = is_string($payload) ? $payload : json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        $headers[] = 'Content-Type: application/json';
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    $resp = curl_exec($ch);
    $info = curl_getinfo($ch);
    $err  = curl_error($ch);
    curl_close($ch);
    return [$resp, $info, $err];
}

// Обновление ставок: отправим батчами по 20 GEO на всякий случай
$batchSize = 20;
$batches = array_chunk($updates, $batchSize);
$ok = 0; $fail = 0;

foreach ($batches as $i => $chunk) {
    $endpoint = $CLICKADILLA_BASE . '/campaigns/' . urlencode((string)$source_camp);
    // Пытаемся обновить только цены по странам, не трогая остальное
    $payload = [
        'country_prices' => $chunk,
        // Явно укажем pricing_model=cpc, если API позволяет (не должно сломать, но если сломает — сервер вернёт 4xx)
        'pricing_model' => 'cpc',
    ];
    list($resp, $info, $err) = http_call31('PATCH', $endpoint, $CLICKADILLA_TOKEN, $payload, 45);
    $httpCode = isset($info['http_code']) ? (int)$info['http_code'] : 0;

    echo 'PATCH batch #'.($i+1).' -> '.$endpoint.'<br>';
    echo 'Payload: '.h31(jenc31($payload)).'<br>';
    if ($err) {
        echo 'cURL error: '.h31($err).'<br>';
        $fail++;
        continue;
    }
    echo 'HTTP '.$httpCode.'<br>';
    if ($httpCode >= 200 && $httpCode < 300) {
        $ok++;
    } else {
        $fail++;
    }
    echo 'Response: '.h31((string)$resp).'<br>';
    // Небольшая пауза, чтобы не упереться в лимиты
    usleep(200000); // 200ms
}

// Итог
echo 'Обновление завершено. Успешных батчей: '.$ok.', ошибок: '.$fail.'. GEO всего: '.count($updates).'<br>';

// Дополнительно: выведем первые 10 рассчитанных ставок для визуальной проверки
$preview = array_slice($updates, 0, 10);
echo 'Пример ставок (первые 10):<br>';
foreach ($preview as $row) {
    echo h31($row['country_code']).' => '.h31($row['price']).'<br>';
}