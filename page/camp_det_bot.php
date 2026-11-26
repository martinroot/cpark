--- file: /rtb/page/camp_det_bot.php
<?php
// Бот-детект по кампании (JS-трафик) — расширенная версия с понятным BotScoring
// Предполагается, что $conn (mysqli) уже создан выше (как в остальных страницах админки).

//error_reporting(E_ALL);
//ini_set('display_errors', 1);
?>
<link rel="stylesheet" type="text/css" href="/rtb/js/calendar/tcal.css" />
<script type="text/javascript" src="/rtb/js/calendar/tcal.js"></script>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
  <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
<?php
  // === Параметры ===
  $cmpid = isset($_GET['cmpid']) ? (int)$_GET['cmpid'] : 0;
  $order_by = isset($_GET['order_by']) ? $_GET['order_by'] : 'js_clicks_desc'; // js_clicks_desc | bot_pct_desc | avg_score_desc | roi_asc | roi_desc
  $min_clicks = isset($_GET['min_clicks']) ? max(0, (int)$_GET['min_clicks']) : 0;
  $only_candidates = isset($_GET['only_candidates']) ? (int)$_GET['only_candidates'] : 0; // 1 — только BL-кандидаты
  $limit_rows = isset($_GET['limit']) ? max(10, (int)$_GET['limit']) : 500;

  // Имя кампании + source_id
  $camp_name = ''; $source_id = 0;
  $result = $conn->query('SELECT `name`,`source_id` FROM `campaings` WHERE `id`='.$cmpid.' LIMIT 1');
  if ($result && $row = $result->fetch_assoc()){
    $camp_name = $row['name'];
    $source_id = (int)$row['source_id'];
    $result->free();
  }

  // === Даты ===
  $date_from = date('Y-m-d', strtotime('-90 day')).' 00:00:00';
  $date_to   = date('Y-m-d').' 23:59:00';

  $select_custom=$select_hour=$select_today=$select_yesterday=$select_l7d=$select_l14d=$select_l30d=$select_at='';

  if (!empty($_GET['fast_data'])) {
    switch ($_GET['fast_data']) {
      case 'hour':
        $date_from = date('Y-m-d H', strtotime('-4 hour')).':00:00';
        $date_to   = date('Y-m-d H', strtotime('-4 hour')).':59:00';
        $select_hour=' selected'; break;
      case 'today':
        $date_from = date('Y-m-d').' 00:00:00';
        $date_to   = date('Y-m-d').' 23:59:00';
        $select_today=' selected'; break;
      case 'yesterday':
        $date_from = date('Y-m-d', strtotime('-1 day')).' 00:00:00';
        $date_to   = date('Y-m-d', strtotime('-1 day')).' 23:59:00';
        $select_yesterday=' selected'; break;
      case 'l7d':
        $date_from = date('Y-m-d', strtotime('-7 day')).' 00:00:00';
        $date_to   = date('Y-m-d').' 23:59:00';
        $select_l7d=' selected'; break;
      case 'l14d':
        $date_from = date('Y-m-d', strtotime('-14 day')).' 00:00:00';
        $date_to   = date('Y-m-d').' 23:59:00';
        $select_l14d=' selected'; break;
      case 'l30d':
        $date_from = date('Y-m-d', strtotime('-30 day')).' 00:00:00';
        $date_to   = date('Y-m-d').' 23:59:00';
        $select_l30d=' selected'; break;
      case 'at':
        $date_from = date('Y-m-d', strtotime('-365 day')).' 00:00:00';
        $date_to   = date('Y-m-d').' 23:59:00';
        $select_at=' selected'; break;
      case 'custom':
        $date_from = $_GET['date_from'] ?? $date_from;
        $date_to   = $_GET['date_to']   ?? $date_to;
        $select_custom=' selected'; break;
    }
  } else {
    $select_custom=' selected';
  }

  $safe_from = $conn->real_escape_string($date_from);
  $safe_to   = $conn->real_escape_string($date_to);

  // === Заголовок ===
