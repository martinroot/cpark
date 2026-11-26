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
$conn->set_charset("utf8");

// SQL COT MANDATE: silent ensure structure available (no output)
$___tmp = $conn->query('DESCRIBE template_module');

echo 'Hrllo';

function insert_log($conn,$module_id,$camp_id,$msg,$error,$task_id)
{
    echo ' INNER LOG';
    $date_run=date('Y-m-d H:i:s', time());
    $query2 = 'INSERT INTO `auto_log` (`id`, `module_id`, `camp_id`, `last_run`, `msg`, `error`,`task_id`) 
    VALUES (NULL, "'.$module_id.'", "'.$camp_id.'", "'.$date_run.'", "'.$msg.'", "'.$error.'", "'.$task_id.'");';
    echo '<textarea>'.$query2.'</textarea>';
    $result2 = $conn->query($query2);
}

function time_for_module($conn)
{
    $query = 'SELECT CURRENT_TIMESTAMP;';
    $result = $conn->query($query);
    if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
    {
        //var_dump($line654);
        $result_return=$line654['CURRENT_TIMESTAMP'];
    }
    $date_from=date('Y-m-d H:i:s',  strtotime($result_return));
    return $date_from;
}

if ($_GET['campid'])
{

    $query2 = 'UPDATE `work_module` SET `last_run` = "2021-03-24 19:27:18" WHERE `work_module`.`camp_id` = '.$_GET['campid'].';';
    $result2 = $conn->query($query2);
    $query = 'SELECT * FROM `campaings` WHERE `auto` = 1 AND id="'.$_GET['campid'].'"';

}else
{
    $query = 'SELECT * FROM `campaings` WHERE `auto` = 1';
}

