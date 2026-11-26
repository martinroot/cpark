<?php
// /bot_mark.php — приёмник метрик и редирект на трафбэк
// GET без параметров → ранний JS (iFrame-детект)
// GET с cid → запись в БД + редирект на $trafficback
// POST → запись в БД + JSON-ответ

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$trafficback = 'https://velvetflux.click/rtb/click.php?cmpid=1142';

// DB connect
$servername = "localhost";
$username = "rtb_web";
$password = trim((string) @file_get_contents('/etc/rtb-migration/db_password'));
$dbname     = "push";
$conn = new mysqli($servername, $username, $password, $dbname);
try { $conn->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"); $conn->query("SET SESSION max_execution_time=60000"); $conn->query("SET SESSION tmp_table_size=16777216"); $conn->query("SET SESSION max_heap_table_size=16777216"); } catch (Throwable $rtbSqlModeEx) { error_log("rtb: session setup failed: ".$rtbSqlModeEx->getMessage()); }
$conn->query("SET SESSION time_zone='+03:00'");
if ($conn->connect_error) { http_response_code(500); die("DB connection failed"); }

// helpers
function norm_str($s,$len){ return substr((string)$s,0,$len); }
function norm_int($v){ return (int)$v; }

// ===== RAW INPUT
$raw = file_get_contents('php://input');
$js  = json_decode($raw,true);
$g   = $_GET; $p = $_POST;

// Унификация id
$cid = 0;
foreach ([$js,$p,$g] as $src){
    if (is_array($src)){
        if (isset($src['cid'])) $cid = (int)$src['cid'];
        elseif (isset($src['click_id'])) $cid = (int)$src['click_id'];
    }
    if ($cid>0) break;
}
if ($cid<=0){
    if ($_SERVER['REQUEST_METHOD']==='POST'){
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(400);
        echo json_encode(['ok'=>false,'error'=>'click_id_missing']);
    } else {
        // ранний GET → отдаём iFrame-детект
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html><head><meta name="robots" content="noindex,nofollow"><meta charset="utf-8"></head><body><script>
(function(){
  var TB = "'.$trafficback.'";
  try{
    if (window.top !== window.self){
      try{ if (!sessionStorage.getItem("rtb_redirected")) { sessionStorage.setItem("rtb_redirected","1"); } }catch(e){}
      location.replace(TB);
      return;
    }
  }catch(e){
    location.replace(TB);
    return;
  }
})();
</script></body></html>';
    }
    exit;
}

// cmpid
$cmpid = null;
foreach ([$js,$p,$g] as $src){
    if (is_array($src) && array_key_exists('cmpid',$src)){
        $cmpid = (int)$src['cmpid'];
        break;
    }
}

// m-блок или плоский
$m = [];
if (is_array($js) && isset($js['m']) && is_array($js['m'])){
    $m = $js['m'];
} else {
    $m = [
        'ua'       => $js['ua'] ?? ($p['ua'] ?? ($g['ua'] ?? '')),
        'iframe'   => (!empty($js['ifr']) || !empty($p['ifr']) || !empty($g['ifr'])) ? 1 : 0,
        'hidden'   => ((isset($js['vis']) && (int)$js['vis']===0) || (isset($p['vis']) && (int)$p['vis']===0) || (isset($g['vis']) && (int)$g['vis']===0)) ? 1 : 0,
        'vis'      => $js['vis'] ?? ($p['vis'] ?? ($g['vis'] ?? '')),
        'webdriver'=> (!empty($js['wd']) || !empty($p['wd']) || !empty($g['wd'])) ? 1 : 0,
        'mm'       => isset($js['mm']) ? (int)$js['mm'] : (isset($p['mm'])?(int)$p['mm'] : ((isset($js['mt'])&&$js['mt']) || (isset($p['mt'])&&$p['mt']) || (isset($g['mt'])&&$g['mt']) ? 1 : 0)),
        't'        => (int)($js['tt'] ?? ($p['tt'] ?? ($g['tt'] ?? 0))),
        'pl'       => (int)($js['pl'] ?? ($p['pl'] ?? ($g['pl'] ?? 0))),
        'tz'       => (int)($js['tz'] ?? ($p['tz'] ?? ($g['tz'] ?? 0))),
        'lang'     => (string)($js['ln'] ?? ($p['ln'] ?? ($g['ln'] ?? ''))),
        'mem'      => (int)($js['mem'] ?? ($p['mem'] ?? ($g['mem'] ?? 0))),
        'con'      => (int)($js['con'] ?? ($p['con'] ?? ($g['con'] ?? 0))),
        'js'       => (int)($js['js'] ?? ($p['js'] ?? ($g['js'] ?? 1))),
    ];
}

// нормализация
$ua  = norm_str($m['ua']??'',255);
$ln  = norm_str($m['lang']??'',64);
$tz  = norm_int($m['tz']??0);
$pl  = norm_int($m['pl']??0);
$mem = norm_int($m['mem']??0);
$con = norm_int($m['con']??0);
$tt  = norm_int($m['t']??0);
$mm  = max(0,norm_int($m['mm']??0));
$wd  = !empty($m['webdriver'])?1:0;
$ifr = !empty($m['iframe'])?1:0;
$visStr = (string)($m['vis']??'');
$hidden = !empty($m['hidden'])?1:0;
$js_present = isset($m['js']) ? (int)$m['js'] : 1;

// скоринг
$score=0; $reasons=[];
if ($js_present<=0){ $score+=80; $reasons[]='no_js'; }
if ($ifr>0){ $score+=40; $reasons[]='iframe'; }
if ($hidden || strtolower($visStr)==='hidden'){ $score+=15; $reasons[]='hidden'; }
if ($wd>0){ $score+=50; $reasons[]='webdriver'; }
if ($mm===0){ $score+=20; $reasons[]='no_interaction'; }
if ($tt>0 && $tt<120){ $score+=10; $reasons[]='fast_exec'; }
$ua_hints=['Headless','Phantom','Slimer','node.js','puppeteer','Selenium','HttpClient','crawl','bot','spider'];
foreach($ua_hints as $h){ if ($ua && stripos($ua,$h)!==false){ $score+=35; $reasons[]='ua_'.strtolower($h); break; } }
if ($ln===''){ $score+=5; $reasons[]='no_lang'; }
if ($score>100) $score=100;
$bot_flag = ($score>=60)?1:0;
if ($ifr>0 && $score<80){ $score=80; $bot_flag=1; }

// update
$sql =
'UPDATE `click` SET '.
'`sampled_5`="1",' .
'`js_present`="'.$js_present.'",' .
'`iframe_flag`="'.$ifr.'",' .
'`vis_hidden`="'.($hidden || strtolower($visStr)==='hidden' ? 1 : 0).'",' .
'`bot_score`="'.$score.'",' .
'`bot_flag`="'.$bot_flag.'",' .
'`ua`="'.$conn->real_escape_string($ua).'",' .
'`tz`="'.$tz.'",' .
'`lang`="'.$conn->real_escape_string($ln).'",' .
'`mouse_move`="'.$mm.'",' .
'`ttfb_js_ms`="'.$tt.'",' .
'`webdriver`="'.$wd.'",' .
'`plugins`="'.$pl.'",' .
'`mem_mb`="'.$mem.'",' .
'`concurrent`="'.$con.'",' .
'`updated_at`=NOW()' .
($cmpid!==null ? ',`camp_id`="'.$cmpid.'"' : '') .
($raw ? ',`bot_raw`="'.$conn->real_escape_string($raw).'"' : '') .
' WHERE `click`.`id` = '.$cid.' LIMIT 1;';

$result = $conn->query($sql);

// ===== ответ
if ($_SERVER['REQUEST_METHOD']==='POST'){
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok'=>(bool)$result,
        'id'=>$cid,
        'score'=>$score,
        'bot'=>$bot_flag,
        'db_error'=>$conn->error
    ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
} else {
    // GET с cid → редирект после записи
    header("Location: $trafficback");
    exit;
}
