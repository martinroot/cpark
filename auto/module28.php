<?php
// module28.php — MyBid Autobidder: updates CPC = EPC / 2 using last-60-min stats (campaign-level)
// Требуется активное окружение/БД из auto.php (не изменяем подключения/роутинг)
// Переменные от оркестратора: $camp_id, $source_id, $source_camp

if (php_sapi_name() !== 'cli') {
    header('Content-Type: text/html; charset=utf-8');
}

// Включаем окружение, если доступно
$auto_path = __DIR__ . '/auto.php';
if (file_exists($auto_path)) {
    require_once $auto_path;
}

// ЖЁСТКО: токен MyBid
$MYBID_TOKEN = '<API_TOKEN>';
$MYBID_BASE  = 'http://api.mybid.io/gateway/v1/api';

// Helpers
function h28($s){ return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function v28($a,$k,$d=''){ return isset($a[$k]) ? $a[$k] : $d; }

// Параметры кампании из оркестратора/GET/POST (не ломаем окружение)
$camp_id     = isset($camp_id)     ? (int)$camp_id     : (int)v28($_GET,'camp_id', v28($_POST,'camp_id', v28($_GET,'cmpid', v28($_POST,'cmpid', 0))));
$source_id   = isset($source_id)   ? (int)$source_id   : (int)v28($_GET,'source_id', v28($_POST,'source_id', 0));
$source_camp = isset($source_camp) ? (int)$source_camp : (int)v28($_GET,'source_camp', v28($_POST,'source_camp', v28($_GET,'mybid_id', v28($_POST,'mybid_id', 0))));

// Отладочный вывод (по требованию)
echo '<h4>============= УПРАВЛЕНИЕ У МОДУЛЯ 26 =================</h4>';
echo 'Переменные окружения<br>';
echo '$camp_id='.$camp_id.'<br>';
echo '$source_id='.$source_id.'<br>';
echo '$source_camp='.$source_camp.'<br> ВОТ ПЕРЕМЕННЫЕ ТОКЕН КЛЮЧ! РК-трекера, РК-источника. Они приходят из оркестратора выше.<br>';

if ($camp_id <= 0) {
    echo '<div style="color:#b00">Ошибка: не задан camp_id.</div>';
    return;
}

// HTTP-запрос к MyBid
function mybid_request_28($method, $endpoint, $token, $body = null, $timeout = 15) {
    $url = rtrim($GLOBALS['MYBID_BASE'] ?? $GLOBALS['MYBID_BASE'] = 'http://api.mybid.io/gateway/v1/api', '/') . '/' . ltrim($endpoint, '/');
    $method = strtoupper($method);
    $headers = [
        'X-Auth-Token: ' . $token,
        'Accept: application/json',
    ];
    $payload = null;
    if ($body !== null) {
        $payload = is_string($body) ? $body : json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $headers[] = 'Content-Type: application/json';
    }
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        if ($payload !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        $resp = curl_exec($ch);
        $errno = curl_errno($ch);
        $err   = curl_error($ch);
        $code  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($errno) {
            return ['ok'=>false,'http'=>$code,'error'=>"cURL error #$errno: $err",'json'=>null,'raw'=>$resp];
        }
        $json = json_decode($resp, true);
        return ['ok'=>($code>=200 && $code<300),'http'=>$code,'error'=>null,'json'=>$json,'raw'=>$resp];
    } else {
        $opts = [
            'http' => [
                'method' => $method,
                'timeout' => $timeout,
                'header' => implode("\r\n", $headers) . "\r\n",
                'content' => $payload ?? '',
            ]
        ];
        $context = stream_context_create($opts);
        $resp = @file_get_contents($url, false, $context);
        $code = 0;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $h) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) { $code = (int)$m[1]; break; }
            }
        }
        $json = json_decode($resp, true);
        return ['ok'=>($code>=200 && $code<300),'http'=>$code,'error'=>null,'json'=>$json,'raw'=>$resp];
    }
}

// Получаем статистику за последний час по кампании
$to_ts   = time();
$from_ts = $to_ts - 3600;
$date_from = date('Y-m-d H:i:s', $from_ts);
$date_to   = date('Y-m-d H:i:s', $to_ts);

$stat_body = [
    'campaigns' => [$camp_id],
    // Оставляем остальные фильтры пустыми для суммарной статистики
    'date_from' => $date_from,
    'date_to'   => $date_to,
    'group_by'  => 'campaign'
];

$stat = mybid_request_28('POST', 'statistic', $MYBID_TOKEN, $stat_body);
if (!$stat['ok']) {
    echo '<div style="color:#b00">Ошибка API статистики (HTTP '.$stat['http'].'):</div>';
    echo '<pre>'.h28($stat['raw']).'</pre>';
    return;
}
$data = isset($stat['json']['data']) ? $stat['json']['data'] : null;
if ($data === null) {
    echo '<div style="color:#b00">Пустой ответ статистики (data=null)</div>';
    echo '<pre>'.h28($stat['raw']).'</pre>';
    return;
}

// Универсальная агрегация кликов и выручки (EPC): пытаемся найти поля
$clicks = 0.0;
$revenue = 0.0;

// Если data — массив групп по кампании
if (is_array($data) && (isset($data[0]) || empty($data))) {
    foreach ($data as $row) {
        // возможные ключи
        $c = 0.0;
        foreach (['clicks','Clicks','total_clicks'] as $ck) {
            if (isset($row[$ck])) { $c = (float)$row[$ck]; break; }
        }
        $r = 0.0;
        foreach (['revenue','income','profit','conv_revenue','conversion_revenue','Conversions_revenue'] as $rk) {
            if (isset($row[$rk])) { $r = (float)$row[$rk]; break; }
        }
        $clicks  += $c;
        $revenue += $r;
    }
} elseif (is_array($data)) {
    // data — объект-словарь
    foreach (['clicks','Clicks','total_clicks'] as $ck) {
        if (isset($data[$ck])) { $clicks = (float)$data[$ck]; break; }
    }
    foreach (['revenue','income','profit','conv_revenue','conversion_revenue','Conversions_revenue'] as $rk) {
        if (isset($data[$rk])) { $revenue = (float)$data[$rk]; break; }
    }
}

echo 'Статистика (последние 60 мин): clicks='.h28($clicks).', revenue='.h28($revenue).'<br>';

if ($clicks <= 0) {
    echo '<div style="color:#c60">Кликов за последний час нет. Ставка не обновлена.</div>';
    return;
}

$epc = $revenue / $clicks;
$new_cpc = $epc / 2.0;
// Безопасное округление до 6 знаков
$new_cpc = max(0.0, round($new_cpc, 6));

echo 'Расчет: EPC='.h28(round($epc,6)).' => CPC = EPC/2 = '.h28($new_cpc).'<br>';

// Обновление ставки кампании
// Предполагаемый эндпоинт обновления частичных полей кампании (PUT /campaign/:id)
$update_body = ['bid' => $new_cpc];
$upd = mybid_request_28('PUT', 'campaign/'.$camp_id, $MYBID_TOKEN, $update_body);

if (!$upd['ok']) {
    echo '<div style="color:#b00">Ошибка обновления ставки (HTTP '.$upd['http'].'):</div>';
    echo '<pre>'.h28($upd['raw']).'</pre>';
    return;
}

$upd_json = is_array($upd['json']) ? $upd['json'] : [];
$code = isset($upd_json['code']) ? (int)$upd_json['code'] : $upd['http'];
if ($code !== 200) {
    echo '<div style="color:#c60">Ответ API при обновлении: code='.$code.' msg='.h28(v28($upd_json,'message','')).'</div>';
} else {
