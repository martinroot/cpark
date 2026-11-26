<?php
// module26.php — MyBid: отправка токенов-ботов (token1) в black_list кампании $source_camp
// Фичи:
// - Период по умолчанию: последние 3 месяца
// - HAVING js_clicks > max(10, min_clicks)
// - iFrame => точно бот (включаем без доп. сигналов)
// - В MyBid шлём ИМЕННО token1 (без лимитов)
// - Таблица TOP-100 ботов (для визуального контроля) + полный список в textarea
// - ПОЛНЫЙ ДАМП HTTP запроса (PUT) и ответов (включая контрольный GET до/после), curl_info и verbose-трейс
//
// Параметры GET/POST:
//   camp_id (int)         — обязательный ID кампании в вашей БД (для выборки кликов)
//   source_id (int)       — опциональный фильтр по источнику в вашей БД
//   source_camp (int)     — обязательный ID кампании MyBid
//   min_clicks (int)      — порог HAVING (минимум 10)
//   from, to (Y-m-d H:i:s) — диапазон, по умолчанию последние 3 месяца
//   debug=1               — показать PHP ошибки
//   show_token=1          — в дампах показать X-Auth-Token полностью (по умолчанию маскируется)

if ((php_sapi_name() !== 'cli') && isset($_GET['debug']) && $_GET['debug']!=='0') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}
if (php_sapi_name() !== 'cli') {
    header('Content-Type: text/html; charset=utf-8');
}

// === ЖЁСТКИЙ токен MyBid (X-Auth-Token) ===
$MYBID_TOKEN = '<API_TOKEN>';

function h26($s){ return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function v26($a,$k,$d=''){ return isset($a[$k]) ? $a[$k] : $d; }

// === Входные параметры ===
$camp_id     = isset($camp_id)     ? (int)$camp_id     : (int)v26($_GET,'camp_id', v26($_POST,'camp_id',0));
$source_id   = isset($source_id)   ? (int)$source_id   : (int)v26($_GET,'source_id', v26($_POST,'source_id',0));
$source_camp = isset($source_camp) ? (int)$source_camp : (int)v26($_GET,'source_camp', v26($_POST,'source_camp',0));

$min_clicks = (int)v26($_GET,'min_clicks', v26($_POST,'min_clicks',10));
$min_clicks = max(10,$min_clicks);

$show_token = (int)v26($_GET,'show_token', v26($_POST,'show_token',0)); // 1 — печатать токен полностью

// Диапазон по умолчанию — последние 3 месяца
$from = v26($_GET,'from', v26($_POST,'from',''));
$to   = v26($_GET,'to',   v26($_POST,'to',''));
if ($from==='') $from = date('Y-m-d H:i:s', strtotime('-3 months'));
if ($to==='')   $to   = date('Y-m-d H:i:s');

// === Проверка коннекта к БД ===
if (!isset($conn) || !$conn) {
    echo '<div style="color:#b00">Нет соединения $conn (ожидалось из auto.php)</div>';
    exit;
}

// Экранируем даты
$safe_from = $conn->real_escape_string($from);
$safe_to   = $conn->real_escape_string($to);

// === Шапка ===
echo '<h3>Модуль 26 — бан ботов в MyBid по token1</h3>';
echo '<div>camp_id=<b>'.(int)$camp_id.'</b>; source_id=<b>'.(int)$source_id.'</b>; source_camp=<b>'.(int)$source_camp.'</b></div>';
echo '<div>Диапазон: <b>'.h26($from).'</b> — <b>'.h26($to).'</b>; HAVING js_clicks > <b>'.(int)$min_clicks.'</b></div>';

// === HTTP helper с полным дампом ===
function mybid_api_call_26($method,$url,$token,$payload=null){
    $ch = curl_init();
    $headers = ['X-Auth-Token: '.$token, 'Accept: application/json'];
    $verbose = fopen('php://temp', 'w+');

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_HEADER, true);   // получить заголовки ответа
    curl_setopt($ch, CURLOPT_VERBOSE, true);  // низкоуровневый лог
    curl_setopt($ch, CURLOPT_STDERR,  $verbose);

    $body_json = null;
    if ($payload !== null) {
        $body_json = json_encode($payload, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers); // обновлённые хедеры (с Content-Type)
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body_json);
    }

    $resp = curl_exec($ch);
    $err  = curl_error($ch);
    $info = curl_getinfo($ch);
    $code = isset($info['http_code']) ? (int)$info['http_code'] : 0;
    $header_size = isset($info['header_size']) ? (int)$info['header_size'] : 0;

    $resp_headers = substr((string)$resp, 0, $header_size);
    $resp_body    = substr((string)$resp, $header_size);

    rewind($verbose);
    $verbose_log = stream_get_contents($verbose);
    fclose($verbose);
    curl_close($ch);

    $json = json_decode($resp_body, true);

    return [
        'request' => [
            'method'  => strtoupper($method),
            'url'     => $url,
            'headers' => $headers,
            'body'    => $body_json,
            'body_len'=> $body_json!==null ? strlen($body_json) : 0,
        ],
        'response'=> [
            'http_code' => $code,
            'headers'   => $resp_headers,
            'body'      => $resp_body,
            'json'      => is_array($json) ? $json : null,
        ],
        'curl_info' => $info,
        'error'     => $err,
        'verbose'   => $verbose_log,
    ];
}

