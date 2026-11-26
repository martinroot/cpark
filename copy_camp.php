<?
include ('include/config.php');
//echo $_GET['cmpid'].'<br>';
$query_nn = 'SELECT * FROM `split_offer` WHERE `camp_id`='.$_GET['cmpid'];
$result_nn = $conn->query($query_nn);
if ($result_nn->num_rows > 0) while($line_nn = $result_nn->fetch_assoc()) 
{
    $offer_id=$line_nn['offer_id'];
    $query_dd = 'SELECT * FROM `split_offer_to_lp` WHERE `split_id`='.$line_nn['id'];
    $result_dd = $conn->query($query_dd);
    if ($result_dd->num_rows > 0) while($line_dd = $result_dd->fetch_assoc()) 
    {
        $lp_id=$line_dd['lp_id'];
    }



}


$query = 'SELECT * FROM `campaings` WHERE `id`='.$_GET['cmpid'];
$result = $conn->query($query);
if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
{



    //echo 'inner';
    $query_ev='INSERT INTO `campaings` (`id`, `name`, `type`, `offer_id`, `lp_type`, `cpc`, `source_id`, `active`, `auto`, `payout`, `source_campaing_id`, `wl_bl`, `group_id`, `geo`, `lp_id`, `shave_lead_pec`, `shave_payout`,`boost_cpi`,`boost_push`) 
    VALUES (NULL, 
    "'.$line654['name'].'",
    "'.$line654['type'].'",
    "'.$line654['offer_id'].'",
    "'.$line654['lp_type'].'",
    "'.$line654['cpc'].'",
    "'.$line654['source_id'].'",
    "'.$line654['active'].'",
    "'.$line654['auto'].'",
    "'.$line654['payout'].'",
    "'.$line654['source_campaing_id'].'",
    "'.$line654['wl_bl'].'",
    "'.$line654['group_id'].'",
    "'.$line654['geo'].'",
    "'.$line654['lp_id'].'",
    "'.$line654['shave_lead_pec'].'",
    "'.$line654['shave_payout'].'",
    "'.$line654['boost_cpi'].'",
    "'.$line654['boost_push'].'"
);';
//echo '<textarea>'.$query_ev.'</textarea>';
$result_ev = $conn->query($query_ev);
$uid=$conn->insert_id;
//$capmid=$conn->insert_id;


$query2='INSERT INTO `split_offer` (`id`, `camp_id`, `offer_id`, `split_pecent`) VALUES 
    (NULL, "'.$uid.'", "'.$offer_id.'", "1");';
$result2 = $conn->query($query2);
//echo '<b>INSERT = '.$result2.'</b><br>';
$splitid=$conn->insert_id;
    //=======================
    $query2='INSERT INTO `split_offer_to_lp` (`id`, `split_id`, `lp_id`, `PECENT`) 
    VALUES (NULL, "'.$splitid.'", "'.$lp_id.'", "1");';
    $result2 = $conn->query($query2);
    //echo '<b>INSERT = '.$result2.'</b><br>';
    $splitid=$conn->insert_id;
    $res3=file_get_contents('https://velvetflux.click/rtb/get_url.php');
    header("Location: https://velvetflux.click/rtb/?p=edit_camp&cmpid=".$uid); exit();
//echo '<h1>result_ev='.$result_ev.'</h1>';
}





?>