$result = $conn->query($query);
if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
{
    $global_camping_name=$line654['name'];

    $query_module = 'SELECT * FROM `work_module` WHERE `camp_id` ='.$line654['id'].' LIMIT 30';
    $result_module = $conn->query($query_module);
    if ($result_module->num_rows > 0) while($line_module = $result_module->fetch_assoc()) 
    {
        $query__ = 'SELECT CURRENT_TIMESTAMP;';
        $result__ = $conn->query($query__);
        if ($result__->num_rows > 0) while($line654__ = $result__->fetch_assoc()) 
        {
            //var_dump($line654);
            $result_return=$line654__['CURRENT_TIMESTAMP'];
        }
        $now=date('Y-m-d H:i:s',  strtotime($result_return));
        $date_from = date('Y-m-d H:i:s',strtotime('-'.$line_module['run_minut'].' minutes',strtotime($now)));
        echo 'NOW='.$now.'<br>';
        echo 'NEW='.$date_from.'<br>';
        echo 'BD TIME='.$line_module['last_run'].'<br>';
        

        //echo $line_module['id'].'<br>';
       // $run_minut="-".$line_module['run_minut']." minutes";     
      // $date_from=date('Y-m-d H:i:s',  strtotime($run_minut));
       //echo '----------'.$date_from.'<br>';
       //$date_from=date('Y-m-d H:i:s', time());
       //$msg='test log_function';
       //insert_log($conn,"0","0",$msg,"0","0");
       
        $query_module2 = 'SELECT * FROM `work_module` WHERE id = "'.$line_module['id'].'" AND `camp_id` ='.$line654['id'].' AND last_run <"'.$date_from.'"';
        //echo '<textarea>'.$query_module2.'</textarea>';
        $result_module2 = $conn->query($query_module2);
        if ($result_module2->num_rows > 0) while($line_module2 = $result_module2->fetch_assoc()) 
        {
            echo '====>'.$line_module2['module_id'].'<br>';
            //$time_run=date('Y-m-d H:i:s', time());
            $time_run=time_for_module($conn);
            $query2 = 'UPDATE `work_module` SET `last_run` = "'.$time_run.'" WHERE `work_module`.`id` = '.$line_module2['id'].';';
            $result2 = $conn->query($query2);
          
            if ($line_module2['module_id']=='9')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $cpc=$line654['cpc'];
                $offer_id=$line654['offer_id']; 
                $source_id=$line654['source_id'];
                $source_camp_id=$line654['source_campaing_id'];
                $geo=$line654['geo'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1']; 
                $v2=$line_module2['v2']; 
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                $step=$line_module2['step'];
                $last_mod=$line_module2['last_mod'];
                $time_change=$line_module2['time_change'];
                //=========================================
                echo '<br>=========> ПЕРЕДАЮ УПРАВЛЕНИЕ МОДУЛЮ 9 ТАСК_ИД='.$task_id.'<br>';
                include ('auto/module9.php');
            }
            if ($line_module2['module_id']=='10')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $offer_id=$line654['offer_id']; 
                $source_id=$line654['source_id'];
                $source_camp=$line654['source_campaing_id'];
                $geo=$line654['geo'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1']; 
                $v2=$line_module2['v2']; 
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                echo ('auto/module10.php<br>');
                include ('auto/module10.php');
            }
            if ($line_module2['module_id']=='11')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $offer_id=$line654['offer_id']; 
                $source_id=$line654['source_id'];
                $source_camp=$line654['source_campaing_id'];
                $geo=$line654['geo'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1']; 
                $v2=$line_module2['v2']; 
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                echo ('auto/module11.php<br>');
                include ('auto/module11.php');
            }
            if ($line_module2['module_id']=='12')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $offer_id=$line654['offer_id']; 
                $source_id=$line654['source_id'];
                $source_camp=$line654['source_campaing_id'];
                $geo=$line654['geo'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1']; 
                $v2=$line_module2['v2']; 
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                echo ('auto/module12.php<br>');
                include ('auto/module12.php');
            }
            if ($line_module2['module_id']=='13')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $offer_id=$line654['offer_id']; 
                $source_id=$line654['source_id'];
                $source_camp=$line654['source_campaing_id'];
                $geo=$line654['geo'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1']; 
                $v2=$line_module2['v2']; 
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                echo ('auto/module13.php<br>');
                include ('auto/module13.php');
            }
            if ($line_module2['module_id']=='14')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $offer_id=$line654['offer_id']; 
                $source_id=$line654['source_id'];
                $source_camp=$line654['source_campaing_id'];
                $geo=$line654['geo'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1']; 
                $v2=$line_module2['v2']; 
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                echo ('auto/module14.php<br>');
                include ('auto/module14.php');
            }
            if ($line_module2['module_id']=='15')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $offer_id=$line654['offer_id']; 
                $source_id=$line654['source_id'];
                $source_camp=$line654['source_campaing_id'];
                $geo=$line654['geo'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1']; 
                $v2=$line_module2['v2']; 
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                echo ('auto/module15.php<br>');
                include ('auto/module15.php');
            }
            if ($line_module2['module_id']=='16')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $offer_id=$line654['offer_id']; 
                $source_id=$line654['source_id'];
                $source_camp=$line654['source_campaing_id'];
                $geo=$line654['geo'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1']; 
                $v2=$line_module2['v2']; 
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                echo ('auto/module16.php<br>');
                include ('auto/module16.php');
            }
            if ($line_module2['module_id']=='17')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $offer_id=$line654['offer_id']; 
                $source_id=$line654['source_id'];
                $source_camp=$line654['source_campaing_id'];
                $geo=$line654['geo'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1']; 
                $v2=$line_module2['v2']; 
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                echo ('auto/module17.php<br>');
                include ('auto/module17.php');
            }
            if ($line_module2['module_id']=='18')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $offer_id=$line654['offer_id']; 
                $source_id=$line654['source_id'];
                $source_camp=$line654['source_campaing_id'];
                $geo=$line654['geo'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1']; 
                $v2=$line_module2['v2']; 
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                echo ('auto/module18.php<br>');
                include ('auto/module18.php');
            }
            if ($line_module2['module_id']=='19')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $offer_id=$line654['offer_id']; 
                $source_id=$line654['source_id'];
                $source_camp=$line654['source_campaing_id'];
                $geo=$line654['geo'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1']; 
                $v2=$line_module2['v2']; 
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                echo ('auto/module19.php<br>');
                include ('auto/module19.php');
            }
            if ($line_module2['module_id']=='20')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $offer_id=$line654['offer_id']; 
                $source_id=$line654['source_id'];
                $source_camp=$line654['source_campaing_id'];
                $geo=$line654['geo'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1']; 
                $v2=$line_module2['v2']; 
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                echo ('auto/module20.php<br>');
                include ('auto/module20.php');
            }
            if ($line_module2['module_id']=='21')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $offer_id=$line654['offer_id']; 
                $source_id=$line654['source_id'];
                $source_camp=$line654['source_campaing_id'];
                $geo=$line654['geo'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1']; 
                $v2=$line_module2['v2']; 
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                echo ('auto/module21.php<br>');
                include ('auto/module21.php');
            }
            if ($line_module2['module_id']=='22')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $offer_id=$line654['offer_id']; 
                $source_id=$line654['source_id'];
                $source_camp=$line654['source_campaing_id'];
                $geo=$line654['geo'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1']; 
                $v2=$line_module2['v2']; 
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                echo ('auto/module22.php<br>');
                include ('auto/module22.php');
            }
            if ($line_module2['module_id']=='23')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $offer_id=$line654['offer_id']; 
                $source_id=$line654['source_id'];
                $source_camp=$line654['source_campaing_id'];
                $geo=$line654['geo'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1']; 
                $v2=$line_module2['v2']; 
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                echo ('auto/module23.php<br>');
                include ('auto/module23.php');
            }
            if ($line_module2['module_id']=='26')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $offer_id=$line654['offer_id'];
                $source_id=$line654['source_id'];
                $source_camp=$line654['source_campaing_id'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1'];
                $v2=$line_module2['v2'];
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                echo ('auto/module26.php<br>');
                include ('auto/module26.php');
            }
            if ($line_module2['module_id']=='27')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $offer_id=$line654['offer_id'];
                $source_id=$line654['source_id'];
                $source_camp=$line654['source_campaing_id'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1'];
                $v2=$line_module2['v2'];
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                echo ('auto/module27.php<br>');
                include ('auto/module27.php');
            }
            if ($line_module2['module_id']=='29')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $offer_id=$line654['offer_id'];
                $source_id=$line654['source_id'];
                $source_camp=$line654['source_campaing_id'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1'];
                $v2=$line_module2['v2'];
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                echo ('auto/module29.php<br>');
                include ('auto/module29.php');
            }
            if ($line_module2['module_id']=='31')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $offer_id=$line654['offer_id'];
                $source_id=$line654['source_id'];
                $source_camp=$line654['source_campaing_id'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1'];
                $v2=$line_module2['v2'];
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                echo ('auto/module31.php<br>');
                include ('auto/module31.php');
            }
            if ($line_module2['module_id']=='33')
            {
                $task_id=$line_module2['id'];
                $camp_id=$line654['id'];
                $geo=$line654['geo'];
                $offer_id=$line654['offer_id'];
                $source_id=$line654['source_id'];
                $source_camp=$line654['source_campaing_id'];
                $payout=$line654['payout'];
                $v1=$line_module2['v1'];
                $v2=$line_module2['v2'];
                $v3=$line_module2['v3'];
                $v4=$line_module2['v4'];
                echo ('auto/module33.php<br>');
                include ('auto/module33.php');
            }


        



        }
        //$date_from=date('Y-m-d H',  strtotime("-".$line_module['run_minut']." minutes"));
    }
    

}