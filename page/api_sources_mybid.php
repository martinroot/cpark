<?php
// Page: ?p=api_sources_mybid — Хаб автоматизаций MyBid
// Требования:
// - Не ломать окружение (config/include, БД, роутинг).
// - Скрывать страницу от неавторизованных.
// - Показать все доступные инструменты/скрипты/процессы MyBid.
// - Рабочие ссылки и краткие описания.
// - Привести верстку к каркасу Bootstrap как на /?p=group (container/row/col/card).
require_once __DIR__ . '/../include/config.php';

// Авторизация (как в index.php)
if (($_COOKIE['log'] ?? '') !== 'OK' && ($_COOKIE['pass'] ?? '') !== 'OK') {
    header("Location: login.php");
    exit();
}

// Безопасные опции вывода
@ini_set('display_errors', '0');
@ini_set('log_errors', '1');

// Вычисление базовых путей/URL
$scriptDir   = __DIR__;                     // /.../page
$appRootDir  = dirname($scriptDir);         // /... (корень приложения: где лежат page, auto, include)
$appBaseUrl  = rtrim(dirname($_SERVER['PHP_SELF']), '/'); // /rtb/page
$rootBaseUrl = rtrim(dirname($appBaseUrl), '/');           // /rtb

// Загрузка конфигурации MyBid при наличии
$mybidCfg = [];
$cfgPath = $appRootDir . '/config/mybid.php';
if (is_file($cfgPath)) {
    $tmp = include $cfgPath;
    if (is_array($tmp)) $mybidCfg = $tmp;
}
$tokenMasked = '';
if (!empty($mybidCfg['token'])) {
    $t = (string)$mybidCfg['token'];
    $len = strlen($t);
    $tokenMasked = $len <= 6 ? str_repeat('*', max(0, $len - 2)) . substr($t, -2) : substr($t, 0, 3) . str_repeat('*', $len - 6) . substr($t, -3);
}
$apiBase = !empty($mybidCfg['api_base']) ? rtrim($mybidCfg['api_base'], '/') : 'http://api.mybid.io/gateway/v1/api';

// Вспомогательные функции
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function read_description_from_file($path, $maxLines = 12) {
    if (!is_file($path) || !is_readable($path)) return '';
    $fh = fopen($path, 'r');
    if (!$fh) return '';
    $lines = [];
    $i = 0;
    while (!feof($fh) && $i < $maxLines) {
        $line = fgets($fh);
        if ($line === false) break;
        $lines[] = rtrim($line, "\r\n");
        $i++;
    }
    fclose($fh);
    $text = implode("\n", $lines);
    // Поиск краткого описания в первых комментариях
    if (preg_match('~/\*\*(.*?)\*/~s', $text, $m)) {
        $desc = trim(preg_replace('~^\s*\* ?~m', '', $m[1]));
        return preg_replace('~\s+~', ' ', $desc);
    }
    if (preg_match('~//\s*(.+)$~m', $text, $m2)) {
        return trim($m2[1]);
    }
    return '';
}

function build_file_list($dir, $urlPrefix, $pattern = '/mybid/i') {
    $out = [];
    if (!is_dir($dir)) return $out;
    $dh = opendir($dir);
    if (!$dh) return $out;
    while (($file = readdir($dh)) !== false) {
        if ($file === '.' || $file === '..') continue;
        $path = $dir . '/' . $file;
        if (!is_file($path)) continue;
        if (!preg_match($pattern, $file)) continue;
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (!in_array($ext, ['php','sh','md','txt','json'])) continue;
        $out[] = [
            'name' => $file,
            'path' => $path,
            'url'  => $urlPrefix . '/' . rawurlencode($file),
            'ext'  => $ext,
            'desc' => read_description_from_file($path),
            'size' => @filesize($path),
            'mtime'=> @filemtime($path),
        ];
    }
    closedir($dh);
    // Стабильная сортировка: PHP → SH → остальные; затем по имени
    usort($out, function($a, $b) {
        $prio = ['php' => 0, 'sh' => 1, 'md' => 2, 'txt' => 3, 'json' => 4];
        $pa = $prio[$a['ext']] ?? 9;
        $pb = $prio[$b['ext']] ?? 9;
        if ($pa === $pb) return strcasecmp($a['name'], $b['name']);
        return $pa <=> $pb;
    });
    return $out;
}