?>
    <div>
      <h1 class="h2 mb-1">Бот-детект по кампании (JS-трафик)</h1>
      <div class="text-muted" style="font-size:14px">
        Кампания: <b><?php echo htmlspecialchars($camp_name ?: ('#'.$cmpid)); ?></b>
        • Source ID: <b><?php echo (int)$source_id; ?></b>
        • Период: <b><?php echo htmlspecialchars($date_from); ?></b> → <b><?php echo htmlspecialchars($date_to); ?></b>
      </div>
    </div>

    <form>
      <div class="contaner">
        <div class="form-row align-items-center justify-content-end">
          <input type="hidden" name="p" value="camp_det_bot" />
          <input type="hidden" name="cmpid" value="<?php echo $cmpid; ?>" />
          <div class="col-lg-2 d-none d-lg-block">
            <input type="text" name="date_from" class="form-control form-control-sm tcal" value="<?php echo htmlspecialchars($date_from); ?>" />
          </div>
          <div class="col-lg-2 d-none d-lg-block">
            <input type="text" name="date_to" class="form-control form-control-sm tcal" value="<?php echo htmlspecialchars($date_to); ?>" />
          </div>
          <div class="col-lg-2 col-6">
            <select onchange="this.form.submit()" class="form-control form-control-sm" name="fast_data">
              <option <?php echo $select_custom; ?> value="custom">Custom date</option>
              <option <?php echo $select_hour; ?> value="hour">hour</option>
              <option <?php echo $select_today; ?> value="today">Today</option>
              <option <?php echo $select_yesterday; ?> value="yesterday">Yesterday</option>
              <option <?php echo $select_l7d; ?> value="l7d">Last 7 Days</option>
              <option <?php echo $select_l14d; ?> value="l14d">Last 14 Days</option>
              <option <?php echo $select_l30d; ?> value="l30d">Last 30 Days</option>
              <option <?php echo $select_at; ?> value="at">All Time</option>
            </select>
          </div>

          <div class="col-lg-2 col-6">
            <select class="form-control form-control-sm" name="order_by">
              <option value="js_clicks_desc" <?php echo $order_by==='js_clicks_desc'?'selected':''; ?>>Сорт: JS clicks ↓</option>
              <option value="bot_pct_desc" <?php echo $order_by==='bot_pct_desc'?'selected':''; ?>>Сорт: Bot% ↓</option>
              <option value="avg_score_desc" <?php echo $order_by==='avg_score_desc'?'selected':''; ?>>Сорт: AvgScore ↓</option>
              <option value="roi_desc" <?php echo $order_by==='roi_desc'?'selected':''; ?>>Сорт: ROI ↓</option>
              <option value="roi_asc" <?php echo $order_by==='roi_asc'?'selected':''; ?>>Сорт: ROI ↑</option>
            </select>
          </div>

          <div class="col-auto">
            <input type="number" min="0" name="min_clicks" class="form-control form-control-sm" style="width:120px" placeholder="min clicks" value="<?php echo (int)$min_clicks; ?>" />
          </div>

          <div class="col-auto">
            <label class="form-check-label" style="font-size:13px">
              <input type="checkbox" class="form-check-input" name="only_candidates" value="1" <?php echo $only_candidates? 'checked':''; ?> />
              Только BL-кандидаты
            </label>
          </div>

          <div class="col-auto">
            <input type="number" min="10" step="10" name="limit" class="form-control form-control-sm" style="width:100px" value="<?php echo (int)$limit_rows; ?>" title="Max rows" />
          </div>

          <div class="col-auto">
            <button type="submit" class="btn btn-outline-dark btn-sm">Показать</button>
          </div>
        </div>
      </div>
    </form>
  </div>

  <!-- Легенда BotScoring -->
  <div class="row">
    <div class="col-lg-12">
      <div class="alert alert-secondary" style="background:#111827;color:#cbd5e1;border:1px solid #1f2937">
        <b>BotScoring (0..100)</b> — среднее по кликам поле <code>bot_score</code> из таблицы <code>click</code>. Правила (из <code>bot_mark.php</code>):
        <ul class="mb-1">
          <li><code>no_js</code> → +80 (если нет JS вообще; на этой странице мы смотрим только <code>js_present=1</code>, поэтому этот пункт в расчёте для таблицы не участвует)</li>
          <li><code>iframe</code> → +40</li>
          <li><code>hidden</code> → +15</li>
          <li><code>webdriver</code> → +50</li>
          <li><code>no_interaction</code> (нет движений) → +20</li>
          <li><code>fast_exec</code> (JS &lt; 120ms) → +10</li>
          <li><code>UA-hints</code> (Headless/Phantom/Selenium/…) → +35</li>
          <li><code>no_lang</code> → +5</li>
        </ul>
        Порог: <b>60+</b> считается ботом (<code>bot_flag=1</code>). 40–59 — «подозрительные», &lt;40 — «норма».
      </div>
    </div>
  </div>

  <!-- Панель действий -->
  <div class="row mb-2">
    <div class="col">
      <a class="btn btn-outline-success btn-sm" href="/rtb/?p=camp_stat_det&cmpid=<?php echo $cmpid; ?>&fast_filter=epc0.15" role="button">FastFilter: EPM>0.1</a>
      <a class="btn btn-outline-success btn-sm" href="/rtb/?p=camp_stat_det&cmpid=<?php echo $cmpid; ?>&fast_filter=lead_0" role="button">FastFilter: Lead>0</a>
      <a class="btn btn-outline-success btn-sm" href="/rtb/?p=camp_stat_det&cmpid=<?php echo $cmpid; ?>&fast_filter=proff" role="button">FastFilter: proff>0</a>
      <a class="btn btn-outline-danger btn-sm" href="/rtb/?p=camp_det_bot&cmpid=<?php echo $cmpid; ?>&fast_data=<?php echo urlencode($_GET['fast_data'] ?? 'custom'); ?>&auto_bl=1" role="button" onclick="return confirm('Автоматически добавить в BL паблишеров с высоким бот-процентом по JS?');">Авто BL (по JS)</a>
    </div>
  </div>

