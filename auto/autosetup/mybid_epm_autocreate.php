<?php
// Автосоздание 1 РК в MyBid по задаче из autosetup_task_list.
// Требования:
// - Маппинг INSERT в таблицу campaings строго по доступным полям (env.campaign_columns)
// - Использовать name и source_campaing_id; игнорировать отсутствующие url/country/source_type
// - Избегать дублей; логирование ошибок
// - Совместимость с autosetup.php и окружением

if (php_sapi_name() !== 'cli') {
    // header('Content-Type: text/plain; charset=utf-8');
    header('Content-Type: text/html; charset=utf-8');
}

// Подтягиваем окружение/БД как есть, ничего не ломаем
$auto_path = __DIR__ . '/../auto.php';
if (file_exists($auto_path)) {
    require_once $auto_path;
}

// Если по окружению нет $conn — пробуем открыть (но не ломаем текущее)
if (!isset($conn) || !is_object($conn)) {
    $servername = "localhost";
    $username = "rtb_web";
    $password = trim((string) @file_get_contents('/etc/rtb-migration/db_password'));
    $dbname     = "push";
    $conn = @new mysqli($servername, $username, $password, $dbname);
    try { $conn->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"); $conn->query("SET SESSION max_execution_time=60000"); $conn->query("SET SESSION tmp_table_size=16777216"); $conn->query("SET SESSION max_heap_table_size=16777216"); } catch (Throwable $rtbSqlModeEx) { error_log("rtb: session setup failed: ".$rtbSqlModeEx->getMessage()); }
$conn->query("SET SESSION time_zone='+03:00'");
}
if (!is_object($conn) || $conn->connect_error) {
    echo json_encode(['error' => 'DB connection failed'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
$conn->set_charset('utf8');

// ЖЁСТКО: токен/база MyBid по докам
$MYBID_TOKEN = '<API_TOKEN>';
$MYBID_BASE  = 'http://api.mybid.io/gateway/v1/api';

// Простой HTTP helper без внешних зависимостей
function http_json($method, $url, $token, $data = null, $timeout = 20) {
    $method = strtoupper($method);
    $headers = [
        'X-Auth-Token: ' . $token,
        'Accept: application/json',
        'Content-Type: application/json',
    ];
    $body = $data === null ? null : json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $resp = null;
    $code = 0;
    $err  = null;

    if (function_exists('curl_init')) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        } elseif ($method !== 'GET') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        }
        $resp = curl_exec($ch);
        if ($resp === false) { $err = curl_error($ch); }
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        $opts = [
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers) . "\r\n",
                'content' => $body,
                'timeout' => $timeout,
                'ignore_errors' => true,
            ]
        ];
        $context = stream_context_create($opts);
        $resp = @file_get_contents($url, false, $context);
        if ($resp === false) { $err = 'stream failed'; }
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $h) {
                if (preg_match('#HTTP/\d\.\d\s+(\d{3})#', $h, $m)) { $code = (int)$m[1]; break; }
            }
        }
    }
    $json = null;
    if ($resp !== false && $resp !== null && $resp !== '') {
        $json = json_decode($resp, true);
    }
    return [$code, $json, $resp, $err];
}

// Универсальный выбор таблицы кампаний (учитываем "campaings")
$table_campaigns = null;
$rs = $conn->query("SHOW TABLES");
if ($rs && $rs->num_rows > 0) {
    while ($r = $rs->fetch_array()) {
        $tn = $r[0];
        if ($tn === 'campaings') $table_campaigns = 'campaings';
        if ($tn === 'campaigns' && !$table_campaigns) $table_campaigns = 'campaigns';
    }
}
if ($table_campaigns === null) {
    $table_campaigns = 'campaings'; // по env
}

