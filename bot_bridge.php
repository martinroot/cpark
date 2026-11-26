<?php
// /page/bot_bridge.php — прокладка. Всегда: fetch → bot_mark.php → редирект по результату.

$servername = "localhost";
$username = "rtb_web";
$password = trim((string) @file_get_contents('/etc/rtb-migration/db_password'));
$dbname = "push";
$conn = new mysqli($servername, $username, $password, $dbname);
try { $conn->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"); $conn->query("SET SESSION max_execution_time=60000"); $conn->query("SET SESSION tmp_table_size=16777216"); $conn->query("SET SESSION max_heap_table_size=16777216"); } catch (Throwable $rtbSqlModeEx) { error_log("rtb: session setup failed: ".$rtbSqlModeEx->getMessage()); }
$conn->query("SET SESSION time_zone='+03:00'");
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

$debug = (isset($_GET['debug']) && $_GET['debug']!=='0') ? 1 : 0;

$rtb_url = 'https://velvetflux.click/rtb/click.php?cmpid=1142';

$target = (string)($_GET['t'] ?? $_GET['target'] ?? '');
if ($target && stripos($target,'http')!==0){
    $try = strtr($target,'-_','+/');
    $dec = base64_decode($try, true);
    if ($dec && (strpos($dec,'http://')===0 || strpos($dec,'https://')===0)) $target=$dec;
}
if (!preg_match('~^https?://~i', $target)){ $target='/'; }

$cid   = isset($_GET['cid']) ? (int)$_GET['cid'] : (isset($_GET['click_id'])?(int)$_GET['click_id']:0);
$cmpid = isset($_GET['cmpid'])?(int)$_GET['cmpid']:0;
$src   = isset($_GET['src']) ? substr((string)$_GET['src'],0,64) : (isset($_GET['src_id'])?substr((string)$_GET['src_id'],0,64):'');
$pub   = isset($_GET['pub']) ? substr((string)$_GET['pub'],0,64) : '';

if ($cid>0){
    $conn->query('UPDATE `click` SET `sampled_5`=1,`js_present`=0 WHERE id='.$cid.' LIMIT 1');
}
?>
<!doctype html>
<html lang="ru">   
<head>
  <meta charset="utf-8">
  <title>Проверка</title>
  <meta name="robots" content="noindex,nofollow">
  <style>
    html,body{height:100%;margin:0}
    body{display:flex;align-items:center;justify-content:center;background:#0b0f14;color:#c9d1d9;font-family:system-ui,-apple-system,Segoe UI,Roboto,Ubuntu,'Helvetica Neue',Arial,sans-serif}
    .box{max-width:820px;padding:24px 20px;border-radius:12px;background:#111827;border:1px solid #1f2937;text-align:center;box-shadow:0 10px 30px rgba(0,0,0,.35)}
    .bar{height:6px;background:#1f2937;border-radius:4px;overflow:hidden;margin-top:14px}
    .bar>i{display:block;height:100%;width:0;background:linear-gradient(90deg,#22c55e,#3b82f6);border-radius:4px;transition:width .35s ease}
    small{opacity:.7}
  </style>
</head>
<body>
<div class="box">
  <div><?php echo $debug ? 'DEBUG' : 'Проверка…'; ?></div>
  <div class="bar"><i id="prog"></i></div>
  <small>Это займет меньше секунды</small>
</div>
<script>
(function(){
  var cid=<?php echo (int)$cid;?>, cmpid=<?php echo (int)$cmpid;?>;
  var target=<?php echo json_encode($target, JSON_UNESCAPED_SLASHES);?>;
  var rtb   = <?php echo json_encode($rtb_url, JSON_UNESCAPED_SLASHES);?>;

  var m={ua:navigator.userAgent||'',tz:(new Date()).getTimezoneOffset()*-1,lang:(navigator.language||'').toString(),iframe:0,hidden:0,mm:0};
  try{ m.iframe=(window.top!==window.self)?1:0; }catch(e){ m.iframe=1; }
  m.hidden=(document.visibilityState==='hidden'||document.hidden)?1:0;

  var payload=JSON.stringify({cid:cid,cmpid:cmpid,m:m});

  fetch('bot_mark.php',{method:'POST',headers:{'Content-Type':'application/json'},body:payload})
    .then(r=>r.json()).then(function(res){
        if(res && res.bot==1){
            location.replace(rtb); // бот → трафбэк
        } else {
            location.replace(target); // человек → оффер
        }
    })
    .catch(function(){
        // fallback: если ошибка, хотя бы в оффер
        location.replace(target);
    });
})();
</script>
</body>
</html>