// Готовые UI/страницы по MyBid
$pages = [
    [
        'title' => 'MyBid UI (панель-хаб)',
        'url'   => $rootBaseUrl . '/page/mybid/index.php',
        'desc'  => 'Встроенный UI: быстрые действия, тестирование API, запуск вспомогательных задач.',
    ],
    [
        'title' => 'MyBid API (универсальный JSON endpoint)',
        'url'   => $rootBaseUrl . '/page/mybid_api.php',
        'desc'  => 'Единая точка для запросов к MyBid API (GET/POST), возвращает JSON.',
    ],
    [
        'title' => 'Простой тестер API (форма без JS)',
        'url'   => $rootBaseUrl . '/page/simple_api_text_mybid.php',
        'desc'  => 'Форма для ручных запросов: баланс, кампании, статус кампании, статистика.',
    ],
];

// Сканирование auto/source и auto/autosetup
$autoSourceDir   = $appRootDir . '/auto/source';
$autoSetupDir    = $appRootDir . '/auto/autosetup';
$autoSourceUrl   = $rootBaseUrl . '/auto/source';
$autoSetupUrl    = $rootBaseUrl . '/auto/autosetup';

$sourceFiles = build_file_list($autoSourceDir, $autoSourceUrl);
$setupFiles  = build_file_list($autoSetupDir, $autoSetupUrl);

// Внешние ссылки/доки
$docs = [
    [
        'title' => 'MyBid API (gateway v1)',
        'url'   => 'http://api.mybid.io/gateway/v1/api',
        'desc'  => 'Базовый endpoint API. Используйте X-Auth-Token.',
    ],
];