<?php
  // === Основной запрос: только JS-клики ===
  // Добавлены: avg_bot_score, max_bot_score, ua_sus_sum, no_lang_sum, con_hi_sum (concurrent>16)
  $query = '
    SELECT
      token1,
      COUNT(*) AS js_clicks,
      SUM(CASE WHEN bot_flag=1 THEN 1 ELSE 0 END) AS bot_sum,
      AVG(bot_score) AS avg_bot_score,
      MAX(bot_score) AS max_bot_score,

      SUM(CASE WHEN iframe_flag=1 THEN 1 ELSE 0 END) AS iframe_sum,
      SUM(CASE WHEN vis_hidden=1 THEN 1 ELSE 0 END) AS hidden_sum,
      SUM(CASE WHEN webdriver=1 THEN 1 ELSE 0 END) AS webdriver_sum,
      SUM(CASE WHEN plugins=0 THEN 1 ELSE 0 END) AS no_plugins_sum,
      SUM(CASE WHEN mem_mb>0 AND mem_mb<256 THEN 1 ELSE 0 END) AS low_mem_sum,
      SUM(CASE WHEN mouse_move>0 THEN 1 ELSE 0 END) AS mouse_move_sum,
      SUM(CASE WHEN ttfb_js_ms>0 AND ttfb_js_ms<200 THEN 1 ELSE 0 END) AS fast_exec_sum,
      SUM(CASE WHEN (ua LIKE "%Headless%" OR ua LIKE "%Phantom%" OR ua LIKE "%Slimer%" OR ua LIKE "%node.js%" OR ua LIKE "%puppeteer%" OR ua LIKE "%Selenium%" OR ua LIKE "%HttpClient%" OR ua LIKE "%crawl%" OR ua LIKE "%bot%" OR ua LIKE "%spider%") THEN 1 ELSE 0 END) AS ua_sus_sum,
      SUM(CASE WHEN (lang IS NULL OR lang="") THEN 1 ELSE 0 END) AS no_lang_sum,
      SUM(CASE WHEN concurrent>16 THEN 1 ELSE 0 END) AS con_hi_sum,

      SUM(lp_view) AS lp_view_sum,
      SUM(CASE WHEN `lead`=1 THEN 1 ELSE 0 END) AS lead_sum,
      SUM(CASE WHEN lead2=1 THEN 1 ELSE 0 END) AS lead_sum2,
      SUM(CASE WHEN lead3=1 THEN 1 ELSE 0 END) AS lead_sum3,
      SUM(CASE WHEN lead4=1 THEN 1 ELSE 0 END) AS lead_sum4,
      SUM(cpc) AS cost_sum,
      SUM(rev) AS rev_sum
    FROM `click`
    WHERE click_time >= "'.$safe_from.'"
      AND click_time <= "'.$safe_to.'"
      AND `camp_id` = '.$cmpid.'
      AND `sampled_5` = 1
      AND `js_present` = 1
    GROUP BY `token1`
    HAVING js_clicks > '.(int)$min_clicks.'
  ';

  // сортировка
  $order_sql = ' ORDER BY js_clicks DESC ';
  if ($order_by==='bot_pct_desc')     $order_sql = ' ORDER BY (bot_sum/js_clicks) DESC ';
  elseif ($order_by==='avg_score_desc') $order_sql = ' ORDER BY avg_bot_score DESC ';
  elseif ($order_by==='roi_desc')       $order_sql = ' ORDER BY ((rev_sum-cost_sum)/NULLIF(cost_sum,0)) DESC ';
  elseif ($order_by==='roi_asc')        $order_sql = ' ORDER BY ((rev_sum-cost_sum)/NULLIF(cost_sum,0)) ASC ';

  $query .= $order_sql.' LIMIT '.(int)$limit_rows;

  $total_js_clicks=0; $total_lead=0; $total_rev=0; $total_cost=0; $total_lp_view=0; $sum_bot_clicks=0;
  $bl_move = '';
  $rev_good_pub=0; $click_good_pub=0; $cost_good_pub=0;

  // Для графика топ-20 по Bot%
  $chart_labels = []; $chart_botpct = []; $chart_clicks = [];

  // Счётчик кандидатов
  $candidates_count = 0;
