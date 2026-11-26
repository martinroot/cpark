<?php
/**
 * Helper functions for pretty Telegram notifications and optional charts without external deps.
 * - QuickChart URL generator (pie/bar)
 * - Telegram sendPhoto with graceful fallback to sendMessage
 * - Message composer for hourly metrics with emoji and source breakdown
 *
 * Usage (examples):
 *   require_once __DIR__ . '/telegram_chart.php';
 *   $text = tg_compose_hourly_message($metrics, $topSources, 'Europe/Moscow');
 *   tg_send_message($botToken, $chatId, $text);
 *   $chartUrl = tg_build_source_chart_url($topSources, 'leads', 'Топ источники (ч/ч)');
 *   tg_send_photo($botToken, $chatId, $chartUrl, 'Топ источники (л аст.час)');
 */

/**
 * Compose a readable hourly summary message with emoji and source breakdown.
 * $metrics: [
 *   'fromTs'=>int, 'toTs'=>int, // unix ts
 *   'clicks'=>int, 'conversions'=>int, 'cost'=>float, 'revenue'=>float,
 *   'profit'=>float, 'roi'=>float (0..100), 'cr'=>float (0..100), 'epc'=>float, 'ecpm'=>float
 * ]
 * $topSources: array of items:
 *   [
 *     ['name'=>'src1','clicks'=>int,'conversions'=>int,'cost'=>float,'revenue'=>float,'profit'=>float],
 *     ...
 *   ]
 * Returns string (<4096 chars)
 */
function tg_compose_hourly_message(array $metrics, array $topSources = [], $tz = 'UTC')
{
    $from = isset($metrics['fromTs']) ? (int)$metrics['fromTs'] : null;
    $to   = isset($metrics['toTs']) ? (int)$metrics['toTs'] : null;
    $dt   = new DateTime('now', new DateTimeZone($tz ?: 'UTC'));
    if ($from) {
        $dtF = (new DateTime('@' . $from))->setTimezone(new DateTimeZone($tz ?: 'UTC'));
    } else {
        $dtF = (clone $dt)->modify('-1 hour');
    }
    if ($to) {
        $dtT = (new DateTime('@' . $to))->setTimezone(new DateTimeZone($tz ?: 'UTC'));
    } else {
        $dtT = (clone $dt);
    }

    $fmt = 'H:i';
    $period = $dtF->format($fmt) . ' — ' . $dtT->format($fmt) . ' (' . $tz . ')';

    $clicks = (int)($metrics['clicks'] ?? 0);
    $conv   = (int)($metrics['conversions'] ?? 0);
    $cost   = round((float)($metrics['cost'] ?? 0), 2);
    $rev    = round((float)($metrics['revenue'] ?? 0), 2);
    $profit = round((float)($metrics['profit'] ?? ($rev - $cost)), 2);
    $roi    = (float)($metrics['roi'] ?? (($cost > 0) ? ($profit / $cost * 100) : 0));
    $cr     = (float)($metrics['cr'] ?? (($clicks > 0) ? ($conv / $clicks * 100) : 0));
    $epc    = round((float)($metrics['epc'] ?? (($clicks > 0) ? ($rev / $clicks) : 0)), 4);
    $ecpm   = round((float)($metrics['ecpm'] ?? (($clicks > 0) ? ($rev / $clicks * 1000) : 0)), 2);

    $sign = $profit >= 0 ? '🟢' : '🔴';
    $roiSign = $roi >= 0 ? '📈' : '📉';

    $lines = [];
    $lines[] = "⏰ Отчёт за час";
    $lines[] = "🗓 Период: <b>{$period}</b>";
    $lines[] = "";
    $lines[] = "📊 Итоги:";
    $lines[] = "• 👆 Клики: <b>" . number_format($clicks, 0, '.', ' ') . "</b>";
    $lines[] = "• ✅ Лиды: <b>" . number_format($conv, 0, '.', ' ') . "</b>";
    $lines[] = "• 💸 Расход: <b>$" . number_format($cost, 2, '.', ' ') . "</b>";
    $lines[] = "• 💰 Доход: <b>$" . number_format($rev, 2, '.', ' ') . "</b>";
    $lines[] = "• {$sign} Профит: <b>$" . number_format($profit, 2, '.', ' ') . "</b>";
    $lines[] = "• {$roiSign} ROI: <b>" . number_format($roi, 2, '.', ' ') . "%</b>";
    $lines[] = "• 🔁 CR: <b>" . number_format($cr, 2, '.', ' ') . "%</b>";
    $lines[] = "• 💵 EPC: <b>$" . number_format($epc, 4, '.', ' ') . "</b>";
    $lines[] = "• 📦 eCPM: <b>$" . number_format($ecpm, 2, '.', ' ') . "</b>";

    if (!empty($topSources)) {
        $lines[] = "";
        $lines[] = "🏷 Топ источники:";
        // Limit lines to keep message short
        $max = 10;
        $i = 0;
        foreach ($topSources as $s) {
            if ($i++ >= $max) break;
            $name = isset($s['name']) ? $s['name'] : 'n/a';
            $sClicks = (int)($s['clicks'] ?? 0);
            $sConv   = (int)($s['conversions'] ?? 0);
            $sCost   = (float)($s['cost'] ?? 0);
            $sRev    = (float)($s['revenue'] ?? 0);
            $sProfit = (float)($s['profit'] ?? ($sRev - $sCost));
            $sRoi    = ($sCost > 0) ? ($sProfit / $sCost * 100) : 0;
            $emoji   = $sProfit >= 0 ? '🟢' : '🔴';
            $lines[] = "• <b>" . tg_html($name) . "</b> — 👆 " . $sClicks . ", ✅ " . $sConv . ", 💸 $" . number_format($sCost, 2, '.', '') . ", 💰 $" . number_format($sRev, 2, '.', '') . ", {$emoji} $" . number_format($sProfit, 2, '.', '') . " (ROI " . number_format($sRoi, 1, '.', '') . "%)";
        }
        if (count($topSources) > $max) {
            $lines[] = "… и ещё " . (count($topSources) - $max);
        }
    }
    $text = implode("\n", $lines);
    return tg_trim_telegram($text);
}

