<?php
// Подключение конфига/БД, если не подключено ранее
if (!isset($conn)) {
    $cfg1 = __DIR__ . '/../include/config.php';
    $cfg2 = __DIR__ . '/include/config.php';
    if (file_exists($cfg1)) {
        include_once $cfg1;
    } elseif (file_exists($cfg2)) {
        include_once $cfg2;
    }
}

// Хелперы проверки схемы
function tableExists($conn, $table) {
    $tEsc = $conn->real_escape_string($table);
    $sql = "SELECT COUNT(*) c FROM information_schema.tables
            WHERE table_schema = DATABASE() AND table_name='{$tEsc}'";
    $r = $conn->query($sql);
    return ($r && ($row=$r->fetch_assoc()) && (int)$row['c']>0);
}
function tableHasColumns($conn, $table, $cols) {
    $tEsc = $conn->real_escape_string($table);
    $in = array_map(function($c){ return "'".str_replace("'", "''", $c)."'"; }, $cols);
    $sql = "SELECT COUNT(*) c FROM information_schema.columns
            WHERE table_schema = DATABASE() AND table_name='{$tEsc}' AND column_name IN (".implode(',',$in).")";
    $r = $conn->query($sql);
    return ($r && ($row=$r->fetch_assoc()) && (int)$row['c']===count($cols));
}

// Бэкап-таблица/колонка времени (если вдруг нет click)
$trafficTable = null;
$trafficCol = null;
if (isset($conn) && $conn) {
    $candidateTables = ['temp_click', 'clicks', 'rtb_click', 'click_log', 'click', 'stat_clicks', 'events', 'logs'];
    foreach ($candidateTables as $t) {
        $tEsc = $conn->real_escape_string($t);
        $sqlExists = "SELECT COUNT(*) AS c
                      FROM information_schema.tables
                      WHERE table_schema = DATABASE() AND table_name = '{$tEsc}'";
        $resExists = $conn->query($sqlExists);
        if ($resExists && ($row = $resExists->fetch_assoc()) && (int)$row['c'] > 0) {
            $sqlCol = "SELECT column_name, data_type
                       FROM information_schema.columns
                       WHERE table_schema = DATABASE()
                         AND table_name = '{$tEsc}'
                         AND data_type IN ('datetime','timestamp','date')
                       ORDER BY 
                         CASE WHEN column_name IN ('click_time','created_at','created','dt','datetime','time','ts','date_time') THEN 0 ELSE 1 END,
                         ordinal_position
                       LIMIT 1";
            $resCol = $conn->query($sqlCol);
            if ($resCol && ($rowCol = $resCol->fetch_assoc())) {
                $trafficTable = $t;
                $trafficCol = $rowCol['column_name'];
                break;
            }
        }
    }
}

// Доступность ботов по скорингу (достаточно click_time+bot_flag)
$botsAvailable = tableExists($conn, 'click') && tableHasColumns($conn, 'click', ['click_time','bot_flag']);

