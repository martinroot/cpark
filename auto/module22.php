<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

/*
 * ВАЖНО: для детерминированной точности храните current_bid как DECIMAL(10,6)
 * ALTER TABLE kadam_geo_bid_control MODIFY current_bid DECIMAL(10,6) NOT NULL;
 */

$startTime = microtime(true);

// === [A] Ловим фатальные ошибки ===
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error !== NULL) {
        echo "<b style='color:red'>FATAL ERROR:</b><br><pre>";
        print_r($error);
        echo "</pre>";
    }
});
set_exception_handler(function ($e) {
    echo "<b style='color:darkred'>EXCEPTION:</b><br><pre>";
    echo $e->getMessage() . "\n" . $e->getTraceAsString();
    echo "</pre>";
});

try {
    echo '<h4>============= КАДАМ ПОПС CPC БИД МЕНЕДЖЕР v2.2 (скорость отдачи + decay/reset + clamp 6 знаков) =============</h4>';

    // === Подключение к БД ===
    $conn = new mysqli("localhost", "pma", "WhoviQuayb4", "push");
    try { $conn->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"); $conn->query("SET SESSION max_execution_time=60000"); $conn->query("SET SESSION tmp_table_size=16777216"); $conn->query("SET SESSION max_heap_table_size=16777216"); } catch (Throwable $rtbSqlModeEx) { error_log("rtb: session setup failed: ".$rtbSqlModeEx->getMessage()); }
$conn->query("SET SESSION time_zone='+03:00'");
    if ($conn->connect_error) throw new Exception("Ошибка подключения к БД: " . $conn->connect_error);
    $conn->set_charset("utf8");

    // ====== [0] Обязательный отчёт по источникам за сегодня (TZ -04:00) ======
    $sql_sources_today = "
SELECT
  s.id AS source_id,
  s.name AS source_name,
  COUNT(*) AS clicks,
  SUM(c.cpc) AS spend,
  SUM(c.rev) AS revenue,
  SUM(c.rev) - SUM(c.cpc) AS profit
FROM click c
JOIN source s ON s.id = c.source_id
WHERE c.click_time >= (DATE(NOW() - INTERVAL 4 HOUR) + INTERVAL 4 HOUR)
  AND c.click_time <  (DATE(NOW() - INTERVAL 4 HOUR) + INTERVAL 1 DAY + INTERVAL 4 HOUR)
GROUP BY s.id, s.name
ORDER BY clicks DESC";
    $conn->query($sql_sources_today); // без обработки — только выполнение

    // ====== [1] Константы ======
    $MIN_BID    = 0.0001;
    $MAX_BID    = 0.0050;     // ограничитель по требованию
    $START_BID  = 0.0001;     // стартовый бид
    $BID_STEP   = 0.00005;
    $MAX_CLICKS = 300;
    $MIN_CLICKS = 100;

    $AUTO_STOP_NEGATIVE = -0.8;
    $INTERVAL_MINUTES = 20;             // Период повышения
    $MIN_CLICKS_PER_HOUR = 8;           // Минимум кликов за час, чтоб не трогать BID
    $MIN_CLICKS_PER_INTERVAL = 2;       // Минимум кликов за интервал (20 мин)

    // Новые пороги для decay/reset
    $IDLE_DECAY_HOURS = 24;       // если нет кликов более 24ч — начинаем понижать bid
    $DECAY_STEP_HOURS = 6;        // шаг понижения раз в N часов
    $PAUSE_RESET_DAYS = 2;        // если пауза более N дней — сбрасываем в старт
    $IDLE_RESET_DAYS  = 3;        // если простои более N дней — полный сброс в старт
    $DECAY_STEP       = $BID_STEP;

    $DEBUG = 0;

    // ====== Helper: унифицированная нормализация бида (6 знаков, зажим в диапазон) ======
    function clamp_bid(float $x): float {
        global $MIN_BID, $MAX_BID;
        $x = max($MIN_BID, min($MAX_BID, $x));
        return (float) number_format($x, 6, '.', '');
    }

    // ====== [2] GEO-карты ======
    $geo_list = [];
    $res = $conn->query("SELECT cc, kadam_id FROM kadam_geolist");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $geo_list[$row['cc']] = $row['kadam_id'];
        }
        $res->free();
    }

    // ====== [3] Инициализация контроля (start bid = 0.000100) ======
    foreach ($geo_list as $cc => $kadam_id) {
        $q = "SELECT id FROM kadam_geo_bid_control WHERE kadam_id='".$conn->real_escape_string($kadam_id)."'";
        $r = $conn->query($q);
        if ($r && $r->num_rows == 0) {
            $conn->query(
                "INSERT INTO kadam_geo_bid_control (cc, kadam_id, current_bid, last_update_time, clicks, profit, status, last_click_time)
                 VALUES ('".$conn->real_escape_string($cc)."', '".$conn->real_escape_string($kadam_id)."', ".number_format($START_BID, 6, '.', '').", NOW(), 0, 0, 'active', NULL)"
            );
        }
        if ($r) $r->free();
    }

    // ====== [4] Статистика по GEO ======
    // a) За 24 часа
    $stats_24h = [];
    $res = $conn->query("
        SELECT geo, COUNT(*) as clicks, SUM(rev) as profit, MAX(click_time) as last_click
        FROM click
        WHERE click_time >= NOW() - INTERVAL 24 HOUR
        GROUP BY geo
    ");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $stats_24h[$row['geo']] = [
                'clicks' => (int)$row['clicks'],
                'profit' => round((float)$row['profit'], 4),
                'last_click' => $row['last_click']
            ];
        }
        $res->free();
    }

    // b) За 1 час
    $stats_1h = [];
    $res = $conn->query("
        SELECT geo, COUNT(*) as clicks
        FROM click
        WHERE click_time >= NOW() - INTERVAL 1 HOUR
        GROUP BY geo
    ");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $stats_1h[$row['geo']] = (int)$row['clicks'];
        }
        $res->free();
    }

    // c) За INTERVAL (20 мин)
    $stats_interval = [];
    $res = $conn->query("
        SELECT geo, COUNT(*) as clicks
        FROM click
        WHERE click_time >= NOW() - INTERVAL $INTERVAL_MINUTES MINUTE
        GROUP BY geo
    ");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $stats_interval[$row['geo']] = (int)$row['clicks'];
        }
        $res->free();
    }

    // ====== Вспомогательная: безопасная повторная вставка пустого GEO в ecp_geo_offer_volume ======
    function upsert_empty_geo_volume(mysqli $conn, string $cc): bool
    {
        $columns = [];
        $geoCol = null;
        $volumeCol = null;
        $revCol = null;
        $epmCol = null;
        $offerCol = null;

        $d = $conn->query("DESCRIBE ecp_geo_offer_volume");
        if (!$d) return false;
        while ($r = $d->fetch_assoc()) {
            $columns[] = $r['Field'];
        }
        $d->free();

        foreach ($columns as $c) {
            $lc = strtolower($c);
            if (in_array($lc, ['geo', 'cc', 'country'])) $geoCol = $c;
            if (in_array($lc, ['volume', 'vol'])) $volumeCol = $c;
            if (in_array($lc, ['rev', 'revenue'])) $revCol = $c;
            if (in_array($lc, ['epm', 'rpm'])) $epmCol = $c;
            if (in_array($lc, ['offer_id', 'offer'])) $offerCol = $c;
        }
        if ($geoCol === null) return false;

        $fields = [$geoCol];
        $values = ["'".$conn->real_escape_string($cc)."'"];
        $updates = [];

        if ($offerCol !== null) { $fields[] = $offerCol; $values[] = "0"; $updates[] = "$offerCol=$offerCol"; }
        if ($volumeCol !== null) { $fields[] = $volumeCol; $values[] = "0"; $updates[] = "$volumeCol=0"; }
        if ($revCol !== null) { $fields[] = $revCol; $values[] = "0"; $updates[] = "$revCol=0"; }
        if ($epmCol !== null) { $fields[] = $epmCol; $values[] = "0"; $updates[] = "$epmCol=0"; }

        $sql = "INSERT INTO ecp_geo_offer_volume (".implode(",", $fields).") VALUES (".implode(",", $values).")";
        if (!empty($updates)) {
            $sql .= " ON DUPLICATE KEY UPDATE ".implode(", ", $updates);
        }
        return (bool)$conn->query($sql);
    }

    // ====== [5] Управление BID по каждой стране ======
    $countryBids = [];
    $log = [];
    $now = time();
    $retestGeos = []; // гео, которые нужно повторно создать в ecp_geo_offer_volume

    $res = $conn->query("SELECT * FROM kadam_geo_bid_control");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $cc = $row['cc'];
            $kadam_id = $row['kadam_id'];
            $bid = clamp_bid((float)$row['current_bid']); // нормализуем на входе
            $status = $row['status'];
            $last_update = strtotime($row['last_update_time'] ?? '1970-01-01 00:00:00');
            $stored_last_click = $row['last_click_time'] ? strtotime($row['last_click_time']) : null;

            // За сутки
            $clicks_24h = $stats_24h[$cc]['clicks'] ?? 0;
            $profit = $stats_24h[$cc]['profit'] ?? 0.0;
            $last_click_time = $stats_24h[$cc]['last_click'] ?? ($row['last_click_time'] ?? null);
            $last_click_ts = $last_click_time ? strtotime($last_click_time) : $stored_last_click;

            // За час
            $clicks_1h = $stats_1h[$cc] ?? 0;
            // За 20 мин
            $clicks_interval = $stats_interval[$cc] ?? 0;

            $reason = ""; $action = "";

            // === [5.1] Жёсткие триггеры СТОП ===
            if ($profit < $AUTO_STOP_NEGATIVE && $clicks_24h > $MIN_CLICKS) {
                $status = 'paused';
                $bid = clamp_bid($MIN_BID);
                $reason = "СТОП: минус ($profit) + клики $clicks_24h";
                $action = 'auto-stop';
            } elseif ($clicks_24h > $MAX_CLICKS) {
                $status = 'paused';
                $bid = clamp_bid($MIN_BID);
                $reason = "СТОП: оверобъём ($clicks_24h)";
                $action = 'auto-overflow';
            } else {
                // === [5.2] DECAY/RESET ===
                $hours_since_last_click = is_null($last_click_ts) ? PHP_INT_MAX : floor(($now - $last_click_ts) / 3600);
                $hours_since_update = floor(($now - $last_update) / 3600);

                // [A] reset из паузы
                if ($status === 'paused' && $hours_since_update >= ($PAUSE_RESET_DAYS*24)) {
                    $status = 'active';
                    $bid = clamp_bid($START_BID);
                    $reason = "RESET: пауза > {$PAUSE_RESET_DAYS}д, возвращаем в старт";
                    $action = 'reset-from-pause';
                    $retestGeos[] = $cc;
                }
                // [B] reset по простоям
                elseif ($hours_since_last_click >= ($IDLE_RESET_DAYS*24)) {
                    $status = 'active';
                    $bid = clamp_bid($START_BID);
                    $reason = "RESET: нет кликов > {$IDLE_RESET_DAYS}д, возврат в старт";
                    $action = 'reset-from-idle';
                    $retestGeos[] = $cc;
                }
                // [C] decay по шагам
                elseif ($hours_since_last_click >= $IDLE_DECAY_HOURS && $hours_since_update >= $DECAY_STEP_HOURS && $status === 'active') {
                    if ($bid > $MIN_BID) {
                        $bid = clamp_bid($bid - $DECAY_STEP);
                        $reason = "DECAY: нет кликов {$hours_since_last_click}ч, снижаем BID: $bid";
                        $action = 'bid-down';
                    }
                }

                // === [5.3] Повышение, если нет иных причин ===
                if ($status == 'active' && $reason === "") {
                    $minutes_since_update = ($now - $last_update) / 60;
                    if ($minutes_since_update >= $INTERVAL_MINUTES) {
                        if ($clicks_1h > $MIN_CLICKS_PER_HOUR) {
                            $reason = "Скорость OK ($clicks_1h кликов/ч), BID не трогаем";
                            $action = 'no-change';
                        } elseif ($clicks_interval < $MIN_CLICKS_PER_INTERVAL) {
                            $bid = clamp_bid($bid + $BID_STEP);
                            $reason = "Мало кликов ($clicks_interval за $INTERVAL_MINUTES мин), поднимаем BID: $bid";
                            $action = 'bid-up';
                        } else {
                            $reason = "Трафик средний ($clicks_interval/$INTERVAL_MINUTES мин)";
                            $action = 'no-change';
                        }
                    } else {
                        $reason = "Ещё не прошло $INTERVAL_MINUTES мин после прошлого обновления";
                        $action = 'wait';
                    }
                }
            }

            // Окончательная нормализация перед записью/отправкой
            $bid = clamp_bid($bid);

            // Обновляем таблицу контроля
            $upd = "UPDATE kadam_geo_bid_control 
                    SET current_bid=$bid, status='".$conn->real_escape_string($status)."', last_update_time=NOW(), clicks=$clicks_24h, profit=$profit, last_click_time=" . ($last_click_ts ? "'".date('Y-m-d H:i:s', $last_click_ts)."'" : "NULL") . "
                    WHERE kadam_id='".$conn->real_escape_string($kadam_id)."'";
            $conn->query($upd);

            // Только активные — в Kadam API
            if ($status == 'active') {
                $countryBids[$kadam_id] = [
                    'bid' => (float) number_format($bid, 6, '.', ''), // жёстко 6 знаков → не округлится до 0.001
                    'leadCost' => 0.01
                ];
            }

            $log[] = "$cc [$kadam_id]: clicks_24h=$clicks_24h, clicks_1h=$clicks_1h, clicks_20min=$clicks_interval, profit=$profit, bid=$bid, status=$status | $reason";
            if ($DEBUG) echo "<pre>$cc | $reason</pre>";
        }
        $res->free();
    }

    // ====== [6] Передаём bids в Kadam API ======
    if (!empty($countryBids)) {
        require_once __DIR__ . '/source/vendor/autoload.php';
        $appId = 141381;
        $secretKey = '<KADAM_SECRET_KEY>';
        $kadamApi = new \kadam\KadamApi($appId, $secretKey);
        $campaignId = $source_camp ?? 821821;
        try {
            $response = $kadamApi->updateCampaign($campaignId, ['countryTarget' => $countryBids]);
            echo "<h2>Передаём bids в Kadam:</h2><pre>"; print_r($countryBids); echo "</pre>";
            echo "<h2>Ответ Kadam:</h2><pre>"; print_r($response); echo "</pre>";
        } catch (\Throwable $e) {
            echo "<div style='color:red'>Ошибка Kadam API: ".$e->getMessage()."</div>";
        }
    }

    // ====== [6.1] Повторное наполнение ecp_geo_offer_volume пустыми GEO (idempotent) ======
    $retestGeos = array_values(array_unique(array_filter($retestGeos)));
    $inserted = 0; $failed = 0;
    foreach ($retestGeos as $cc) {
        $ok = upsert_empty_geo_volume($conn, $cc);
        if ($ok) $inserted++; else $failed++;
    }
    if (!empty($retestGeos)) {
        echo "<h3>Повторная вставка пустых GEO в ecp_geo_offer_volume</h3>";
        echo "<div>Всего: ".count($retestGeos).", вставлено/обновлено: $inserted, ошибок: $failed</div>";
        echo "<pre>"; print_r($retestGeos); echo "</pre>";
    }

    // ====== [7] ВИЗУАЛЬНЫЙ ЧЕК ======
    echo '<h2>Статус по GEO (kadam_geo_bid_control):</h2>';
    echo '<table border="1" cellpadding="5" style="border-collapse:collapse;font-size:15px">';
    echo '<tr><th>🌏 GEO</th><th>📊 BID</th><th>👀 24ч</th><th>👀 1ч</th><th>👀 20мин</th><th>💰 Профит</th><th>🕓 Последний клик</th><th>⏱ Обновлён</th><th>⚡️ Статус</th><th>💬 Причина</th></tr>';
    $res = $conn->query("SELECT * FROM kadam_geo_bid_control ORDER BY clicks DESC");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $cc = $row['cc'];
            $bid = (float) number_format((float)$row['current_bid'], 6, '.', '');
            $clicks_24h = (int)$row['clicks'];
            $profit = (float)$row['profit'];
            $last_click_time = $row['last_click_time'] ? date('m-d H:i', strtotime($row['last_click_time'])) : "-";
            $last_update = $row['last_update_time'] ? date('m-d H:i', strtotime($row['last_update_time'])) : "-";
            $status = $row['status'];
            $clicks_1h = $stats_1h[$cc] ?? 0;
            $clicks_20min = $stats_interval[$cc] ?? 0;

            $bg = "#FFF"; $reason = ''; $emoji = '';

            if ($status == 'paused') {
                if ($profit < 0) { $bg = "#FFBABA"; $emoji = "🛑"; $reason = "СТОП: Минус"; }
                else { $bg = "#D0D0D0"; $emoji = "⏸"; $reason = "Пауза"; }
            } elseif ($clicks_24h == 0) {
                $bg = "#D1E7DD"; $emoji = "🕸"; $reason = "Нет трафика";
            } elseif ($clicks_24h > 0 && $clicks_24h < 100) {
                $bg = "#FFFACD"; $emoji = "🟡"; $reason = "Тест: мало кликов";
            } elseif ($clicks_24h >= 100 && $profit < 0) {
                $bg = "#FFF0E0"; $emoji = "⚠️"; $reason = "Минус, жду STOP";
            } elseif ($clicks_24h >= 100 && $profit >= 0) {
                $bg = "#B6D7A8"; $emoji = "✅"; $reason = "Тест ОК";
            }
            if ($profit < -1) { $bg = "#FF8080"; $emoji = "💸"; $reason = "Жёсткий минус!"; }
            elseif ($profit > 0.5) { $bg = "#B6D7A8"; $emoji = "💰"; $reason = "Плюс!"; }
            if ($clicks_24h > 300) { $bg = "#FA99E2"; $emoji = "⚡️"; $reason = "Оверобъём"; }

            echo "<tr style='background:$bg'>
                <td>$cc</td><td>$bid</td><td>$clicks_24h</td><td>$clicks_1h</td><td>$clicks_20min</td><td>$profit</td>
                <td>$last_click_time</td><td>$last_update</td>
                <td style='font-weight:bold'>$emoji $status</td><td>$reason</td></tr>";
        }
        $res->free();
    }
    echo '</table>';

    // ====== [8] Лог операций ======
    echo "<h3>Лог операций:</h3><ul>";
    foreach ($log as $info) echo "<li>$info</li>";
    echo "</ul>";

    // ====== [9] Финальный лог ======
    if (function_exists('insert_log')) {
        $msg = "Kadam bids: active=".count($countryBids).", retest=".count($retestGeos);
        insert_log($conn, $task_id ?? 22, $camp_id ?? 0, $msg, "0", $task_id ?? 22);
    }

    echo "<h1>Время выполнения: ".sprintf('%.6f sec.', microtime(true) - $startTime)."</h1>";

} catch (Throwable $e) {
    echo "<b style='color:crimson'>UNCAUGHT ERROR:</b><br><pre>";
    echo $e->getMessage() . "\n" . $e->getTraceAsString();
    echo "</pre>";
}
?>
