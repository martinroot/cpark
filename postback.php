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


$query = 'SELECT * FROM `click` WHERE `id` = '.$_GET['cnv_id'];
	$result = $conn->query($query);
	if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
		{
            $token1=$line654['token1'];
            $geo=$line654['geo'];
            $oid=$line654['oid'];
            $device_type=$line654['device_type'];
            $browser=$line654['browser'];
            $type_connect=$line654['type_connect'];
            //==============
            $flag_job=0;
            $uid_job_sm=0;
            //$query_ts = 'SELECT * FROM `job_sm` WHERE `oid`="'.$oid.'" AND `geo`="'.$geo.'" AND `device`="'.$device_type.'" AND `browser`="'.$browser.'" AND `isp`="'.$type_connect.'" AND `camp_id`="'.$line654['camp_id'].'"';
			
			$query_ts = 'SELECT * FROM `job_sm` WHERE `oid`="'.$oid.'" AND `geo`="'.$geo.'"  order by `click` desc LIMIT 1';
            //$query_ts = 'SELECT * FROM `job_sm` WHERE `oid`="'.$oid.'" AND `geo`="'.$geo.'" AND `camp_id`="'.$line654['camp_id'].'"';
            $result_ts = $conn->query($query_ts);
            if ($result_ts->num_rows > 0) while($line654_ts = $result_ts->fetch_assoc()) 
            {
                $uid_job_sm=$line654_ts['id'];
                echo '<textarea>'.$query_ts.'</textarea>';
                $flag_job=1;
            }

            if ($flag_job==0)
            {
                $query='INSERT INTO `job_sm` (`id`, `oid`, `pub`, `geo`, `device`, `browser`, `isp`, `type`, `camp_id`,	`leads`,`spend`,`rev`,`prof`,`roi`,`auto_camp_id`,`click`,`epm`,`ban`) VALUES (NULL, "'.$oid.'","'.$token1.'","'.$geo.'","'.$device_type.'","'.$browser.'","'.$type_connect.'","0","'.$line654['camp_id'].'","0","0","0","0","0","0","0","0","0")';
                $result = $conn->query($query);
                //echo '<textarea>'.$query.'</textarea>';
                $uid_job_sm=$conn->insert_id;
            }


            $query_c = 'SELECT * FROM `campaings` WHERE `id` = '.$line654['camp_id'];
	        $result_c = $conn->query($query_c);
	        if ($result_c->num_rows > 0) while($line_c = $result_c->fetch_assoc()) 
		    {
                $camp_name=$line_c['name'];
                $camp_type=$line_c['type'];
                $camp_id=$line_c['id'];
                $camp_payout=$line_c['payout'];
                
                $source_id_camp=$line_c['source_id'];
                $shave_lead_pec=$line_c['shave_lead_pec'];
                $boost_cpi=$line_c['boost_cpi'];
                $boost_push=$line_c['boost_push'];
            }
			
			//================
			$referrer_domain="";
			$referrer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
			if (!empty($referrer)) {
				$parsedUrl = parse_url($referrer);
				$referrer_domain = isset($parsedUrl['host']) ? $parsedUrl['host'] : '';
			}

			$ip="";
			if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
				$ip = $_SERVER['HTTP_CLIENT_IP'];
			} elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
				$ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
			} else {
				$ip = $_SERVER['REMOTE_ADDR'];
			}
			$log_payout=0;
			if ($_GET['payout']>0) $log_payout=$_GET['payout'];	
		
            $query21 = 'INSERT INTO `postback_log` (`id`, `url`, `subid`, `camp_id`,`payout`,`ip`,`ref`,`datetime`) VALUES (NULL, "'.$_SERVER['REQUEST_URI'].'", "'.$_GET['cnv_id'].'", "'.$camp_id.'","'.$log_payout.'","'.$ip.'","'.$referrer_domain.'",NOW());';
            $result21 = $conn->query($query21);
            //==========================
            //$query2 = 'UPDATE `click` SET `lead` = "1",`rev`="'.$payout.'", `id_job`="'.$uid_job_sm.'" WHERE `click`.`id` = '.$line654['id'].';';
            //$result2 = $conn->query($query2);
            //echo '<textarea>'.$query2.'</textarea>';

            $flag_shave=0;
            if ($shave_lead_pec==0)
            {
                $flag_shave=0;
                //$res3=file_get_contents('https://api.telegram.org/bot356049721:<TELEGRAM_BOT_TOKEN>/sendMessage?chat_id=<TELEGRAM_CHAT_ID>&text=|'.$camp_name.' | py='.$_GET['payout'].', subid='.$_GET['cnv_id']);
            }
            elseif($shave_lead_pec>0)
            {
                $shave_rand=rand(0,100); 
                if ($shave_rand<$shave_lead_pec) 
                {
                    $flag_shave=1;
                    //$res3=file_get_contents('https://api.telegram.org/bot356049721:<TELEGRAM_BOT_TOKEN>/sendMessage?chat_id=<TELEGRAM_CHAT_ID>&text=NT|['.$shave_rand.'<'.$shave_lead_pec.'=>SHAVE_LEAD]'.$camp_name.' | py='.$_GET['payout'].', subid='.$_GET['cnv_id']);
                }else $res3=file_get_contents('https://api.telegram.org/bot356049721:<TELEGRAM_BOT_TOKEN>/sendMessage?chat_id=<TELEGRAM_CHAT_ID>&text=NT|'.$camp_name.' | py='.$_GET['payout'].', subid='.$_GET['cnv_id']);  
            }
            /* Отстрел конверсий CPA в Kadam ОТКЛЮЧЁН 08.09.2026 по решению владельца.
               Раньше сюда уходила конверсия вместе с суммой выплаты, и Kadam видел
               нашу экономику. Лид по-прежнему пишется у нас (lead=1, rev), наружу
               просто ничего не отправляется. Чтобы вернуть — раскомментировать. */
            if ($source_id_camp==1 && $flag_shave==0)
            {
                // $res3=file_get_contents('https://kdtrk.net/ru/postback/?data='.$line654['token2'].'&cost='.$_GET['payout'].'&currency=USD');
            }
            if ($source_id_camp==2 && $flag_shave==0)
            {
                $res3=file_get_contents('http://ad.propellerads.com/conversion.php?aid=3431725&pid=&tid=86774&visitor_id='.$line654['token2'].'&payout='.$_GET['payout']);    
            }
            if ($source_id_camp==3 && $flag_shave==0)
            {
                $res3=file_get_contents('http://sconvtrk.com/conversion/<CONVERSION_KEY>/?visitor_id='.$line654['token2'].'&aid=236773');
            }
            if ($source_id_camp==4 && $flag_shave==0)
            {
                $res3=file_get_contents('http://www.pbterra.com/name/martinroot/at?subid_short='.$line654['token2'].'&atpay='.$_GET['payout']);
            }
            if ($source_id_camp==10 && $flag_shave==0)
            {
                $res3=file_get_contents('http://www.pbterra.com/name/MrRefresher/at?subid_short='.$line654['token2']);
            }
            if ($source_id_camp==7 && $flag_shave==0 && $_GET['payout']>2)
            {
                //$castompay=round(($_GET['payout']/100)*90,2);
                $res3=file_get_contents('https://uptoabc.com/cpa/3814?subid='.$line654['token2'].'&payout='.$_GET['payout']);
                //$res3=file_get_contents('https://api.telegram.org/bot356049721:<TELEGRAM_BOT_TOKEN>/sendMessage?chat_id=<TELEGRAM_CHAT_ID>&text=INXY TRIAL PAYOUT ORIGINAL ='.$_GET['payout'].' PAYOUT CASTOM='.$castompay);

            }
            if ($source_id_camp==6 && $flag_shave==0 && $_GET['payout']>2)
            {
               // $castompay=round(($_GET['payout']/100)*90,2);
                $res3=file_get_contents('https://cpa-handler.xyz/p?uid=229&subid='.$line654['token2']);
                //$res3=file_get_contents('https://api.telegram.org/bot356049721:<TELEGRAM_BOT_TOKEN>/sendMessage?chat_id=<TELEGRAM_CHAT_ID>&text=INXY TRIAL PAYOUT ORIGINAL ='.$_GET['payout'].' PAYOUT CASTOM='.$castompay);
            }
            if ($source_id_camp==12 && $flag_shave==0)
            {
                //$castompay=round(($_GET['payout']/100)*90,2);
                $res3=file_get_contents('https://uptoabc.com/cpa/3814?subid='.$line654['token2']);
                //$res3=file_get_contents('https://api.telegram.org/bot356049721:<TELEGRAM_BOT_TOKEN>/sendMessage?chat_id=<TELEGRAM_CHAT_ID>&text=INXY TRIAL PAYOUT ORIGINAL ='.$_GET['payout'].' PAYOUT CASTOM='.$castompay);

            }
            if ($source_id_camp==13 && $flag_shave==0)
            {
               // $castompay=round(($_GET['payout']/100)*90,2);
                $res3=file_get_contents('https://cpa-handler.xyz/p?uid=229&subid='.$line654['token2']);
                //$res3=file_get_contents('https://api.telegram.org/bot356049721:<TELEGRAM_BOT_TOKEN>/sendMessage?chat_id=<TELEGRAM_CHAT_ID>&text=INXY TRIAL PAYOUT ORIGINAL ='.$_GET['payout'].' PAYOUT CASTOM='.$castompay);
            }
            if ($source_id_camp==14 && $flag_shave==0)
            {
               
                $res3=file_get_contents('http://postback.info/postback.php?cid=24307&click_id='.$line654['token2']);               
            }
            if ($source_id_camp==15 && $flag_shave==0 && $_GET['payout']<2)
            {
                $res3=file_get_contents('http://www.pbterra.com/name/MrRefresher/at?subid_short='.$line654['token2']);
            }
            if ($source_id_camp==11 && $flag_shave==0)
            {
                $res3=file_get_contents('http://postback.report/postback?cid=21668&click_id='.$line654['token2']);
            }
            if ($source_id_camp==19 && $flag_shave==0)
            {
                $res3=file_get_contents('https://clickco.net/sst?clickid='.$line654['token2'].'&price='.$_GET['payout']);
            }
            if ($source_id_camp==16 && $flag_shave==0)
            {
                $res3=file_get_contents('https://tracking.clickadilla.com/in/postbacks/?token=tnD89Z&click_id='.$line654['token2'].'&payout='.$_GET['payout']);
            }
            if ($source_id_camp==20 && $flag_shave==0)
            {
                $res3=file_get_contents('https://lpmbtrk.com/click.php?cnv_id='.$line654['token2'].'&payout='.$_GET['payout']);
            }
           
            if ($camp_type==3)
            {
                echo '$camp_type==3';
                if ($_GET['payout']!=0) $custom_cost=($_GET['payout']/100)*(100-$shave_lead_pec);
                else 
                {
                    $_GET['payout']=$camp_payout;
                    $custom_cost=($_GET['payout']/100)*(100-$shave_lead_pec);
                }
                $query2 = 'UPDATE `click` SET `lead` = "1", `cpc`="'.$custom_cost.'",`rev`="'.$_GET['payout'].'" WHERE `click`.`id` = '.$line654['id'].';';
                $result2 = $conn->query($query2);
            }elseif ($camp_type==4)
            {
                //echo 'elseif ($camp_type==4)';
                $_GET['payout']=$camp_payout;
                $query2 = 'UPDATE `click` SET `lead` = "1",`rev`="'.$_GET['payout'].'" WHERE `click`.`id` = '.$line654['id'].';';
                $result2 = $conn->query($query2);
            }
            else
            {
                //echo 'else';


                if ($_GET['payout']>0 AND $_GET['payout']==0.0003333)
                {
                    //$query_ts = 'SELECT * FROM `job_sm` WHERE `oid`="'.$oid.'" AND `geo`="'.$geo.'"  order by `click` desc LIMIT 1';
                    $query_ts888 = 'SELECT * FROM `epmsource_tacoloco_push_ltv` WHERE `country` = "'.$geo.'" ORDER BY `LTV` DESC';
                    $result_ts9999 = $conn->query($query_ts888);
                    if ($result_ts9999->num_rows > 0) while($line654_ts7777 = $result_ts9999->fetch_assoc()) 
                    {
                        $out_payout=round($line654_ts7777['LTV'],5);
                    }

                    //$boost_cpi=$line_c['boost_cpi'];
                    
                    if ($out_payout>0)
                    {
                        $payout=$out_payout;
                    }else
                    {
                        $payout=0.0003333;
                    }
                    
                }elseif($_GET['payout']>0)
                {
                    $boost_cpi=$line_c['boost_cpi'] ?? $boost_cpi;   // $line_c пуст после while выше: значение уже взято на строке 57, здесь только страхуемся от 500
                    if ($boost_cpi>0)
                    {
                        $payout=round($_GET['payout']*$boost_push,4);
                    }else
                    {
                        $payout=$_GET['payout'];
                    }
                }else
                {
                    $payout=0;
                }

                echo $payout;

                
                    $query2 = 'UPDATE `click` SET `lead` = "1",`rev`="'.$payout.'" WHERE `click`.`id` = '.$line654['id'].';';
                    $result2 = $conn->query($query2);
                    //echo '['.$result2.']<textarea>'.$query2.'</textarea>';
                
            }


            





        echo '1';



        }

