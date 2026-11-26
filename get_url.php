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
function get_offer_by_id($conn,$id)
{
  $query_ts = 'SELECT * FROM `offer` WHERE id='.$id;
  $result_ts = $conn->query($query_ts);
  if ($result_ts->num_rows > 0) while($line654_ts = $result_ts->fetch_assoc()) 
  {
    return $line654_ts['url'];
  }
}
function get_lp_by_id($conn,$id)
{
  $query_ts = 'SELECT * FROM `lp_list` WHERE id='.$id;
  $result_ts = $conn->query($query_ts);
  if ($result_ts->num_rows > 0) while($line654_ts = $result_ts->fetch_assoc()) 
  {
    return $line654_ts['url'];
  }
}
$out_code='<?
';
    $query = 'SELECT * FROM `campaings`';
	$result = $conn->query($query);
	if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
		{
            $lp_url="";
            $lp_active=0;
            $oid=$line654['offer_id'];
            $lp_active=0;
            /*
            if ($line654['lp_id']!=0)
            {
                $query2 = 'SELECT * FROM `lp_list` WHERE id='.$line654['lp_id'];
                $result2 = $conn->query($query2);
                if ($result2->num_rows > 0) while($line2 = $result2->fetch_assoc()) 
                {
                    $lp_url=$line2['url'];
                    $lp_active=1;

                }

            }
            $query2 = 'SELECT * FROM `offer` WHERE id='.$line654['offer_id'];
            $result2 = $conn->query($query2);
            if ($result2->num_rows > 0) while($line2 = $result2->fetch_assoc()) 
            {
                
                $url_offer=$line2['url'];
            }*/
            
            $query_split_offer = 'SELECT * FROM `split_offer` WHERE `camp_id` = '.$line654['id'].' ORDER BY `id` DESC';
            $result_split_offer = $conn->query($query_split_offer);
            //========================= ЗАХОДИМ В КАМПАНИЮ =======================
            $out_code.='
if ($_GET["cmpid"]=='.$line654['id'].')
{';

 
            if ($result_split_offer->num_rows > 0) while($line_split_offer = $result_split_offer->fetch_assoc()) 
            {
              //echo '<h4>'.get_offer_by_id($conn,$line_split_offer['offer_id']).'['.$line_split_offer['split_pecent'].'%]</h4>';

              $query_lp = 'SELECT * FROM `split_offer_to_lp` WHERE `split_id` = '.$line_split_offer['id'].' ORDER BY `id` DESC';
             $result_lp = $conn->query($query_lp);
              if ($result_lp->num_rows > 0) while($line654_lp = $result_lp->fetch_assoc()) 
              {
                if ($line654_lp['lp_id']!=0) $lp_active=1;
                else $lp_active=0;
                
                $out_code.='
$array[] = array(
                           "url_offer" => "'.get_offer_by_id($conn,$line_split_offer['offer_id']).'",
                           "cpc" => "'.$line654['cpc'].'",
                           "source_id" => "'.$line654['source_id'].'",
                           "lp_active" => "'.$lp_active.'",
                           "lp_url" => "'.get_lp_by_id($conn,$line654_lp['lp_id']).'",
                           "oid" => "'.$line_split_offer['offer_id'].'",
                           "lp_id" => "'.$line654_lp['lp_id'].'",
                           "splitid" =>"'.$line654_lp['id'].'",
                           "type" =>"'.$line654['type'].'",
                           
);';
                
              }
            }
             
            
                  /*
                  if ($result_lp['lp_id']!=0) $lp_active=1;
                  else $lp_active=0;
                $out_code.='
         (
             array(
                    "url_offer" => "'.get_offer_by_id($line_split_offer['offer_id']).'",
                    "cpc" => "'.$line654['cpc'].'",
                    "source_id" => "'.$line654['source_id'].'",
                    "lp_active" => "'..'",
                    "lp_url" => "'.get_lp_by_id($result_lp['lp_id']).'",
                    "oid" => "'.$line_split_offer['offer_id'].'",
                    "lp_id" => "'.$result_lp['lp_id'].'"
             
                ';
               
                    )
                );
                echo '<h5>==='.get_name_lp_by_id($conn,$line654_lp['lp_id']).'['.$line654_lp['PECENT'].'%]</h5>';
              }
            }
            $out_code.='),
         );
};';
*/


//$out_code.='if ($line654["camp_id"]=='.$line654['id'].') $source_id="'.$line654['source_id'].'";
$out_code.='}
';      
        }
        $out_code.='?>';
        //echo '<textarea>'.$out_code.'</textarea>';
        $fp = fopen('include_click.php', 'w');
fwrite($fp, $out_code);
fclose($fp);



        
        echo $out_code;