// === Агрегация по минутам (последние 120 минут) ===
// Sum(Clicks) — весь трафик (все клики); Bots — клики с bot_flag=1.
function getTrafficAndBotsPerMinuteLast2h($conn, $trafficTable, $trafficCol, $botsAvailable) {
    $labels = [];
    $total  = [];
    $bots   = [];

    $now = new DateTime('now');
    $now->setTime((int)$now->format('H'), (int)$now->format('i'), 0);
    $start = clone $now; $start->modify('-119 minutes');

    $indexMap = [];
    $cursor = clone $start;
    for ($i=0; $i<120; $i++) {
        $label = $cursor->format('H:i');
        $key = $cursor->format('Y-m-d H:i:00');
        $labels[] = $label;
        $total[] = 0;
        $bots[]  = 0;
        $indexMap[$key] = $i;
        $cursor->modify('+1 minute');
    }

    // Sum(Clicks): если есть click.click_time — берём оттуда весь трафик
    if (tableExists($conn, 'click') && tableHasColumns($conn, 'click', ['click_time'])) {
        $res = $conn->query("
            SELECT DATE_FORMAT(`click_time`, '%Y-%m-%d %H:%i:00') AS m, COUNT(*) AS c
            FROM `click`
            WHERE `click_time` >= (NOW() - INTERVAL 120 MINUTE)
            GROUP BY m ORDER BY m ASC
        ");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $m = $row['m']; $c = (int)$row['c'];
                if (isset($indexMap[$m])) $total[$indexMap[$m]] = $c;
            }
        }
    } else if ($trafficTable && $trafficCol) {
        // Бэкап (если нет click)
        $tEsc = $conn->real_escape_string($trafficTable);
        $cEsc = $conn->real_escape_string($trafficCol);
        $res = $conn->query("
            SELECT DATE_FORMAT(`{$cEsc}`, '%Y-%m-%d %H:%i:00') AS m, COUNT(*) AS c
            FROM `{$tEsc}`
            WHERE `{$cEsc}` >= (NOW() - INTERVAL 120 MINUTE)
            GROUP BY m ORDER BY m ASC
        ");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $m = $row['m']; $c = (int)$row['c'];
                if (isset($indexMap[$m])) $total[$indexMap[$m]] = $c;
            }
        }
    }

    // Bots: bot_flag=1 (любые клики, не только JS)
    if ($botsAvailable) {
        $resB = $conn->query("
            SELECT DATE_FORMAT(`click_time`, '%Y-%m-%d %H:%i:00') AS m, COUNT(*) AS c
            FROM `click`
            WHERE `click_time` >= (NOW() - INTERVAL 120 MINUTE)
              AND `bot_flag`=1
            GROUP BY m ORDER BY m ASC
        ");
        if ($resB) {
            while ($row = $resB->fetch_assoc()) {
                $m = $row['m']; $c = (int)$row['c'];
                if (isset($indexMap[$m])) $bots[$indexMap[$m]] = $c;
            }
        }
    }

    return [$labels, $total, $bots];
}

// Получение «клики за сегодня по источникам»
function getSourcesToday($conn) {
    $labels = [];
    $data = [];
    if (!$conn) return [$labels, $data];

    if (tableExists($conn, 'click') && tableExists($conn, 'source') && tableHasColumns($conn, 'click', ['click_time','source_id']) && tableHasColumns($conn, 'source', ['id','name'])) {
        // Обязательный SQL из задания (таймфрейм «сегодня»)
        $sql = "
            SELECT s.id AS source_id, s.name AS source_name, COUNT(*) AS clicks
            FROM click c
            JOIN source s ON s.id = c.source_id
            WHERE c.click_time >= CURDATE() AND c.click_time < (CURDATE() + INTERVAL 1 DAY)
            GROUP BY c.source_id
            ORDER BY clicks DESC
        ";
        if ($res = $conn->query($sql)) {
            while ($row = $res->fetch_assoc()) {
                $labels[] = ($row['source_name'] !== null && $row['source_name'] !== '') ? $row['source_name'] : ('#' . (int)$row['source_id']);
                $data[] = (int)$row['clicks'];
            }
        }
    }
    return [$labels, $data];
}

// Endpoint JSON для автообновления
if (isset($_GET['ajax']) && $_GET['ajax'] === 'traffic2h') {
    header('Content-Type: application/json; charset=utf-8');
    if (isset($conn) && $conn) {
        list($trafficLabels, $trafficTotal, $trafficBots) = getTrafficAndBotsPerMinuteLast2h($conn, $trafficTable, $trafficCol, $botsAvailable);
    } else {
        $trafficLabels = []; $trafficTotal = []; $trafficBots = [];
    }
    echo json_encode([
        'labels' => $trafficLabels,
        'data'   => $trafficTotal, // Sum(Clicks) — весь трафик
        'bots'   => $trafficBots,  // Bots — по скорингу (bot_flag=1)
        'generated_at' => date('c'),
        'bots_available' => $botsAvailable ? 1 : 0
    ]);
    exit;
}

