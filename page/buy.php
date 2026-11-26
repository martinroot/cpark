<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
<?php
/* page/buy.php — «Закуп»: одна страница по всем РК закупа.
 * Read-only: state ретеста + лог keeper + push.click/postback_log + ecp_geo_offer_volume.
 * Никаких записей: Kadam API со страницы не дёргается. */
error_reporting(E_ERROR | E_WARNING | E_PARSE);
ini_set('display_errors', 1);

$BUY_PAIRS = [
    1290 => ['kadam'=>'955610', 'state'=>'/var/lib/buy-states/state-955610.json',      'log'=>'/var/log/kadam-profit-keeper.log'],
    1291 => ['kadam'=>'966929', 'state'=>'/var/lib/buy-states/state-966929.json', 'log'=>null],
    1292 => ['kadam'=>'966931', 'state'=>'/var/lib/buy-states/state-966931.json', 'log'=>null],
];

/* SQL helper: та же временная рамка MSK, что у трекера */
function buy_q(string $sql): string {
    $pw = trim((string)@file_get_contents('/etc/rtb-migration/db_password'));
    if ($pw === '') return 'ERR: no db password';
    $m = @new mysqli('localhost', 'rtb_web', $pw, 'push');
    if ($m->connect_errno) return 'ERR: '.$m->connect_error;
    $m->set_charset('utf8');
    $m->query("SET SESSION time_zone='+03:00'");
    $r = $m->query($sql);
    if (!$r) { $e = $m->error; $m->close(); return 'ERR: '.$e; }
    $out = '';
    while ($row = $r->fetch_assoc()) { $out .= implode("\t", $row)."\n"; }
    $m->close();
    return rtrim($out);
}

function buy_h($x): string { return htmlspecialchars((string)($x ?? ''), ENT_QUOTES, 'UTF-8'); }
function buy_age(int $ts): string {
    $m = (int)((time()-$ts)/60);
    if ($m < 90) return $m.' мин';
    if ($m < 3600) return round($m/60,1).' ч';
    return round($m/3600,1).' дн';
}

/* keeper-лог: последняя строка ставок по гео */
function buy_keeper_rates(string $logfile): array {
    $out = [];
    if (!$logfile || !is_readable($logfile)) return $out;
    $lines = @file($logfile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$lines) return $out;
    for ($i = count($lines)-1; $i >= 0; $i--) {
        if (strpos($lines[$i], 'readback=True') === false) continue;
        if (preg_match_all('/([A-Z]{2}) ([\d.]+)->([\d.]+) epc=([\d.]+) target=([\d.]+) clicks=(\d+) payout=([\d.]+)/', $lines[$i], $mm, PREG_SET_ORDER)) {
            foreach ($mm as $x) {
                $out[$x[1]] = ['from'=>$x[2], 'to'=>$x[3], 'epc'=>$x[4], 'target'=>$x[5], 'clicks'=>(int)$x[6], 'payout'=>$x[7]];
            }
            preg_match('/\[([^\]]+)\]/', $lines[$i], $tm);
            return ['rates'=>$out, 'ts'=>$tm[1] ?? ''];
        }
    }
    return $out;
}

function buy_camp_stats(int $camp): array {
    $q1 = "SELECT CONCAT(COUNT(*),'|',COALESCE(ROUND(SUM(cpc),4),0),'|',COALESCE(ROUND(MAX(cpc),5),'-'),'|',COALESCE(ROUND(AVG(cpc),5),'-')) FROM click WHERE camp_id=$camp AND click_time>=CURDATE()";
    $q2 = "SELECT CONCAT(COUNT(*),'|',COALESCE(ROUND(SUM(payout),4),0)) FROM postback_log WHERE camp_id=$camp AND datetime>=CURDATE() AND payout>0";
    $q3 = "SELECT CONCAT(geo,'|',COUNT(*),'|',COALESCE(ROUND(SUM(cpc),4),0),'|',COALESCE(ROUND(MAX(cpc),5),0)) FROM click WHERE camp_id=$camp AND click_time>=DATE_SUB(NOW(),INTERVAL 24 HOUR) GROUP BY geo HAVING COUNT(*)>0 ORDER BY SUM(cpc) DESC LIMIT 40";
    $q4 = "SELECT CONCAT(geo,'|',COUNT(*)) FROM click WHERE camp_id=$camp AND click_time>=DATE_SUB(NOW(),INTERVAL 15 MINUTE) GROUP BY geo";
    return ['today'=>buy_q($q1), 'pb'=>buy_q($q2), 'geo24'=>buy_q($q3), 'geo15'=>buy_q($q4)];
}