// Читаем список колонок таблицы кампаний (мета по колонкам)
$campaign_columns = [];
$campaign_columns_meta = [];
$cols = $conn->query("DESCRIBE `".$conn->real_escape_string($table_campaigns)."`");
if ($cols && $cols->num_rows > 0) {
    while ($c = $cols->fetch_assoc()) {
        $campaign_columns[$c['Field']] = 1;
        $campaign_columns_meta[$c['Field']] = $c;
    }
}

// Карта доступных полей согласно env
$field_id_pk = isset($campaign_columns['id']) ? 'id' : null;
$field_name  = isset($campaign_columns['name']) ? 'name' : null;
// Явно игнорируем URL/COUNTRY/SOURCE_TYPE — по env они отсутствуют
$field_url = null;
$field_country = null;
$field_source_type = null;
$field_id_source = isset($campaign_columns['source_campaing_id']) ? 'source_campaing_id' : null;

// Начинаем накопление вывода
$out = [
    'ts' => date('c'),
    'env' => [
        'table_campaigns' => $table_campaigns,
        'campaign_columns' => array_keys($campaign_columns),
        'field_name' => $field_name,
        'field_url' => $field_url,
        'field_country' => $field_country,
        'field_source_type' => $field_source_type,
        'field_id_source' => $field_id_source,
    ],
    'sql' => [],
    'mybid' => [],
    'flow' => [],
];

// Обязательный SQL из COT mandate (встраиваем в файл; выполняем и логируем)
$mandate_sql = "SELECT id, name FROM campaings_type ORDER BY id;";
$mandate_rows = [];
$mandate_err = null;
$qr = $conn->query($mandate_sql);
if ($qr instanceof mysqli_result) {
    while ($row = $qr->fetch_assoc()) { $mandate_rows[] = $row; }
} else {
    $mandate_err = $conn->error;
}
$out['sql'][] = [
    'query' => $mandate_sql,
    'ok' => $qr instanceof mysqli_result,
    'error' => $mandate_err,
    'rows' => $mandate_rows,
];

// Сформируем маппинг название типа -> int id по данным campaings_type
$type_name_to_id = [];
if ($qr instanceof mysqli_result && $mandate_rows) {
    foreach ($mandate_rows as $tr) {
        if (isset($tr['name'])) {
            $type_name_to_id[mb_strtolower($tr['name'])] = (int)$tr['id'];
        }
    }
} else {
    // На случай, если предыдущий SELECT не отработал — повторим
    $qr_fallback = $conn->query("SELECT id, name FROM campaings_type ORDER BY id");
    if ($qr_fallback instanceof mysqli_result) {
        while ($row = $qr_fallback->fetch_assoc()) {
            $type_name_to_id[mb_strtolower($row['name'])] = (int)$row['id'];
        }
    }
}
$out['env']['type_map_keys'] = array_keys($type_name_to_id);

// Проверочный пинг токена MyBid
list($st_bal, $js_bal, $raw_bal, $err_bal) = http_json('GET', $MYBID_BASE.'/current-balance', $MYBID_TOKEN);
$out['mybid']['current_balance'] = [
    'status' => $st_bal,
    'json'   => $js_bal,
    'raw'    => $raw_bal,
    'error'  => $err_bal,
];

/*
 * Шаг select_geo: выбрать список стран с max_ecpm > 0.2 (по принципу rate_epm_admin.php)
 */
$geo_sql = "SELECT cc AS country_code, country, MAX(ecpm) AS max_ecpm
FROM ecp_geo_offer_volume
WHERE volume > 0
GROUP BY cc
ORDER BY max_ecpm DESC";
$geo_err = null;
$geo_rows_list = [];
$gq = $conn->query($geo_sql);
if ($gq instanceof mysqli_result) {
    while ($r = $gq->fetch_assoc()) {
        $geo_rows_list[] = $r;
    }
} else {
    $geo_err = $conn->error;
}
$out['flow'][] = [
    'step'  => 'select_geo',
    'sql'   => $geo_sql,
    'ok'    => ($gq instanceof mysqli_result),
    'error' => ($gq instanceof mysqli_result) ? null : $geo_err,
    'rows'  => $geo_rows_list
];

