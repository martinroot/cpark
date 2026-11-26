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
            $res3=file_get_contents('https://pushrtbhub.ru/push/get_url.php');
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
$query = 'SELECT * FROM `autosetup_project`';
$result = $conn->query($query);
if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
{
    echo $line654['id'].'<br>';
    $group=$line654['group_id'];
    $wl_group=$line654['wl_group'];
    $where_group='(';
    $query2 = 'SELECT * FROM `campaings` WHERE group_id='.$group;
    $result2 = $conn->query($query2);
    if ($result2->num_rows > 0) while($line2 = $result2->fetch_assoc()) 
    {

        $flag_find_task=0;
        $query3 = 'SELECT * FROM `auto_cpm_test_to_proffit` WHERE test_id='.$line2['id'];
        $result3 = $conn->query($query3);
        if ($result3->num_rows > 0) while($line3 = $result3->fetch_assoc()) 
        {
            $flag_find_task=1;
        
        }
        if ($flag_find_task==0) 
        {
            if ($where_group=='(') $where_group.=' camp_id='.$line2['id'];
            else $where_group.=' OR camp_id='.$line2['id'];
            //'NEW'.$line2['name'].'<br>';

        }
        else '======FIND============'.$line2['name'].'<br>';
    }
    $where_group.=')';
    echo $where_group;
    $date_from=date('Y-m-d', strtotime("-365 day"));
    $date_from.=' 00:00:00';
    $date_to=date('Y-m-d', time());
    $date_to.=' 23:59:00';
    $query4 = 'SELECT camp_id, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE '.$where_group.' AND click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" GROUP BY `camp_id` order by cost_sum desc';
    echo '<textarea>'.$query4.'</textarea>';
    //echo '<textarea>'.$query.'</textarea>';
    //$query = 'SELECT traffic_offer,SUM(CASE WHEN paymentState = 0 AND sub_update = 1 THEN 1 ELSE 0 END) as trial_waitpay, SUM(CASE WHEN cancelReason = 0  AND sub_update = 1 THEN 1 ELSE 0 END) as trial_cancel, SUM(CASE WHEN paymentState = 2  AND sub_update = 1 AND cancelReason = 5  THEN 1 ELSE 0 END) as trial_active, SUM(CASE WHEN paymentState = 1 THEN 1 ELSE 0 END) as pay_count,SUM(CASE WHEN sub_update = 1 THEN 1 ELSE 0 END) as api,SUM(trial) as t_trial FROM `event_click` WHERE '.$where_find_app.' geo_cc <> "" AND '.$where_find_ts.' data >= "'.$date_from.'" AND data <= "'.$date_to.'" AND trial=1 GROUP BY `traffic_offer` order by `t_trial` desc';
    //echo '<textarea>'.$query.'</textarea>';
    $result4 = $conn->query($query4);
    if ($result4->num_rows > 0) while($line4 = $result4->fetch_assoc()) 
    {
        $query_name = 'SELECT * FROM `campaings` WHERE id="'.$line4['camp_id'].'"';
        $result_name = $conn->query($query_name);
        if ($result_name->num_rows > 0) while($line_name = $result_name->fetch_assoc()) 
        {
          $camp_name=$line_name['name'];
          $payout=$line_name['payout'];
          
        }
        $query_name = 'SELECT * FROM `split_offer` WHERE camp_id="'.$line4['camp_id'].'"';
        $result_name = $conn->query($query_name);
        if ($result_name->num_rows > 0) while($line_name = $result_name->fetch_assoc()) 
        {
            $id_offer=$line_name['offer_id'];
            $id_split_offer=$line_name['id'];
        }

        $query_name = 'SELECT * FROM `split_offer_to_lp` WHERE split_id	="'.$id_split_offer.'"';
        $result_name = $conn->query($query_name);
        if ($result_name->num_rows > 0) while($line_name = $result_name->fetch_assoc()) 
        {
          $lp_id=$line_name['lp_id'];
        }

        echo 'camp_name='.$camp_name.' |cost_sum='.$line4['cost_sum'].' | '.$payout.' | '.round($line4['cost_sum']/$payout).'<br>';
        echo '$id_offer='.$id_offer.'<br>';
        echo '$lp_id='.$lp_id.'<br>';
        /*
        $query_ev='INSERT INTO `autosetup_task_list` 
        (`id`, `source_id`, `offer_id`, `lp_id`, `prj_id`, `geo_id`, `geo_cc`, `geo_country`, `payout`, `status`, `start_cpm_geo`, `traff_cpm_geo`,`parent_id`) 
        VALUES (NULL, "2", "130", "0", "1", "1", "'.$arr[1].'", "'.$arr[2].'", "'.$arr[3].'", "0", "0", "0", "'.$line4['camp_id'].'");';
        $result_ev = $conn->query($query_ev);
        */
    }
    /*
    $posible_start_task=1;
    if ($line654['source_id']==2 AND $posible_start_task==1)
    {
        include ('/var/www/martinroot/auto/autosetup/porpeller/setup.php');
        $capmid=crate_new_camp($conn,$line654['geo_cc'],$line654['source_id'],$line654['offer_id'],$line654['lp_id'],$line654['payout'],'0.00001',$line654['prj_id']);
        $name_offer=get_name_offer_by_id($conn,$line654['offer_id']);
        $name_source=get_name_offer_by_id($conn,$line654['source_id']);
        $url='http://safephoneway.ru/click.php?cmpid='.$capmid.'&c1={zoneid}&c2=${SUBID}&c3={country}&c4={cost}';
        $prop_id=create_capm_prop($name_offer,$name_source,mb_strtolower($line654['geo_cc']),$url,'0.011');
        update_source_id($conn,$prop_id,$capmid);
        insert_work_module($conn,$capmid);
        update_autosetup_status($conn,$line654['id']);
    }
    */
}

