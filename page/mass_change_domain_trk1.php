<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Скрипт для массового редактирования кампаний Трекер1</h1>
      </div>
<?php
if ($_POST)
{
	if ($_POST['offer']!="")
	{
	//var_dump($_POST);
	foreach ($_POST['arr'] as $el)
	{
		//	$_POST['lp'];
	$url='https://proredir.info/arm.php?api_key=<API_KEY>&action=campaign@get_full&id='.$el.'';
	$content=file_get_contents($url);
	$obj = json_decode($content);
	$campaing=$obj->campaign;
	$name=$campaing->name; 
	$obj2=$obj->routing;		
	$obj3=$obj2->paths;
	$obj4=$obj3[0];
	$obj5=$obj4->offers;
	$flag_activ=0;
	foreach ($obj5 as $el_p)
	{
		echo 'GOOD IF <br><br>';
		if ($el_p->status==1)
		{
			if ($flag_activ==0)
			{
			$path_id=$el_p->id;
			$data_string='{
"api_key": "<API_KEY>",
"action": "pathcom_offer@edit",
"payload": {
  "id": "'.$path_id.'",
  "split": "100",
  "status": "1",
  "id_t": "'.$_POST['offer'].'"
  }
}';
$flag_activ=1;
			}else
			{
				$path_id=$el_p->id;
				$offer_this=$el_p->offer;
			$data_string='{
"api_key": "<API_KEY>",
"action": "pathcom_offer@edit",
"payload": {
  "id": "'.$path_id.'",
  "split": "100",
  "status": "0",
  "id_t": "'.$offer_this.'"
  }
}';
			}
	//	$data_string = json_encode($data);
	
		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $data_string);
		curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		$result = curl_exec($ch);
		curl_close($ch);
		echo '<b>'.$result.'</b><br>';
		break;
	
		}
	}
	
	$obj6=$obj5[0];
	$id_lp=$obj6->path_id;
	$obj7=$obj6->detail;
	$name_mor=$obj7->name;
	$id_land=$obj6->id;
	
		
	//$url='https://proredir.info/arm.php?api_key=<API_KEY>&action=campaign@get&id='.$el.'';
	//$content=file_get_contents($url);
	//$obj = json_decode($content);
	//var_dump($obj);

	
	$url = 'https://proredir.info/arm.php';
	$data = array("action" => "campaign@edit","api_key" => "<API_KEY>","payload" => array ("id" => $el,"red_domain" => "16"));
	$data_string='{
"api_key": "<API_KEY>",
"action":"campaign@edit",
"payload": {
    "id":"'.$el.'",
    "red_domain": "18"
}
}';	
	//$data_string = json_encode($data);
	$ch = curl_init($url);
	curl_setopt($ch, CURLOPT_POSTFIELDS, $data_string);
	curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type:application/json'));
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	$result = curl_exec($ch);
	curl_close($ch);
	echo 'TRK_ID'.$el.' API RESULT='.$result.'<br>';
	

	}

	//========
	/*
	$url='https://proredir.info/arm.php?api_key=<API_KEY>&action=campaign@get_full&id='.$_POST['trkid'].'';
	$content=file_get_contents($url);
	$obj = json_decode($content);
	$campaing=$obj->campaign;
	$name=$campaing->name; 
	$obj2=$obj->routing;		
	$obj3=$obj2->paths;
	$obj4=$obj3[0];
	$obj5=$obj4->landings;
	$obj6=$obj5[0];
	$id_lp=$obj6->path_id;
	$obj7=$obj6->detail;
	$name_mor=$obj7->name;
	//=========
	$query2 = 'UPDATE `campaigns` SET `name_lp` = "'.$name_mor.'",`lp_id`="'.$_POST['lp'].'" WHERE `campaigns`.`trk_id` = "'.$_POST['trkid'].'";';
    $result2 = $conn->query($query2);
   // echo $result2.'<br>';
	//echo $name_mor.'<br>';
	//echo $name.'<br>';
	*/
	}else { echo '<h1>ОФФЕР НЕ УКАЗАН</h1>';}
}
$where="";
if ($_GET['flike'])
{
	 $text_f=$_GET['flike'];
	 $where=' WHERE name LIKE "%'.$_GET['flike'].'%"';
}
if ($_GET['ts'])
{
	 $text_ts=$_GET['ts'];
	 if ($where=='') $where=' WHERE ts_id = "'.$_GET['ts'].'"';
	 else $where.=' AND ts_id = "'.$_GET['ts'].'"';
}
if ($_GET['group'])
{
	 $text_group=$_GET['group'];
	 
	 if ($where=='') $where=' WHERE groupname = "'.$_GET['group'].'"';
	 else $where.=' AND groupname = "'.$_GET['group'].'"';
}

echo '<a href="/rtb/?p=api_db_trk1">Обновить новые кампании из трекера по API</a><br>';


echo '<p><b>ПОИСК ПО ЧАСТИ НАЗВАНИЯ LIKE %%:</b><br>
 <form action="" method="GET">
 <input type="hidden" name="p" value="change_domain_trk1" size="40">
 <input type="text" name="flike" value="'.$text_f.'" size="40">
 </p><br>';
echo '<p><b>ИЛИ НОМЕР ТРАФИК СОРСА</b><br>
<input type="text" name="ts" value="'.$text_ts.'" size="40">
 </p><br>';
 echo '<p><b>НАЗВАНИЕ ГРУППЫ</b><br>
<input type="text" name="group" value="'.$text_group.'" size="40">
 </p><br>';
 echo  '<p><input type="submit" value="Фильтровать">';	
 echo '</form>';   
 
 //$uri = $_SERVER["REQUEST_URI"];
 echo $_SERVER["REQUEST_URI"];
 
 
	$query = 'SELECT * FROM `try`.`campaigns` '.$where.' order by `trk_id` desc';
	//echo $query.'<br>';
	$result = $conn->query($query);
	echo '<form method="POST" action="'.$_SERVER["REQUEST_URI"].'">';
	
	echo '<hr>';
	echo '<h2 color="red">Номер оффера из трекера</h2>
	<input type="text" name="offer" value="" size="10"></p>';
    echo '<table border=1>';
	if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
	{ 
		echo '<tr>';
		echo '<td><input type="checkbox" checked="checked" name="arr[]" value="'.$line654['trk_id'].'"/></td>';
		echo '<td><a target="_blank" href="https://proredir.info/adminka2019.php?page=edit_camp&id='.$line654['trk_id'].'">edit</a></td>';
		echo '<td>'.$line654['trk_id'].'</td>';
		echo '<td>'.$line654['name'].'</td>';
		echo '<td>'.$line654['groupname'].'</td>';
		echo '<td>'.$line654['ts_id'].'</td>';
		echo '</tr>';
	}
	echo '</table>';
	
	echo '

	
<p><input type="submit" value="Поменять реффер-оффер"></p>';

	
?>
    </main>