// Если нет стран с высоким EPM — fallback на RU
if (empty($geo_rows_list)) {
    $geo_rows_list[] = ['country_code' => 'RU', 'country' => 'Russia', 'max_ecpm' => 0];
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' || (isset($_POST['setup_geo']) && isset($_POST['setup_rk']) && isset($_POST['setup_camp_id']))) {

    // 1. Получаем список всех кампаний из MyBid
    list($st_camps, $js_camps, $raw_camps, $err_camps) = http_json('GET', $MYBID_BASE.'/campaigns', $MYBID_TOKEN);
    $all_campaigns = [];
    if ($st_camps === 200 && isset($js_camps['data']) && is_array($js_camps['data'])) {
        $all_campaigns = $js_camps['data'];
    }

    // 2. Получаем назначения ГЕО-РК из БД
    $geo_assignments = [];
    $geo_assign_sql = "SELECT country_code, mybid_id, camp_id, auto_flag FROM geo_bymid_id_camp_id";
    $geo_assign_res = $conn->query($geo_assign_sql);
    if ($geo_assign_res && $geo_assign_res->num_rows > 0) {
        while ($row = $geo_assign_res->fetch_assoc()) {
            $geo_assignments[$row['country_code']] = $row;
        }
    }

    // 3. Получаем все camp_id (трекеры) из локальной БД
    $camp_ids = [];
    $camp_id_sql = "SELECT id FROM $table_campaigns ORDER BY id DESC";
    $camp_id_res = $conn->query($camp_id_sql);
    if ($camp_id_res && $camp_id_res->num_rows > 0) {
        while ($row = $camp_id_res->fetch_assoc()) {
            $camp_ids[] = $row['id'];
        }
    }

    // 4. Обработка назначения через Setup
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['setup_geo'], $_POST['setup_rk'], $_POST['setup_camp_id'], $_POST['setup_epm'])) {
        $setup_geo = trim($_POST['setup_geo']);
        $setup_rk = (int)$_POST['setup_rk'];
        $setup_camp_id = (int)$_POST['setup_camp_id'];
        $auto_flag = isset($_POST['auto_flag']) ? 1 : 0;
        $epm = floatval($_POST['setup_epm']);
        $source_id = 1;

        // Рассчитать ставку CPC = (EPM/1000)/2
        $cpc = round(($epm / 1000) / 2, 6);

        // Обновить кампанию в MyBid (GEO + tracking_url + ставка)
        $put_url = $MYBID_BASE . '/campaign/' . $setup_rk;
        $new_track_url = "https://velvetflux.click/rtb/click.php?cmpid={$setup_camp_id}&c1={$source_id}&c2={%click_id%}&c3={%country%}&c5={%cost%}";
        $put_body = [
            "tracking_url" => $new_track_url,
            "countries" => [$setup_geo],
            "bid" => $cpc
        ];
        list($put_code, $put_json, $put_raw, $put_err) = http_json('PUT', $put_url, $MYBID_TOKEN, $put_body);

        // Обновить/добавить назначение в БД
        $sql_del = "DELETE FROM geo_bymid_id_camp_id WHERE country_code='".$conn->real_escape_string($setup_geo)."'";
        $sql_ins = "INSERT INTO geo_bymid_id_camp_id (country_code, mybid_id, camp_id, auto_flag) VALUES ('".$conn->real_escape_string($setup_geo)."', {$setup_rk}, {$setup_camp_id}, {$auto_flag})";
        $ok_del = $conn->query($sql_del);
        $ok_ins = $conn->query($sql_ins);

        $out['setup_result'] = [
            'geo' => $setup_geo,
            'mybid_id' => $setup_rk,
            'camp_id' => $setup_camp_id,
            'auto_flag' => $auto_flag,
            'epm' => $epm,
            'cpc' => $cpc,
            'put_url' => $put_url,
            'put_body' => $put_body,
            'put_status' => $put_code,
            'put_json' => $put_json,
            'put_error' => $put_err,
            'sql_del' => $sql_del,
            'sql_del_ok' => $ok_del,
            'sql_del_error' => $ok_del ? null : $conn->error,
            'sql_ins' => $sql_ins,
            'sql_ins_ok' => $ok_ins,
            'sql_ins_error' => $ok_ins ? null : $conn->error
        ];
        // Не делаем redirect, а показываем debug-блок вверху
    }

    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <title>Мастер назначения РК MyBid на ГЕО</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <style>
            body { background: #f8f9fa; }
            .container { max-width: 1200px; margin-top: 40px; }
            .debug-json { font-size: 13px; background: #222; color: #b9f; padding: 10px; border-radius: 8px; margin-top: 30px; }
            th, td { vertical-align: middle !important; }
        </style>
    </head>
    <body>
    <div class="container">
        <h2 class="mb-4">Мастер назначения РК MyBid на ГЕО</h2>
        <?php if (isset($out['setup_result'])): ?>
        <div class="alert alert-warning mb-4" style="font-size:14px;">
            <b>Дебаг последней операции:</b><br>
            <b>GEO:</b> <?=htmlspecialchars($out['setup_result']['geo'])?><br>
            <b>MyBid ID:</b> <?=htmlspecialchars($out['setup_result']['mybid_id'])?><br>
            <b>camp_id:</b> <?=htmlspecialchars($out['setup_result']['camp_id'])?><br>
            <b>Автоматизация:</b> <?=htmlspecialchars($out['setup_result']['auto_flag'])?><br>
            <b>EPM:</b> <?=htmlspecialchars($out['setup_result']['epm'])?>, <b>CPC:</b> <?=htmlspecialchars($out['setup_result']['cpc'])?><br>
            <b>SQL (удаление):</b> <code><?=htmlspecialchars($out['setup_result']['sql_del'])?></code><br>
            <b>SQL (вставка):</b> <code><?=htmlspecialchars($out['setup_result']['sql_ins'])?></code><br>
            <b>SQL удаление:</b> <?=($out['setup_result']['sql_del_ok'] ? '<span class="text-success">OK</span>' : '<span class="text-danger">Ошибка: '.htmlspecialchars($out['setup_result']['sql_del_error']).'</span>')?><br>
            <b>SQL вставка:</b> <?=($out['setup_result']['sql_ins_ok'] ? '<span class="text-success">OK</span>' : '<span class="text-danger">Ошибка: '.htmlspecialchars($out['setup_result']['sql_ins_error']).'</span>')?><br>
            <b>MyBid PUT URL:</b> <code><?=htmlspecialchars($out['setup_result']['put_url'])?></code><br>
            <b>MyBid PUT Body:</b> <code><?=htmlspecialchars(json_encode($out['setup_result']['put_body'], JSON_UNESCAPED_UNICODE))?></code><br>
            <b>MyBid PUT Status:</b> <?=htmlspecialchars($out['setup_result']['put_status'])?><br>
            <b>MyBid PUT Ответ:</b> <code><?=htmlspecialchars(json_encode($out['setup_result']['put_json'], JSON_UNESCAPED_UNICODE))?></code><br>
            <b>MyBid PUT Ошибка:</b> <code><?=htmlspecialchars($out['setup_result']['put_error'])?></code>
        </div>
        <?php endif; ?>
        <form method="post">
            <table class="table table-bordered table-striped text-center align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>ГЕО</th>
                        <th>EPM</th>
                        <th>MyBid ID</th>
                        <th>ID трекера</th>
                        <th>Автоматизация</th>
                        <th>Статус</th>
                        <th>Ссылка</th>
                        <th>Setup</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($geo_rows_list as $geo): 
                    $geo_code = $geo['country_code'];
                    $assigned = isset($geo_assignments[$geo_code]) ? $geo_assignments[$geo_code] : null;
                    ?>
                    <tr>
                        <td><?=htmlspecialchars($geo_code)?></td>
                        <td><?=round($geo['max_ecpm'], 3)?></td>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="setup_geo" value="<?=htmlspecialchars($geo_code)?>">
                            <input type="hidden" name="setup_epm" value="<?=htmlspecialchars($geo['max_ecpm'])?>">
                            <td><?=htmlspecialchars($geo_code)?></td>
                            <td><?=round($geo['max_ecpm'], 3)?></td>
                            <td>
                                <select name="setup_rk" class="form-select">
                                    <option value="">—</option>
                                    <?php foreach ($all_campaigns as $rk): ?>
                                        <option value="<?=htmlspecialchars($rk['id'])?>" <?=($assigned && $assigned['mybid_id']==$rk['id'])?'selected':''?>><?=htmlspecialchars($rk['id'])?> — <?=htmlspecialchars($rk['name'])?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <select name="setup_camp_id" class="form-select">
                                    <option value="">—</option>
                                    <?php foreach ($camp_ids as $cid): ?>
                                        <option value="<?=htmlspecialchars($cid)?>" <?=($assigned && $assigned['camp_id']==$cid)?'selected':''?>><?=htmlspecialchars($cid)?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <input type="checkbox" name="auto_flag" value="1" <?=($assigned && isset($assigned['auto_flag']) && $assigned['auto_flag'])?'checked':''?>>
                            </td>
                            <td>
                                <?php if ($assigned): ?>
                                    <span class="text-success">Назначено</span>
                                <?php else: ?>
                                    <span class="text-danger">Не назначено</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($assigned): ?>
                                    <a href="https://velvetflux.click/rtb/click.php?cmpid=<?=htmlspecialchars($assigned['camp_id'])?>&c1=1&c2={%click_id%}&c3={%country%}&c5={%cost%}" target="_blank">Трекер</a>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td>
                                <button type="submit" class="btn btn-primary btn-sm">Setup</button>
                            </td>
                        </form>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </form>
        <div class="debug-json">
            <b>Debug JSON:</b>
            <pre><?=htmlspecialchars(json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT))?></pre>
        </div>
    </div>
    </body>
    </html>
    <?php
    exit;
}
// --- КОНЕЦ HTML-ИНТЕРФЕЙСА ---