function buy_geo24(int $camp): array {
    /* per-geo за 24ч: clicks, spend, avg cpc, rev (postback by click cohort) */
    $out = [];
    $r = buy_q("SELECT CONCAT(geo,'|',COUNT(*),'|',ROUND(SUM(cpc),5),'|',ROUND(AVG(cpc),6)) FROM click WHERE camp_id=$camp AND click_time>=DATE_SUB(NOW(),INTERVAL 24 HOUR) GROUP BY geo HAVING COUNT(*)>0");
    foreach (explode("\n", $r) as $line) {
        if ($line === '' || strpos($line,'ERR:') === 0) continue;
        $p = explode('|', $line);
        if (count($p) < 4) continue;
        $out[$p[0]] = ['cl'=>(int)$p[1], 'sp'=>(float)$p[2], 'rate'=>(float)$p[3], 'rev'=>0.0];
    }
    $r2 = buy_q("SELECT CONCAT(cl.geo,'|',ROUND(SUM(p.payout),5)) FROM (SELECT subid, SUM(payout) payout FROM postback_log WHERE camp_id=$camp AND payout>0 AND datetime>=DATE_SUB(NOW(),INTERVAL 24 HOUR) GROUP BY subid) p JOIN click cl ON cl.id=p.subid WHERE cl.camp_id=$camp GROUP BY cl.geo");
    foreach (explode("\n", $r2) as $line) {
        if ($line === '' || strpos($line,'ERR:') === 0) continue;
        $p = explode('|', $line);
        if (count($p) === 2 && isset($out[$p[0]])) $out[$p[0]]['rev'] = (float)$p[1];
    }
    /* актуальная ставка: средняя за последний час (ADJUST контроллера уже учтён) */
    $r3 = buy_q("SELECT CONCAT(geo,'|',ROUND(AVG(cpc),6)) FROM click WHERE camp_id=$camp AND click_time>=DATE_SUB(NOW(),INTERVAL 60 MINUTE) GROUP BY geo");
    foreach (explode("\n", $r3) as $line) {
        if ($line === '' || strpos($line,'ERR:') === 0) continue;
        $p = explode('|', $line);
        if (count($p) === 2 && isset($out[$p[0]])) $out[$p[0]]['rate'] = (float)$p[1];
    }
    return $out;
}

function buy_ecpm_by_cc(): array {
    $out = [];
    $r = buy_q("SELECT cc, MAX(ecpm) FROM ecp_geo_offer_volume GROUP BY cc");
    foreach (explode("\n", $r) as $line) {
        if ($line === '' || strpos($line,'ERR:') === 0) continue;
        $parts = explode("\t", $line);
        if (count($parts) === 2) $out[$parts[0]] = $parts[1];
    }
    return $out;
}

