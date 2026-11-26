<?php
// Simple PHP scripts map from site root, sorted by creation time (ctime) desc.
// - Recursively scans from DOCUMENT_ROOT (fallback: directory of this file)
// - Excludes common system directories
// - Excludes this map.php
// - Links open in new tab, always prefixed with /rtb/

header('Content-Type: text/html; charset=utf-8');

$start = microtime(true);
$selfReal = realpath(__FILE__) ?: __FILE__;

// Determine filesystem root to scan
$docRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
// Override legacy/default docroot used by some setups (e.g., /usr/share/phpmyadmin)
if ($docRoot === '/usr/share/phpmyadmin' || $docRoot === '' || $docRoot === null) {
    $docRoot = '/var/www/gaka.io/rtb/';
    $_SERVER['DOCUMENT_ROOT'] = $docRoot;
}
$scanRoot = $docRoot && is_dir($docRoot) ? $docRoot : dirname($selfReal);
$scanRootReal = realpath($scanRoot) ?: $scanRoot;

// Determine web root prefix for links (ensure leading slash)
// Prefer DOCUMENT_ROOT-based mapping; fallback to relative from current script dir.
function fs_to_web(string $path, string $docRoot, string $selfDirWeb): string {
    $path = str_replace('\\', '/', $path);
    $docRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
    if ($docRoot !== '' && strpos($path, $docRoot) === 0) {
        $rel = substr($path, strlen($docRoot));
        $rel = '/' . ltrim($rel, '/');
        return $rel;
    }
    // Fallback: build path relative to current script dir web path
    $selfDirWeb = rtrim($selfDirWeb, '/');
    $selfDirFs = str_replace('\\', '/', dirname(__FILE__));
    if (strpos($path, $selfDirFs) === 0) {
        $rel = substr($path, strlen($selfDirFs));
        $rel = '/' . ltrim($rel, '/');
        return ($selfDirWeb === '' ? '' : $selfDirWeb) . $rel;
    }
    // Last resort: just basename (not ideal, but avoids broken links)
    return '/' . ltrim(basename($path), '/');
}

// Ensure all web links are under /rtb/
function ensure_rtb_prefix(string $web): string {
    // strip domain if present
    $web = preg_replace('#^https?://[^/]+#i', '', $web);
    $web = '/' . ltrim((string)$web, '/');
    if ($web === '/rtb' || $web === '/rtb/') {
        return '/rtb/';
    }
    if (strpos($web, '/rtb/') !== 0) {
        $web = '/rtb' . $web;
    }
    return $web;
}

// Compute current script web directory for fallback link generation
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$selfDirWeb = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
if ($selfDirWeb === '\\' || $selfDirWeb === '.') $selfDirWeb = '';

// Excluded directories (top or nested)
$excludeDirs = [
    '.git', 'vendor', 'node_modules', 'cache', 'logs',
    'assets', 'images', 'uploads'
];
$excludeSet = array_fill_keys($excludeDirs, true);

// Safe recursive scan using scandir with error suppression to avoid fatal on permission issues
function scan_php_files(string $root, array $excludeSet, string $selfReal): array {
    $root = rtrim($root, DIRECTORY_SEPARATOR);
    $result = [];
    $stack = [$root];

    while (!empty($stack)) {
        $dir = array_pop($stack);
        $list = @scandir($dir);
        if ($list === false) {
            continue; // skip unreadable directories
        }
        foreach ($list as $item) {
            if ($item === '.' || $item === '..') continue;
            $full = $dir . DIRECTORY_SEPARATOR . $item;
            // Skip symlinked dirs/files to avoid cycles
            if (is_link($full)) continue;
            if (is_dir($full)) {
                // Prune excluded directories by name match on the final path segment
                if (isset($excludeSet[$item])) continue;
                // Optionally skip hidden dot-directories to reduce noise
                if (strlen($item) > 1 && $item[0] === '.') continue;
                $stack[] = $full;
                continue;
            }
            // Only .php files
            $ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
            if ($ext !== 'php') continue;
            // Exclude this map.php
            $real = realpath($full) ?: $full;
            if ($real === $selfReal) continue;
            // Try ctime, fallback to mtime if unavailable
            $ctime = @filectime($full);
            if ($ctime === false) {
                $ctime = @filemtime($full);
            }
            if ($ctime === false) {
                // If both fail, use 0 so it goes to the end
                $ctime = 0;
            }
            $result[] = [
                'path' => $full,
                'real' => $real,
                'ctime' => (int)$ctime,
                'size' => @filesize($full) ?: 0,
            ];
        }
    }
    return $result;
}

$files = scan_php_files($scanRootReal, $excludeSet, $selfReal);

// Sort by ctime desc, stable by path
usort($files, function ($a, $b) {
    if ($a['ctime'] === $b['ctime']) return strcmp($a['path'], $b['path']);
    return ($a['ctime'] > $b['ctime']) ? -1 : 1;
});

// HTML escape helper
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

$count = count($files);
$genMs = number_format((microtime(true) - $start) * 1000, 1, '.', '');

?><!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Карта PHP-скриптов</title>
  <style>
    body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; margin: 16px; color:#222; }
    h1 { font-size: 20px; margin: 0 0 12px; }
    .meta { color:#666; font-size:12px; margin-bottom: 12px; }
    ul { list-style: none; padding: 0; margin: 0; }
    li { padding: 6px 8px; border-bottom: 1px solid #eee; display:flex; align-items:baseline; gap:10px; }
    li:hover { background:#fafafa; }
    .date { color:#555; min-width: 190px; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .size { color:#888; min-width: 80px; text-align: right; font-variant-numeric: tabular-nums; }
    .path { flex:1 1 auto; overflow-wrap:anywhere; }
    a { color:#0b57d0; text-decoration: none; }
    a:hover { text-decoration: underline; }
  </style>
</head>
<body>
  <h1>Карта PHP-скриптов (<?= h($count) ?>)</h1>
  <div class="meta">
    Корень сканирования: <?= h($scanRootReal) ?><br>
    Исключено: <?= h(implode(', ', array_keys($excludeSet))) ?><br>
    Сгенерировано за <?= h($genMs) ?> мс
  </div>
  <ul>
    <?php foreach ($files as $f):
        $web = fs_to_web($f['real'], $scanRootReal, $selfDirWeb);
        $web = ensure_rtb_prefix($web);
        $dt = $f['ctime'] ? date('Y-m-d H:i:s', $f['ctime']) : '0000-00-00 00:00:00';
        $sz = $f['size'] >= 1024 ? number_format($f['size']/1024, 1, '.', '') . ' KB' : $f['size'] . ' B';
    ?>
      <li>
        <span class="date"><?= h($dt) ?></span>
        <span class="size"><?= h($sz) ?></span>
        <span class="path">
          <a href="<?= h($web) ?>" target="_blank" rel="noopener noreferrer" title="<?= h($web) ?>"><?= h($web) ?></a>
        </span>
      </li>
    <?php endforeach; ?>
  </ul>
</body>
</html>