/*
 * Далее цикл по странам с высоким EPM
 * Для каждой страны будет создана кампания и добавлена запись в geo_bymid_id_camp_id
 * (Если нужно только одну страну — используйте $geo_rows_list[0])
 */

// Шаг 1. Читаем 1 задачу из push.autosetup_task_list
$task = null;
$task_sql = "SELECT id, source_id, offer_id, lp_id, prj_id, geo_id, geo_cc, geo_country, payout, status, start_cpm_geo, traff_cpm_geo
FROM push.autosetup_task_list
WHERE status = 0
ORDER BY id ASC
LIMIT 1";
$tres = $conn->query($task_sql);
$task_err = null;
if ($tres instanceof mysqli_result && $tres->num_rows > 0) {
    $task = $tres->fetch_assoc();
}
$out['flow'][] = [
    'step' => 'select_task',
    'sql'  => $task_sql,
    'ok'   => (bool)$task,
    'task' => $task,
    'error'=> $task ? null : ($tres ? null : $conn->error)
];

if (!$task) {
    $out['result'] = 'No pending tasks in autosetup_task_list';
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$selected_geo_codes = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['geo_codes']) && is_array($_POST['geo_codes'])) {
    $selected_geo_codes = array_map('trim', $_POST['geo_codes']);
} else {
    // fallback: если POST не пришёл, используем все
    $selected_geo_codes = array_column($geo_rows_list, 'country_code');
}

