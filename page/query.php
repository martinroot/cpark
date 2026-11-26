<?php
$servername = "localhost";
$username = "rtb_web";
$password = trim((string) @file_get_contents('/etc/rtb-migration/db_password'));
$dbname = "track";
$conn = new mysqli($servername, $username, $password, $dbname);
try { $conn->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"); $conn->query("SET SESSION max_execution_time=60000"); $conn->query("SET SESSION tmp_table_size=16777216"); $conn->query("SET SESSION max_heap_table_size=16777216"); } catch (Throwable $rtbSqlModeEx) { error_log("rtb: session setup failed: ".$rtbSqlModeEx->getMessage()); }
$conn->query("SET SESSION time_zone='+03:00'");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
#$database_connection_charset = 'utf8'; $database_connection_method = 'SET NAMES';
#$conn->query($database_connection_method." ".$database_connection_charset);
if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
    $ip = $_SERVER['HTTP_CLIENT_IP'];
} elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
} else {
    $ip = $_SERVER['REMOTE_ADDR'];
}
if ($_GET['aid']) $aid=$_GET['aid'];
else $aid=1;
if ($_GET['resolution'] && $_GET['version'] && $_GET['type'])
{
	$install=0;
	$trial=0;
	$click_id=0;
	$geo_cc="";
	$detect=0;
	if (strpos($_GET['version'],".")!==false)
	{
		$arr=explode(".",$_GET['version']);
		$_GET['version']=$arr[0].".".$arr[1];
	}
	$query = 'INSERT INTO `apps_log` (`id`, `user_ip`, `user_resolution`, `user_version_ios`, `type_event`, `status_postback`, `time`, `aid`) 
			VALUES (NULL, "'.$ip.'", "'.$_GET['resolution'].'", "'.$_GET['version'].'", "'. $_GET['type'].'", 0, CURRENT_TIMESTAMP, "'.$aid.'");';
	
	$result = $conn->query($query);
	if ($result==1) $error=0;
	else $error=1;
    //==================================
	if ($_GET['type']==1)
	{
		$traffic_offer=0;
		$install=1;
		$query = 'SELECT * FROM `temp_click` WHERE `user_ip`="'.$ip.'" AND `user_resolution`="'.$_GET['resolution'].'" AND `user_version_ios`="'.$_GET['version'].'" AND `app_id`="'.$aid.'" LIMIT 1';
		$result = $conn->query($query);
		if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
		{
			$detect=1;
			$id_temp_click=$line654['id'];
			$click_id=$line654['click_id'];
			$geo_cc=$line654['geo_cc'];
			if ($line654['traffic_offer']) $traffic_offer=$line654['traffic_offer'];
			else $traffic_offer=0;
			$pyaout_install='';
			$payout_trial='';
			if ($geo_cc=='US') { $pyaout_install='1.09'; $payout_trial='8';}
			if ($geo_cc=='JP') { $pyaout_install='1.27'; $payout_trial='8';}
			if ($geo_cc=='MX') { $pyaout_install='0.57'; $payout_trial='7.2';}
			if ($geo_cc=='BR') { $pyaout_install='0.46'; $payout_trial='5.6';}
			if ($geo_cc=='ES') { $pyaout_install='0.52'; $payout_trial='5.6';}
			if ($geo_cc=='AR') { $pyaout_install='0.69'; $payout_trial='6.4';}
			if ($geo_cc=='CH') { $pyaout_install='0.72'; $payout_trial='8';}
			if ($geo_cc=='GB') { $pyaout_install='0.66'; $payout_trial='6.4';}
			if ($geo_cc=='FR') { $pyaout_install='0.39'; $payout_trial='5.6';}
			if ($geo_cc=='SE') { $pyaout_install='0.77'; $payout_trial='6.4';}
			if ($geo_cc=='CO') { $pyaout_install='0.29'; $payout_trial='4.8';}
			if ($geo_cc=='PE') { $pyaout_install='0.4'; $payout_trial='5.6';}
			if ($geo_cc=='NO') { $pyaout_install='1.62'; $payout_trial='8.8';}
			if ($geo_cc=='AU') { $pyaout_install='0.72'; $payout_trial='6.4';}
			if ($geo_cc=='NL') { $pyaout_install='0.24'; $payout_trial='4';}
			if ($geo_cc=='GT') { $pyaout_install='0.27'; $payout_trial='4';}
			if ($geo_cc=='RO') { $pyaout_install='0.26'; $payout_trial='4';}
			if ($geo_cc=='CA') { $pyaout_install='0.45'; $payout_trial='4.8';}
			if ($geo_cc=='ZA') { $pyaout_install='0.54'; $payout_trial='5.6';}
			if ($geo_cc=='UY') { $pyaout_install='0.52'; $payout_trial='5.6';}
			if ($geo_cc=='SG') { $pyaout_install='0.77'; $payout_trial='8';}
			if ($geo_cc=='DK') { $pyaout_install='0.92'; $payout_trial='6.4';}
			if ($geo_cc=='EC') { $pyaout_install='0.29'; $payout_trial='4.8';}
			if ($geo_cc=='CH') { $pyaout_install='0.72'; $payout_trial='5.6';}
			if ($geo_cc=='BE') { $pyaout_install='0.26'; $payout_trial='4';}
			if ($geo_cc=='PT') { $pyaout_install='0.26'; $payout_trial='4';}
			if ($geo_cc=='AT') { $pyaout_install='0.52'; $payout_trial='5.6';}
			if ($geo_cc=='PA') { $pyaout_install='0.41'; $payout_trial='6.4';}
			if ($geo_cc=='PY') { $pyaout_install='0.49'; $payout_trial='6.4';}
			if ($geo_cc=='BG') { $pyaout_install='0.38'; $payout_trial='5.6';}
			if ($geo_cc=='NZ') { $pyaout_install='0.51'; $payout_trial='6.4';}
			if ($geo_cc=='IL') { $pyaout_install='0.85'; $payout_trial='8.8';}
			if ($geo_cc=='BO') { $pyaout_install='0.21'; $payout_trial='4.8';}
			if ($geo_cc=='IE') { $pyaout_install='0.46'; $payout_trial='4.8';}
			if ($geo_cc=='AO') { $pyaout_install='0.15'; $payout_trial='6.4';}
			if ($geo_cc=='CR') { $pyaout_install='0.63'; $payout_trial='4.8';}
			if ($geo_cc=='OM') { $pyaout_install='0.18'; $payout_trial='5.6';}
			if ($geo_cc=='KW') { $pyaout_install='0.26'; $payout_trial='6.4';}
			if ($geo_cc=='LU') { $pyaout_install='0.54'; $payout_trial='5.6';}
			if ($geo_cc=='MT') { $pyaout_install='0.66'; $payout_trial='6.4';}
			if ($geo_cc=='QA') { $pyaout_install='0.27'; $payout_trial='6.4';}
			if ($geo_cc=='CZ') { $pyaout_install='0.62'; $payout_trial='4.8';}
			if ($geo_cc=='IS') { $pyaout_install='1.26'; $payout_trial='7.2';}
			if ($pyaout_install=='') { $pyaout_install='0.1'; $payout_trial='1';}
			if ($payout_trial=='') { $payout_trial='1';}
			file_get_contents('https://sitrackpro.com/click.php?cnv_id='.$click_id.'&cnv_status=INSTALL&country_code='.$geo_cc.'&payout='.$pyaout_install); //POSTBACK TRACKER
			file_get_contents('https://fastsingtrack.com/click.php?cnv_id='.$click_id.'&cnv_status=INSTALL&country_code='.$geo_cc.'&payout='.$pyaout_install);
			//========= DELETE TEMP CLICK
			$query_del = 'DELETE FROM `temp_click` WHERE `id`='.$id_temp_click;
			$result_del = $conn->query($query_del);
		}
		//====GET DATA SET
		$query_dataset = 'SELECT * FROM `data_set` WHERE `app_id`="'.$aid.'"';
		$result_dataset = $conn->query($query_dataset);
		//echo '['.$result_dataset->num_rows.']';
		$num=0;
		$find_num=0;
		$data_num=rand(1, $result_dataset->num_rows);
		if ($result_dataset->num_rows > 0) while($line_dataset = $result_dataset->fetch_assoc()) 
		{
			$num=$num+1;
			if ($num==$data_num)
			{
				$out_dataset_id=$line_dataset['id'];
				$find_num=1;
				$showSecureOffer=$line_dataset['showSecureOffer'];
				$subsExtraText=$line_dataset['subsExtraText'];
				$offerButtonTitle=$line_dataset['offerButtonTitle'];
				$offerButtonHex=$line_dataset['offerButtonHex'];
				$offerButtonTitleHex=$line_dataset['offerButtonTitleHex'];
			}
		}
		if ($detect==0) $out_dataset_id=0;
		$query = 'INSERT INTO `event_click` (`id`, `user_ip`, `user_resolution`, `user_version_ios`, `click_id`, `geo_cc`, `traffic_offer`, `timeclick`, `timeinstall`, `token1`, `token2`, `token3`, `token4`, `token5`, `install`, `trial`, `postback`, `dataset_id`, `data`, `app_id`) 
		VALUES (NULL, "'.$ip.'", "'.$_GET['resolution'].'", "'.$_GET['version'].'", "'.$click_id.'", "'.$geo_cc.'", "'.$traffic_offer.'", CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, "0", "0", "0", "0", "0", "'.$install.'", "'.$trial.'", "0", "'.$out_dataset_id.'", NOW(), "'.$aid.'");';
		//echo '<textarea>'.$query.'</textarea>';
		$result = $conn->query($query);
		$uid=$conn->insert_id;
	}
	if ($_GET['type']==2) 
	{
		$trial=1;
		$query = 'SELECT * FROM `event_click` WHERE `user_ip`="'.$ip.'" AND `user_resolution`="'.$_GET['resolution'].'" AND `user_version_ios`="'.$_GET['version'].'"  AND `app_id`="'.$aid.'" LIMIT 1';
		$detect=0;
		$result = $conn->query($query);
		if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
		{
			$detect=1;
			$event_id=$line654['id'];
			$geo_cc=$line654['geo_cc'];
			$pyaout_install='';
			$payout_trial='';
			if ($geo_cc=='US') { $pyaout_install='1.09'; $payout_trial='8';}
			if ($geo_cc=='JP') { $pyaout_install='1.27'; $payout_trial='8';}
			if ($geo_cc=='MX') { $pyaout_install='0.57'; $payout_trial='7.2';}
			if ($geo_cc=='BR') { $pyaout_install='0.46'; $payout_trial='5.6';}
			if ($geo_cc=='ES') { $pyaout_install='0.52'; $payout_trial='5.6';}
			if ($geo_cc=='AR') { $pyaout_install='0.69'; $payout_trial='6.4';}
			if ($geo_cc=='CH') { $pyaout_install='0.72'; $payout_trial='8';}
			if ($geo_cc=='GB') { $pyaout_install='0.66'; $payout_trial='6.4';}
			if ($geo_cc=='FR') { $pyaout_install='0.39'; $payout_trial='5.6';}
			if ($geo_cc=='SE') { $pyaout_install='0.77'; $payout_trial='6.4';}
			if ($geo_cc=='CO') { $pyaout_install='0.29'; $payout_trial='4.8';}
			if ($geo_cc=='PE') { $pyaout_install='0.4'; $payout_trial='5.6';}
			if ($geo_cc=='NO') { $pyaout_install='1.62'; $payout_trial='8.8';}
			if ($geo_cc=='AU') { $pyaout_install='0.72'; $payout_trial='6.4';}
			if ($geo_cc=='NL') { $pyaout_install='0.24'; $payout_trial='4';}
			if ($geo_cc=='GT') { $pyaout_install='0.27'; $payout_trial='4';}
			if ($geo_cc=='RO') { $pyaout_install='0.26'; $payout_trial='4';}
			if ($geo_cc=='CA') { $pyaout_install='0.45'; $payout_trial='4.8';}
			if ($geo_cc=='ZA') { $pyaout_install='0.54'; $payout_trial='5.6';}
			if ($geo_cc=='UY') { $pyaout_install='0.52'; $payout_trial='5.6';}
			if ($geo_cc=='SG') { $pyaout_install='0.77'; $payout_trial='8';}
			if ($geo_cc=='DK') { $pyaout_install='0.92'; $payout_trial='6.4';}
			if ($geo_cc=='EC') { $pyaout_install='0.29'; $payout_trial='4.8';}
			if ($geo_cc=='CH') { $pyaout_install='0.72'; $payout_trial='5.6';}
			if ($geo_cc=='BE') { $pyaout_install='0.26'; $payout_trial='4';}
			if ($geo_cc=='PT') { $pyaout_install='0.26'; $payout_trial='4';}
			if ($geo_cc=='AT') { $pyaout_install='0.52'; $payout_trial='5.6';}
			if ($geo_cc=='PA') { $pyaout_install='0.41'; $payout_trial='6.4';}
			if ($geo_cc=='PY') { $pyaout_install='0.49'; $payout_trial='6.4';}
			if ($geo_cc=='BG') { $pyaout_install='0.38'; $payout_trial='5.6';}
			if ($geo_cc=='NZ') { $pyaout_install='0.51'; $payout_trial='6.4';}
			if ($geo_cc=='IL') { $pyaout_install='0.85'; $payout_trial='8.8';}
			if ($geo_cc=='BO') { $pyaout_install='0.21'; $payout_trial='4.8';}
			if ($geo_cc=='IE') { $pyaout_install='0.46'; $payout_trial='4.8';}
			if ($geo_cc=='AO') { $pyaout_install='0.15'; $payout_trial='6.4';}
			if ($geo_cc=='CR') { $pyaout_install='0.63'; $payout_trial='4.8';}
			if ($geo_cc=='OM') { $pyaout_install='0.18'; $payout_trial='5.6';}
			if ($geo_cc=='KW') { $pyaout_install='0.26'; $payout_trial='6.4';}
			if ($geo_cc=='LU') { $pyaout_install='0.54'; $payout_trial='5.6';}
			if ($geo_cc=='MT') { $pyaout_install='0.66'; $payout_trial='6.4';}
			if ($geo_cc=='QA') { $pyaout_install='0.27'; $payout_trial='6.4';}
			if ($geo_cc=='CZ') { $pyaout_install='0.62'; $payout_trial='4.8';}
			if ($geo_cc=='IS') { $pyaout_install='1.26'; $payout_trial='7.2';}
			if ($payout_trial=='') { $payout_trial='1';}
			$click_id_event=$line654['click_id'];
			$query_update = 'UPDATE `event_click` SET trial = "1" WHERE id = "'.$event_id.'"';
			$result_update = $conn->query($query_update);
			file_get_contents('https://sitrackpro.com/click.php?cnv_id='.$click_id_event.'&cnv_status=TRIAL&payout='.$payout_trial); //POSTBACK TRACKER
			file_get_contents('https://fastsingtrack.com/click.php?cnv_id='.$click_id_event.'&cnv_status=TRIAL&payout='.$payout_trial);
		
		}
	}
if ($detect==0)
{
echo '{
"detect": "'.$detect.'",
"uid": "'.$uid.'",
"geo_cc": "'.$geo_cc.'",
"showSecureOffer": "0",
"subsExtraText": "3-Days Trial, Then $9.99 / Week",
"offerButtonTitle": "START SUBSCRIPTION",
"offerButtonHex": "#35C4EE",
"offerButtonTitleHex": "#FFFFFF"
}';
}else
{
	if ($find_num==1)
	{
		echo '{
			"detect": "'.$detect.'",
			"uid": "'.$uid.'",
			"geo_cc": "'.$geo_cc.'",
			"showSecureOffer": "'.$showSecureOffer.'",
			"subsExtraText": "'.$subsExtraText.'",
			"offerButtonTitle": "'.$offerButtonTitle.'",
			"offerButtonHex": "'.$offerButtonHex.'",
			"offerButtonTitleHex": "'.$offerButtonTitleHex.'"
			}';
	}else
	{
		echo '{
			"detect": "'.$detect.'",
			"uid": "'.$uid.'",
			"geo_cc": "'.$geo_cc.'",
			"showSecureOffer": "1",
			"subsExtraText": "Limited Time Only!",
			"offerButtonTitle": "START FREE NOW",
			"offerButtonHex": "#35C4EE",
			"offerButtonTitleHex": "#FFFFFF"
			}';	
	}

/*echo '{
"detect": "'.$detect.'",
"uid": "'.$uid.'",
"geo_cc": "'.$geo_cc.'",
"showSecureOffer": "1",
"subsExtraText": "The application is paid. 364$ per day.",
"offerButtonTitle": "GET FIRE NOW",
"offerButtonHex": "#990000",
"offerButtonTitleHex": "#f7f7f7"
}';*/
}

}else
{
echo '{
"detect": "0",
"uid": "0",
"geo_cc": "",
"showSecureOffer": "0",
"subsExtraText": "3-Days Trial, Then $9.99 / Week",
"offerButtonTitle": "START SUBSCRIPTION",
"offerButtonHex": "#35C4EE",
"offerButtonTitleHex": "#FFFFFF"
}';
}
?>