/**
 * Build QuickChart URL for a pie chart by sources.
 * $sources: array of ['name'=>string,'value'=>number] OR generic items with metricKey
 * $metricKey: which key to take as value if full items are passed (e.g. 'conversions','clicks','revenue')
 */
function tg_build_source_chart_url(array $sources, $metricKey = 'conversions', $title = 'Топ источники (последний час)', $type = 'pie')
{
    $labels = [];
    $data   = [];
    foreach ($sources as $row) {
        if (is_array($row) && array_key_exists('name', $row)) {
            $label = (string)$row['name'];
            $val = isset($row['value']) ? $row['value'] : ($row[$metricKey] ?? 0);
        } elseif (is_array($row) && count($row) === 2) {
            // ['label'=>..., 'value'=>...]
            $label = (string)($row['label'] ?? reset($row));
            $val   = (float)($row['value'] ?? end($row));
        } else {
            // skip unknown
            continue;
        }
        if ($val <= 0) {
            continue;
        }
        $labels[] = tg_label_shorten($label);
        $data[]   = round((float)$val, 2);
    }
    if (empty($labels) || empty($data)) {
        return null;
    }
    // Limit categories to keep URL short
    if (count($labels) > 12) {
        $labels = array_slice($labels, 0, 12);
        $data   = array_slice($data, 0, 12);
    }

    $config = [
        'type' => $type === 'bar' ? 'bar' : 'pie',
        'data' => [
            'labels' => $labels,
            'datasets' => [[
                'label' => $title,
                'data' => $data,
            ]]
        ],
        'options' => [
            'plugins' => [
                'legend' => ['position' => 'right'],
                'title' => ['display' => true, 'text' => $title]
            ],
            'layout' => ['padding' => 8]
        ]
    ];
    $query = http_build_query([
        'c' => json_encode($config, JSON_UNESCAPED_UNICODE),
        'format' => 'png',
        'width' => 900,
        'height' => 500,
        'backgroundColor' => 'white'
    ]);
    $url = 'https://quickchart.io/chart?' . $query;
    // Telegram might reject too long URLs in photo param; try to keep under ~1800 chars
    if (strlen($url) > 1900) {
        // Simplify: drop title and reduce labels
        unset($config['options']['plugins']['title']);
        $labels = array_map(function ($l) { return mb_substr($l, 0, 8, 'UTF-8'); }, $labels);
        $config['data']['labels'] = $labels;
        $query = http_build_query([
            'c' => json_encode($config, JSON_UNESCAPED_UNICODE),
            'format' => 'png',
            'width' => 800,
            'height' => 400,
            'backgroundColor' => 'white'
        ]);
        $url = 'https://quickchart.io/chart?' . $query;
    }
    return $url;
}

/**
 * Send Telegram message (HTML)
 */
function tg_send_message($botToken, $chatId, $text, $parseMode = 'HTML')
{
    if (!$botToken || !$chatId || !$text) return false;
    $endpoint = "https://api.telegram.org/bot{$botToken}/sendMessage";
    $post = [
        'chat_id' => $chatId,
        'text' => tg_trim_telegram($text),
        'parse_mode' => $parseMode,
        'disable_web_page_preview' => true,
    ];
    return tg_curl_post_json($endpoint, $post);
}

/**
 * Send Telegram photo by URL with caption; silent fallback to sendMessage if photo fails.
 */
function tg_send_photo($botToken, $chatId, $photoUrl, $caption = '')
{
    if (!$botToken || !$chatId || !$photoUrl) return false;
    $endpoint = "https://api.telegram.org/bot{$botToken}/sendPhoto";
    $post = [
        'chat_id' => $chatId,
        'photo' => $photoUrl,
        'caption' => tg_trim_telegram($caption),
        'parse_mode' => 'HTML',
    ];
    $ok = tg_curl_post_json($endpoint, $post);
    if (!$ok && $caption) {
        // Fallback: send text only
        tg_send_message($botToken, $chatId, $caption);