$cur_camp = isset($_GET['cmpid']) ? (int)$_GET['cmpid'] : 0;
/* показываем только РК, в которую зашли; без cmpid — сводку по всем */
if ($cur_camp && isset($BUY_PAIRS[$cur_camp])) {
    $BUY_PAIRS = [$cur_camp => $BUY_PAIRS[$cur_camp]];
}
$ecpm = buy_ecpm_by_cc();
?>
<style>
.buy-wrap{color:#212529}
.buy-card{background:#fff;border:1px solid #dee2e6;border-radius:6px;padding:12px 16px;margin-bottom:14px}
.buy-card h3{font-size:1.05rem;margin-bottom:8px}
.buy-algo{font-size:.85rem;line-height:1.5}
.buy-card{max-width:100%;overflow-x:auto}
.buy-scroll{overflow-x:auto;width:100%;-webkit-overflow-scrolling:touch}
.buy-tbl{width:100%;font-size:.72rem;border-collapse:collapse;table-layout:auto}
.buy-tbl td,.buy-tbl th{word-break:break-word;white-space:normal;padding:2px 4px}
.buy-tbl th,.buy-tbl td{border:1px solid #dee2e6;padding:3px 6px;text-align:center}
.buy-tbl th{background:#f8f9fa;font-weight:600}
.buy-ok{color:#0a7a2f;font-weight:600}
.buy-warn{color:#b8860b;font-weight:600}
.buy-bad{color:#b02a37;font-weight:600}
.buy-dim{color:#6c757d}
.buy-cur{outline:2px solid #198754}
.buy-note{font-size:.8rem;color:#6c757d}
</style>
<div class="buy-wrap">
<div class="buy-card">
  <h3>⚙️ Алгоритм закупки (контроллер ретеста + profit keeper)</h3>
  <div class="buy-algo">
  <b>Фазы:</b> 1) волна 25 GEO ставится на <b>START 0.0001</b> (полный countryTarget, readback) →
  2) по каждому GEO набирается <b>2 когорты × 100 свежих кликов</b> (по click.id, без пересечений, зрелость ≥10 мин) →
  3) оценка EPC когорты → <b>KILL</b> (убыточное → пол) / <b>HOLD</b> (мало данных) / <b>ADJUST</b> (ставка к <b>EPC/2</b>, шаг ≤ 0.00001) →
  4) после валидации profit keeper ведёт ставку к EPC/2 по свежим данным.<br>
  <b>Параметры ядра:</b> START 0.00010 · MIN 0.00002 · MAX 0.00100 · STEP 0.00001 · когорта 100 кл × 2 · зрелость 600 сек ·
  капы: скользящие 10 мин = <b>0.25</b>, сутки = <b>5.00</b> (guard ставит паузу, auto-resume снимает).<br>
  <span class="buy-note">EPC = выручка/клики за 24ч по стране (реальные данные трекера). Спенд = SUM(click.cpc) — tracker-observed, не биллинг Kadam. Выручка = postback_log.payout по cohort кликов. Ставка в таблице — последняя observed (MAX cpc за 24ч) и keeper target.</span>
  </div>
</div>
<?php
/* ---------- ДАШБОРД: сводка и предикт ---------- */
function buy_dash(array $pairs): void {
    $T = ['test'=>0,'fight'=>0,'plus'=>0,'minus'=>0];
    $clicks=0; $spend=0.0; $rev=0.0; $p_rev=0.0; $p_spend=0.0; $p_clk=0.0;
    foreach ($pairs as $camp => $cfg) {
        $st = json_decode((string)@file_get_contents($cfg['state']), true);
        $geos = is_array($st) ? ($st['geos'] ?? []) : [];
        $keep = $cfg['log'] ? buy_keeper_rates($cfg['log']) : [];
        $kr = $keep['rates'] ?? [];
        $g24 = buy_geo24($camp);
        foreach ($geos as $cc => $v) {
            if (!empty($v['validated'])) $T['fight']++; else $T['test']++;
        }
        foreach ($g24 as $cc => $d) {
            $clicks += $d['cl']; $spend += $d['sp']; $rev += $d['rev'];
            if (!$d['cl']) continue;
            $epc = $d['rev'] / $d['cl'];
            $rate = (isset($kr[$cc]) && (float)$kr[$cc]['to'] > 0) ? (float)$kr[$cc]['to'] : $d['rate'];
            $val = !empty($geos[$cc]['validated']);
            if ($val) { if ($epc >= $rate) $T['plus']++; else $T['minus']++; }
            /* предикт: темп последних 24ч сохраняется, ставка = целевая */
            $p_clk += $d['cl'];
            $p_rev += ($d['rev'] / $d['cl']) * $d['cl'];            // = rev24
            $p_spend += $rate * $d['cl'];                            // spend по целевой ставке
        }
    }
    $roi_now = $spend > 0 ? $rev / $spend : 0;
    $roi_pred = $p_spend > 0 ? $p_rev / $p_spend : 0;
    echo '<div class="buy-card">';
    echo '<h3>📊 Дашборд закупа</h3>';
    echo '<div style="display:flex;flex-wrap:wrap;gap:10px">';
    $tiles = [
        ['В тесте (когорты)', $T['test'].' GEO', 'blue'],
        ['В бою (validated)', $T['fight'].' GEO', 'green'],
        ['Плюсовые / минусовые', $T['plus'].' / '.$T['minus'], $T['plus']>=$T['minus']?'green':'red'],
        ['Клики 24ч', number_format($clicks,0,'',' '), ''],
        ['Факт 24ч: расх / выруч', '$'.number_format($spend,2,'.',' ').' / $'.number_format($rev,2,'.',' '), $rev>=$spend?'green':'red'],
        ['ROI факт 24ч', $roi_now? round($roi_now,2).'x' : '—', $roi_now>=1?'green':'red'],
        ['Предикт 24ч: выруч / расх', '$'.number_format($p_rev,2,'.',' ').' / $'.number_format($p_spend,2,'.',' '), ''],
        ['Предикт ROI 24ч', $roi_pred? round($roi_pred,2).'x' : '—', $roi_pred>=1?'green':'red'],
        ['Предикт профит 24ч', '$'.number_format($p_rev-$p_spend,2,'.',' '), $p_rev>=$p_spend?'green':'red'],
    ];
    foreach ($tiles as $t) {
        $c = $t[2]==='green' ? '#0a7a2f' : ($t[2]==='red' ? '#b02a37' : '#212529');
        echo '<div style="flex:1 1 150px;border:1px solid #dee2e6;border-radius:6px;padding:8px 10px;min-width:150px">'
            .'<div style="font-size:.72rem;color:#6c757d">'.buy_h($t[0]).'</div>'
            .'<div style="font-size:1.15rem;font-weight:700;color:'.$c.'">'.buy_h($t[1]).'</div></div>';
    }
    echo '</div>';
    echo '<div class="buy-note">Предикт: темп кликов и EPC последних 24ч × целевая ставка (keeper target / observed). Когорты ещё не учитывают KILL убыточных на пол — реальный профит ≥ предикта после чистки.</div>';
    echo '</div>';
}
if ($cur_camp && isset($BUY_PAIRS[$cur_camp])) { buy_dash([$cur_camp => $BUY_PAIRS[$cur_camp]]); }
else { buy_dash($BUY_PAIRS); }
?>
<?php foreach ($BUY_PAIRS as $camp => $cfg):
    $st = json_decode((string)@file_get_contents($cfg['state']), true);
    if (!is_array($st)) { echo '<div class="buy-card"><h3>РК <b>'.(int)$camp.'</b> · Kadam '.buy_h($cfg['kadam']).'</h3><div class="buy-warn">state ретеста недоступен (ожидается первый guard-прогон контроллера)</div></div>'; continue; }
    $keep = $cfg['log'] ? buy_keeper_rates($cfg['log']) : [];
    $kr = $keep['rates'] ?? [];
    $stats = buy_camp_stats($camp);
    list($t_clicks,$t_spend,$t_maxcpc,$t_avgcpc) = explode('|', $stats['today']);
    list($pb_leads,$pb_rev) = explode('|', $stats['pb']);
    $hb = $st['heartbeat'] ?? [];
    $g = $hb['guard'] ?? []; $a = $hb['apply'] ?? [];
    $epoch = $st['epoch_ts'] ?? 0;
    $geos = $st['geos'] ?? [];
    $validated = 0; $cohort1 = 0;
    foreach ($geos as $cc => $v) { if (!empty($v['validated'])) $validated++; elseif ((int)($v['applied_max_id'] ?? 0) > 0) $cohort1++; }
    $spend10 = $g['spend10m'] ?? null; $daily = $g['daily_spend'] ?? null;
    $capStop = !empty($g['cap_stop']);
    $roi = ((float)$t_spend > 0) ? round(((float)$pb_rev)/((float)$t_spend),2) : null;
?>
<div class="buy-card <?=($camp===$cur_camp?'buy-cur':'')?>">
  <h3>РК <b><?=$camp?></b> · Kadam <?=$cfg['kadam']?> · epoch <?= $epoch? buy_age($epoch).' назад' : '—' ?>
      <span class="buy-note">(state: <?= basename($cfg['state']) ?>)</span></h3>
  <div style="font-size:.85rem;margin-bottom:6px">
    Сегодня (MSK): клики <b><?=buy_h($t_clicks)?></b>, спенд <b>$<?=buy_h($t_spend)?></b>,
    постбеки <b><?=buy_h($pb_leads)?></b>, выручка <b>$<?=buy_h($pb_rev)?></b>,
    ROI <b><?= $roi!==null ? '<span class="'.($roi>=1?'buy-ok':'buy-bad').'">'.$roi.'x</span>' : '—' ?></b>
    &nbsp;|&nbsp; guard: <?= $g ? buy_age((int)($g['ts']??0)).' назад, spend10m '.buy_h(isset($spend10)?sprintf('%.4f',(float)$spend10):'?').', day '.buy_h(isset($daily)?sprintf('%.2f',(float)$daily):'?') : 'нет данных' ?>
    <?= $capStop ? '<span class="buy-bad">CAP-ПАУЗА</span>' : '' ?>
    &nbsp;|&nbsp; apply: <?= $a ? buy_age((int)($a['ts']??0)).' назад, moves '.buy_h($a['moves']??'0').', batch '.buy_h($a['batch_count']??'—') : '—' ?><br>
    <span class="<?= $validated?'buy-ok':'buy-dim' ?>">Валидировано: <?=$validated?></span> ·
    <span class="buy-warn">В когорте: <?=$cohort1?></span>
    <?= $kr ? ' · keeper: последняя сверка '.buy_h($keep['ts'] ?? '') : ' · <span class="buy-dim">keeper не подключён (ставки ведёт только ретест: START→ADJUST)</span>' ?>
  </div>
  <div class="buy-scroll"><table class="buy-tbl">
  <tr><th>GEO</th><th>Кл/15м</th><th>Кл/24ч</th><th>Расх/24ч</th><th>Доход/24ч</th><th>Профит/24ч</th><th>ROI/24ч</th><th>Ставка obs</th><th>Keeper bid→tgt</th><th>EPC</th><th>Pay ког.</th><th>Ког.</th><th>Статус</th><th>eCPM</th></tr>
  <?php
  $rows = [];
  foreach (explode("\n", $stats['geo24']) as $line) {
      if ($line === '' || strpos($line,'ERR:') === 0) continue;
      $p = explode('|', $line);
      if (count($p) < 4) continue;
      $rows[$p[0]] = ['cl'=>$p[1], 'sp'=>$p[2], 'bid'=>$p[3]];
  }
  $g24 = buy_geo24($camp);
  foreach ($g24 as $cc24 => $d24) { if (isset($rows[$cc24])) $rows[$cc24]['rev'] = $d24['rev']; }
  $rows15 = [];
  foreach (explode("\n", $stats['geo15']) as $line15) {
      if ($line15 === '' || strpos($line15,'ERR:') === 0) continue;
      $p15 = explode('|', $line15);
      if (count($p15) === 2) { $rows15[$p15[0]] = (int)$p15[1]; if (isset($rows[$p15[0]])) $rows[$p15[0]]['cl15'] = (int)$p15[1]; }
  }
  foreach ($geos as $cc => $v) {
      if (!isset($rows[$cc])) $rows[$cc] = ['cl'=>'0','sp'=>'0.0000','bid'=>'—'];
      if (isset($v['audit_clicks'])) {
          $rows[$cc]['cl'] = (string)(int)$v['audit_clicks'];
          $rows[$cc]['sp'] = sprintf('%.5f', (float)($v['audit_spend'] ?? 0));
          $rows[$cc]['rev'] = (float)($v['audit_revenue'] ?? 0);
          $rows[$cc]['algorithm_status'] = $v['algorithm_status'] ?? 'TEST';
      }
  }
  uasort($rows, function($a, $b) {
      $a15 = (int)($a['cl15'] ?? 0); $b15 = (int)($b['cl15'] ?? 0);
      if ($a15 !== $b15) return $b15 <=> $a15;
      return (int)$b['cl'] <=> (int)$a['cl'];
  });
  foreach ($rows as $cc => $r):
      $st_geo = $geos[$cc] ?? [];
      $status = $st_geo['algorithm_status'] ?? (!empty($st_geo['disabled']) ? 'STOP' : (!empty($st_geo['validated']) ? 'WORK' : 'TEST'));
      $val = $status === 'WORK';
      $coh = (int)($st_geo['cohort_count'] ?? 0);
      $pp = $st_geo['pending_payout'] ?? null;
      $kr_geo = $kr[$cc] ?? null;
      $e = $ecpm[$cc] ?? null;
  ?>
  <tr>
<?php $cl15 = $rows15[$cc] ?? 0; ?>
    <td><b><?=buy_h($cc)?></b></td>
    <td class="<?= $cl15 ? 'buy-ok' : 'buy-bad' ?>"><?= $cl15 ?: 0 ?></td>
    <td><?=buy_h($r['cl'])?></td>
    <td><?=buy_h($r['sp'])?></td>
<?php
        $g_rev  = (float)($r['rev'] ?? 0);
        $g_sp   = (float)$r['sp'];
        $g_pft  = $g_rev - $g_sp;
        $g_roi  = $g_sp > 0 ? $g_pft / $g_sp : 0.0;
        $pct    = max(-1.0, min(1.0, $g_roi)); // -1..+1 → белый→красный / белый→зелёный
        if ($g_sp > 0 || $g_rev > 0) {
            $t = abs($pct);
            $hex = $pct >= 0
                ? sprintf('%02xc99b', (int)round(0xff - (0xff - 0x79) * $t))
                : sprintf('ff%02x7d', (int)round(0xff - (0xff - 0x7d) * $t));
            $bg = 'background:linear-gradient(90deg,#fff,#'.$hex.')';
        } else { $bg = ''; }
    ?>
    <td><?= '$'.number_format($g_rev, 4, '.', '') ?></td>
    <td style="<?=$bg?>;font-weight:600"><?= '$'.number_format($g_pft, 4, '.', '') ?></td>
    <td style="<?=$bg?>;font-weight:600"><?= $g_sp > 0 ? number_format($g_roi * 100, 0).'%' : '—' ?></td>
    <td><?=buy_h($r['bid'])?></td>
    <td><?= $kr_geo ? buy_h($kr_geo['from'].' → '.$kr_geo['to']) : '<span class="buy-dim">—</span>' ?></td>
<?php $g_epc = isset($st_geo['audit_epc']) ? (float)$st_geo['audit_epc'] : null; ?>
    <td class="<?= $g_epc !== null && $g_epc >= 0.0001 ? 'buy-ok' : ($g_epc !== null ? 'buy-bad' : '') ?>"><?= $g_epc !== null ? number_format($g_epc, 6, '.', '') : '<span class="buy-dim">—</span>' ?></td>
    <td><?= $pp !== null ? '$'.buy_h(rtrim(rtrim($pp,'0'),'.')) : '<span class="buy-dim">—</span>' ?></td>
    <td><?= $val ? '2/2' : $coh.'/2' ?></td>
    <td class="<?= $status === 'STOP' ? 'buy-bad' : ($status === 'WORK' ? 'buy-ok' : 'buy-warn') ?>" style="font-weight:700"><?= buy_h($status) ?></td>
    <td><?= $e !== null ? buy_h($e) : '<span class="buy-dim">—</span>' ?></td>
  </tr>
  <?php endforeach; if (!count($rows)): ?>
  <tr><td colspan="14" class="buy-dim">Нет данных: когорты ещё не набирались (волна активируется после модерации/enable)</td></tr>
  <?php endif; ?>
  </table></div>
</div>
<?php endforeach; ?>
<div class="buy-note">Статусы: <span class="buy-ok">WORK</span> — валидировано и работает · <span class="buy-warn">TEST</span> — в когорте · <span class="buy-bad">STOP</span> — алгоритм требует остановки; изменение списка GEO временно заморожено, ставка/трафик могут остаться. Колонка «Кл/15м» — клики за 15 мин по стране (0 красным = трафик реально стоит).</div><div class="buy-note">Страница read-only. Данные: state ретеста (root-writer), keeper-лог, push.click/postback_log, ecp_geo_offer_volume. Обновление F5.</div>
</div>
</main>