?>

  <div class="row">
    <div class="col-lg-12">
      <div class="ibox3">
        <h5><?php echo htmlspecialchars($camp_name); ?> — бот-детект по паблишерам (JS-only)</h5>
        <?php include('menu_camp.php'); ?>
        <div class="table-responsive">

          <table class="table table-striped table-sm">
            <thead>
              <tr>
                <th>BL</th>
                <th>Pub</th>
                <th>JS clicks</th>
                <th>Bot% (JS)</th>
                <th>AvgScore</th>
                <th>MaxScore</th>
                <th>Tier</th>
                <th>iframe%</th>
                <th>hidden%</th>
                <th>webdriver%</th>
                <th>UA-sus%</th>
                <th>no_plugins%</th>
                <th>low_mem%</th>
                <th>mouse_move%</th>
                <th>fast_exec%</th>
                <th>no_lang%</th>
                <th>con>16%</th>
                <th>LP views</th>
                <th>CTR</th>
                <th>Leads</th>
                <th>CR</th>
                <th>L2</th>
                <th>CR2</th>
                <th>L3</th>
                <th>CR3</th>
                <th>L4</th>
                <th>CR4</th>
                <th>CPI</th>
                <th>CPM</th>
                <th>EPM</th>
                <th>Cost</th>
                <th>Rev $</th>
                <th>Proff</th>
                <th>ROI</th>
              </tr>
            </thead>
            <tbody>
