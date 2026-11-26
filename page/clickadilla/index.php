<?php
// Clickadilla Campaigns UI: list campaigns via API and send publishers to blacklist via existing auto/module29.php
// Constraints: standalone page, no external deps, uses config/clickadilla.php (token, api_base) with env fallback.
// Posts blacklist to existing auto/module29.php (no duplication of logic).
try {
    if (!headers_sent()) {
        header('Content-Type: text/html; charset=utf-8');
    }
    @ini_set('display_errors', '0');
    @ini_set('log_errors', '1');

    // Compute application base (/rtb) and page base (/rtb/page/clickadilla)
    $script = $_SERVER['SCRIPT_NAME'] ?? ($_SERVER['PHP_SELF'] ?? '');
    $pageBase = rtrim(dirname($script), '/');
    $appBase  = rtrim(dirname(dirname(dirname($script))), '/');
    if ($pageBase === '') $pageBase = '/';
    if ($appBase === '') $appBase = '/';

    // Load optional config
    $cfg = [];
    $cfgPath = __DIR__ . '/../../config/clickadilla.php';
    if (is_file($cfgPath)) {
        $tmp = include $cfgPath;
        if (is_array($tmp)) { $cfg = $tmp; }
    }

    // API config with env fallback
    $apiBase = isset($cfg['api_base']) && is_string($cfg['api_base']) && $cfg['api_base'] !== '' ? $cfg['api_base'] : 'https://core.clickadilla.com/api/v1';
    $token = '';
    if (isset($cfg['token']) && is_string($cfg['token']) && $cfg['token'] !== '') {
        $token = $cfg['token'];
    } else {
        $token = getenv('CLICKADILLA_TOKEN') ?: '';
    }
    $timeout = isset($cfg['timeout']) ? (int)$cfg['timeout'] : 12;
    $tokPreviewSrc = $token !== '' ? $token : '';
    $tokenPreview = $tokPreviewSrc !== '' ? ((function_exists('mb_substr') ? mb_substr($tokPreviewSrc, 0, 4) : substr($tokPreviewSrc, 0, 4)) . '…') : '—';

    // Inputs
    $qPage   = max(1, (int)($_GET['page'] ?? 1));
    $qPer    = max(1, min(100, (int)($_GET['per'] ?? 25)));
    $qStatus = trim((string)($_GET['status'] ?? '')); // client-side filter if API doesn't support
    $qSearch = trim((string)($_GET['q'] ?? ''));

    // Helpers
    $err = null;
    $apiResponse = ['data' => [], 'meta' => ['current_page' => $qPage, 'last_page' => $qPage, 'total' => 0]];

    $httpGetJson = function (string $url, array $headers = [], int $timeout = 12): array {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_HTTPHEADER => $headers ?: [],
                CURLOPT_HEADER => false,
            ]);
            $body = curl_exec($ch);
            $errno = curl_errno($ch);
            $error = curl_error($ch);
            $http  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($errno !== 0) {
                return ['ok' => false, 'http' => 0, 'error' => "CURL $errno: $error", 'json' => null];
            }
            $json = json_decode((string)$body, true);
            $ok = $http >= 200 && $http < 300 && is_array($json);
            return ['ok' => $ok, 'http' => $http, 'error' => $ok ? null : ('HTTP '.$http), 'json' => $json];
        } else {
            $opts = [
                'http' => [
                    'method' => 'GET',
                    'timeout' => $timeout,
                    'header' => implode("\r\n", $headers),
                    'ignore_errors' => true,
                ],
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ],
            ];
            $context = stream_context_create($opts);
            $body = @file_get_contents($url, false, $context);
            $http = 0;
            if (is_array($http_response_header ?? null)) {
                foreach ($http_response_header as $h) {
                    if (preg_match('~^HTTP/\S+\s+(\d{3})~i', $h, $m)) { $http = (int)$m[1]; break; }
                }
            }
            if ($body === false) {
                return ['ok' => false, 'http' => $http, 'error' => 'HTTP request failed', 'json' => null];
            }
            $json = json_decode((string)$body, true);
            $ok = $http >= 200 && $http < 300 && is_array($json);
            return ['ok' => $ok, 'http' => $http, 'error' => $ok ? null : ('HTTP '.$http), 'json' => $json];
        }
    };

    // Load campaigns if token present
    if ($token === '') {
        $err = 'Отсутствует токен для Clickadilla. Укажите token в config/clickadilla.php или переменную окружения CLICKADILLA_TOKEN.';
    } else {
        // Build URL: API supports ?page; "per" may not be supported, keep local pagination for UX
        $url = rtrim($apiBase, '/') . '/campaigns?page=' . urlencode((string)$qPage);
        $res = $httpGetJson($url, ['Accept: application/json', 'Authorization: Bearer ' . $token], $timeout);
        if (!$res['ok']) {
            $err = 'Ошибка запроса к Clickadilla API: ' . ($res['error'] ?? 'неизвестно') . ' (HTTP ' . ($res['http'] ?? 0) . ')';
        } else {
            $json = is_array($res['json']) ? $res['json'] : [];
            // Normalize
            if (isset($json['data']) && is_array($json['data'])) {
                $apiResponse['data'] = $json['data'];
            } elseif (isset($json[0]) && is_array($json)) {
                $apiResponse['data'] = $json;
            } else {
                $apiResponse['data'] = [];
            }
            // Try to read pagination meta if exists
            if (isset($json['meta']) && is_array($json['meta'])) {
                $apiResponse['meta'] = $json['meta'];
            } else {
                // Fallback meta
                $apiResponse['meta'] = [
                    'current_page' => $qPage,
                    'last_page' => $qPage,
                    'total' => is_array($apiResponse['data']) ? count($apiResponse['data']) : 0,
                ];
            }
        }
    }

    // Client-side filtering by status/name if provided (mbstring-safe)
    $rows = is_array($apiResponse['data']) ? $apiResponse['data'] : [];
    $toLower = function ($s) { return function_exists('mb_strtolower') ? mb_strtolower((string)$s) : strtolower((string)$s); };

    if ($qStatus !== '') {
        $rows = array_values(array_filter($rows, function ($r) use ($qStatus, $toLower) {
            $st = isset($r['status']) ? (string)$r['status'] : '';
            return $toLower($st) === $toLower($qStatus);
        }));
    }
    if ($qSearch !== '') {
        $needle = $toLower($qSearch);
        $rows = array_values(array_filter($rows, function ($r) use ($needle, $toLower) {
            $name = isset($r['name']) ? (string)$r['name'] : '';
            $id   = isset($r['id']) ? (string)$r['id'] : '';
            $n1 = $toLower($name);
            $n2 = $toLower($id);
            return (strpos($n1, $needle) !== false) || (strpos($n2, $needle) !== false);
        }));
    }

    // Local paginate rows to qPer for stable UX even if API returns many
    $totalLocal = count($rows);
    $lastLocal = max(1, (int)ceil($totalLocal / $qPer));
    $qPage = min($qPage, $lastLocal);
    $offset = ($qPage - 1) * $qPer;
    $pageRows = array_slice($rows, $offset, $qPer);

    // Build paths
    $assetsBase = $appBase . '/assets';
    $module29Url = $appBase . '/auto/module29.php';

    // Pagination links base
    $qsBase = '?status=' . rawurlencode($qStatus) . '&q=' . rawurlencode($qSearch) . '&per=' . (int)$qPer . '&page=';

} catch (Throwable $e) {
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!doctype html><meta charset="utf-8"><title>Error</title><pre>Fatal error initializing page.</pre>';
    exit;
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Clickadilla — кампании и блэк‑лист паблишеров</title>
    <style>
        body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; margin: 0; background: #f7f7fb; color: #222; }
        header { background: #1f2937; color: #fff; padding: 14px 18px; }
        header h1 { margin: 0; font-size: 18px; }
        main { padding: 16px; }
        .panel { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px 14px; margin-bottom: 14px; }
        .muted { color: #6b7280; }
        .error { color: #b91c1c; background: #fee2e2; border: 1px solid #fecaca; padding: 8px 10px; border-radius: 6px; }
        .ok { color: #065f46; background: #d1fae5; border: 1px solid #a7f3d0; padding: 8px 10px; border-radius: 6px; }
        .row { display: grid; grid-template-columns: 80px 1fr 120px 160px; gap: 10px; align-items: center; padding: 10px; border-bottom: 1px solid #f1f5f9; }
        .row:nth-child(odd) { background: #fafafa; }
        .head { font-weight: 600; background: #f3f4f6; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12px; }
        .b-active { background: #dcfce7; color: #166534; }
        .b-paused { background: #fee2e2; color: #991b1b; }
        .b-other { background: #e5e7eb; color: #374151; }
        .btn { padding: 6px 10px; border: 1px solid #d1d5db; background: #fff; border-radius: 6px; cursor: pointer; }
        .btn:hover { background: #f9fafb; }
        .btn-primary { background: #2563eb; border-color: #1d4ed8; color: #fff; }
        .btn-primary:hover { background: #1d4ed8; }
        .toggle { font-size: 12px; color: #2563eb; cursor: pointer; text-decoration: underline; }
        .blkform { display: none; padding: 10px; border-top: 1px dashed #e5e7eb; grid-column: 1 / -1; background: #f9fafb; }
        textarea { width: 100%; min-height: 70px; resize: vertical; }
        input[type="text"], input[type="number"], select { padding: 6px 8px; border: 1px solid #d1d5db; border-radius: 6px; width: 100%; }
        .flex { display: flex; gap: 8px; align-items: center; }
        .right { margin-left: auto; }
        .small { font-size: 12px; }
        .pagination { display: flex; gap: 6px; align-items: center; }
        .link { color: #2563eb; text-decoration: none; }
        .link:hover { text-decoration: underline; }
        footer { padding: 10px 14px; color: #6b7280; font-size: 12px; }
    </style>
</head>
<body>
<header>
    <h1>Clickadilla — кампании и блэк‑лист паблишеров</h1>
</header>
<main>
    <div class="panel">
        <div class="flex">
            <div>Токен: <span class="muted"><?= htmlspecialchars($tokenPreview, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></div>
            <div class="right small muted">API: <?= htmlspecialchars(rtrim($apiBase,'/'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        </div>
        <form method="get" class="flex" style="margin-top:8px; flex-wrap: wrap;">
            <label>Статус&nbsp;
                <select name="status">
                    <?php
                    $statuses = ['', 'active', 'paused', 'stopped', 'archived', 'draft'];
                    foreach ($statuses as $st):
                        $lbl = $st === '' ? 'Любой' : $st;
                        $sel = $qStatus === $st ? ' selected' : '';
                        echo '<option value="'.htmlspecialchars($st, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'"'.$sel.'>'.htmlspecialchars($lbl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'</option>';
                    endforeach;
                    ?>
                </select>
            </label>
            <label>Поиск&nbsp;<input type="text" name="q" placeholder="ID или имя кампании" value="<?= htmlspecialchars($qSearch, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"></label>
            <label>Стр.&nbsp;<input type="number" name="page" min="1" value="<?= (int)$qPage ?>" style="width:80px"></label>
            <label>На стр.&nbsp;<input type="number" name="per" min="5" max="100" value="<?= (int)$qPer ?>" style="width:90px"></label>
            <button class="btn btn-primary" type="submit">Обновить</button>
        </form>
        <?php if ($err): ?>
            <div class="error" style="margin-top:8px;"><?= htmlspecialchars($err, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php else: ?>
            <div class="small muted" style="margin-top:6px;">
                Найдено (локально после фильтров): <?= (int)$totalLocal ?> • Стр. <?= (int)$qPage ?> из <?= (int)$lastLocal ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!$err): ?>
        <div class="panel">
            <div class="row head">
                <div>ID</div>
                <div>Название</div>
                <div>Статус</div>
                <div>Действия</div>
            </div>
            <?php if (empty($pageRows)): ?>
                <div class="row"><div class="muted" style="grid-column:1/-1;">Кампании не найдены.</div></div>
            <?php else: ?>
                <?php foreach ($pageRows as $r):
                    $cid = isset($r['id']) ? (int)$r['id'] : 0;
                    $name = isset($r['name']) ? (string)$r['name'] : '';
                    $status = isset($r['status']) ? (string)$r['status'] : '';
                    $badgeClass = 'b-other';
                    if ($status === 'active') $badgeClass = 'b-active';
                    elseif ($status === 'paused') $badgeClass = 'b-paused';
                    $formId = 'blk_'.$cid;
                ?>
                <div class="row">
                    <div><?= (int)$cid ?></div>
                    <div><?= htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                    <div><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($status, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></div>
                    <div>
                        <span class="toggle" onclick="toggleForm('<?= $formId ?>')">Добавить паблишеров в блэк‑лист</span>
                    </div>
                    <div class="blkform" id="<?= $formId ?>">
                        <form action="<?= htmlspecialchars($module29Url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" method="post" target="_blank" rel="noopener" onsubmit="return confirmBlacklistSubmit(this, <?= (int)$cid ?>);">
                            <div class="small muted" style="margin-bottom:6px;">
                                Отправка выполняется через существующий обработчик auto/module29.php. Формат: список ID паблишеров через запятую/переносы строк.
                            </div>
                            <div class="flex" style="gap:10px; margin-bottom:6px; flex-wrap: wrap;">
                                <label style="min-width:220px;">ID кампании трекера (camp_id, опционально)
                                    <input type="number" name="camp_id" min="0" placeholder="например, 1234">
                                </label>
                                <label style="min-width:220px;">ID кампании источника (Clickadilla)
                                    <input type="number" name="source_camp" min="1" value="<?= (int)$cid ?>">
                                </label>
                            </div>
                            <label>Паблишеры (bad_pubs)
                                <textarea name="bad_pubs" placeholder="site1, site2, site3"></textarea>
                            </label>
                            <div class="flex" style="margin-top:8px;">
                                <button class="btn btn-primary" type="submit">Отправить в блэк‑лист</button>
                                <span class="small muted">Откроется в новой вкладке, требуется подтверждение</span>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="panel">
            <div class="pagination">
                <?php
                $prev = max(1, $qPage - 1);
                $next = min($lastLocal, $qPage + 1);
                ?>
                <a class="btn" href="<?= htmlspecialchars($qsBase . '1', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">« Первая</a>
                <a class="btn" href="<?= htmlspecialchars($qsBase . $prev, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">‹ Пред</a>
                <span class="small muted">Страница <?= (int)$qPage ?> из <?= (int)$lastLocal ?></span>
                <a class="btn" href="<?= htmlspecialchars($qsBase . $next, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">След ›</a>
                <a class="btn" href="<?= htmlspecialchars($qsBase . $lastLocal, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Последняя »</a>
            </div>
        </div>
    <?php endif; ?>
</main>
<footer>
    Страница использует API Clickadilla для загрузки кампаний. Для добавления паблишеров в блэк‑лист используется существующий обработчик auto/module29.php.
</footer>
<script>
function toggleForm(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.style.display = (el.style.display === 'block') ? 'none' : 'block';
}
function confirmBlacklistSubmit(form, cid) {
    try {
        var pubs = (form.bad_pubs && form.bad_pubs.value || '').trim();
        if (!pubs) {
            alert('Укажите хотя бы один паблишер (bad_pubs).');
            return false;
        }
        var count = pubs.split(/[\s,;]+/).filter(Boolean).length;
        return confirm('Добавить ' + count + ' паблишер(ов) в блэк‑лист для кампании ' + cid + '?');
    } catch (e) {
        return confirm('Отправить паблишеров в блэк‑лист?');
    }
}
</script>
</body>
</html>