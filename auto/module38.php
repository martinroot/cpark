<?php
// module38.php — MyBid: аналитика по паблишерам и автоматическое добавление в black_list через API
// Основа: module23.php (логика отбора), module26.php (PUT black_list в MyBid)
// Использует: MyBidApi (для GET/POST), прямой curl для PUT

// === Конфиг ===
$MYBID_TOKEN = '<API_TOKEN>';
$MYBID_API   = 'http://api.mybid.io/gateway/v1/api';

// === Входные параметры ===
$date_from = $_GET['from'] ?? $_POST['from'] ?? date('Y-m-d', strtotime("-90 day")) . ' 00:00:00';
$date_to   = $_GET['to']   ?? $_POST['to']   ?? date('Y-m-d') . ' 23:59:00';

echo '<h3>Модуль 38 — MyBid: ROI-анализ и авто-блеклист</h3>';
echo '<div>camp_id=<b>'.$camp_id.'</b>; source_id=<b>'.$source_id.'</b>; source_camp=<b>'.$source_camp.'</b></div>';
echo '<div>Диапазон: <b>'.$date_from.'</b> — <b>'.$date_to.'</b></div>';

// === SQL: аналитика по паблишерам (token1) ===
$where_extra = '';
if ($source_id > 0) $where_extra .= ' AND source_id = '.(int)$source_id.' ';

$query = "
SELECT token1, COUNT(*) as click_count, 
       SUM(CASE WHEN `lead`=1 THEN 1 ELSE 0 END) as lead_sum, 
       SUM(CASE WHEN lp_view=1 THEN 1 ELSE 0 END) as lp_view_sum, 
       SUM(cpc) as cost_sum, 
       SUM(rev) as rev_sum
FROM click
WHERE click_time >= '{$date_from}'
  AND click_time <= '{$date_to}'
  AND camp_id = '{$camp_id}'
  AND token1 IS NOT NULL AND token1 <> ''
  {$where_extra}
GROUP BY token1
HAVING click_count > 10
ORDER BY click_count DESC
";

$result = $conn->query($query);
if (!$result) {
    echo '<div style="color:#b00">SQL error: '.htmlspecialchars($conn->error).'</div><pre>'.htmlspecialchars($query).'</pre>';
    exit;
}

$rows          = [];
$bl_tokens     = [];
$amnesty_tokens = []; // токены, которые нужно амнистировать (ROI > 0)

while ($r = $result->fetch_assoc()) {
    $cost = (float)$r['cost_sum'];
    $rev  = (float)$r['rev_sum'];

    $roi = ($cost > 0 && $rev > 0)
        ? round((($rev - $cost) / $cost) * 100, 1)
        : -100;

    // Амнистия для пабов с ROI > 0
    if ($roi > 0) {
        $amnesty_tokens[] = $r['token1'];

        $query_bl = 'SELECT * FROM `black_list_ts` WHERE `pub_name` = "'.$conn->real_escape_string($r['token1']).'" AND `camp_id`="'.$camp_id.'"';
        $result_bl = $conn->query($query_bl);
        if ($result_bl && $result_bl->num_rows > 0) {
            while ($line_bl = $result_bl->fetch_assoc()) {
                // чистим локальный BL
                $query2 = 'DELETE FROM `black_list_ts` WHERE id='.(int)$line_bl['id'];
                $conn->query($query2);
            }
        }
    } elseif ($r['click_count'] > 10 && $roi < -10) {
        // Критерий для блека: много кликов и плохой ROI
        $bl_tokens[] = $r['token1'];
    }

    $r['roi'] = $roi;
    $rows[]   = $r;
}

// === Получаем текущий black_list из MyBid (curl GET) ===
$black_before = [];
if ($source_camp > 0) {
    $ch = curl_init();
    $headers = [
        'X-Auth-Token: '.$MYBID_TOKEN,
        'Accept: application/json'
    ];
    curl_setopt($ch, CURLOPT_URL, $MYBID_API.'/campaign/'.$source_camp);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $resp = curl_exec($ch);
    curl_close($ch);

    $json = json_decode($resp, true);

    if (is_array($json['data']['black_list'] ?? null)) {
        $black_before = array_values(array_unique(array_map('strval', $json['data']['black_list'])));
    } elseif (is_string($json['data']['black_list'] ?? null)) {
        foreach (explode(',', $json['data']['black_list']) as $v) {
            $v = trim($v);
            if ($v !== '') $black_before[] = (string)$v;
        }
        $black_before = array_values(array_unique($black_before));
    }
}

// === Убираем амнистированных пабов из текущего MyBid black_list ===
if (!empty($amnesty_tokens) && !empty($black_before)) {
    $black_before = array_values(array_diff($black_before, $amnesty_tokens));
}

// === Объединяем с новыми BL-токенами ===
$bl_tokens = array_values(array_unique(array_merge($black_before, $bl_tokens)));