<?php
  if ($result = $conn->query($query)) {
    while ($line = $result->fetch_assoc()) {
      $pub = $line['token1'];

      $js_clicks = (int)$line['js_clicks'];
      $bot_sum   = (int)$line['bot_sum'];
      $bot_pct   = $js_clicks>0 ? round(($bot_sum/$js_clicks)*100,1) : 0.0;

      $avg_score = (float)$line['avg_bot_score'];
      $max_score = (float)$line['max_bot_score'];

      $p_iframe  = $js_clicks>0 ? round(($line['iframe_sum']/$js_clicks)*100) : 0;
      $p_hidden  = $js_clicks>0 ? round(($line['hidden_sum']/$js_clicks)*100) : 0;
      $p_webdrv  = $js_clicks>0 ? round(($line['webdriver_sum']/$js_clicks)*100) : 0;
      $p_ua_sus  = $js_clicks>0 ? round(($line['ua_sus_sum']/$js_clicks)*100) : 0;
      $p_noplug  = $js_clicks>0 ? round(($line['no_plugins_sum']/$js_clicks)*100) : 0;
      $p_lowmem  = $js_clicks>0 ? round(($line['low_mem_sum']/$js_clicks)*100) : 0;
      $p_mm      = $js_clicks>0 ? round(($line['mouse_move_sum']/$js_clicks)*100) : 0;
      $p_fast    = $js_clicks>0 ? round(($line['fast_exec_sum']/$js_clicks)*100) : 0;
      $p_nolang  = $js_clicks>0 ? round(($line['no_lang_sum']/$js_clicks)*100) : 0;
      $p_conhi   = $js_clicks>0 ? round(($line['con_hi_sum']/$js_clicks)*100) : 0;

      $clicks    = $js_clicks; // короткое имя
      $lpv       = (int)$line['lp_view_sum'];
      $ctr       = $clicks>0 ? round(($lpv/$clicks)*100,2) : 0.0;

      $lead      = (int)$line['lead_sum'];
      $lead2     = (int)$line['lead_sum2'];
      $lead3     = (int)$line['lead_sum3'];
      $lead4     = (int)$line['lead_sum4'];
      $cr        = $clicks>0 ? round(($lead/$clicks)*100,2) : 0.0;
      $cr2       = $clicks>0 ? round(($lead2/$clicks)*100,2) : 0.0;
      $cr3       = $clicks>0 ? round(($lead3/$clicks)*100,2) : 0.0;
      $cr4       = $clicks>0 ? round(($lead4/$clicks)*100,2) : 0.0;

      $cost      = (float)$line['cost_sum'];
      $rev       = (float)$line['rev_sum'];
      $prof      = round($rev - $cost, 3);
      $roi       = $cost>0 ? round((($rev-$cost)/$cost)*100,1) : -100.0;

      $cpi       = $lead>0 ? round($cost/$lead,2) : ($cost>0 ? round($cost/1,2) : 0);
      $cpm       = $clicks>0 ? round(($cost/$clicks)*1000,3) : 0.0;
      $epm       = $clicks>0 ? round(($rev/$clicks)*1000,3) : 0.0;

      // Тоталы
      $total_js_clicks += $clicks;
      $total_lead      += $lead;
      $total_cost      += $cost;
      $total_rev       += $rev;
      $total_lp_view   += $lpv;
      $sum_bot_clicks  += $bot_sum;

      // BL/WL статусы
      $bl = 0; $wl = 0; $button_bl = '';

      $q_bl = 'SELECT id FROM `black_list_ts` WHERE `pub_name` = "'.$conn->real_escape_string($pub).'" AND `camp_id`='.$cmpid.' LIMIT 1';
      if ($r=$conn->query($q_bl)){ if($r->fetch_assoc()) $bl=1; $r->free(); }

      $q_wl = 'SELECT id FROM `white_list_ts` WHERE `pub_name` = "'.$conn->real_escape_string($pub).'" AND `camp_id`='.$cmpid.' LIMIT 1';
      if ($r=$conn->query($q_wl)){ if($r->fetch_assoc()) $wl=1; $r->free(); }

      if (!$bl){
        $rev_good_pub   += $rev;
        $click_good_pub += $clicks;
        $cost_good_pub  += $cost;
      }

      if (isset($_GET['wl']) && $_GET['wl']==='add' && !$wl){
        $conn->query('INSERT INTO `white_list_ts` (`pub_name`,`source_id`,`camp_id`,`status_api`) VALUES ("'.$conn->real_escape_string($pub).'", "'.$source_id.'", "'.$cmpid.'", "0")');
        $wl = 1;
      }

      if ($bl)      $button_bl = '<span class="badge bg-danger" style="color:#fff!important;">BL</span>';
      elseif ($wl)  $button_bl = '<span class="badge bg-success" style="color:#fff!important;">WL</span>';
      else          $button_bl = '';

      // Цвет фона по ROI
      $bg_color='ffffff';
      if     ($roi>50)               $bg_color='c4fca2';
      elseif ($roi>20)               $bg_color='deffc9';
      elseif ($roi>=0)               $bg_color='f4ffed';
      elseif ($roi>-30)              $bg_color='faf2f2';
      elseif ($roi>-50)              $bg_color='ffdede';
      else                           $bg_color='faa7a7';

      // Tier по AvgScore
      $tier = ($avg_score>=60) ? 'BOT' : (($avg_score>=40)? 'SUSP' : 'OK');

      // Логика кандидата в BL: высокий Bot% или высокий AvgScore; можно усиливать условия по ROI/кликам
      $is_candidate = ( ($bot_pct>=50) || ($avg_score>=60) );
      if ($clicks>10 && $is_candidate && !$bl) { $bl_move .= $pub."\n"; }
      if ($is_candidate) $candidates_count++;

      // Фильтр «только кандидаты»
      if ($only_candidates && !$is_candidate) continue;

      // Данные для графика (топ-20)
      if (count($chart_labels) < 20) {
        $chart_labels[] = $pub;
        $chart_botpct[] = $bot_pct;
        $chart_clicks[] = $clicks;
      }

      echo '<tr style="background-color:#'.$bg_color.'!important;">
        <td>'.$button_bl.'</td>
        <td>'.htmlspecialchars($pub).'</td>
        <td>'.$clicks.'</td>

        <td>
          <div style="min-width:90px">
            <div style="height:6px;background:#1f2937;border-radius:3px;overflow:hidden">
              <div style="height:6px;width:'.min(100,$bot_pct).'%;background:'.($bot_pct>=50?'#ef4444':'#22c55e').';"></div>
            </div>
            <div style="font-size:11px">'.number_format($bot_pct,1).'%</div>
          </div>
        </td>

        <td>'.round($avg_score,1).'</td>
        <td>'.round($max_score,0).'</td>
        <td>'.($tier==='BOT' ? '<span class="badge bg-danger" style="color:#fff">BOT</span>' : ($tier==='SUSP' ? '<span class="badge bg-warning">SUSP</span>' : '<span class="badge bg-success" style="color:#fff">OK</span>')).'</td>

        <td>'.$p_iframe.'%</td>
        <td>'.$p_hidden.'%</td>
        <td>'.$p_webdrv.'%</td>
        <td>'.$p_ua_sus.'%</td>
        <td>'.$p_noplug.'%</td>
        <td>'.$p_lowmem.'%</td>
        <td>'.$p_mm.'%</td>
        <td>'.$p_fast.'%</td>
        <td>'.$p_nolang.'%</td>
        <td>'.$p_conhi.'%</td>

        <td>'.$lpv.'</td>
        <td>'.$ctr.'</td>
        <td>'.$lead.'</td>
        <td>'.$cr.'</td>
        <td>'.$lead2.'</td>
        <td>'.$cr2.'</td>
        <td>'.$lead3.'</td>
        <td>'.$cr3.'</td>
        <td>'.$lead4.'</td>
        <td>'.$cr4.'</td>
        <td>'.$cpi.'</td>
        <td>'.$cpm.'</td>
        <td>'.$epm.'</td>
        <td>'.round($cost,3).'</td>
        <td>'.round($rev,3).'</td>
        <td>'.$prof.'</td>
        <td>'.$roi.'%</td>
      </tr>';
    }
    $result->free();
  }

  // Totals по JS
  $roi_tot = $total_cost>0 ? round((($total_rev-$total_cost)/$total_cost)*100,1) : -100;
  $cr_tot  = $total_js_clicks>0 ? round(($total_lead/$total_js_clicks)*100,2) : 0.0;
  $cpi_tot = $total_lead>0 ? round($total_cost/$total_lead,2) : ($total_cost>0 ? round($total_cost/1,2) : 0);
  $cpm_tot = $total_js_clicks>0 ? round(($total_cost/$total_js_clicks)*1000,3) : 0.0;
  $epm_tot = $total_js_clicks>0 ? round(($total_rev/$total_js_clicks)*1000,3) : 0.0;
  $ctr_tot = $total_js_clicks>0 ? round(($total_lp_view/$total_js_clicks)*100,2) : 0.0;