// AJAX по источникам за сегодня
if (isset($_GET['ajax']) && $_GET['ajax'] === 'sources_today') {
    header('Content-Type: application/json; charset=utf-8');
    $labels = []; $data = [];
    if (isset($conn) && $conn) {
        list($labels, $data) = getSourcesToday($conn);
    }
    echo json_encode([
        'labels' => $labels,
        'data' => $data,
        'generated_at' => date('c')
    ]);
    exit;
}

// Клики за сегодня (как было)
$todayClicks = 0;
if (isset($conn) && $conn) {
    $tables = ['temp_click', 'clicks', 'rtb_click', 'click_log', 'click', 'stat_clicks'];
    foreach ($tables as $t) {
        $tEsc = $conn->real_escape_string($t);
        $sqlExists = "SELECT COUNT(*) AS c
                      FROM information_schema.tables
                      WHERE table_schema = DATABASE() AND table_name = '{$tEsc}'";
        $resExists = $conn->query($sqlExists);
        if ($resExists && ($row = $resExists->fetch_assoc()) && (int)$row['c'] > 0) {
            $col = null;
            $sqlCol = "SELECT column_name
                       FROM information_schema.columns
                       WHERE table_schema = DATABASE()
                         AND table_name = '{$tEsc}'
                         AND data_type IN ('date','datetime','timestamp')
                       ORDER BY ordinal_position
                       LIMIT 1";
            $resCol = $conn->query($sqlCol);
            if ($resCol && ($rowCol = $resCol->fetch_assoc())) {
                $col = $rowCol['column_name'];
            }
            $q = $col ? "SELECT COUNT(*) AS c FROM `{$tEsc}` WHERE DATE(`{$col}`) = CURDATE()"
                      : "SELECT COUNT(*) AS c FROM `{$tEsc}`";
            $resCount = @$conn->query($q);
            if ($resCount && ($rowCount = $resCount->fetch_assoc())) {
                $todayClicks = (int)$rowCount['c'];
                break;
            }
        }
    }
}

// Данные для первичного рендера графика
$trafficLabels = $trafficTotal = $trafficBots = [];
if (isset($conn) && $conn) {
    list($trafficLabels, $trafficTotal, $trafficBots) = getTrafficAndBotsPerMinuteLast2h($conn, $trafficTable, $trafficCol, $botsAvailable);
}

// Источники за сегодня — для первичного рендера
$sourcesTodayLabels = $sourcesTodayData = [];
if (isset($conn) && $conn) {
    list($sourcesTodayLabels, $sourcesTodayData) = getSourcesToday($conn);
}
?>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
  <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Дашборд</h1>
    <div class="btn-toolbar mb-2 mb-md-0"></div>
  </div>

