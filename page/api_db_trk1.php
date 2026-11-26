<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Обновляем список кампаний Трекер1</h1>
      </div>
<?php
	    $url='https://proredir.info/adminka2019.php?page=Campaigns&user_group=all&status=1&group=all&traffic_source=all&date=1&timezone=-5:00&api_key=<API_KEY>';
		
		$content=file_get_contents($url);
		
		$obj = json_decode($content);
	   // var_dump($obj);
	   $fff=0;
	   foreach($obj as $el)
	   {
		   	$fff=$fff+1;
		//	var_dump ($el);
		  //	if ($fff>3) break;
		   	$id=$el->id;
		   	$name=$el->name;
		   	$name_group=$el->group_name;
			$ts_id=$el->ts_id;
		   	echo $id.'<br>';
		   	echo $name.'<br>';
		   	echo $name_group.'<br>';
		 //  var_dump($el);
		   	$uniq_flag=0;
		   	echo "$uniq_flag=".$uniq_flag;
		   	$query = 'SELECT * FROM `try`.`campaigns` WHERE trk_id="'.$id.'"';
		   	$result = $conn->query($query);
		   	if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
		    {       
				$uniq_flag=1;
				echo "УЖЕ ЕСТЬ<br>";
			}
			
			if ($uniq_flag==0)
			{
				//$arr=explode(".",$ella->volume);
				//$volume=$arr[0];
				$query2 = 'INSERT INTO `try`.`campaigns` (`id`, `trk_id`, `name`, `groupname`, `ts_id`) VALUES (NULL, "'.$id.'", "'.$name.'", "'.$name_group.'", "'.$ts_id.'");';
				echo '<textarea>'.$query2.'</textarea>';
                $result2 = $conn->query($query2);
                echo '['.$result2.']<br>';

			}else echo 'УЖЕ ЕСТЬ<br>';

		  
		  
		  
		  
		}
		
		
?>