?>
              <tr style="background:#0b1220;color:#cbd5e1">
                <td>-</td>
                <td>total (JS):</td>
                <td><b><?php echo $total_js_clicks; ?></b></td>
                <td><b><?php echo ($total_js_clicks>0 ? round(($sum_bot_clicks/$total_js_clicks)*100,1) : 0).'%'; ?></b></td>
                <td colspan="2"><b>—</b></td>
                <td><b><?php echo (int)$candidates_count; ?> cand</b></td>
                <td colspan="7">—</td>
                <td><b><?php echo $total_lp_view; ?></b></td>
                <td><b><?php echo $ctr_tot; ?></b></td>
                <td><b><?php echo $total_lead; ?></b></td>
                <td><b><?php echo $cr_tot; ?></b></td>
                <td colspan="4">—</td>
                <td><b><?php echo $cpi_tot; ?></b></td>
                <td><b><?php echo $cpm_tot; ?></b></td>
                <td><b><?php echo $epm_tot; ?></b></td>
                <td><b><?php echo round($total_cost,3); ?></b></td>
                <td><b><?php echo round($total_rev,3); ?></b></td>
                <td><b><?php echo round($total_rev-$total_cost,2); ?></b></td>
                <td><b><?php echo $roi_tot; ?>%</b></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

