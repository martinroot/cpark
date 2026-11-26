<?php
$servername = "localhost";
$username = "rtb_web";
$password = trim((string) @file_get_contents('/etc/rtb-migration/db_password'));
$dbname = "push";
$conn = new mysqli($servername, $username, $password, $dbname);
try { $conn->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"); $conn->query("SET SESSION max_execution_time=60000"); $conn->query("SET SESSION tmp_table_size=16777216"); $conn->query("SET SESSION max_heap_table_size=16777216"); } catch (Throwable $rtbSqlModeEx) { error_log("rtb: session setup failed: ".$rtbSqlModeEx->getMessage()); }
$conn->query("SET SESSION time_zone='+03:00'");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
function get_mysql_time($conn)
{
    $query = 'SELECT CURRENT_TIMESTAMP;';
    $result = $conn->query($query);
    if ($result && $result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
    {
        $result_return=$line654['CURRENT_TIMESTAMP'];
    }
    return isset($result_return) ? $result_return : date('Y-m-d H:i:s');
}
function get_source_name($conn, $id) {
    if ($id === null) return 'Source #?';
    $id = (int)$id;
    $q = 'SELECT `name` FROM `source` WHERE id='.$id.' LIMIT 1';
    $r = $conn->query($q);
    if ($r && $r->num_rows > 0) {
        $row = $r->fetch_assoc();
        if (!empty($row['name'])) return $row['name'];
    }
    return 'Source #'.$id;
}

$time_period_stop=60;
$time_period_stop55=120;
$time=get_mysql_time($conn);
$begin = date('Y-m-d H:i:s',strtotime('-'.$time_period_stop.' minutes',strtotime($time)));
$begin2h = date('Y-m-d H:i:s',strtotime('-'.$time_period_stop55.' minutes',strtotime($time)));
$h = date('H',time());

if ($h<22 AND $h>10)
{
    
    $date_from_today=date('Y-m-d', time());
    $date_from_today.=' 00:00:00';
    $date_to_today=date('Y-m-d', time());
    $date_to_today.=' 23:59:00';
    $query = '
    SELECT 
        oid, 
        COUNT(*) as click_count, 
        SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, 
        SUM(cpc) as cost_sum, SUM(rev) as rev_sum 
    FROM `click` 
    WHERE 
        click_time <= "'.$date_to_today.'"  AND click_time >= "'.$date_from_today.'" 
    GROUP BY `oid` 
    order by `click_count` desc';

    $count_oid_today=0;
    $result = $conn->query($query);
    if ($result && $result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
    {
        
        if ($line654['click_count']>500 AND $line654['lead_sum']>0)
        {
            $count_oid_today=$count_oid_today+1;
        }
    }
    ///=================================
    $date_from=date('Y-m-d', strtotime("-1 day"));
    $date_from.=' 00:00:00';
    $date_to=date('Y-m-d', strtotime("-1 day"));
    $date_to.=' 23:59:00';
    $query = '
    SELECT 
        oid, 
        COUNT(*) as click_count, 
        SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, 
        SUM(cpc) as cost_sum, SUM(rev) as rev_sum 
    FROM `click` 
    WHERE 
        click_time <= "'.$date_to.'"  AND click_time >= "'.$date_from.'" 
    GROUP BY `oid` 
    order by `click_count` desc';
    
    $count_oid_h24=0;
    $result = $conn->query($query);
    if ($result && $result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
    {
        
        if ($line654['click_count']>500 AND $line654['lead_sum']>0)
        {
            $count_oid_h24=$count_oid_h24+1;
        }
    }


    $query = '
    SELECT 
        camp_id, 
        COUNT(*) as click_count, 
        SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, 
        SUM(cpc) as cost_sum, SUM(rev) as rev_sum 
    FROM `click` 
    WHERE 
        click_time <= "'.$date_to.'"  AND click_time >= "'.$date_from.'" 
    GROUP BY `camp_id` 
    order by `click_count` desc';
    
    
    $count_rk_h24=0;
    $result = $conn->query($query);
    if ($result && $result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
    {
        
        if ($line654['click_count']>10)
        {
            $count_rk_h24=$count_rk_h24+1;
        }
    }



    $query = '
SELECT 
    camp_id, 
    COUNT(*) as click_count, 
    SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, 
    SUM(cpc) as cost_sum, SUM(rev) as rev_sum 
FROM `click` 
WHERE 
    click_time <= "'.$begin.'"  AND click_time >= "'.$begin2h.'" 
GROUP BY `camp_id` 
order by `click_count` desc';

$count_rk_h=0;
$result = $conn->query($query);
if ($result && $result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
{
    
    if ($line654['click_count']>10)
    {
        $count_rk_h=$count_rk_h+1;
    }
}

$query = '
SELECT 
    camp_id, 
    COUNT(*) as click_count, 
    SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, 
    SUM(cpc) as cost_sum, SUM(rev) as rev_sum 
FROM `click` 
WHERE 
    click_time >= "'.$begin.'" 
GROUP BY `camp_id` 
order by `click_count` desc';

$result = $conn->query($query);
if ($result && $result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
{
    $tot_lead_hh=0;
    $tot_spend_hh=0;
    $tot_rev_hh=0;
    $tot_click_hh=0;
    $result2 = $conn->query($query);
    $count_rk_hh=0;
    if ($result2 && $result2->num_rows > 0) while($line6542 = $result2->fetch_assoc()) 
    {
        $tot_lead_hh=$tot_lead_hh+$line6542['lead_sum'];
        $tot_spend_hh=$tot_spend_hh+$line6542['cost_sum'];
        $tot_rev_hh=$tot_rev_hh+$line6542['rev_sum'];
        $tot_click_hh=$tot_click_hh+$line6542['click_count'];
    }

    if ($tot_click_hh>0) $cr_hh=round((($tot_lead_hh/$tot_click_hh)*100),2); else $cr_hh=0;
    if ($tot_lead_hh>0) $cpi_hh=round($tot_spend_hh/$tot_lead_hh,2); else $cpi_hh=0;
    if ($tot_click_hh>0) $cpm_hh=round(($tot_spend_hh/$tot_click_hh)*1000,3); else $cpm_hh=0;
    if ($tot_click_hh>0) $epm_hh=round(($tot_rev_hh/$tot_click_hh)*1000,3); else $epm_hh=0;
    $profit_hh=round($tot_rev_hh-$tot_spend_hh,3);
    if ($tot_spend_hh>0) $roi_hh=round((($tot_rev_hh-$tot_spend_hh)/$tot_spend_hh)*100,1); else $roi_hh=0;
    //---------------------
    $tot_spend_hh=round($tot_spend_hh,2);
    $tot_rev_hh=round($tot_rev_hh,2);
    $profit_hh=round($profit_hh,2);
}

$time_period_stop=120;
$time=get_mysql_time($conn);
$begin = date('Y-m-d H:i:s',strtotime('-'.$time_period_stop.' minutes',strtotime($time)));

/*
$query = '
SELECT 
    camp_id, 
    COUNT(*) as click_count, 
    SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum,
    SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` 
WHERE 
    click_time >= "'.$begin.'" 
    AND `camp_id`="'.$camp_id.'"
GROUP BY `camp_id`
order by `click_count` desc';
*/

$date_from=date('Y-m-d', time());
$date_from.=' 00:00:00';

$date_to=date('Y-m-d', time());
$date_to.=' 23:59:00';

$query = '
SELECT 
    camp_id, 
    COUNT(*) as click_count, 
    SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, 
    SUM(cpc) as cost_sum, SUM(rev) as rev_sum 
FROM `click` 
WHERE 
    click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" 
GROUP BY `camp_id` 
order by `click_count` desc';

$tot_lead=0;
$tot_spend=0;
$tot_rev=0;
$tot_click=0;
$result = $conn->query($query);
$count_rk=0;
if ($result && $result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
{
    $tot_lead=$tot_lead+$line654['lead_sum'];
    $tot_spend=$tot_spend+$line654['cost_sum'];
    $tot_rev=$tot_rev+$line654['rev_sum'];
    $tot_click=$tot_click+$line654['click_count'];
    if ($line654['click_count']>10)
    {
        $count_rk=$count_rk+1;
    }
    
}

if ($tot_click>0) $cr=round((($tot_lead/$tot_click)*100),2); else $cr=0;
if ($tot_lead>0) $cpi=round($tot_spend/$tot_lead,2); else $cpi=0;
if ($tot_click>0) $cpm=round(($tot_spend/$tot_click)*1000,3); else $cpm=0;
if ($tot_click>0) $epm=round(($tot_rev/$tot_click)*1000,3); else $epm=0;
$profit=round($tot_rev-$tot_spend,3);
if ($tot_spend>0) $roi=round((($tot_rev-$tot_spend)/$tot_spend)*100,1); else $roi=0;
//---------------------
$tot_spend=round($tot_spend,2);
$tot_rev=round($tot_rev,2);
$profit=round($profit,2);

$date_its=date('Y-m-d H:i', time());
$bust = $count_rk - (isset($count_rk_h) ? $count_rk_h : 0);
$bust_24 = $count_rk - (isset($count_rk_h24) ? $count_rk_h24 : 0);

// Per-source breakdown for the last hour (>= $begin)
$src_lines = [];
$src_total_clicks = 0;
$src_query = '
SELECT 
    source_id as sid,
    COUNT(*) as click_count,
    SUM(CASE WHEN `lead`=1 THEN 1 ELSE 0 END) as lead_sum
FROM `click`
WHERE click_time >= "'.$begin.'"
GROUP BY source_id
ORDER BY click_count DESC';
$src_res = $conn->query($src_query);
if ($src_res && $src_res->num_rows > 0) {
    $lim = 0;
    while($r = $src_res->fetch_assoc()) {
        if ((int)$r['click_count'] <= 0) continue;
        $src_total_clicks += (int)$r['click_count'];
        $name = get_source_name($conn, $r['sid']);
        $line = $name.': '.$r['click_count'];
        if ((int)$r['lead_sum'] > 0) {
            $line .= ' (L'.$r['lead_sum'].')';
        }
        $src_lines[] = $line;
        $lim++;
        if ($lim>=10) break; // keep it short for Telegram
    }
}
$sources_block = 'Источники за час: 0';
if (!empty($src_lines)) {
    $sources_block = "Источники (топ, за час):\n- ".implode("\n- ", $src_lines);
}

// Build compact, readable message
$interval_line = 'Интервал: '.date('H:i', strtotime($begin)).' — '.date('H:i', strtotime($time));
$totals_today = 'Итого сегодня: РК '.$count_rk.' | Офферы '.$count_oid_today.' (вчера '.$count_oid_h24.')';
$clicks_leads = 'Клики '.$tot_click.' | Лиды '.$tot_lead.' | Спенд $'.$tot_spend.' | Доход $'.$tot_rev.' | Профит $'.$profit.' | ROI '.$roi.'%';
$hour_stats = 'За час: клики '.(isset($tot_click_hh)?$tot_click_hh:0).', лиды '.(isset($tot_lead_hh)?$tot_lead_hh:0).', спенд $'.(isset($tot_spend_hh)?$tot_spend_hh:0).', доход $'.(isset($tot_rev_hh)?$tot_rev_hh:0).', профит $'.(isset($profit_hh)?$profit_hh:0).', ROI '.(isset($roi_hh)?$roi_hh:0).'%';
$new_counts = 'Новых РК: за час '.$bust.', за сутки '.$bust_24;
$eff = 'CR '.$cr.'% | CPM '.$cpm.' | EPM '.$epm;

$message= <<<TEXT
{$date_its}
{$interval_line}
{$totals_today}
{$clicks_leads}
{$hour_stats}
{$new_counts}
{$eff}

{$sources_block}
TEXT;

$telegram_apikey = 'bot356049721:<TELEGRAM_BOT_TOKEN>';
$telegram_chatid = -471524929;
$message = urlencode("```$message```");
$url = "https://api.telegram.org/$telegram_apikey/sendMessage?chat_id=$telegram_chatid&parse_mode=Markdown&text=$message";
$telegramResult = @file_get_contents($url);

}