// Утилита для красивого дампа HTTP-запроса/ответа
function dump_http($title, $req, $show_token=0){
    echo '<details open style="margin:10px 0;"><summary><b>'.h26($title).'</b></summary><div style="margin-top:8px;">';

    // Request
    $hdrs = $req['request']['headers'] ?? [];
    if (!$show_token) {
        foreach ($hdrs as &$h) {
            if (stripos($h,'X-Auth-Token:')===0) {
                $tok = trim(substr($h, strlen('X-Auth-Token:')));
                $tok = ltrim($tok);
                $h = 'X-Auth-Token: '.(strlen($tok)>12?substr($tok,0,6).'***'.substr($tok,-4):'***').'  (add &show_token=1 to reveal)';
            }
        }
        unset($h);
    }
    echo '<b>Request</b><br>';
    echo 'Method: <code>'.h26($req['request']['method'] ?? '').'</code><br>';
    echo 'URL: <code>'.h26($req['request']['url'] ?? '').'</code><br>';
    echo 'Headers:<pre style="white-space:pre-wrap">'.h26(implode("\n",$hdrs)).'</pre>';
    if (!empty($req['request']['body'])) {
        $pretty = json_encode(json_decode($req['request']['body'],true), JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        echo 'Body bytes: <b>'.(int)($req['request']['body_len'] ?? strlen($req['request']['body'])).'</b><br>';
        echo 'Body JSON:<pre style="white-space:pre-wrap; max-height:380px; overflow:auto; border:1px solid #eee; padding:6px;">'.h26($pretty).'</pre>';
    }

    echo '<hr style="margin:10px 0;">';

    // Response
    echo '<b>Response</b><br>';
    $code = $req['response']['http_code'] ?? 0;
    echo 'HTTP code: <b>'.(int)$code.'</b><br>';
    echo 'Response headers:<pre style="white-space:pre-wrap; max-height:240px; overflow:auto; border:1px solid #eee; padding:6px;">'.h26($req['response']['headers'] ?? '').'</pre>';
    echo 'Raw body:<pre style="white-space:pre-wrap; max-height:380px; overflow:auto; border:1px solid #eee; padding:6px;">'.h26($req['response']['body'] ?? '').'</pre>';
    if (is_array($req['response']['json'] ?? null)) {
        $resp_pretty = json_encode($req['response']['json'], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        echo 'Parsed JSON:<pre style="white-space:pre-wrap; max-height:380px; overflow:auto; border:1px solid #eee; padding:6px;">'.h26($resp_pretty).'</pre>';
    }

    echo '<hr style="margin:10px 0;">';
    echo '<b>curl_info</b><pre style="white-space:pre-wrap; max-height:300px; overflow:auto; border:1px solid #eee; padding:6px;">'.h26(json_encode($req['curl_info'] ?? [], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)).'</pre>';
    echo '<b>verbose</b><pre style="white-space:pre-wrap; max-height:300px; overflow:auto; border:1px solid #eee; padding:6px;">'.h26($req['verbose'] ?? '').'</pre>';
    echo '</div></details>';
}

$base_api = 'http://api.mybid.io/gateway/v1/api';

// === SQL: считаем признаки по token1 ===
$where_extra = '';
if ($source_id > 0) $where_extra .= ' AND source_id = '.(int)$source_id.' ';

$sql = "
SELECT
  token1,
  COUNT(*) AS js_clicks,
  SUM(bot_flag=1) AS bot_sum,
  SUM(iframe_flag=1) AS iframe_sum,
  SUM(vis_hidden=1) AS hidden_sum,
  SUM(webdriver=1) AS webdriver_sum,
  SUM(plugins=0) AS no_plugins_sum,
  SUM(mem_mb>0 AND mem_mb<256) AS low_mem_sum,
  SUM(ttfb_js_ms>0 AND ttfb_js_ms<200) AS fast_exec_sum,
  SUM((ua LIKE '%Headless%' OR ua LIKE '%Phantom%' OR ua LIKE '%puppeteer%' OR ua LIKE '%Selenium%' OR ua LIKE '%bot%' OR ua LIKE '%spider%')) AS ua_sus_sum,
  SUM(cpc) AS cost_sum,
  SUM(rev) AS rev_sum
FROM click
WHERE click_time >= '{$safe_from}'
  AND click_time <= '{$safe_to}'
  AND camp_id = ".(int)$camp_id."
  AND sampled_5 = 1
  AND js_present = 1
  AND token1 IS NOT NULL
  AND token1 <> ''
  {$where_extra}
GROUP BY token1
HAVING js_clicks > ".(int)$min_clicks."
ORDER BY bot_sum DESC, js_clicks DESC
";

$res = $conn->query($sql);
if (!$res) {
    echo '<div style="color:#b00">SQL error: '.h26($conn->error).'</div><pre>'.h26($sql).'</pre>';
    exit;
}

$rows = [];
$bot_tokens = [];
while ($r = $res->fetch_assoc()) {
    // Жёстко: iFrame => бот
    $sus = (
        (int)$r['iframe_sum'] > 0 ||
        (int)$r['bot_sum'] > 0 ||
        (int)$r['webdriver_sum'] > 0 ||
        (int)$r['no_plugins_sum'] > 0 ||
        (int)$r['low_mem_sum'] > 0 ||
        (int)$r['fast_exec_sum'] > 0 ||
        (int)$r['ua_sus_sum'] > 0 ||
        (int)$r['hidden_sum'] > 0
    );
    if ($sus) {
        $rows[] = $r;
        $bot_tokens[] = (string)$r['token1'];
    }
}
$bot_tokens = array_values(array_unique($bot_tokens));

// === MyBid: GET before, PUT (с token1), GET after ===
$black_before = [];
$camp_before_req = null;
$camp_after_req  = null;
$put_req         = null;

if ($source_camp > 0) {
    // Контрольный GET до
    $camp_before_req = mybid_api_call_26('GET', $base_api.'/campaign/'.$source_camp, $MYBID_TOKEN, null);
    if (is_array($camp_before_req['response']['json'])
        && isset($camp_before_req['response']['json']['data']['black_list'])) {
        $bl = $camp_before_req['response']['json']['data']['black_list'];
        if (is_array($bl)) $black_before = array_values(array_unique(array_map('strval',$bl)));
        elseif (is_string($bl)) {
            foreach (explode(',', $bl) as $v) { $v = trim($v); if ($v!=='') $black_before[] = (string)$v; }
            $black_before = array_values(array_unique($black_before));
        }
    }

    // Сам апдейт — ШЛЁМ ИМЕННО token1, без лимитов
    if (!empty($bot_tokens)) {
        $payload = ['black_list' => $bot_tokens];
        $put_req = mybid_api_call_26('PUT', $base_api.'/campaign/'.$source_camp, $MYBID_TOKEN, $payload);
    }

    // Контрольный GET после
    $camp_after_req = mybid_api_call_26('GET', $base_api.'/campaign/'.$source_camp, $MYBID_TOKEN, null);
}

$black_after = [];
if (is_array($camp_after_req['response']['json'] ?? null)
    && isset($camp_after_req['response']['json']['data']['black_list'])) {
    $bl = $camp_after_req['response']['json']['data']['black_list'];
    if (is_array($bl)) $black_after = array_values(array_unique(array_map('strval',$bl)));
    elseif (is_string($bl)) {
        foreach (explode(',', $bl) as $v) { $v = trim($v); if ($v!=='') $black_after[] = (string)$v; }
        $black_after = array_values(array_unique($black_after));
    }
}

// Дельты: что реально появилось после PUT (по данным контрольного GET)
$added_persisted = array_values(array_diff($black_after, $black_before));
// Что мы слали, но (пока) не видим в black_after (возможно, нормализация/обрезка на стороне сервиса)
$attempted = $bot_tokens;
$persisted_now = array_values(array_intersect($attempted, $black_after));
$not_persisted = array_values(array_diff($attempted, $persisted_now));

// === Итоговый блок ===
echo '<div style="margin:10px 0;padding:10px;border:1px solid #ddd;background:#fafafa;">';
echo '<div><b>Всего найдено токенов-ботов:</b> '.count($bot_tokens).'</div>';
if ($source_camp > 0) {
    $put_http = $put_req['response']['http_code'] ?? 0;
    $put_code = $put_req['response']['json']['code'] ?? null;
    $put_msg  = $put_req['response']['json']['message'] ?? '';
    $ok = ($put_http>=200 && $put_http<300 && (int)$put_code===200);
    echo '<div><b>PUT /campaign/'.(int)$source_camp.'</b> — HTTP <b>'.$put_http.'</b>; code=<b>'.h26($put_code).'</b>; message=<b>'.h26($put_msg).'</b> ';
    echo '<span style="color:'.($ok?'#070':'#b00').'">'.($ok?'OK':'FAIL').'</span></div>';
    echo '<div>В кампании до: <b>'.count($black_before).'</b>; после: <b>'.count($black_after).'</b>; ';
    echo 'реально добавилось (видно через GET): <b>'.count($added_persisted).'</b></div>';
    if (!empty($not_persisted)) {
        echo '<div style="color:#b00;margin-top:6px;">Внимание: часть отправленных значений не видна после GET (возможна нормализация/обрезка на стороне MyBid): <b>'.count($not_persisted).'</b></div>';
    }
}
echo '</div>';

// === Дампы запросов/ответов ===
if ($camp_before_req) dump_http('GET /campaign/'.$source_camp.' (before)', $camp_before_req, $show_token);
if ($put_req)         dump_http('PUT /campaign/'.$source_camp,        $put_req,         $show_token);
if ($camp_after_req)  dump_http('GET /campaign/'.$source_camp.' (after)',  $camp_after_req,  $show_token);

// === Таблица TOP-100 токенов-ботов ===
echo '<h4 style="margin-top:15px">Топ-100 токенов-ботов</h4>';
echo '<div class="table-responsive">';
echo '<table border="1" cellpadding="4" cellspacing="0" style="border-collapse:collapse;width:100%;font-size:12px">';
echo '<thead><tr style="background:#eee">
<th>#</th><th>token1</th><th>clicks</th><th>bot_sum</th>
<th>iframe</th><th>hidden</th><th>webdriver</th><th>no_plugins</th>
<th>low_mem</th><th>fast_exec</th><th>ua_sus</th>
<th>cost</th><th>rev</th></tr></thead><tbody>';
$idx=0;
foreach($rows as $r){
    $idx++;
    if($idx>100) break;
    echo '<tr>';
    echo '<td>'.$idx.'</td>';
    echo '<td>'.h26($r['token1']).'</td>';
    echo '<td>'.(int)$r['js_clicks'].'</td>';
    echo '<td>'.(int)$r['bot_sum'].'</td>';
    echo '<td>'.(int)$r['iframe_sum'].'</td>';
    echo '<td>'.(int)$r['hidden_sum'].'</td>';
    echo '<td>'.(int)$r['webdriver_sum'].'</td>';
    echo '<td>'.(int)$r['no_plugins_sum'].'</td>';
    echo '<td>'.(int)$r['low_mem_sum'].'</td>';
    echo '<td>'.(int)$r['fast_exec_sum'].'</td>';
    echo '<td>'.(int)$r['ua_sus_sum'].'</td>';
    echo '<td>'.h26(number_format((float)$r['cost_sum'],4,'.','')).'</td>';
    echo '<td>'.h26(number_format((float)$r['rev_sum'],4,'.','')).'</td>';
    echo '</tr>';
}
if($idx===0) echo '<tr><td colspan="13" style="text-align:center;color:#777">Нет ботов</td></tr>';
echo '</tbody></table></div>';

// === Полный список токенов (для копирования/экспорта) ===
if (!empty($bot_tokens)) {
    echo '<h4 style="margin-top:16px">Полный список token1 ('.count($bot_tokens).')</h4>';
    echo '<textarea style="width:100%;height:220px;font-family:monospace">'.h26(implode("\n",$bot_tokens)).'</textarea>';
}

// SQL для быстрой отладки (коммент)
echo "\n<!-- SQL:\n".$sql."\n-->\n";
?>
