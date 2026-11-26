<?php
// module30.php — Clickadu Autobidder
// Цель: почасовой апдейт ставок CPC по GEO: CPC = EPC / 2
// Источник EPC: таблица ecp_geo_offer_volume (по последнему часу)
// Токен Clickadu — хардкод из ТЗ (ниже). Никаких внешних зависимостей, используем окружение/БД из auto.php, если доступно.

if (php_sapi_name() !== 'cli') {
    header('Content-Type: text/html; charset=utf-8');
}

// Возможное окружение (БД/роутинг)
$auto_path = __DIR__ . '/auto.php';
if (file_exists($auto_path)) {
    require_once $auto_path; // не меняем подключение, используем уже открытый $conn
}

// Хелперы
function h30($s){ return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function v30($a,$k,$d=null){ return isset($a[$k]) ? $a[$k] : $d; }
function jenc30($a){ return json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }

// Параметры кампании из оркестратора/GET/POST
$camp_id     = isset($camp_id)     ? (int)$camp_id     : (int)v30($_GET,'camp_id', v30($_POST,'camp_id', v30($_GET,'cmpid', v30($_POST,'cmpid', 0))));
$source_id   = isset($source_id)   ? (int)$source_id   : (int)v30($_GET,'source_id', v30($_POST,'source_id', 0));
$source_camp = isset($source_camp) ? (int)$source_camp : (int)v30($_GET,'source_camp', v30($_POST,'source_camp', 0));

// Жестко заданный токен Clickadu из ТЗ
$CLICKADU_TOKEN = '<API_TOKEN>';
$CLICKADU_BASE  = 'https://ssp.clickadu.com';

// Эхо-блок управления (как просили в ТЗ)
echo '<h4>============= УПРАВЛЕНИЕ У МОДУЛЯ =================</h4>';
echo 'Переменные окружения<br>';
echo '$camp_id='.$camp_id.'<br>';
echo '$source_id='.$source_id.'<br>';
echo '$source_camp='.$source_camp.'<br> ВОТ ПЕРЕМЕННЫЕ ТОКЕН КЛЮЧ! РК-трекера, РК-источника. Они приходят из оркестратора<br>';

// Проверки
if (!$camp_id) {
    echo 'Ошибка: не задан $camp_id (ID кампании трекера).<br>';
}
if (!$source_camp) {
    echo 'Ошибка: не задан $source_camp (ID кампании Clickadu). Без него ставки не обновить.<br>';
}
if (!$camp_id || !$source_camp) {
    return;
}

// Проверка соединения с БД
if (!isset($conn) || !$conn) {
    echo 'Ошибка: нет соединения с БД ($conn). Убедитесь, что auto.php подключен и поднял коннект.<br>';
    return;
}

// Определяем структуру таблицы ecp_geo_offer_volume динамически
function table_columns_30($conn, $table){
    $cols = [];
    if ($conn instanceof mysqli) {
        if ($res = $conn->query("SHOW COLUMNS FROM `{$conn->real_escape_string($table)}`")) {
            while ($row = $res->fetch_assoc()) {
                $cols[] = $row['Field'];
            }
            $res->free();
        }
    } else if ($conn instanceof PDO) {
        try {
            $stmt = $conn->query("SHOW COLUMNS FROM `{$table}`");
            $cols = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN, 0) : [];
        } catch (Exception $e) {}
    }
    return $cols;
}

function pick_col_30($cols, $candidates, $default=null){
    foreach ($candidates as $c) {
        if (in_array($c, $cols, true)) return $c;
    }
    return $default;
}