// HTML (каркас как на /?p=group)
?>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
  <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2 mb-0">MyBid — Хаб автоматизаций</h1>
  </div>

  <div class="row">
    <div class="col-12">
      <div class="card mb-3">
        <div class="card-body">
          <div class="row">
            <div class="col-12 col-md-6 mb-2">
              <div class="text-muted small">API Base</div>
              <div class="font-weight-bold"><?php echo h($apiBase); ?></div>
            </div>
            <div class="col-12 col-md-6 mb-2">
              <div class="text-muted small">Token (config)</div>
              <div class="font-weight-bold"><?php echo $tokenMasked ? h($tokenMasked) : '—'; ?></div>
            </div>
          </div>
          <div class="text-muted small mt-2">
            Данный экран агрегирует все инструменты и скрипты, связанные с MyBid: UI-страницы, тестеры API, CLI/HTTP-утилиты и автоскрипты.
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-12">
      <div class="card mb-3">
        <div class="card-header">
          <strong>UI и тестовые страницы</strong>
        </div>
        <div class="card-body">
          <div class="row">
            <?php foreach ($pages as $p): ?>
              <div class="col-12 col-md-6 mb-3">
                <div class="border rounded p-3 h-100">
                  <a href="<?php echo h($p['url']); ?>" target="_blank" rel="noopener" class="font-weight-bold d-block"><?php echo h($p['title']); ?></a>
                  <div class="text-muted small mt-1"><?php echo h($p['desc']); ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-12">
      <div class="card mb-3">
        <div class="card-header">
          <strong>Скрипты auto/source (MyBid)</strong>
        </div>
        <div class="card-body">
          <?php if (empty($sourceFiles)): ?>
            <div class="text-muted small">Скрипты не найдены в auto/source (файлы с подстрокой "mybid").</div>
          <?php else: ?>
            <div class="row">
              <?php foreach ($sourceFiles as $f): ?>
                <div class="col-12 col-md-6 mb-3">
                  <div class="border rounded p-3 h-100">
                    <div class="mb-1">
                      <span class="badge badge-light border mr-2"><?php echo strtoupper(h($f['ext'])); ?></span>
                      <a href="<?php echo h($f['url']); ?>" target="_blank" rel="noopener" class="font-weight-bold"><?php echo h($f['name']); ?></a>
                    </div>
                    <?php if (!empty($f['desc'])): ?>
                      <div class="text-muted small"><?php echo h($f['desc']); ?></div>
                    <?php endif; ?>
                    <div class="text-muted small mt-2">
                      <?php if (!empty($f['mtime'])): ?>Обновлен: <?php echo date('Y-m-d H:i', (int)$f['mtime']); ?> · <?php endif; ?>
                      Размер: <?php echo number_format((int)$f['size']); ?> байт
                    </div>
                    <?php if ($f['ext'] === 'php'): ?>
                      <code class="d-block bg-light border rounded p-2 mt-2">php <?php echo h('auto/source/'.$f['name']); ?></code>
                    <?php elseif ($f['ext'] === 'sh'): ?>
                      <code class="d-block bg-light border rounded p-2 mt-2">bash <?php echo h('auto/source/'.$f['name']); ?></code>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-12">
      <div class="card mb-3">
        <div class="card-header">
          <strong>Скрипты auto/autosetup (MyBid)</strong>
        </div>
        <div class="card-body">
          <?php if (empty($setupFiles)): ?>
            <div class="text-muted small">Скрипты не найдены в auto/autosetup (файлы с подстрокой "mybid").</div>
          <?php else: ?>
            <div class="row">
              <?php foreach ($setupFiles as $f): ?>
                <div class="col-12 col-md-6 mb-3">
                  <div class="border rounded p-3 h-100">
                    <div class="mb-1">
                      <span class="badge badge-light border mr-2"><?php echo strtoupper(h($f['ext'])); ?></span>
                      <a href="<?php echo h($f['url']); ?>" target="_blank" rel="noopener" class="font-weight-bold"><?php echo h($f['name']); ?></a>
                    </div>
                    <?php if (!empty($f['desc'])): ?>
                      <div class="text-muted small"><?php echo h($f['desc']); ?></div>
                    <?php endif; ?>
                    <div class="text-muted small mt-2">
                      <?php if (!empty($f['mtime'])): ?>Обновлен: <?php echo date('Y-m-d H:i', (int)$f['mtime']); ?> · <?php endif; ?>
                      Размер: <?php echo number_format((int)$f['size']); ?> байт
                    </div>
                    <?php if ($f['ext'] === 'php'): ?>
                      <code class="d-block bg-light border rounded p-2 mt-2">php <?php echo h('auto/autosetup/'.$f['name']); ?></code>
                    <?php elseif ($f['ext'] === 'sh'): ?>
                      <code class="d-block bg-light border rounded p-2 mt-2">bash <?php echo h('auto/autosetup/'.$f['name']); ?></code>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-12">
      <div class="card mb-5">
        <div class="card-header">
          <strong>Полезные ссылки/документация</strong>
        </div>
        <div class="card-body">
          <div class="row">
            <?php foreach ($docs as $d): ?>
              <div class="col-12 col-md-6 mb-3">
                <div class="border rounded p-3 h-100">
                  <a href="<?php echo h($d['url']); ?>" target="_blank" rel="noopener" class="font-weight-bold d-block"><?php echo h($d['title']); ?></a>
                  <div class="text-muted small mt-1"><?php echo h($d['desc']); ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <hr>
          <div class="text-muted small">
            Пример заголовка авторизации:
            <code class="bg-light border rounded p-1 d-inline-block">X-Auth-Token: YOUR_TOKEN</code>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>