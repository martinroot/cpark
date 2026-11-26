<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// === [A] Перехват фатальных ошибок и исключений ===
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error !== NULL) {
        echo "[FATAL]\n";
        print_r($error);
    }
});
set_exception_handler(function ($e) {
    echo "[EXCEPTION] " . $e->getMessage() . "\n" . $e->getTraceAsString();
});

try {
    echo "=== AUTOBID KADAM (floor) v1.0 ===\n";

    // === [1] Входные параметры ===
    $campId  = isset($_GET['camp_id']) ? (int)$_GET['camp_id'] : 0;
    $geoCode = isset($_GET['geo']) ? strtoupper(trim($_GET['geo'])) : 'RU';
    $mode    = isset($_GET['mode']) ? strtolower(trim($_GET['mode'])) : 'floor';
    $minCpc  = isset($_GET['min_cpc']) ? (float)$_GET['min_cpc'] : 0.0003;

    if ($campId <= 0) throw new Exception("camp_id не задан или некорректен");
    if ($mode !== 'floor') throw new Exception("Поддерживается только mode=floor");
    if ($minCpc <= 0) throw new Exception("min_cpc должен быть > 0");

    echo "camp_id={$campId}; geo={$geoCode}; mode={$mode}; min_cpc={$minCpc}\n";

    // === [2] Подключение к БД ===
    $conn = new mysqli("localhost", "pma", "WhoviQuayb4", "push");
    try { $conn->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"); $conn->query("SET SESSION max_execution_time=60000"); $conn->query("SET SESSION tmp_table_size=16777216"); $conn->query("SET SESSION max_heap_table_size=16777216"); } catch (Throwable $rtbSqlModeEx) { error_log("rtb: session setup failed: ".$rtbSqlModeEx->getMessage()); }
$conn->query("SET SESSION time_zone='+03:00'");
    if ($conn->connect_error) throw new Exception("Ошибка подключения к БД: " . $conn->connect_error);
    $conn->set_charset('utf8');

    // === [3] Получаем связанный source_camp (ID кампании в Kadam) ===
    $sourceCampId = null;
    $campName = '';
    $q = "SELECT `name`, `source_camp` FROM `campaings` WHERE `id` = {$campId} LIMIT 1";
    if ($res = $conn->query($q)) {
        if ($row = $res->fetch_assoc()) {
            $campName = isset($row['name']) ? $row['name'] : '';
            $sourceCampId = isset($row['source_camp']) ? trim($row['source_camp']) : '';
        }
        $res->free();
    } else {
        throw new Exception("Ошибка запроса campaings: " . $conn->error);
    }
    if (empty($sourceCampId)) throw new Exception("Не найден source_camp для camp_id={$campId}");

    echo "Кампания: {$campName}; source_camp(Kadam)={$sourceCampId}\n";

    // === [4] Подготовка API Kadam ===
    // Пытаемся подключить автолоадер, если есть (не обязателен)
    $vendorAutoload = __DIR__ . '/source/vendor/autoload.php';
    if (file_exists($vendorAutoload)) {
        require_once $vendorAutoload;
    }
    // Класс API
    $kadamApiFile = __DIR__ . '/source/kadam_api.php';
    if (!file_exists($kadamApiFile)) throw new Exception("Не найден файл API: {$kadamApiFile}");
    require_once $kadamApiFile;

    // Доступы (используем как в auto/source/s4.php)
    $appId = 141381;
    $secretKey = '<KADAM_SECRET_KEY>';
    $kadamApi = new \kadam\KadamApi($appId, $secretKey);

    // === [5] Находим ID страны в Kadam по коду GEO ===
    $countryId = null;
    try {
        $countries = $kadamApi->getCountriesTarget(); // ожидаем массив id => ['code' => 'RU', ...] или похожий
        if (is_array($countries)) {
            foreach ($countries as $cid => $cinfo) {
                // Пытаемся сопоставить по коду
                $code = '';
                if (is_array($cinfo)) {
                    if (isset($cinfo['code'])) $code = strtoupper($cinfo['code']);
                    elseif (isset($cinfo['iso'])) $code = strtoupper($cinfo['iso']);
                    elseif (isset($cinfo['name']) && strtoupper($cinfo['name']) === strtoupper($geoCode)) $code = $geoCode; // fallback
                } elseif (is_string($cinfo)) {
                    // иногда API может вернуть просто код
                    $code = strtoupper($cinfo);
                }
                if ($code === $geoCode) {
                    $countryId = (string)$cid;
                    break;
                }
            }
        }
    } catch (Throwable $te) {
        // Если не вышло через API стран — попробуем через БД (опциональная таблица)
        $countryId = null;
    }

    // Fallback: попробуем узнать из таблицы маппинга, если есть
    if ($countryId === null) {
        $mapTables = ['kadam_geolist', 'kadam_countries', 'geo_kadam'];
        foreach ($mapTables as $tbl) {
            $check = $conn->query("SHOW TABLES LIKE '{$tbl}'");
            if ($check && $check->num_rows > 0) {
                $q2 = "SELECT `kadam_id` FROM `{$tbl}` WHERE UPPER(`geo`) = '" . $conn->real_escape_string($geoCode) . "' LIMIT 1";
                if ($res2 = $conn->query($q2)) {
                    if ($row2 = $res2->fetch_assoc()) {
                        $countryId = (string)$row2['kadam_id'];
                        $res2->free();
                        break;
                    }
                    $res2->free();
                }
            }
        }
    }

    if ($countryId === null) throw new Exception("Не удалось определить countryId для GEO={$geoCode} в Kadam");

    echo "Kadam countryId для {$geoCode}: {$countryId}\n";

    // === [6] Подсчёт кликов за сегодня (UTC) по GEO с исключением текущего часа ===
    // Интервалы времени UTC
    $utc = new DateTimeZone('UTC');
    $nowUtc = new DateTime('now', $utc);
    $startUtc = (new DateTime('today', $utc))->setTime(0, 0, 0);
    // Окончание — начало текущего часа
    $endUtc = (clone $nowUtc)->setTime((int)$nowUtc->format('H'), 0, 0);

    $startStr = $startUtc->format('Y-m-d H:i:s');
    $endStr = $endUtc->format('Y-m-d H:i:s');

    $clicksToday = 0;

    // Попытки по нескольким возможным таблицам/полям
    $attempts = [
        // table, datetime_field, clicks_field, geo_field, camp_field
        ['stats_by_hour', 'date_hour', 'clicks', 'geo', 'camp_id'],
        ['stats_hourly', 'date_hour', 'clicks', 'geo', 'camp_id'],
        ['camp_stats_hour', 'dt', 'clicks', 'geo', 'camp_id'],
        ['clicks_hour', 'dt', 'clicks', 'geo', 'camp_id'],
        ['clicks', 'dt', 'cnt', 'geo', 'camp_id'],
    ];

    foreach ($attempts as $a) {
        list($tbl, $dtField, $clkField, $geoField, $campField) = $a;
        $exists = $conn->query("SHOW TABLES LIKE '{$tbl}'");
        if ($exists && $exists->num_rows > 0) {
            $sql = "SELECT SUM(`{$clkField}`) AS s FROM `{$tbl}` 
                    WHERE `{$campField}` = {$campId}
                      AND UPPER(`{$geoField}`) = '" . $conn->real_escape_string($geoCode) . "'
                      AND `{$dtField}` >= '{$startStr}' AND `{$dtField}` < '{$endStr}'";
            if ($r = $conn->query($sql)) {
                if ($row = $r->fetch_assoc()) {
                    $val = isset($row['s']) ? (int)$row['s'] : 0;
                    if ($val > 0) $clicksToday = $val;
                }
                $r->free();
            }
            // нашли рабочую таблицу — даже если там 0, выходим из цикла
            break;
        }
    }

    echo "Клики сегодня (UTC) по {$geoCode} без текущего часа: {$clicksToday}\n";

    // === [7] Контроль 50 кликов ===
    $clicksLimit = 50;
    $limitReached = ($clicksToday >= $clicksLimit);

    if ($limitReached) {
        echo "Внимание: лимит {$clicksLimit} кликов достигнут/превышен (={$clicksToday}). Продолжаем применять floor-бид.\n";
    } else {
        echo "Лимит {$clicksLimit} кликов еще не достигнут (={$clicksToday}). Применяем floor-бид.\n";
    }

    // === [8] Применяем floor min CPC для страны через Kadam API ===
    // Формируем countryTarget согласно примеру из auto/source/s4.php
    $payload = [
        'countryTarget' => [
            $countryId => [
                'bid' => $minCpc,
                'leadCost' => 0.01,
            ],
        ],
    ];

    $updRes = $kadamApi->updateCampaign($sourceCampId, $payload);

    echo "Kadam updateCampaign result:\n";
    if (is_array($updRes) || is_object($updRes)) {
        print_r($updRes);
    } else {
        var_dump($updRes);
    }

    // === [9] Лог в таблицу auto_log (если есть) ===
    $msg = "AUTOBID_KADAM_FLOOR geo={$geoCode}, min_cpc={$minCpc}, clicks_today_no_cur_hour={$clicksToday}, countryId={$countryId}";
    $taskId = isset($_GET['task_id']) ? (int)$_GET['task_id'] : 0;
    $moduleId = 32;
    $dateRun = date('Y-m-d H:i:s');
    $tblCheck = $conn->query("SHOW TABLES LIKE 'auto_log'");
    if ($tblCheck && $tblCheck->num_rows > 0) {
        $ins = $conn->prepare("INSERT INTO `auto_log` (`module_id`, `camp_id`, `last_run`, `msg`, `error`, `task_id`) VALUES (?, ?, ?, ?, ?, ?)");
        if ($ins) {
            $errMsg = '';
            $ins->bind_param('iisssi', $moduleId, $campId, $dateRun, $msg, $errMsg, $taskId);
            $ins->execute();
            $ins->close();
        }
    }

    echo "=== DONE ===\n";
} catch (Throwable $e) {
    echo "[ERROR] " . $e->getMessage() . "\n";
    // попытка записать лог об ошибке
    try {
        $conn2 = new mysqli("localhost", "pma", "WhoviQuayb4", "push");
        try { $conn2->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"); $conn2->query("SET SESSION max_execution_time=60000"); $conn2->query("SET SESSION tmp_table_size=16777216"); $conn2->query("SET SESSION max_heap_table_size=16777216"); } catch (Throwable $rtbSqlModeEx) { error_log("rtb: session setup failed: ".$rtbSqlModeEx->getMessage()); }
$conn2->query("SET SESSION time_zone='+03:00'");
        if (!$conn2->connect_error) {
            $conn2->set_charset('utf8');
            $tblCheck = $conn2->query("SHOW TABLES LIKE 'auto_log'");
            if ($tblCheck && $tblCheck->num_rows > 0) {
                $moduleId = 32;
                $campId = isset($campId) ? (int)$campId : 0;
                $msg = "AUTOBID_KADAM_FLOOR FAILED";
                $errMsg = $conn2->real_escape_string($e->getMessage());
                $dateRun = date('Y-m-d H:i:s');
                $taskId = isset($_GET['task_id']) ? (int)$_GET['task_id'] : 0;
                $conn2->query(
                    "INSERT INTO `auto_log` (`module_id`,`camp_id`,`last_run`,`msg`,`error`,`task_id`) 
                     VALUES ({$moduleId},{$campId},'{$dateRun}','{$msg}','{$errMsg}',{$taskId})"
                );
            }
        }
    } catch (Throwable $e2) {
        // игнор
    }
}