// Получаем EPC по GEO за последний час из ecp_geo_offer_volume
function get_epc_by_geo_last_hour_30($conn, $camp_id){
    $table = 'ecp_geo_offer_volume';
    $cols = table_columns_30($conn, $table);
    if (!$cols) {
        echo 'Ошибка: не удалось прочитать структуру таблицы ecp_geo_offer_volume.<br>';
        return [];
    }
    $col_geo    = pick_col_30($cols, ['country','geo','country_code','cc']);
    $col_rev    = pick_col_30($cols, ['revenue','rev','income','payout','profit']); // предпочтительно revenue
    $col_clicks = pick_col_30($cols, ['clicks','clk','click']);
    $col_ts     = pick_col_30($cols, ['created_at','ts','dt','date','hour','hour_ts','updated_at']);
    $col_camp   = pick_col_30($cols, ['camp_id','campaign_id','cmpid','tracker_campaign_id']);

    if (!$col_geo || !$col_rev || !$col_clicks || !$col_camp) {
        echo 'Ошибка: в таблице ecp_geo_offer_volume отсутствуют необходимые поля (geo/revenue/clicks/camp_id).<br>';
        return [];
    }

    $where_time = '';
    if ($col_ts) {
        $where_time = " AND `$col_ts` >= (NOW() - INTERVAL 1 HOUR) ";
    } else {
        echo 'Внимание: в таблице нет явного time-stamp поля — используем все доступные данные (без фильтра последнего часа).<br>';
    }

    $sql = "SELECT `$col_geo` AS geo, SUM(`$col_rev`) AS rev, SUM(`$col_clicks`) AS clicks
            FROM `$table`
            WHERE `$col_camp` = ? {$where_time}
            GROUP BY `$col_geo`";

    $rows = [];
    if ($conn instanceof mysqli) {
        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param('i', $camp_id);
            if ($stmt->execute()) {
                $res = $stmt->get_result();
                while ($r = $res->fetch_assoc()) {
                    $rows[] = $r;
                }
            } else {
                echo 'SQL ошибка (mysqli execute): '.h30($stmt->error).'<br>';
            }
            $stmt->close();
        } else {
            echo 'SQL ошибка (mysqli prepare): '.h30($conn->error).'<br>';
        }
    } else if ($conn instanceof PDO) {
        try {
            $stmt = $conn->prepare($sql);
            $stmt->execute([$camp_id]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            echo 'SQL ошибка (PDO): '.h30($e->getMessage()).'<br>';
        }
    } else {
        echo 'Неизвестный тип коннекта $conn — ожидается mysqli или PDO.<br>';
        return [];
    }

    $epc = [];
    foreach ($rows as $r) {
        $geo = strtoupper(trim((string)v30($r,'geo','')));
        $rev = (float)v30($r,'rev',0);
        $clk = (float)v30($r,'clicks',0);
        if ($geo === '' || $clk <= 0) continue;
        $epc[$geo] = $rev / $clk;
    }
    return $epc;
}

// Обновление ставок по GEO в Clickadu: PUT /api/v2/campaigns/{campaignId}/  с полем "rates"
function clickadu_put_rates_30($base, $token, $campaign_id, $rates){
    $url = rtrim($base,'/').'/api/v2/campaigns/'.rawurlencode((string)$campaign_id).'/';
    $payload = ['rates' => []];
    foreach ($rates as $geo => $amount) {
        $payload['rates'][] = [
            'amount'  => round((float)$amount, 6),
            'country' => [strtolower($geo)]
        ];
    }
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
    curl_setopt($ch, CURLOPT_POSTFIELDS, jenc30($payload));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLINFO_HEADER_OUT, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'accept: application/json',
        'Authorization: Bearer '.$token,
        'Content-Type: application/json'
    ]);
    $resp = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    $hdr  = curl_getinfo($ch, CURLINFO_HEADER_OUT);
    curl_close($ch);
    return ['http'=>$http,'resp'=>$resp,'err'=>$err,'hdr'=>$hdr,'payload'=>$payload];
}

// Основная логика: EPC -> CPC/2 -> PUT в Clickadu
$epc_by_geo = get_epc_by_geo_last_hour_30($conn, $camp_id);
if (!$epc_by_geo) {
    echo 'Нет данных EPC за последний час по данному camp_id — ставок для обновления не найдено.<br>';
    return;
}

// Фильтруем и готовим ставки CPC = EPC / 2
$rates_to_update = [];
foreach ($epc_by_geo as $geo => $epc) {
    if ($epc <= 0) continue;
    $cpc = $epc / 2.0;
    // Защиты от экстримов (мягкие границы)
    if ($cpc < 0.00001) $cpc = 0.00001;
    if ($cpc > 10) $cpc = 10; // safety cap
    $rates_to_update[$geo] = $cpc;
}

if (!$rates_to_update) {
