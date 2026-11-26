<?php
// module27.php — Clickadu: автозанесение пабов (zones) в блек-лист при ROI < 0
// ВАЖНО:
// - Используем уже открытый коннект $conn из auto.php, ничего лишнего не подключаем.
// - camp_id — ID кампании трекера; source_camp — ID кампании источника (Clickadu).
// - Токен берем из окружения CLICKADU_TOKEN, если нет — используем дефолт из ТЗ (не логируем).
// - MVP без классов, с простыми echo-логами.

if (php_sapi_name() !== 'cli') {
    header('Content-Type: text/html; charset=utf-8');
}

// Утилиты
function h27($s){ return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function val27($arr,$k,$def=null){ return isset($arr[$k]) ? $arr[$k] : $def; }
function dt27($ts){ return date('Y-m-d H:i:s', $ts); }

// Параметры
$camp_id = 0;
if (isset($_GET['camp_id'])) $camp_id = (int)$_GET['camp_id'];
if (!$camp_id && isset($_POST['camp_id'])) $camp_id = (int)$_POST['camp_id'];
if (!$camp_id && isset($_GET['cmpid'])) $camp_id = (int)$_GET['cmpid'];
if (!$camp_id && isset($_POST['cmpid'])) $camp_id = (int)$_POST['cmpid'];

$source_camp = 0; // Clickadu campaign ID
if (isset($_GET['source_camp'])) $source_camp = (int)$_GET['source_camp'];
if (!$source_camp && isset($_POST['source_camp'])) $source_camp = (int)$_POST['source_camp'];

$from = trim((string)val27($_GET,'from',''));
if (!$from) $from = trim((string)val27($_POST,'from',''));
$to = trim((string)val27($_GET,'to',''));
if (!$to) $to = trim((string)val27($_POST,'to',''));

// Диапазон по умолчанию — последние 3 полных дня
if (!$from || !$to) {
    $to = date('Y-m-d');
    $from = date('Y-m-d', strtotime('-3 days'));
}

$min_clicks = (int)val27($_GET,'min_clicks',0);
if (!$min_clicks) $min_clicks = (int)val27($_POST,'min_clicks',0);
if ($min_clicks < 0) $min_clicks = 0;

// Токен Clickadu из ENV, иначе — дефолт из ТЗ (не логируем)
$clickadu_token = getenv('CLICKADU_TOKEN');
if (!$clickadu_token) {
    $clickadu_token = '<API_TOKEN>';
}
$clickadu_api_base = 'https://ssp.clickadu.com';

// Выводим обязательные переменные окружения
echo 'Переменные окружения<br>';
echo '$camp_id=' . h27($camp_id) . '<br>';
echo '$source_camp=' . h27($source_camp) . '<br>';
echo 'from=' . h27($from) . ' to=' . h27($to) . '<br>';
if ($min_clicks) echo 'min_clicks=' . h27($min_clicks) . '<br>';

// Безопасные хелперы БД (не фаталим на ошибках)
function db27_has_table($conn, $table) {
    if (!$conn) return false;
    $table = str_replace('`','',$table);
    $sql = "SHOW TABLES LIKE '" . mysqli_real_escape_string($conn, $table) . "'";
    if (!$res = @mysqli_query($conn, $sql)) return false;
    $ok = (mysqli_num_rows($res) > 0);
    @mysqli_free_result($res);
    return $ok;
}
function db27_has_column($conn, $table, $col) {
    if (!$conn) return false;
    $table = str_replace('`','',$table);
    $col = str_replace('`','',$col);
    $sql = "SHOW COLUMNS FROM `" . $table . "` LIKE '" . mysqli_real_escape_string($conn, $col) . "'";
    if (!$res = @mysqli_query($conn, $sql)) return false;
    $ok = (mysqli_num_rows($res) > 0);
    @mysqli_free_result($res);
    return $ok;
}

// Пытаемся собрать статистику по пабам из БД: cost, revenue
// Сценарий: ищем известные схемы таблиц. Минимум — не падать, максимум — получить ROI.
$pub_stats = []; // pub_id => ['clicks'=>int,'cost'=>float,'revenue'=>float]

// Функция аккумулирования
function acc27(&$arr, $pub, $clicks, $cost, $rev) {
    if ($pub === '' || $pub === null) return;
    $key = (string)$pub;
    if (!isset($arr[$key])) $arr[$key] = ['clicks'=>0,'cost'=>0.0,'revenue'=>0.0];
    $arr[$key]['clicks'] += (int)$clicks;
    $arr[$key]['cost'] += (float)$cost;
    $arr[$key]['revenue'] += (float)$rev;
}

// Попытка 1: агрегированная таблица stats_by_pub (гипотетическая)
if (isset($conn) && $conn && db27_has_table($conn, 'stats_by_pub')) {
    // Ожидаемые поля: camp_id, source_camp, pub_id, clicks, cost, revenue, date
    $where = "WHERE date >= '" . mysqli_real_escape_string($conn, $from) . "' AND date <= '" . mysqli_real_escape_string($conn, $to) . "'";
    if ($camp_id) $where .= " AND camp_id=" . (int)$camp_id;
    if ($source_camp) $where .= " AND source_camp=" . (int)$source_camp;
    $sql = "SELECT pub_id, SUM(clicks) c, SUM(cost) cost, SUM(revenue) rev FROM stats_by_pub $where GROUP BY pub_id";
    if ($res = @mysqli_query($conn, $sql)) {
        while ($r = @mysqli_fetch_assoc($res)) {
            acc27($pub_stats, $r['pub_id'], $r['c'], $r['cost'], $r['rev']);
        }
        @mysqli_free_result($res);
    }
}

// Попытка 2: производные из clicks/conversions
if (isset($conn) && $conn && empty($pub_stats)) {
    // Пытаемся определить таблицы и колонки
    $clicks_tbls = ['clicks','s_clicks','track_clicks'];
    $convs_tbls  = ['conversions','s_conversions','track_conversions','postback'];
    $pub_cols    = ['pub_id','sub1','sub_id','zone','source','site','placement','token1','source_pub','zone_id'];
    $cost_cols   = ['cost','cpc','click_cost'];
    $rev_cols    = ['revenue','payout','pay','profit','amount'];
    $dt_cols     = ['date','dt','ts','created_at','time'];
    $camp_cols   = ['camp_id','campaign_id','cmpid'];
    $src_camp_cols = ['source_camp','source_campaign','src_campaign_id','campaign_source_id'];

    $found_clicks = null;
    foreach ($clicks_tbls as $t) { if (db27_has_table($conn, $t)) { $found_clicks = $t; break; } }
    $found_convs = null;
    foreach ($convs_tbls as $t) { if (db27_has_table($conn, $t)) { $found_convs = $t; break; } }

    $c_pub = $c_cost = $c_dt = $c_camp = $c_srcamp = null;
    if ($found_clicks) {
        foreach ($pub_cols as $c) if (db27_has_column($conn, $found_clicks, $c)) { $c_pub = $c_pub ?: $c; }
        foreach ($cost_cols as $c) if (db27_has_column($conn, $found_clicks, $c)) { $c_cost = $c_cost ?: $c; }
        foreach ($dt_cols as $c) if (db27_has_column($conn, $found_clicks, $c)) { $c_dt = $c_dt ?: $c; }
        foreach ($camp_cols as $c) if (db27_has_column($conn, $found_clicks, $c)) { $c_camp = $c_camp ?: $c; }
        foreach ($src_camp_cols as $c) if (db27_has_column($conn, $found_clicks, $c)) { $c_srcamp = $c_srcamp ?: $c; }
    }

    $v_pub2 = $v_rev = $v_dt = $v_camp = $v_srcamp = null;
    if ($found_convs) {
        foreach ($pub_cols as $c) if (db27_has_column($conn, $found_convs, $c)) { $v_pub2 = $v_pub2 ?: $c; }
        foreach ($rev_cols as $c) if (db27_has_column($conn, $found_convs, $c)) { $v_rev = $v_rev ?: $c; }
        foreach ($dt_cols as $c) if (db27_has_column($conn, $found_convs, $c)) { $v_dt = $v_dt ?: $c; }
        foreach ($camp_cols as $c) if (db27_has_column($conn, $found_convs, $c)) { $v_camp = $v_camp ?: $c; }
        foreach ($src_camp_cols as $c) if (db27_has_column($conn, $found_convs, $c)) { $v_srcamp = $v_srcamp ?: $c; }
    }

    // Клики/косты
    if ($found_clicks && $c_pub && $c_dt) {
        $where = "WHERE DATE($c_dt) >= '" . mysqli_real_escape_string($conn, $from) . "' AND DATE($c_dt) <= '" . mysqli_real_escape_string($conn, $to) . "'";
        if ($camp_id && $c_camp)    $where .= " AND $c_camp=" . (int)$camp_id;
        if ($source_camp && $c_srcamp) $where .= " AND $c_srcamp=" . (int)$source_camp;
        $cost_expr = $c_cost ? "SUM($c_cost)" : "0";
        $sqlC = "SELECT $c_pub pub, COUNT(*) clicks, $cost_expr cost FROM `$found_clicks` $where GROUP BY $c_pub";
        if ($resC = @mysqli_query($conn, $sqlC)) {
            while ($r = @mysqli_fetch_assoc($resC)) {
                acc27($pub_stats, $r['pub'], $r['clicks'], $r['cost'], 0);
            }
            @mysqli_free_result($resC);
        }
    }
    // Конверсии/доход
    if ($found_convs && $v_pub2 && $v_dt && $v_rev) {
        $where = "WHERE DATE($v_dt) >= '" . mysqli_real_escape_string($conn, $from) . "' AND DATE($v_dt) <= '" . mysqli_real_escape_string($conn, $to) . "'";
        if ($camp_id && $v_camp)    $where .= " AND $v_camp=" . (int)$camp_id;
        if ($source_camp && $v_srcamp) $where .= " AND $v_srcamp=" . (int)$source_camp;
        $sqlV = "SELECT $v_pub2 pub, SUM($v_rev) revenue, COUNT(*) convs FROM `$found_convs` $where GROUP BY $v_pub2";
        if ($resV = @mysqli_query($conn, $sqlV)) {
            while ($r = @mysqli_fetch_assoc($resV)) {
                acc27($pub_stats, $r['pub'], 0, 0, $r['revenue']);
            }
            @mysqli_free_result($resV);
        }
    }
}

// Фильтр по min_clicks
if ($min_clicks > 0 && !empty($pub_stats)) {
    foreach ($pub_stats as $k => $v) {
        if ((int)$v['clicks'] <= $min_clicks) unset($pub_stats[$k]);
    }
}

// Подготовка списка ROI<0
$to_blacklist = []; // список zone ids strings
$calc_rows = 0;
foreach ($pub_stats as $pub => $row) {
    $cost = (float)$row['cost'];
    $rev  = (float)$row['revenue'];
    $clicks = (int)$row['clicks'];
    if ($cost <= 0) { $calc_rows++; continue; } // ROI не определим (нет затрат)
    $roi = ($rev - $cost) / $cost * 100.0;
    if ($roi < 0) {
        $to_blacklist[] = (string)$pub;
    }
    $calc_rows++;
}

echo 'Найдено пабов (после фильтров): ' . h27(count($pub_stats)) . '<br>';
echo 'К расчету ROI допущено: ' . h27($calc_rows) . '<br>';
echo 'К добавлению в blacklist (ROI<0): ' . h27(count($to_blacklist)) . '<br>';
if (!empty($to_blacklist)) {
    $preview = array_slice($to_blacklist, 0, 20);
    echo 'Пример пабов: ' . h27(implode(', ', $preview)) . (count($to_blacklist) > 20 ? ' ...' : '') . '<br>';
}

// Нечего отправлять — выходим
if (empty($to_blacklist)) {
    echo 'Нет пабов для добавления в blacklist. Завершено.<br>';
    return;
}

// Проверка наличия source_camp
if (!$source_camp) {
    echo 'Не указан source_camp (ID кампании Clickadu). Пропускаем API вызов.<br>';
    return;
}

// Хелпер HTTP
function http27($method, $url, $token, $bodyArr = null, $timeout = 30) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    $headers = [
        'Accept: application/json',
        'Authorization: Bearer ' . $token,
    ];
    if ($bodyArr !== null) {
        $payload = json_encode($bodyArr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code'=>$code,'error'=>$err,'body'=>$resp];
}

// 1) Получаем текущие настройки кампании (чтобы аккуратно смержить таргетинг)
$get_url = $clickadu_api_base . '/api/v2/campaigns/' . (int)$source_camp . '/';
$resp1 = http27('GET', $get_url, $clickadu_token, null, 30);
if ($resp1['error']) {
    echo 'Ошибка сети при GET кампании: ' . h27($resp1['error']) . '<br>';
}

$campaign_json = null;
if ($resp1['code'] >= 200 && $resp1['code'] < 300) {
    $campaign_json = json_decode($resp1['body'], true);
}

// Извлекаем уже исключенные зоны, чтобы не дублировать
$existing_black = [];
if (is_array($campaign_json)) {
    // Пытаемся найти структуру targeting.zone.list + isExcluded
    if (isset($campaign_json['targeting']) && is_array($campaign_json['targeting'])) {
        $t = $campaign_json['targeting'];
        // На некоторых версиях API 'zone' => ['list'=>[], 'isExcluded'=>true]
        if (isset($t['zone']) && is_array($t['zone']) && !empty($t['zone']['list']) && !empty($t['zone']['isExcluded'])) {
            foreach ($t['zone']['list'] as $z) { $existing_black[(string)$z] = true; }
        }
        // Альтернативная структура: targeting => ['list'=>['zone:123','zone:456'], 'isExcluded'=>true]
        if (isset($t['list']) && is_array($t['list']) && !empty($t['isExcluded'])) {
            foreach ($t['list'] as $itm) {
                if (is_string($itm) && strpos($itm, 'zone:') === 0) {
                    $zid = substr($itm, 5);
                    if ($zid !== '') $existing_black[(string)$zid] = true;
                }
            }
        }
    }
}

// Мержим
foreach ($to_blacklist as $z) { $existing_black[(string)$z] = true; }
$final_zones = array_values(array_keys($existing_black));

// Готовим полезную нагрузку PUT. Стараемся использовать формат zone.list + isExcluded
$payload = [
    'id' => (int)$source_camp,
    'targeting' => [
        'zone' => [
            'list' => $final_zones,
            'isExcluded' => true
        ]
    ]
];

// 2) Отправляем PUT c ретраями
$put_url = $clickadu_api_base . '/api/v2/campaigns/' . (int)$source_camp . '/';
$max_try = 3;
$ok = false;
$last_err = '';
$last_code = 0;
$last_body = '';
for ($i=1; $i<=$max_try; $i++) {
    $resp2 = http27('PUT', $put_url, $clickadu_token, $payload, 40);
    $last_code = (int)$resp2['code'];
    $last_body = (string)$resp2['body'];
    if ($resp2['error']) {
        $last_err = $resp2['error'];
        echo 'Попытка ' . $i . '/' . $max_try . ': ошибка сети при PUT — ' . h27($resp2['error']) . '<br>';
        usleep(250000 * $i);
        continue;
    }
