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
if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
    $ip = $_SERVER['HTTP_CLIENT_IP'];
} elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
} else {
    $ip = $_SERVER['REMOTE_ADDR'];
}

 include ('include_click.php'); 
 //var_dump ($array[]);
 

if (count($array)>1)
{
    
    $index_array=rand(0,count($array)-1);

}else
{
    $index_array=0;
}
//echo $index_array;
//===========================
//$temp_array=$array[0];
//var_dump ($temp_array);
$count_arr=0;
foreach ($array as $temp_array)
{
   if ($count_arr==$index_array)
   {
    $url_offer=$temp_array['url_offer'];
    $cpc=$temp_array['cpc'];
    $source_id=$temp_array['source_id'];
    $lp_active=$temp_array['lp_active'];
    $lp_url=$temp_array['lp_url'];
    $oid=$temp_array['oid'];
    $lp_id=$temp_array['lp_id'];
    $splitid=$temp_array['splitid'];
    break;
   }
    $count_arr=$count_arr+1;
}

//echo $url_offer.'<br>';
//echo $cpc.'<br>';
//echo $source_id.'<br>';
//echo $lp_active.'<br>';
//echo $lp_url.'<br>';
//echo $oid.'<br>';
//echo $lp_id.'<br>';
//echo $splitid.'<br>';
//============================
$geo="";
if ($source_id=="2")
{
    $cpc=$_GET['c4'];
    $cpc=$cpc+($cpc/7);
    $geo=$_GET['c3'];
    
}
if ($source_id=="1" AND $_GET['c4']!='{cpc}')
{
    $cpc=$_GET['c4'];
   // $cpc=$cpc+($cpc/10);
    //$geo=$_GET['c3'];
}
if ($source_id=="21" AND $_GET['c4']!='{cpc}')
{
    //$cpc=$_GET['c4'];
   // $cpc=$cpc+($cpc/10);
    //$geo=$_GET['c3'];
}

if ($source_id=="11")
{
    if ($_GET['c4']>0) $cpc=$_GET['c4']/1000;
    $cpc=$cpc+($cpc/10);
}

if ($_GET['cmpid']==489 || $_GET['cmpid']==490)
{
    $cpc=0;
}

if (!$_GET['c1']) $_GET['c1']='';
if (!$_GET['c2']) $_GET['c2']='';
if (!$_GET['c3']) $_GET['c3']='';
if (!$_GET['c4']) $_GET['c4']='';
if (!$_GET['c5']) $_GET['c5']='';
$query = 'INSERT INTO `click` (`id`, `ip`, `token1`, `token2`, `token3`, `token4`, `token5`, `cpc`, `lead`, `rev`, `geo`, `source_id`, `camp_id`, `click_time`,`lp_id`,`lp_view`,`oid`,`splitid`,`lead2`,`lead3`,`lead4`)
VALUES (NULL, "'.$ip.'", "'.$_GET['c1'].'", "'.$_GET['c2'].'", "'.$_GET['c3'].'", "'.$_GET['c4'].'", "'.$_GET['c5'].'", "'.$cpc.'", "0", "0", "'.$geo.'", "'.$source_id.'", "'.$_GET['cmpid'].'", NOW(), "'.$lp_id.'","0","'.$oid.'","'.$splitid.'","0","0","0");';
$result = $conn->query($query);
//echo '<textarea>'.$query.'</textarea>';
$uid=$conn->insert_id;

if ($lp_active==0)
{
    //https://bainushe.com/link?z=3879511&var={SOURCE_ID}&ymid={CLICK_ID}
    $url_offer=str_replace('{CLICK_ID}',$uid,$url_offer);
    $url_offer=str_replace('{SOURCE_ID}',$_GET["cmpid"],$url_offer);
    $url_offer=str_replace('{PUB_ID}',$_GET['c2'],$url_offer);
    
    header("Location: ".$url_offer); exit();
}elseif ($lp_active==1)
{
    $lp_url.='?uid='.$uid.'&cid='.$_GET["cmpid"].'&oid='.$oid.'&click_id='.$uid.'&tt=1';
    header("Location: ".$lp_url); exit();
}

