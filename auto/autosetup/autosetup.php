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

function get_name_offer_by_id($conn,$id)
{
    $query = 'SELECT * FROM `offer` WHERE id='.$id.' ORDER BY `id` desc LIMIT 200';
    $result = $conn->query($query);
    if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
    {
        return $line654['name'];

    }
    
}


function get_name_source_by_id($conn,$id)
{
    $query = 'SELECT * FROM `source` WHERE id='.$id.' ORDER BY `id` desc LIMIT 200';
    $result = $conn->query($query);
    if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
    {
        return $line654['name'];

    }
    
}
function crate_new_camp($conn,$geo,$source,$offer,$lp,$payout,$cpc,$prj_id)
{
    //$prj_id
    $query = 'SELECT * FROM `group_cmp` WHERE `name`="auto_'.$prj_id.'" LIMIT 1';
    $result = $conn->query($query);
    if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
    {
        $group_id=$line654['name'];
    }

    $query2='INSERT INTO `campaings` 
    (
        `id`, 
        `name`, 
        `type`,
        `offer_id`, 
        `lp_type`, 
        `cpc`, 
        `source_id`, 
        `active`, 
        `auto`, 
        `payout`, 
        `source_campaing_id`, 
        `wl_bl`, 
        `group_id`, 
        `geo`, 
        `lp_id`, 
        `shave_lead_pec`, 
        `shave_payout`) 
        VALUES (
            NULL, 
            "'.get_name_source_by_id($conn,$source).'|'.get_name_offer_by_id($conn,$offer).'|'.$geo.'|'.$payout.'| CPM", 
            "1", 
            "'.$offer.'", 
            "1",
            "'.$cpc.'",
            "'.$source.'",
            "1",
            "1",
            "'.$payout.'", 
            "",
            "1", 
            "6", 
            "'.$geo.'", 
            "0", 
            "0", 
            "0");';
        $result2 = $conn->query($query2);
        echo '<b>INSERT = '.$result2.'</b><br>';
        $capmid=$conn->insert_id;
        $query2='INSERT INTO `split_offer` (`id`, `camp_id`, `offer_id`, `split_pecent`) VALUES 
            (NULL, "'.$capmid.'", "'.$offer.'", "1");';
        $result2 = $conn->query($query2);
        echo '<b>INSERT = '.$result2.'</b><br>';
        $splitid=$conn->insert_id;
            //=======================
            $query2='INSERT INTO `split_offer_to_lp` (`id`, `split_id`, `lp_id`, `PECENT`) 
            VALUES (NULL, "'.$splitid.'", "'.$lp.'", "1");';
            $result2 = $conn->query($query2);
            echo '<b>INSERT = '.$result2.'</b><br>';
            $splitid=$conn->insert_id;
            $res3=file_get_contents('http://cpatrack.plus/get_url.php');
            return $capmid;
        
}
function insert_work_module($conn,$capmid)
{
    $query2 = 'INSERT INTO `work_module` (`id`, `module_id`, `v1`, `v2`, `v3`, `v4`, `last_run`, `camp_id`, `run_minut`,`step`,`last_mod`,`time_change`)
    VALUES (NULL, "9", "5", "0", "0", "0", NOW(), "'.$capmid.'","10","0",NOW(),"30");';
    $result2 = $conn->query($query2);
}
function update_autosetup_status($conn,$task_id)
{
    $query2='UPDATE `autosetup_task_list` SET `status` = "1" WHERE `id` = '.$task_id;
    $result2 = $conn->query($query2);
}
function update_source_id($conn,$prop_id,$campid)
{
    $query2='UPDATE `campaings` SET `source_campaing_id` = "'.$prop_id.'" WHERE `campaings`.`id` = '.$campid;
    $result2 = $conn->query($query2);
}

//============================
//echo 'HELLO';
$query = 'SELECT * FROM `autosetup_task_list` WHERE status= 0 LIMIT 1';
$result = $conn->query($query);
if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
{
    $posible_start_task=1;
    if ($line654['source_id']==2 AND $posible_start_task==1)
    {
        include ('/var/www/martinroot.ru/auto/autosetup/porpeller/setup.php');
        $capmid=crate_new_camp($conn,$line654['geo_cc'],$line654['source_id'],$line654['offer_id'],$line654['lp_id'],$line654['payout'],'0.00001',$line654['prj_id']);
        $name_offer=get_name_offer_by_id($conn,$line654['offer_id']);
        $name_source=get_name_offer_by_id($conn,$line654['source_id']);
        $url='http://cpatrack.plus/click.php?cmpid='.$capmid.'&c1={zoneid}&c2=${SUBID}&c3={country}&c4={cost}';
        $prop_id=create_capm_prop($name_offer,$name_source,mb_strtolower($line654['geo_cc']),$url,'0.011');
        update_source_id($conn,$prop_id,$capmid);
        insert_work_module($conn,$capmid);
        update_autosetup_status($conn,$line654['id']);
    }
}

