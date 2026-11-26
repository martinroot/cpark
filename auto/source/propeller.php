<?
echo '<h4>============= РАБОТА ПО АПИ С ПРОПЕЛЛЕРОМ===============</h4>';
echo '$camp_id='.$camp_id.'<br>';
echo '$offer_id='.$offer_id.'<br>';
echo '$source_id='.$source_id.'<br>';
echo '$payout='.$payout.'<br>';
echo '$source_campaing_id='.$source_campaing_id.'<br>';
echo '$v1='.$v1.'<br>';
echo '$v2='.$v2.'<br>';
echo '$v3='.$v3.'<br>';
echo '$v4='.$v4.'<br>';

$count_list=0;
//curl -X GET "https://ssp-api.propellerads.com/v5/adv/campaigns/4187659/targeting/exclude/zone" -H "accept: application/json" -H "Authorization: Bearer <API_BEARER_TOKEN>"
/*
$service_url = 'https://ssp-api.propellerads.com/v5/adv/campaigns/'.$source_campaing_id.'/targeting/exclude/zone';
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $service_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLINFO_HEADER_OUT, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'accept: application/json',
     'Authorization: Bearer <API_BEARER_TOKEN>',
    'Content-Type: application/json'
));
$data = curl_exec($ch);
echo $data;
curl_close($ch);
*/
//$postData='
//$data = array('username'=>'dog','password'=>'tall');
if ($line_module2['module_id']=='3')
{
    $flag_need_update=0;

$query_bl = 'SELECT * FROM `black_list_ts` WHERE `camp_id` = '.$camp_id;
echo '<textarea>'.$query_bl.'</textarea>';
$result_bl = $conn->query($query_bl); 
$where_bl='{"zone":[';
if ($result_bl->num_rows > 0) while($line6_bl = $result_bl->fetch_assoc()) 
{
    $count_list=$count_list+1;
    echo 'PUB='.$line6_bl['pub_name'].'<br>';
   
    if ($count_list!='708' AND $line6_bl['pub_name']!='{zoneid}') 
    {
       // echo '<h1>ZONE='.$line6_bl['pub_name'].'</h1>';
    if ($line6_bl['status_api']==0) $flag_need_update=1;
    if ($where_bl=='{"zone":[') $where_bl.='"'.$line6_bl['pub_name'].'"';
    else $where_bl.=',"'.$line6_bl['pub_name'].'"';
    if ($line6_bl['status_api']=='0')
    {
        $query2 = 'UPDATE `black_list_ts` SET `status_api` = "1" WHERE `black_list_ts`.`id` = '.$line6_bl['id'].';';
        $result2 = $conn->query($query2);
    }
    }else{
        echo '<h1>ZONE='.$line6_bl['pub_name'].'</h1>';
    }
}
$where_bl.=']}';
if ($flag_need_update==1)
{
    $service_url = 'https://ssp-api.propellerads.com/v5/adv/campaigns/'.$source_campaing_id.'/targeting/exclude/zone';
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $service_url);
    //curl_setopt($ch, CURLOPT_POST, 1);
    //curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData)); 
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
    curl_setopt($ch, CURLOPT_POSTFIELDS,$where_bl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLINFO_HEADER_OUT, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'accept: application/json',
    'Authorization: Bearer <API_BEARER_TOKEN>',
    'Content-Type: application/json'
    ));
    $data = curl_exec($ch);
    echo $data;
    $msg='В  пропеллере по кампании '.$global_camping_name.' успешно обновили '.$count_list.' паблишеров';
    insert_log($conn,$line_module2['module_id'],$camp_id,$msg,"0",$line_module2['id']);
    curl_close($ch);
}else
{
$msg='В кампании '.$global_camping_name.' не требуется обновление блек листов в пропеллере. Список актуален';
insert_log($conn,$line_module2['module_id'],$camp_id,$msg,"0",$line_module2['id']);
}

}

/*
if ($line_module2['module_id']=='5')
{
    $flag_need_update=0;
$query_bl = 'SELECT * FROM `white_list_ts` WHERE `camp_id` = '.$camp_id;
$result_bl = $conn->query($query_bl); 
$where_bl='{"zone":[';
if ($result_bl->num_rows > 0) while($line6_bl = $result_bl->fetch_assoc()) 
{
    $count_list=$count_list+1;
    if ($line6_bl['status_api']==0) $flag_need_update=1;
    if ($where_bl=='{"zone":[') $where_bl.='"'.$line6_bl['pub_name'].'"';
    else $where_bl.=',"'.$line6_bl['pub_name'].'"';
    $query2 = 'UPDATE `white_list_ts` SET `status_api` = "1" WHERE `white_list_ts`.`id` = '.$line6_bl['id'].';';
    $result2 = $conn->query($query2);
}
$where_bl.=']}';
if ($flag_need_update==1)
{
    $service_url = 'https://ssp-api.propellerads.com/v5/adv/campaigns/'.$source_campaing_id.'/targeting/include/zone';
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $service_url);
    //curl_setopt($ch, CURLOPT_POST, 1);
    //curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData)); 
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
    curl_setopt($ch, CURLOPT_POSTFIELDS,$where_bl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLINFO_HEADER_OUT, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'accept: application/json',
    'Authorization: Bearer <API_BEARER_TOKEN>',
    'Content-Type: application/json'
    ));
    $data = curl_exec($ch);
    echo $data;


    $msg='В  пропеллере по ВАЙТ-ЛИСТУ по кампании '.$global_camping_name.' успешно обновили '.$count_list.' паблишеров';
    insert_log($conn,$line_module2['module_id'],$camp_id,$msg,"0",$line_module2['id']);
    curl_close($ch);
}else
{
$msg='В кампании '.$global_camping_name.' не требуется обновление блек листов в пропеллере. Список актуален';
insert_log($conn,$line_module2['module_id'],$camp_id,$msg,"0",$line_module2['id']);
}
}*/










?>