// === Проверяем уникальность и сохраняем только новые токены в БД ===
$new_bl_tokens = [];
if ($camp_id > 0 && !empty($bl_tokens)) {
    $src = (int)$source_id;
    $cid = (int)$camp_id;

    $escaped = array_map([$conn, 'real_escape_string'], $bl_tokens);
    $in = "'" . implode("','", $escaped) . "'";

    $sql_exist = "SELECT pub_name FROM black_list_ts WHERE camp_id='$cid' AND source_id='$src' AND pub_name IN ($in)";
    $res_exist = $conn->query($sql_exist);
    $exist = [];
    if ($res_exist) {
        while ($row = $res_exist->fetch_assoc()) {
            $exist[] = $row['pub_name'];
        }
    }

    // Оставляем только новые токены (которые ещё не в нашей таблице)
    $new_bl_tokens = array_diff($bl_tokens, $exist);

    foreach ($new_bl_tokens as $token) {
        $pub = $conn->real_escape_string($token);
        $sql = "INSERT INTO black_list_ts (pub_name, source_id, camp_id, status_api)
                VALUES ('$pub', '$src', '$cid', 1)
                ON DUPLICATE KEY UPDATE status_api=1";
        $conn->query($sql);
    }
}

// === PUT black_list в MyBid ===
function mybid_put_blacklist38($source_camp, $token, $api_url, array $bl_tokens) {
    $ch = curl_init();
    $headers = [
        'X-Auth-Token: '.$token,
        'Accept: application/json',
        'Content-Type: application/json'
    ];
    $payload = json_encode(['black_list' => array_values($bl_tokens)], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);

    curl_setopt($ch, CURLOPT_URL, $api_url.'/campaign/'.$source_camp);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);

    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    $info = curl_getinfo($ch);
    $code = isset($info['http_code']) ? (int)$info['http_code'] : 0;
    curl_close($ch);

    $json = json_decode($resp, true);

    return [
        'http_code' => $code,
        'curl_info' => $info,
        'error'     => $err,
        'response'  => $resp,
        'json'      => $json,
        'payload'   => $payload,
    ];
}

$put_result = null;
// ВАЖНО: обновляем кампанию ВСЕГДА, даже если $bl_tokens пуст — так можно полностью очистить BL
if ($source_camp > 0) {
    $put_result = mybid_put_blacklist38($source_camp, $MYBID_TOKEN, $MYBID_API, $bl_tokens);
}

// === GET после обновления (curl GET) ===
$black_after = [];
if ($source_camp > 0) {
    $ch = curl_init();
    $headers = [
        'X-Auth-Token: '.$MYBID_TOKEN,
        'Accept: application/json'
    ];
    curl_setopt($ch, CURLOPT_URL, $MYBID_API.'/campaign/'.$source_camp);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $resp = curl_exec($ch);
    curl_close($ch);

    $json = json_decode($resp, true);
    if (is_array($json['data']['black_list'] ?? null)) {
        $black_after = array_values(array_unique(array_map('strval', $json['data']['black_list'])));
    } elseif (is_string($json['data']['black_list'] ?? null)) {
        foreach (explode(',', $json['data']['black_list']) as $v) {
            $v = trim($v);
            if ($v !== '') $black_after[] = (string)$v;
        }
        $black_after = array_values(array_unique($black_after));
    }
}

// === Визуализация ===
echo '<h4>Таблица паблишеров (token1)</h4>';
echo '<table class="table table-striped table-sm"><thead>
<tr>
<th>BL</th><th>token1</th><th>Клики</th><th>CTR</th><th>CPM</th><th>EPM</th><th>Leads</th><th>Cost</th><th>Rev $</th><th>Proff</th><th>ROI</th>
</tr></thead><tbody>';

foreach ($rows as $r) {
    $ctr  = $r['click_count'] > 0 ? round(($r['lp_view_sum'] / $r['click_count']) * 100, 2) : 0;
    $cpm  = $r['click_count'] > 0 ? round(($r['cost_sum'] / $r['click_count']) * 1000, 3) : 0;
    $epm  = $r['click_count'] > 0 ? round(($r['rev_sum'] / $r['click_count']) * 1000, 3) : 0;
    $prof = round($r['rev_sum'] - $r['cost_sum'], 2);
    $roi  = $r['roi'];

    $bl = in_array($r['token1'], $bl_tokens, true) ? '<b>BL</b>' : '';

    $bg_color = '';
    if ($roi >= 0 && $roi <= 20)   $bg_color = 'f4ffed';
    if ($roi > 20 && $roi <= 50)   $bg_color = 'deffc9';
    if ($roi > 50)                 $bg_color = 'c4fca2';
    if ($roi > -30 && $roi < 0)    $bg_color = 'faf2f2';
    if ($roi > -50 && $roi <= -30) $bg_color = 'ffdede';
    if ($roi < -50)                $bg_color = 'faa7a7';

    echo '<tr style="background-color: #'.$bg_color.' !important;">
    <td>'.$bl.'</td>
    <td>'.htmlspecialchars($r['token1']).'</td>
    <td>'.$r['click_count'].'</td>
    <td>'.$ctr.'</td>
    <td>'.$cpm.'</td>
    <td>'.$epm.'</td>
    <td>'.$r['lead_sum'].'</td>
    <td>'.round($r['cost_sum'],3).'</td>
    <td>'.round($r['rev_sum'],3).'</td>
    <td>'.$prof.'</td>
    <td>'.$roi.'%</td>
    </tr>';
}
echo '</tbody></table>';

// === Список BL токенов ===
echo '<h4>Текущий black_list ('.count($black_after).')</h4>';
echo '<textarea style="width:100%;height:120px;font-family:monospace">'.htmlspecialchars(implode("\n", $black_after)).'</textarea>';

// === Дамп PUT-запроса/ответа ===
if ($put_result) {
    echo '<h4>PUT /campaign/'.$source_camp.' (обновление black_list)</h4>';
    echo '<pre>'.htmlspecialchars(json_encode($put_result, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)).'</pre>';
}
?>