$out['result']['campaigns'] = [];
foreach ($geo_rows_list as $geo_info) {
    $geo_code = $geo_info['country_code'];
    if (!in_array($geo_code, $selected_geo_codes, true)) continue;
    $offer_id = (int)$task['offer_id'];
    $lp_id    = (int)$task['lp_id'];
    $src_id   = (int)$task['source_id'];
    $payout   = (float)$task['payout'];
    $name_val = "AUTO MyBid {$geo_code}-O{$offer_id}-L{$lp_id} " . date('Ymd_His');

// Инициализация source_campaing_id из входа; при отсутствии — 0
$src_camp_id_init = 0;
if (isset($task['source_campaing_id']) && $task['source_campaing_id'] !== null && $task['source_campaing_id'] !== '') {
    $src_camp_id_init = (int)$task['source_campaing_id'];
} elseif (isset($task['prj_id']) && $task['prj_id'] !== null && $task['prj_id'] !== '') {
    // fallback: используем prj_id как источник исходного ID кампании
    $src_camp_id_init = (int)$task['prj_id'];
}

// Шаг 2. Проверка дублей по имени
$dup_found = false;
$dup_row = null;
if ($field_name) {
    $sql_check = "SELECT `{$field_id_pk}` AS id, `{$field_name}` AS name" . ($field_id_source ? ", `{$field_id_source}` AS src_id" : "") . "
                  FROM `{$table_campaigns}`
                  WHERE `{$field_name}` = '".$conn->real_escape_string($name_val)."'
                  LIMIT 1";
    $rc = $conn->query($sql_check);
    if ($rc instanceof mysqli_result) {
        $rr = $rc->fetch_assoc();
        if ($rr) { $dup_found = true; $dup_row = $rr; }
    }
    $out['flow'][] = [
        'step' => 'check_duplicate_by_name',
        'sql'  => $sql_check,
        'dup'  => $dup_found,
        'row'  => $dup_row
    ];
}
if ($dup_found) {
    $out['result'] = 'Duplicate by name, nothing created';
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// Разрешение типа кампании: строковое имя -> числовой код
$desired_type_name = 'push';
$type_id_resolved = null;
if (!empty($type_name_to_id)) {
    $key = mb_strtolower($desired_type_name);
    if (isset($type_name_to_id[$key])) {
        $type_id_resolved = (int)$type_name_to_id[$key];
    }
}

// Проверка: при неизвестном типе — лог и отказ от вставки
if ($type_id_resolved === null) {
    $out['flow'][] = [
        'step' => 'resolve_campaign_type',
        'ok' => false,
        'type_name' => $desired_type_name,
        'error' => "Unknown campaign type '{$desired_type_name}' in campaings_type; aborting insert"
    ];
    $out['result'] = 'Failed to resolve campaign type';
    echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
} else {
    $out['flow'][] = [
        'step' => 'resolve_campaign_type',
        'ok' => true,
        'type_name' => $desired_type_name,
        'type_id' => $type_id_resolved
    ];
}

// Узнаём, допускает ли колонка lp_type значение NULL
$lp_type_allows_null = false;
if (isset($campaign_columns_meta['lp_type'])) {
    $lp_type_allows_null = (isset($campaign_columns_meta['lp_type']['Null']) && strtoupper($campaign_columns_meta['lp_type']['Null']) === 'YES');
}

/*
 * Формируем поля для инсерта ТОЛЬКО из списка, предоставленного пользователем (без id)
 */
$ins_fields = [];
$ins_values = [];

$ins_fields[] = 'name';
$ins_values[] = "'".$conn->real_escape_string($name_val)."'";

$ins_fields[] = 'type';
$ins_values[] = (string)(int)$type_id_resolved;

$ins_fields[] = 'offer_id';
$ins_values[] = (string)$offer_id;

// lp_type: integer-safe нормализация
$lp_type_int = ($lp_id > 0) ? 1 : 0;
$ins_fields[] = 'lp_type';
$ins_values[] = (string)$lp_type_int;

$ins_fields[] = 'cpc';
$ins_values[] = "0";

$ins_fields[] = 'source_id';
$ins_values[] = (string)$src_id;

$ins_fields[] = 'active';
$ins_values[] = "0";

$ins_fields[] = 'auto';
$ins_values[] = "1";

$ins_fields[] = 'payout';
$ins_values[] = (string)$payout;

$ins_fields[] = 'source_campaing_id';
$ins_values[] = "'".$conn->real_escape_string($src_camp_id_init)."'";

$ins_fields[] = 'wl_bl';
$ins_values[] = "1";

$ins_fields[] = 'group_id';
$ins_values[] = "NULL";

$ins_fields[] = 'geo';
$ins_values[] = "'".$conn->real_escape_string($geo_code)."'";

$ins_fields[] = 'lp_id';
$ins_values[] = (string)$lp_id;

$ins_fields[] = 'shave_lead_pec';
$ins_values[] = "0";

$ins_fields[] = 'shave_payout';
$ins_values[] = "0";

$ins_fields[] = 'boost_cpi';
$ins_values[] = "0";

$ins_fields[] = 'boost_push';
$ins_values[] = "0";

    // Пытаемся выполнить INSERT
    $cmp_local_id = 0;
    $sql_ins = "INSERT INTO `".$table_campaigns."` (`".implode("`,`",$ins_fields)."`) VALUES (".implode(",", $ins_values).")";
    $ok_ins = $conn->query($sql_ins);
    if ($ok_ins) { $cmp_local_id = (int)$conn->insert_id; }
    $out['flow'][] = [
        'step' => 'create_local_campaign',
        'sql'  => $sql_ins,
        'ok'   => (bool)$ok_ins,
        'id'   => $cmp_local_id,
        'error'=> $ok_ins ? null : $conn->error
    ];
    if ($cmp_local_id <= 0) {
        $out['result'] = 'Failed to create local campaign';
        continue; // не прерываем, идём к следующей стране
    }

    // Ссылка для трекинга с актуальным cmpid
    $track_url = "https://velvetflux.click/rtb/click.php?cmpid=".$cmp_local_id."&c1={%source_id%}&c2={%click_id%}&c3={%country%}&c5={%cost%}";
    $payload = [
        'name'         => $name_val,
        'adtype'       => 'push',
        'bid'          => 0.001,
        'tracking_url' => $track_url,
        'daily_budget' => 0,
        'countries'    => [$geo_code], // страна из списка
    ];
    list($st_cr, $js_cr, $raw_cr, $err_cr) = http_json('POST', $MYBID_BASE.'/campaign', $MYBID_TOKEN, $payload);
    $out['mybid']['create_campaign'][] = [
        'request' => $payload,
        'status'  => $st_cr,
        'json'    => $js_cr,
        'raw'     => $raw_cr,
        'error'   => $err_cr
    ];

    // Получаем ID кампании от MyBid
    $mybid_id = 0;
    if (is_array($js_cr) && isset($js_cr['code']) && isset($js_cr['data']) && is_array($js_cr['data']) && isset($js_cr['data']['id'])) {
        if ((int)$js_cr['code'] === 200) {
            $mybid_id = (int)$js_cr['data']['id'];
        }
    }
    // fallback — пробуем найти по имени в списке кампаний
    if ($mybid_id <= 0) {
        list($st_ls, $js_ls, $raw_ls, $err_ls) = http_json('GET', $MYBID_BASE.'/campaigns', $MYBID_TOKEN);
        $out['mybid']['list_campaigns'][] = [
            'status' => $st_ls,
            'json'   => $js_ls,
            'raw'    => $raw_ls,
            'error'  => $err_ls
        ];
        if ($st_ls === 200 && is_array($js_ls) && isset($js_ls['data']) && is_array($js_ls['data'])) {
            foreach ($js_ls['data'] as $ci) {
                if (isset($ci['name']) && $ci['name'] === $name_val && isset($ci['id'])) {
                    $mybid_id = (int)$ci['id'];
                    break;
                }
            }
        }
    }

    // После создания кампании — обновляем параметры через PUT (bid, smart_purchase)
    $put_result = null;
    if ($mybid_id > 0) {
        $put_url = $MYBID_BASE . '/campaign/' . $mybid_id;
        $put_body = [
            "bid" => 0.001,
            "smart_purchase" => false
            // Можно добавить white_list, black_list, bid_by_source и т.д.
        ];
        list($put_code, $put_json, $put_raw, $put_err) = http_json('PUT', $put_url, $MYBID_TOKEN, $put_body);
        $put_result = [
            'url' => $put_url,
            'body' => $put_body,
            'status' => $put_code,
            'json' => $put_json,
            'raw' => $put_raw,
            'error' => $put_err
        ];
        $out['mybid']['put_campaign'][] = $put_result;
    }

    // Добавляем информацию о кампании в итоговый массив
    $out['result']['campaigns'][] = [
        'geo' => $geo_code,
        'local_campaign_id' => $cmp_local_id,
        'mybid_id' => $mybid_id,
        'track_url' => $track_url,
        'put_result' => $put_result
    ];

    // Шаг 5. Сохраняем MyBid ID в source_campaing_id, если поле есть
    if ($mybid_id > 0 && $field_id_source !== null) {
        $sql_upd_src = "UPDATE `".$table_campaigns."` SET `".$field_id_source."`=".$mybid_id." WHERE `".$field_id_pk."`=".$cmp_local_id." LIMIT 1";
        $ok_src = $conn->query($sql_upd_src);
        $out['flow'][] = [
            'step'  => 'save_mybid_id_to_local',
            'sql'   => $sql_upd_src,
            'ok'    => (bool)$ok_src,
            'error' => $ok_src ? null : $conn->error
        ];
    } else {
        $out['flow'][] = [
            'step'  => 'save_mybid_id_to_local',
            'ok'    => false,
            'error' => $mybid_id <= 0 ? 'no mybid_id from API' : 'no field source_campaing_id'
        ];
    }

    // --- ВСТАВКА В geo_bymid_id_camp_id ---
    // После успешного получения $mybid_id:
    // $sql_geo = "INSERT INTO geo_bymid_id_camp_id (country_code, mybid_id, camp_id, status) VALUES ('{$geo_code}', {$mybid_id}, {$cmp_local_id}, 'started')";
    // $conn->query($sql_geo);
    // --------------------------------------

    // Шаг 6. Проверяем статус и данные кампании (если получили mybid_id)
    if ($mybid_id > 0) {
        list($st_status, $js_status, $raw_status, $err_status) = http_json('GET', $MYBID_BASE.'/campaign/status/'.$mybid_id, $MYBID_TOKEN);
        $out['mybid']['campaign_status'][] = [
            'status' => $st_status,
            'json'   => $js_status,
            'raw'    => $raw_status,
            'error'  => $err_status
        ];

        list($st_data, $js_data, $raw_data, $err_data) = http_json('GET', $MYBID_BASE.'/campaign/'.$mybid_id, $MYBID_TOKEN);
        $out['mybid']['campaign_data'][] = [
            'status' => $st_data,
            'json'   => $js_data,
            'raw'    => $raw_data,
            'error'  => $err_data
        ];
    }
} // конец foreach по странам

// Итог
$out['result'] = [
    'task_id' => (int)$task['id'],
    'name'    => $name_val,
    'local_campaign_id' => $cmp_local_id,
    'mybid_id' => $mybid_id
];

// Финальный вывод всех JSON-статусов
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