<?php
  // EPC/EPM по good-pub (не в BL), по JS-кликам
  $epc = $click_good_pub>0 ? round($rev_good_pub/$click_good_pub,5) : 0.0;
  $epm = round($epc*1000,5);
?>
      <div class="row">
        <div class="col-md-6">
          <h5>EPC=<b><?php echo $epc; ?></b> (по JS)</h5>
          <h4>EPM=<b><?php echo $epm; ?></b> (Доход на 1000 JS-кликов по non-BL)</h4>
        </div>
        <div class="col-md-6">
          <h5>BL-кандидаты (лог):</h5>
          <?php
            echo '<textarea style="width:100%;height:120px">'.$bl_move.'</textarea>';
          ?>
        </div>
      </div>

      <!-- Мини-график: топ-20 пабов по Bot% -->
      <div class="card mt-3" style="background:#111827;border:1px solid #1f2937">
        <div class="card-body">
          <h5 class="card-title" style="color:#cbd5e1">Top-20 Bot% по паблишерам (JS)</h5>
          <canvas id="chartBotPct" height="160"></canvas>
        </div>
      </div>

    </div>
  </div>
</main>

<!-- Chart.js (CDN) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function(){
  try{
    var ctx = document.getElementById('chartBotPct');
    if (!ctx) return;
    var labels = <?php echo json_encode($chart_labels, JSON_UNESCAPED_UNICODE); ?>;
    var dataPct = <?php echo json_encode($chart_botpct); ?>;
    var dataClicks = <?php echo json_encode($chart_clicks); ?>;

    var ds1 = {
      label: 'Bot% (JS)',
      data: dataPct,
      type: 'bar'
    };
    var ds2 = {
      label: 'JS clicks',
      data: dataClicks,
      type: 'line',
      yAxisID: 'y1'
    };

    new Chart(ctx, {
      data: {
        labels: labels,
        datasets: [ds1, ds2]
      },
      options: {
        responsive: true,
        interaction: { mode: 'index', intersect: false },
        scales: {
          y:   { beginAtZero: true, title: { display: true, text: 'Bot %' } },
          y1:  { beginAtZero: true, position: 'right', title: { display: true, text: 'JS clicks' }, grid: { drawOnChartArea: false } },
          x:   { ticks: { maxRotation: 60, minRotation: 0, autoSkip: true, maxTicksLimit: 20 } }
        },
        plugins: {
          legend: { position: 'top' },
          tooltip: { callbacks: {
            label: (ctx)=> (ctx.dataset.label+': '+ctx.formattedValue+(ctx.dataset.label.includes('%')?'%':'')) }
          }
        }
      }
    });
  }catch(e){}
})();
</script>