<?php
/* Минутный график + таблица топ-20 стран: расход/доход per-minute per-camp per-geo за 3 часа */
$minClicks = [];
$minPb = [];
$minPubClicks = [];
$publisherBlacklists = [];
if (isset($conn) && $conn) {
    $r = $conn->query("SELECT DATE_FORMAT(click_time,'%Y-%m-%d %H:%i') m, camp_id, geo, ROUND(SUM(cpc),5) sp, COUNT(*) cl FROM click WHERE click_time>=DATE_SUB(NOW(),INTERVAL 185 MINUTE) GROUP BY m, camp_id, geo");
    while ($row = $r->fetch_assoc()) { $minClicks[$row['m']][(int)$row['camp_id']][$row['geo']] = ['sp'=>(float)$row['sp'],'cl'=>(int)$row['cl']]; }
    $r = $conn->query("SELECT DATE_FORMAT(datetime,'%Y-%m-%d %H:%i') m, cl.camp_id cid, cl.geo g, ROUND(SUM(payout),5) rv FROM postback_log p JOIN click cl ON cl.id=CAST(p.subid AS UNSIGNED) WHERE p.payout>0 AND p.datetime>=DATE_SUB(NOW(),INTERVAL 185 MINUTE) GROUP BY m, cid, g");
    while ($row = $r->fetch_assoc()) { $minPb[$row['m']][(int)$row['cid']][$row['g']] = (float)$row['rv']; }
    // Publisher clicks/spend by minute; revenue is separately grouped by postback minute.
    // Per-publisher ROI uses click.rev (click-cohort attribution), avoiding a heavy
    // 1:N postback join on this high-cardinality dashboard path.
    $r = $conn->query("SELECT DATE_FORMAT(click_time,'%Y-%m-%d %H:%i') m, camp_id, geo, token1 pub,
          ROUND(SUM(cpc),5) sp, ROUND(SUM(rev),5) rv, COUNT(*) cl
        FROM click WHERE click_time>=DATE_SUB(NOW(),INTERVAL 185 MINUTE) AND camp_id IN (1290,1291,1292)
          AND token1 REGEXP '^[0-9]+$' GROUP BY m,camp_id,geo,token1");
    while ($row = $r->fetch_assoc()) $minPubClicks[$row['m']][(int)$row['camp_id']][$row['geo']][(string)$row['pub']] =
        ['sp'=>(float)$row['sp'],'rv'=>(float)$row['rv'],'cl'=>(int)$row['cl']];
    $r = $conn->query("SELECT camp_id,pub_name FROM black_list_ts WHERE camp_id IN (1290,1291,1292) AND status_api=1");
    if ($r) while ($row = $r->fetch_assoc()) $publisherBlacklists[(int)$row['camp_id']][(string)$row['pub_name']] = true;
}
?>
<div class="row">
  <div class="col-12">
    <div class="card mb-4 shadow-sm">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <h5 class="mb-0">Минутный график: расход / доход</h5>
          <div>
            <select id="min-camp" class="form-control form-control-sm" style="width:auto;display:inline-block">
              <option value="all">Все РК</option>
              <option value="1290">1290</option>
              <option value="1291">1291</option>
              <option value="1292">1292</option>
            </select>
            <select id="min-geo" class="form-control form-control-sm" style="width:auto;display:inline-block">
              <option value="all">Все GEO</option>
            </select>
            <button id="min-geo-reset" class="btn btn-sm btn-outline-secondary" title="Сбросить фильтр GEO">Сбросить GEO</button>
            <select id="min-window" class="form-control form-control-sm" style="width:auto;display:inline-block">
              <option value="30">30 мин</option>
              <option value="60" selected>60 мин</option>
              <option value="120">2 часа</option>
              <option value="180">3 часа</option>
            </select>
            <button id="min-refresh" class="btn btn-sm btn-outline-secondary">Обновить</button>
          </div>
        </div>
        <canvas id="min-canvas" style="width:100%;height:320px;display:block;"></canvas>
        <div class="mt-2" style="font-size:.8rem">
          <span style="color:#b02a37">■ расход (спенд)</span>
          <span style="color:#0a7a2f;margin-left:12px">■ доход (выручка)</span>
          <span id="min-summary" style="margin-left:12px;color:#6c757d"></span>
        </div>
      </div>
    </div>
</div>

<div class="row">
  <div class="col-lg-6 col-md-12"><div class="card mb-4 shadow-sm"><div class="card-body">
    <h5>Страны (топ-20 по кликам)</h5><div class="table-responsive" id="geo-table"></div>
  </div></div></div>
  <div class="col-lg-6 col-md-12"><div class="card mb-4 shadow-sm"><div class="card-body">
    <h5>Паблишеры (топ-20 по кликам + все BL)</h5><div class="table-responsive" id="publisher-table"></div>
  </div></div></div>
</div>

<script>
(function(){
  var urlParams = new URLSearchParams(location.search);
  var clicks = <?= json_encode($minClicks, JSON_UNESCAPED_SLASHES) ?: '{}' ?>;
  var pb     = <?= json_encode($minPb, JSON_UNESCAPED_SLASHES) ?: '{}' ?>;
  var pubClicks = <?= json_encode($minPubClicks, JSON_UNESCAPED_SLASHES) ?: '{}' ?>;
  var publisherBlacklists = <?= json_encode($publisherBlacklists, JSON_UNESCAPED_SLASHES) ?: '{}' ?>;
  function allMinutes() {
    var set = {};
    for (var m in clicks) set[m]=1;
    for (var m in pb) set[m]=1;
    return Object.keys(set).sort();
  }
  function aggregate(camp, geoF, windowMin) {
    var mins = allMinutes();
    var cut = Date.now() - windowMin*60000;
    var labels=[], sp=[], rv=[], cl=[];
    var perGeo = {};
    var perPub = {};
    var tSp=0, tRv=0, tCl=0;
    for (var i=0;i<mins.length;i++) {
      var m = mins[i];
      var t = new Date(m.replace(' ','T')+'+03:00').getTime();
      if (t < cut) continue;
      var sv=0, rvv=0, cv=0;
      var srcC = clicks[m]||{}, srcP = pb[m]||{};
      var campIds = camp==='all' ? Object.keys(srcC).concat(Object.keys(srcP)) : [camp];
      var seen = {};
      for (var j=0;j<campIds.length;j++){
        var cid = campIds[j];
        if (seen[cid]) continue; seen[cid]=1;
        var geosC = (srcC[cid]||{}), geosP = (srcP[cid]||{});
        var geoList = {};
        for (var g in geosC) geoList[g]=1;
        for (var g in geosP) geoList[g]=1;
        for (var g in geoList) {
          // Publisher slice is independent of the GEO selector: aggregate each publisher across GEOs.
          var pC = (((pubClicks[m]||{})[cid]||{})[g]||{});
          for (var pid in pC) {
            var pc = pC[pid] || {sp:0,cl:0,rv:0};
            var pk = cid+'|'+pid;
            if (!perPub[pk]) perPub[pk]={camp:cid,pub:pid,sp:0,rv:0,cl:0};
            perPub[pk].sp += Number(pc.sp||0); perPub[pk].cl += Number(pc.cl||0); perPub[pk].rv += Number(pc.rv||0);
          }
          if (geoF!=='all' && g!==geoF) continue;
          var c = (geosC[g]||{sp:0,cl:0}), r = geosP[g]||0;
          sv += c.sp; cv += c.cl; rvv += r;
          if (!perGeo[g]) perGeo[g]={sp:0,rv:0,cl:0};
          perGeo[g].sp += c.sp; perGeo[g].rv += r; perGeo[g].cl += c.cl;
        }
      }
      labels.push(m.slice(11)); sp.push(sv); rv.push(rvv); cl.push(cv);
      tSp+=sv; tRv+=rvv; tCl+=cv;
    }
    return {labels:labels, sp:sp, rv:rv, cl:cl, perGeo:perGeo, perPub:perPub, tSp:tSp, tRv:tRv, tCl:tCl};
  }
  function fillGeoFilter() {
    var sel = document.getElementById('min-geo');
    var cur = sel.value || 'all';
    var set = {};
    for (var m in clicks) for (var cid in clicks[m]) for (var g in clicks[m][cid]) set[g]=1;
    for (var m in pb) for (var cid in pb[m]) for (var g in pb[m][cid]) set[g]=1;
    var opts = '<option value="all">Все GEO</option>';
    Object.keys(set).sort().forEach(function(g){ opts += '<option value="'+g+'">'+g+'</option>'; });
    sel.innerHTML = opts;
    var has = false;
    for (var i=0;i<sel.options.length;i++) if (sel.options[i].value===cur) { has=true; break; }
    sel.value = has ? cur : 'all';
  }
  function draw() {
    var canvas = document.getElementById('min-canvas');
    if (!canvas) return;
    var ctx = canvas.getContext('2d');
    var W = canvas.parentNode.clientWidth || 900, H = 320;
    canvas.width = W; canvas.height = H;
    ctx.clearRect(0,0,W,H);
    var camp = document.getElementById('min-camp').value;
    var geoF = document.getElementById('min-geo').value;
    var windowMin = parseInt(document.getElementById('min-window').value,10);
    var d = aggregate(camp, geoF, windowMin);
    if (!d.labels.length) { ctx.fillStyle='#6c757d'; ctx.font='14px sans-serif'; ctx.fillText('Нет данных за период', 20, 40); return; }
    var padL=60, padR=12, padT=12, padB=28;
    var all = d.sp.concat(d.rv);
    var maxV = Math.max.apply(null, all.concat([0.0001]));
    maxV = maxV * 1.15;
    function x(i){ return padL + (W-padL-padR) * (d.labels.length===1?0.5:(i/(d.labels.length-1))); }
    function y(v){ return padT + (H-padT-padB) * (1 - v/maxV); }
    ctx.strokeStyle='#dee2e6'; ctx.fillStyle='#6c757d'; ctx.font='10px sans-serif';
    for (var g=0;g<=4;g++){
      var yy = padT + (H-padT-padB)*g/4;
      ctx.beginPath(); ctx.moveTo(padL,yy); ctx.lineTo(W-padR,yy); ctx.stroke();
      ctx.fillText((maxV*(1-g/4)).toFixed(4), 2, yy+4);
    }
    var step = Math.max(1, Math.ceil(d.labels.length/12));
    for (var i=0;i<d.labels.length;i+=step) ctx.fillText(d.labels[i], x(i)-20, H-8);
    var bw = (W-padL-padR) / d.labels.length;
    var barW = Math.max(1, Math.min(6, bw*0.36));
    function bars(vals, color, shift){
      ctx.fillStyle=color;
      for (var i=0;i<vals.length;i++){
        var cx = padL + bw*(i+0.5);
        var yy = y(vals[i]);
        ctx.fillRect(cx - bw*0.36 + shift*barW, yy, barW, H-padB-yy);
      }
    }
    bars(d.rv, '#0a7a2f', -1);
    bars(d.sp, '#b02a37', +1);
    var roi = d.tSp>0 ? (d.tRv/d.tSp).toFixed(2)+'x' : '—';
    document.getElementById('min-summary').textContent =
      'Итого за окно: расход $'+d.tSp.toFixed(4)+' / доход $'+d.tRv.toFixed(4)+' / профит $'+(d.tRv-d.tSp).toFixed(4)+' / ROI '+roi+' / клики '+d.tCl;
    renderTable(d);
    renderPublisherTable(d);
  }
  function renderTable(d) {
    var rows = Object.keys(d.perGeo).map(function(g){
      var x = d.perGeo[g];
      var epc = x.cl>0 ? x.rv/x.cl : 0;
      var roi = x.sp>0 ? (x.rv-x.sp)/x.sp : 0;
      return {geo:g, cl:x.cl, sp:x.sp, rv:x.rv, epc:epc, roi:roi};
    });
    rows.sort(function(a,b){ return b.cl-a.cl || b.sp-a.sp; });
    rows = rows.slice(0,20);
    var html = '<table class="table table-sm" style="font-size:.8rem;width:100%">'
      +'<thead><tr><th>GEO</th><th>Клики</th><th>Расход $</th><th>Доход $</th><th>Профит $</th><th>EPC $</th><th>EPM $</th><th>CPM $</th><th>ROI</th></tr></thead><tbody>';
    function roiColor(p){ // ROI: 0% белый, минус — красный (вглубь), плюс — зелёный (вглубь); мягкие тона
      var t = Math.max(-1, Math.min(1, p));
      if (t < 0) { var k=-t; return 'rgb(255,'+Math.round(236-108*k)+','+Math.round(236-108*k)+')'; } // белый -> #ff7d7d
      var r = Math.round(236-117*t), g = Math.round(255-38*t), b = Math.round(236-85*t);
      return 'rgb('+r+','+g+','+b+')'; // белый -> #79c99b
    }
    rows.forEach(function(r){
      var profit = r.rv-r.sp;
      var style = r.sp>0 ? ' style="background:'+roiColor(r.roi)+'"' : '';
      var txt = r.sp>0 ? (r.roi*100).toFixed(0)+'%' : '—';
      html += '<tr><td><a href="#" class="geo-link" data-geo="'+r.geo+'" style="color:#0d5ba0;text-decoration:none;font-weight:600">'+r.geo+'</a></td><td>'+r.cl+'</td><td>'+r.sp.toFixed(4)+'</td><td>'+r.rv.toFixed(4)+'</td>'
        +'<td style="color:'+(profit<0?'#a13030':'#1a6b3c')+'">'+profit.toFixed(4)+'</td>'
        +'<td>'+r.epc.toFixed(6)+'</td>'
        +'<td>'+(r.cl>0?(r.rv/r.cl*1000).toFixed(4):'—')+'</td>'
        +'<td>'+(r.cl>0?(r.sp/r.cl*1000).toFixed(4):'—')+'</td>'
        +'<td class="roi-cell"'+style+'><b>'+txt+'</b></td></tr>';
    });
    if (!rows.length) html += '<tr><td colspan="9" style="color:#6c757d">Нет данных за период</td></tr>';
    html += '</tbody></table>';
    document.getElementById('geo-table').innerHTML = html;
  }
  function renderPublisherTable(d) {
    var rows = Object.keys(d.perPub||{}).map(function(k){
      var x=d.perPub[k], roi=x.sp>0?(x.rv-x.sp)/x.sp:null;
      var bl=!!((publisherBlacklists[x.camp]||{})[x.pub]);
      return {camp:x.camp,pub:x.pub,cl:x.cl,sp:x.sp,rv:x.rv,roi:roi,bl:bl};
    });
    var selectedCamp=document.getElementById('min-camp').value;
    Object.keys(publisherBlacklists||{}).forEach(function(campId){
      if(selectedCamp!=='all' && String(selectedCamp)!==String(campId)) return;
      Object.keys(publisherBlacklists[campId]||{}).forEach(function(pid){
        var found=rows.some(function(r){return String(r.camp)===String(campId) && String(r.pub)===String(pid);});
        if(!found) rows.push({camp:campId,pub:pid,cl:0,sp:0,rv:0,roi:null,bl:true});
      });
    });
    rows.sort(function(a,b){return b.cl-a.cl || b.sp-a.sp || String(a.pub).localeCompare(String(b.pub));});
    var top=rows.slice(0,20), visible={};
    top.forEach(function(r){visible[String(r.camp)+'|'+String(r.pub)]=true;});
    var extraBl=rows.filter(function(r){return r.bl && !visible[String(r.camp)+'|'+String(r.pub)];});
    rows=top.concat(extraBl);
    function esc(v){return String(v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
    function color(p){var t=Math.max(-1,Math.min(1,p)); if(t<0){var k=-t;return 'rgb(255,'+Math.round(236-108*k)+','+Math.round(236-108*k)+')';} return 'rgb('+Math.round(236-117*t)+','+Math.round(255-38*t)+','+Math.round(236-85*t)+')';}
    var html='<table class="table table-sm" style="font-size:.78rem;width:100%"><thead><tr><th>BL</th><th>РК</th><th>Паблишер</th><th>Клики</th><th>Расход $</th><th>Доход $</th><th>Профит $</th><th>ROI</th></tr></thead><tbody>';
    rows.forEach(function(r){
      var profit=r.rv-r.sp, roiTxt=r.roi===null?'—':(r.roi*100).toFixed(0)+'%';
      var bl=!!((publisherBlacklists[r.camp]||{})[r.pub]);
      var bg=r.sp>0?' style="background:'+color(r.roi)+'"':'';
      html+='<tr><td>'+(bl?'<span class="badge bg-danger" style="color:#fff!important">BL</span>':'')+'</td><td>'+esc(r.camp)+'</td><td>'+esc(r.pub)+'</td><td>'+r.cl+'</td><td>'+r.sp.toFixed(4)+'</td><td>'+r.rv.toFixed(4)+'</td><td>'+profit.toFixed(4)+'</td><td'+bg+'><b>'+roiTxt+'</b></td></tr>';
    });
    if(!rows.length) html+='<tr><td colspan="8" style="color:#6c757d">Нет паблишерских кликов за окно</td></tr>';
    html+='</tbody></table><div style="font-size:.72rem;color:#6c757d">Пабы суммарно по всем GEO; выбор GEO на эту таблицу не влияет. Окно графика, доход — click.rev по времени клика; BL — подтверждённый Kadam blacklist.</div>';
    document.getElementById('publisher-table').innerHTML=html;
  }
  function onChangeGeoFill(){ fillGeoFilter(); draw(); }
  document.getElementById('min-camp').addEventListener('change', onChangeGeoFill);
  document.getElementById('min-geo').addEventListener('change', draw);
  document.getElementById('min-geo-reset').addEventListener('click', function(){
    document.getElementById('min-geo').value = 'all'; draw();
  });
  document.getElementById('geo-table').addEventListener('click', function(e){
    var a = e.target.closest ? e.target.closest('a.geo-link') : null;
    if (!a) return;
    e.preventDefault();
    var g = a.getAttribute('data-geo');
    var sel = document.getElementById('min-geo');
    var has = false;
    for (var i=0;i<sel.options.length;i++) if (sel.options[i].value===g) { has=true; break; }
    if (!has) { var o=document.createElement('option'); o.value=g; o.textContent=g; sel.appendChild(o); }
    sel.value = g; draw();
  });
  document.getElementById('min-window').addEventListener('change', draw);
  document.getElementById('min-refresh').addEventListener('click', function(){ location.reload(); });
  window.addEventListener('resize', draw);
  function syncUrl(){
    var u = new URLSearchParams(location.search);
    u.set('camp', document.getElementById('min-camp').value);
    u.set('geo', document.getElementById('min-geo').value);
    u.set('win', document.getElementById('min-window').value);
    history.replaceState(null, '', location.pathname + '?' + u.toString());
  }
  (function applyUrl(){
    var c = urlParams.get('camp'), g = urlParams.get('geo'), w = urlParams.get('win');
    if (c) { var sc=document.getElementById('min-camp'); for (var i=0;i<sc.options.length;i++) if (sc.options[i].value===c) sc.value=c; }
    if (w) { var sw=document.getElementById('min-window'); for (var i=0;i<sw.options.length;i++) if (sw.options[i].value===w) sw.value=w; }
    if (g && g!=='all') {
      var sg=document.getElementById('min-geo');
      var o=document.createElement('option'); o.value=g; o.textContent=g;
      sg.appendChild(o); sg.value=g;
    }
  })();
  document.getElementById('min-camp').addEventListener('change', syncUrl);
  document.getElementById('min-geo').addEventListener('change', syncUrl);
  document.getElementById('min-window').addEventListener('change', syncUrl);
  fillGeoFilter(); draw(); setTimeout(draw, 400);
})();
</script>
  </div>
</div>
