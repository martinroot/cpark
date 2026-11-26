<?php
//error_reporting(E_ALL);
//ini_set('display_errors', 1);
?>
<link rel="stylesheet" type="text/css" href="/rtb/js/calendar/tcal.css" />
<script type="text/javascript" src="/rtb/js/calendar/tcal.js"></script>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
     <?
        $query = 'SELECT * FROM `campaings` WHERE `id` = '.$_GET['cmpid'];
        $result = $conn->query($query);
        if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
        {
          $camp_name=$line654['name'];
          $source_id=$line654['source_id'];
        }
          ?>
        <h1 class="h2">Статистика по кампании</h1> 
		<a href="https://gaka.io/rtb/?p=camp_job&cmpid=<?=$_GET['cmpid'];?>&act=del_offer_200_lead_0">del_offer_200_lead_0</a>
    <a href="https://gaka.io/rtb/?p=camp_job&cmpid=<?=$_GET['cmpid'];?>&act=del_offer_30_lead_0">del_offer_30_lead_0</a>
		<a href="https://gaka.io/rtb/?p=camp_job&cmpid=<?=$_GET['cmpid'];?>&act=del_offer_20_ROI_m10">del_offer_20_ROI_m10</a>
    <a href="https://gaka.io/rtb/?p=camp_job&cmpid=<?=$_GET['cmpid'];?>&act=del_offer_400_ROI_m40">del_offer_400_ROI_m40</a>
    <a href="https://gaka.io/rtb/?p=camp_job&cmpid=<?=$_GET['cmpid'];?>&act=del_offer_100_ROI_m65">del_offer_100_ROI_m65</a>

  
    <?
	
	
if ($_GET['act']=="del_offer_200_lead_0")
{
	//error_reporting(E_ALL);
	//ini_set('display_errors', 'On'); 

	$query = 'SELECT oid, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE `camp_id`="'.$_GET['cmpid'].'" GROUP BY `oid` order by `click_count` desc';

	$result = $conn->query($query);
	if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
	{        
 
		if ($line654['cost_sum']>0) $roi=round((($line654['rev_sum']-$line654['cost_sum'])/$line654['cost_sum'])*100,1);
		else $roi=-100;
					
					
		echo 'OID='.line654['oid'].' LEAD='.$line654['lead_sum'].' COUNT_CLICK='.$line654['click_count'].'<br>';
			
		if ($line654['click_count']>200 AND $line654['lead_sum']<1)
		{
					echo '$line654[click_count]>500 AND $line654[lead_sum]<1<br>';
					$query2='DELETE FROM `click` WHERE `camp_id`="'.$_GET['cmpid'].'" AND `oid`="'.$line654['oid'].'"';
					echo '<textarea>'.$query2.'</textarea>';
					$result2 = $conn->query($query2);
					
					$query7777 = 'SELECT * FROM `split_offer` WHERE `camp_id` = '.$_GET['cmpid'].' AND `offer_id`="'.$line654['oid'].'" ORDER BY `id` DESC';
					$result89079 = $conn->query($query7777);
					echo '<textarea>'.$query2.'</textarea>';
					if ($result89079->num_rows > 0) while($line654987987987 = $result89079->fetch_assoc()) 
					{
						echo 'SPLIT_ID='.$line654987987987['id'].'<br>';
						
						$query_lplp = 'SELECT * FROM `split_offer_to_lp` WHERE `split_id` = "'.$line654987987987['id'].'"';
						$result_lplp = $conn->query($query_lplp);
						if ($result_lplp->num_rows > 0) while($line654_lplp = $result_lplp->fetch_assoc()) 
						{
							echo 'split_offer_to_lp='.$line654_lplp['id'].'<br>';
							$query25='DELETE FROM `split_offer_to_lp` WHERE `split_offer_to_lp`.`id` = '.$line654_lplp['id'];
							$result27 = $conn->query($query25);
							echo '<h1>DEL LP = '.$result27.'</h1>';					
						}
						 $query265='DELETE FROM `split_offer` WHERE `split_offer`.`id` = '.$line654987987987['id'];
						 $result28768 = $conn->query($query265);
						 echo '<textarea>'.$query265.'</textarea>';
						 echo '<h1>DEL OFFER = '.$result28768.'</h1>';
						 $res3=file_get_contents('https://gaka.io/rtb/get_url.php');
					}
		}
	}
	$res3=file_get_contents('https://gaka.io/rtb/get_url.php');
}

if ($_GET['act']=="del_offer_30_lead_0")
{
	//error_reporting(E_ALL);
	//ini_set('display_errors', 'On'); 

	$query = 'SELECT oid, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE `camp_id`="'.$_GET['cmpid'].'" GROUP BY `oid` order by `click_count` desc';

	$result = $conn->query($query);
	if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
	{        
		if ($line654['cost_sum']>0) $roi=round((($line654['rev_sum']-$line654['cost_sum'])/$line654['cost_sum'])*100,1);
		else $roi=-100;
					
		echo 'OID='.line654['oid'].' LEAD='.$line654['lead_sum'].' COUNT_CLICK='.$line654['click_count'].'<br>';
			
		if ($line654['click_count']>30 AND $line654['lead_sum']<1)
		{
					echo '$line654[click_count]>500 AND $line654[lead_sum]<1<br>';
					$query2='DELETE FROM `click` WHERE `camp_id`="'.$_GET['cmpid'].'" AND `oid`="'.$line654['oid'].'"';
					echo '<textarea>'.$query2.'</textarea>';
					$result2 = $conn->query($query2);
					
					$query7777 = 'SELECT * FROM `split_offer` WHERE `camp_id` = '.$_GET['cmpid'].' AND `offer_id`="'.$line654['oid'].'" ORDER BY `id` DESC';
					$result89079 = $conn->query($query7777);
					echo '<textarea>'.$query2.'</textarea>';
					if ($result89079->num_rows > 0) while($line654987987987 = $result89079->fetch_assoc()) 
					{
						echo 'SPLIT_ID='.$line654987987987['id'].'<br>';
						
						$query_lplp = 'SELECT * FROM `split_offer_to_lp` WHERE `split_id` = "'.$line654987987987['id'].'"';
						$result_lplp = $conn->query($query_lplp);
						if ($result_lplp->num_rows > 0) while($line654_lplp = $result_lplp->fetch_assoc()) 
						{
							echo 'split_offer_to_lp='.$line654_lplp['id'].'<br>';
							$query25='DELETE FROM `split_offer_to_lp` WHERE `split_offer_to_lp`.`id` = '.$line654_lplp['id'];
							$result27 = $conn->query($query25);
							echo '<h1>DEL LP = '.$result27.'</h1>';					
						}
						 $query265='DELETE FROM `split_offer` WHERE `split_offer`.`id` = '.$line654987987987['id'];
						 $result28768 = $conn->query($query265);
						 echo '<textarea>'.$query265.'</textarea>';
						 echo '<h1>DEL OFFER = '.$result28768.'</h1>';
						 $res3=file_get_contents('https://gaka.io/rtb/get_url.php');
					}
		}
	}
	$res3=file_get_contents('https://gaka.io/rtb/get_url.php');
}
if ($_GET['act']=="del_offer_20_ROI_m10")
{
	//error_reporting(E_ALL);
	//ini_set('display_errors', 'On'); 

	$query = 'SELECT oid, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE `camp_id`="'.$_GET['cmpid'].'" GROUP BY `oid` order by `click_count` desc';

	$result = $conn->query($query);
	if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
	{        
 
		if ($line654['cost_sum']>0) $roi=round((($line654['rev_sum']-$line654['cost_sum'])/$line654['cost_sum'])*100,1);
		else $roi=-100;
					
					
		echo 'OID='.line654['oid'].' LEAD='.$line654['lead_sum'].' COUNT_CLICK='.$line654['click_count'].'<br>';
			
		if ($line654['click_count']>20 AND $roi<-5)
		{
					echo '$line654[click_count]>500 AND $line654[lead_sum]<1<br>';
					$query2='DELETE FROM `click` WHERE `camp_id`="'.$_GET['cmpid'].'" AND `oid`="'.$line654['oid'].'"';
					echo '<textarea>'.$query2.'</textarea>';
					$result2 = $conn->query($query2);
					
					$query7777 = 'SELECT * FROM `split_offer` WHERE `camp_id` = '.$_GET['cmpid'].' AND `offer_id`="'.$line654['oid'].'" ORDER BY `id` DESC';
					$result89079 = $conn->query($query7777);
					echo '<textarea>'.$query2.'</textarea>';
					if ($result89079->num_rows > 0) while($line654987987987 = $result89079->fetch_assoc()) 
					{
						echo 'SPLIT_ID='.$line654987987987['id'].'<br>';
						
						$query_lplp = 'SELECT * FROM `split_offer_to_lp` WHERE `split_id` = "'.$line654987987987['id'].'"';
						$result_lplp = $conn->query($query_lplp);
						if ($result_lplp->num_rows > 0) while($line654_lplp = $result_lplp->fetch_assoc()) 
						{
							echo 'split_offer_to_lp='.$line654_lplp['id'].'<br>';
							$query25='DELETE FROM `split_offer_to_lp` WHERE `split_offer_to_lp`.`id` = '.$line654_lplp['id'];
							$result27 = $conn->query($query25);
							echo '<h1>DEL LP = '.$result27.'</h1>';					
						}
						 $query265='DELETE FROM `split_offer` WHERE `split_offer`.`id` = '.$line654987987987['id'];
						 $result28768 = $conn->query($query265);
						 echo '<textarea>'.$query265.'</textarea>';
						 echo '<h1>DEL OFFER = '.$result28768.'</h1>';
						 $res3=file_get_contents('https://gaka.io/rtb/get_url.php');
					}
		}
	}
	$res3=file_get_contents('https://gaka.io/rtb/get_url.php');
}


if ($_GET['act']=="del_offer_400_ROI_m40")
{
	//error_reporting(E_ALL);
	//ini_set('display_errors', 'On'); 

	$query = 'SELECT oid, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE `camp_id`="'.$_GET['cmpid'].'" GROUP BY `oid` order by `click_count` desc';

	$result = $conn->query($query);
	if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
	{        
 
		if ($line654['cost_sum']>0) $roi=round((($line654['rev_sum']-$line654['cost_sum'])/$line654['cost_sum'])*100,1);
		else $roi=-100;
					
					
		echo 'OID='.line654['oid'].' LEAD='.$line654['lead_sum'].' COUNT_CLICK='.$line654['click_count'].'<br>';
			
		if ($line654['click_count']>400 AND $roi<-40)
		{
					echo '$line654[click_count]>500 AND $line654[lead_sum]<1<br>';
					$query2='DELETE FROM `click` WHERE `camp_id`="'.$_GET['cmpid'].'" AND `oid`="'.$line654['oid'].'"';
					echo '<textarea>'.$query2.'</textarea>';
					$result2 = $conn->query($query2);
					
					$query7777 = 'SELECT * FROM `split_offer` WHERE `camp_id` = '.$_GET['cmpid'].' AND `offer_id`="'.$line654['oid'].'" ORDER BY `id` DESC';
					$result89079 = $conn->query($query7777);
					echo '<textarea>'.$query2.'</textarea>';
					if ($result89079->num_rows > 0) while($line654987987987 = $result89079->fetch_assoc()) 
					{
						echo 'SPLIT_ID='.$line654987987987['id'].'<br>';
						
						$query_lplp = 'SELECT * FROM `split_offer_to_lp` WHERE `split_id` = "'.$line654987987987['id'].'"';
						$result_lplp = $conn->query($query_lplp);
						if ($result_lplp->num_rows > 0) while($line654_lplp = $result_lplp->fetch_assoc()) 
						{
							echo 'split_offer_to_lp='.$line654_lplp['id'].'<br>';
							$query25='DELETE FROM `split_offer_to_lp` WHERE `split_offer_to_lp`.`id` = '.$line654_lplp['id'];
							$result27 = $conn->query($query25);
							echo '<h1>DEL LP = '.$result27.'</h1>';					
						}
						 $query265='DELETE FROM `split_offer` WHERE `split_offer`.`id` = '.$line654987987987['id'];
						 $result28768 = $conn->query($query265);
						 echo '<textarea>'.$query265.'</textarea>';
						 echo '<h1>DEL OFFER = '.$result28768.'</h1>';
						 $res3=file_get_contents('https://gaka.io/rtb/get_url.php');
					}
		}
	}
	$res3=file_get_contents('https://gaka.io/rtb/get_url.php');
}

if ($_GET['act']=="del_offer_100_ROI_m65")
{
	//error_reporting(E_ALL);
	//ini_set('display_errors', 'On'); 

	$query = 'SELECT oid, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE `camp_id`="'.$_GET['cmpid'].'" GROUP BY `oid` order by `click_count` desc';

	$result = $conn->query($query);
	if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
	{        
 
		if ($line654['cost_sum']>0) $roi=round((($line654['rev_sum']-$line654['cost_sum'])/$line654['cost_sum'])*100,1);
		else $roi=-100;
					
					
		echo 'OID='.line654['oid'].' LEAD='.$line654['lead_sum'].' COUNT_CLICK='.$line654['click_count'].'<br>';
			
		if ($line654['click_count']>100 AND $roi<-65)
		{
					echo '$line654[click_count]>500 AND $line654[lead_sum]<1<br>';
					$query2='DELETE FROM `click` WHERE `camp_id`="'.$_GET['cmpid'].'" AND `oid`="'.$line654['oid'].'"';
					echo '<textarea>'.$query2.'</textarea>';
					$result2 = $conn->query($query2);
					
					$query7777 = 'SELECT * FROM `split_offer` WHERE `camp_id` = '.$_GET['cmpid'].' AND `offer_id`="'.$line654['oid'].'" ORDER BY `id` DESC';
					$result89079 = $conn->query($query7777);
					echo '<textarea>'.$query2.'</textarea>';
					if ($result89079->num_rows > 0) while($line654987987987 = $result89079->fetch_assoc()) 
					{
						echo 'SPLIT_ID='.$line654987987987['id'].'<br>';
						
						$query_lplp = 'SELECT * FROM `split_offer_to_lp` WHERE `split_id` = "'.$line654987987987['id'].'"';
						$result_lplp = $conn->query($query_lplp);
						if ($result_lplp->num_rows > 0) while($line654_lplp = $result_lplp->fetch_assoc()) 
						{
							echo 'split_offer_to_lp='.$line654_lplp['id'].'<br>';
							$query25='DELETE FROM `split_offer_to_lp` WHERE `split_offer_to_lp`.`id` = '.$line654_lplp['id'];
							$result27 = $conn->query($query25);
							echo '<h1>DEL LP = '.$result27.'</h1>';					
						}
						 $query265='DELETE FROM `split_offer` WHERE `split_offer`.`id` = '.$line654987987987['id'];
						 $result28768 = $conn->query($query265);
						 echo '<textarea>'.$query265.'</textarea>';
						 echo '<h1>DEL OFFER = '.$result28768.'</h1>';
						 $res3=file_get_contents('https://gaka.io/rtb/get_url.php');
					}
		}
	}
	$res3=file_get_contents('https://gaka.io/rtb/get_url.php');
}



//var_dump ($_GET);
//var_dump ($_POST);

//echo '<h1>'.$ts_id.'</h1>';
$date_from=date('Y-m-d', strtotime("-90 day"));
$date_from.=' 00:00:00';
$date_to=date('Y-m-d', time());
$date_to.=' 23:59:00';
if ($_GET['date_from'] AND $_GET['date_to'] AND $_GET['fast_data']=='custom')
{
  //$_GET['date_from']=$date_from;
  //$_GET['date_to']=$date_today;
  $date_from=$_GET['date_from'];
  $date_to=$_GET['date_to'];
  $select_custom=' selected';
}
elseif ($_GET['fast_data']=='hour')
{
  $query = 'SELECT CURRENT_TIMESTAMP;';
    $result = $conn->query($query);
    if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
    {
        //var_dump($line654);
        $result_return=$line654['CURRENT_TIMESTAMP'];
    }
    $date_hour=date('Y-m-d H',  strtotime($result_return));
 //$date_from=date('Y-m-d H',  strtotime("-0 hour"));
 $date_from=$date_hour.':00:00';

 //$date_to=date('Y-m-d H', strtotime("-0 hour"));
 $date_to=$date_hour.':59:00';
    $select_hour=' selected';
}
elseif ($_GET['fast_data']=='today')
{
 $date_from=date('Y-m-d', time());
 $date_from.=' 00:00:00';
 $date_to=date('Y-m-d', time());
 $date_to.=' 23:59:00';
    $select_today=' selected';
}
elseif ($_GET['fast_data']=='yesterday')
{
    $date_from=date('Y-m-d', strtotime("-1 day"));
    $date_from.=' 00:00:00';
    $date_to=date('Y-m-d', strtotime("-1 day"));
    $date_to.=' 23:59:00';
    $select_yesterday=' selected';
}
elseif ($_GET['fast_data']=='l7d')
{
    $date_from=date('Y-m-d', strtotime("-7 day"));
    $date_from.=' 00:00:00';
    $date_to=date('Y-m-d', time());
    $date_to.=' 23:59:00';
    $select_l7d=' selected';
}
elseif ($_GET['fast_data']=='l14d')
{
    $date_from=date('Y-m-d', strtotime("-14 day"));
    $date_from.=' 00:00:00';
    $date_to=date('Y-m-d', time());
    $date_to.=' 23:59:00';
    $select_l14d=' selected';
}
elseif ($_GET['fast_data']=='l30d')
{
    $date_from=date('Y-m-d', strtotime("-30 day"));
    $date_from.=' 00:00:00';
    $date_to=date('Y-m-d', time());
    $date_to.=' 23:59:00';
    $select_l30d=' selected';
}
elseif ($_GET['fast_data']=='at')
{
    $date_from=date('Y-m-d', strtotime("-365 day"));
    $date_from.=' 00:00:00';
    $date_to=date('Y-m-d', time());
    $date_to.=' 23:59:00';
    $select_at=' selected';
}

if ($_GET['db']) $db=$_GET['db'];
else $db='click';
   ?>


<!-- Выбор приложения и даты -->
        <form>
 <div class="contaner">
 <div class="form-row align-items-center justify-content-end">
 <input type="hidden" name="p" value="camp_job" />
                <input type="hidden" name="cmpid" value="<?=$_GET['cmpid'];?>" />
 <!--
 <div class="col-lg-2 col-6">
          <select class="form-control form-control-sm tcal" name="db">
            <option value="click">Click</option>
            <option value="click2">Click2(backup)</option>
            </select>
          </div> -->
            <div class="col-lg-2 d-none d-lg-block">
        <input type="text" name="date_from" class="form-control form-control-sm tcal" value="<?=$date_from;?>" />
    </div>
          <div class="col-lg-2 d-none d-lg-block">
        <input type="text" name="date_to" class="form-control form-control-sm tcal" value="<?=$date_to;?>" />
    </div>
                <div class="col-lg-2 col-4">
    <select onchange="this.form.submit()" class="form-control  form-control-sm" name="fast_data" id="exampleFormControlSelect1">
    <option <?=$select_custom;?> value="custom">Custom date</option>
    <option <?=$select_hour;?> value="hour">hour</option>
      <option <?=$select_today;?> value="today">Today</option>
      <option <?=$select_yesterday;?> value="yesterday">Yesterday</option>
      <option <?=$select_l7d;?> value="l7d">Last 7 Days</option>
      <option <?=$select_l14d;?> value="l14d">Last 14 Days</option>
      <option <?=$select_l30d;?> value="l30d">Last 30 Days</option>
      <option <?=$select_at;?> value="at">All Time</option>
    </select>
  </div>
    <div class="col-auto">
      <button type="submit" class="btn btn-outline-dark btn-sm">Confirm</button>
    </div>
     </div>
     </div>
    </form>

</div>
 <!-- // -->

<!-- Графики -->
    <div class="row">
         <div class="col-lg-12">
        <div class="ibox3">
       
              <h5> <?=$camp_name;?> СВЯЗКИ</h5>
              <? include ('menu_camp.php'); ?>
            <div class="table-responsive">
            <table class="table table-striped table-sm">
                <thead>
                        <tr>
                         
                            <th>СМАРТЛИНКИ</th>
                            
                            <th><a href="<?=$url_sort_click;?>">Click</a></th>
                            <th><a href="<?=$url_sort_lead;?>">Leads</a></th>
                            <th><a href="<?=$url_sort_cost;?>">Cost</a></th>
                            <th>CR</th>
                            <th>CPI</th>
                            <th>CPM</th>
                            <th>EPM</th>
                            <th>Rev $</th>
                            <th>Proff</th>
                            <th>ROI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?

           $arr_source = '';
           $arr_trial_source = '';
           $arr_install_source = '';
           $arr_cr_source = '';



       
          // $date_7 = strtotime(date("Y-m-d", strtotime("-7 day")));
         $total_click=0;
         $total_leads=0;
         $total_spend=0;
         $total_rev=0;


		$query = 'SELECT oid, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE `camp_id`="'.$_GET['cmpid'].'" GROUP BY `oid` order by `click_count` desc';
echo '<textarea>'.$query .'</textarea>';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {          
            $view=0;
            $query_name = 'SELECT * FROM `offer` WHERE id="'.$line654['oid'].'"';
            $result_name = $conn->query($query_name);
            if ($result_name->num_rows > 0) while($line_name = $result_name->fetch_assoc()) 
            {
            
              $offer_name=$line_name['name'];
			  
             
            }
            $count_bl=0;
            $count_wl=0;
            $count_task=0;
            $wl_bl_label='';
            if  ($cpm_type==1) $button='<span class="badge bg-info text-dark" style="color: #ffffff !important;">CPM</span>';
            if  ($cpm_type==2) $button='<span class="badge bg-warning text-dark" style="color:#fff;">SCPA</span>';

            if  ($cpm_auto==1) 
            {
              
              $query_name_count_bl = 'SELECT * FROM `work_module` WHERE camp_id="'.$line654['camp_id'].'"';
              $result_name_count_bl = $conn->query($query_name_count_bl);
              if ($result_name_count_bl->num_rows > 0) while($line_name_cnt_bl = $result_name_count_bl->fetch_assoc()) 
              {
                $count_task=$count_task+1;
              }
                  $button_auto='<span class="badge bg-success" style="color: #ffffff !important;">auto-'.$count_task.'</span>';
              
            }
            else $button_auto='';

            if  ($cpm_wl_bl==1) 
            {
              $query_name_count_bl = 'SELECT * FROM `black_list_ts` WHERE camp_id="'.$line654['camp_id'].'"';
              $result_name_count_bl = $conn->query($query_name_count_bl);
              if ($result_name_count_bl->num_rows > 0) while($line_name_cnt_bl = $result_name_count_bl->fetch_assoc()) 
              {
                $count_bl=$count_bl+1;
              }
              $wl_bl_label='<span class="badge bg-danger" style="color: #ffffff !important;">BL-'.$count_bl.'</span>';
            }
            elseif  ($cpm_wl_bl==2) 
            {
              $query_name_count_bl = 'SELECT * FROM `white_list_ts` WHERE camp_id="'.$line654['camp_id'].'"';
              $result_name_count_bl = $conn->query($query_name_count_bl);
              if ($result_name_count_bl->num_rows > 0) while($line_name_cnt_bl = $result_name_count_bl->fetch_assoc()) 
              {
                $count_wl=$count_wl+1;
              }
              $wl_bl_label='<span class="badge bg-success" style="color: #ffffff !important;">WL-'.$count_wl.'</span>';
            }
            $name_group="";
            $query_name_count_bl = 'SELECT * FROM `group_cmp` WHERE `id` = "'.$group_id.'"';
            $result_name_count_bl = $conn->query($query_name_count_bl);
            if ($result_name_count_bl->num_rows > 0) while($line_name_cnt_bl = $result_name_count_bl->fetch_assoc()) 
            {
              $name_group=$line_name_cnt_bl['name'];
            }
            
            if ($active=='1' && $status_camp_bd=='1') $view=1;
            if ($active=='2'  && $status_camp_bd=='0')  $view=1;
            if ($active=='0')  $view=1;
            $total_click=$total_click+$line654['click_count'];
            $total_leads=$total_leads+$line654['lead_sum'];
            $total_spend=$total_spend+$line654['cost_sum'];
            $total_rev=$total_rev+$line654['rev_sum'];
            if ($line654['cost_sum']>0) $roi=round((($line654['rev_sum']-$line654['cost_sum'])/$line654['cost_sum'])*100,1);
            else $roi=-100;

            if ($roi>=0 && $roi<=20) $bg_color='f4ffed';
            if ($roi>20 && $roi<=50) $bg_color='deffc9';
            if ($roi>50) $bg_color='c4fca2';

            if ($roi>-30 && $roi<0) $bg_color='faf2f2';
            if ($roi>-50 && $roi<-30) $bg_color='ffdede';
            if ($roi<-50) $bg_color='faa7a7';
            $cr=round((($line654['lead_sum']/$line654['click_count'])*100),2);
            $cpi=round($line654['cost_sum']/$line654['lead_sum'],2);
            $cpc=round(($line654['cost_sum']/$line654['click_count'])*1000,3);
            $epc=round(($line654['rev_sum']/$line654['click_count'])*1000,3);
            
            echo '<tr style="background-color: #'.$bg_color.' !important;">
          
            <td><b>['.$line654['oid'].']'.$offer_name.'<b></a></td>
          
              <td>'.$line654['click_count'].'</td>
              <td>'.$line654['lead_sum'].'</td>
              <td>'.round($line654['cost_sum'],3).'</td>
              <td>'.$cr.'%</td>
              <td>'.$cpi.'</td>
              <td>'.$cpc.'</td>
              <td>'.$epc.'</td>
              <td>'.round($line654['rev_sum'],3).'</td>
              <td>'.round($line654['rev_sum']-$line654['cost_sum'],3).'</td>
              <td>'.$roi.'%</td>
            </tr>';
			
		
			
			
          }?>
          </table>
          <?
                            $total_click_job=0;
                            $total_lead_job=0;
                            $total_rev_job=0;
                            $total_cost_job=0;
                            $total_lp_view_job=0;
                            $count_job=0;
                            //================
                            $total_click_all=0;
                            $total_rev_all=0;
                            $total_cost_all=0;
							
			
					$query = 'SELECT oid,geo,id_job, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(CASE WHEN lp_view= 1 THEN 1 ELSE 0 END) as lp_view_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" AND `camp_id`="'.$_GET['cmpid'].'" GROUP BY `id_job` order by `click_count` desc'; 
          echo '<textarea>'.$query .'</textarea>';
			  
              $result = $conn->query($query);
               if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
               {
                if ($line654['cost_sum']>0) $roi=round((($line654['rev_sum']-$line654['cost_sum'])/$line654['cost_sum'])*100,1);
                else $roi=-100;

                $total_click_all=$total_click_all+$line654['click_count'];

                if ($roi>0)
                {
                  $count_job=$count_job+1;
                  $total_click_job=$total_click_job+$line654['click_count'];
                  $total_lead_job=$total_lead_job+$line654['lead_sum'];
                  $total_rev_job=$total_rev_job+$line654['rev_sum'];
                  $total_cost_job=$total_cost_job+$line654['cost_sum'];
                  $total_lp_view_job=$total_lp_view_job+$line654['lp_view_sum'];

                }
                $total_rev_all=$total_rev_all+$line654['rev_sum'];
                $total_cost_all=$total_cost_all+$line654['cost_sum'];
               }
               $pec_job=round($total_click_job/($total_click_all/100));

               if ($total_cost_job>0) $roi=round((($total_rev_job-$total_cost_job)/$total_cost_job)*100);
               else $roi=-100;

               if ($total_cost_all>0) $roi_tot=round((($total_rev_all-$total_cost_all)/$total_cost_all)*100);
               else $roi_tot=-100;
                ?>
<style>
    .stats {
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        font-size: 18px;
    }
    .stats b {
        color: #444;
    }
    .stats span {
        font-weight: bold;
    }
    .number {
        color: #ff5722; /* Цвет цифр, можно заменить */
    }
</style>

<div class="stats">
    <b>Выделенно из потока:</b> <span class="number"><?=$count_job;?></span> связок |
    <b>Процент профитной монетизации потока:</b> <span class="number"><?=$pec_job;?>%</span> |
    <b>Лидов получено:</b> <span class="number"><?=$total_lead_job;?></span> |
    <b>Трафика всего:</b> <span class="number"><?=$total_click_all;?></span> |
    <b>Трафика монетизировано:</b> <span class="number"><?=$total_click_job;?></span> |
    <b>Затраты связок:</b> <span class="number"><?=round($total_cost_job,2);?>$</span> |
    <b>Доход связок:</b> <span class="number"><?=round($total_rev_job,2);?>$</span> |
    <b>Профит связок:</b> <span class="number"><?=round($total_rev_job - $total_cost_job,2);?>$</span> |
    <b>ROI:</b> <span class="number"><?=$roi;?>%</span>
    <b>Затраты потока:</b> <span class="number"><?=round($total_cost_all,2);?>$</span> |
    <b>Доход потока:</b> <span class="number"><?=round($total_rev_all,2);?>$</span> |
    <b>Профит потока:</b> <span class="number"><?=round($total_rev_all - $total_cost_all,2);?>$</span> |
    <b>ROI потока:</b> <span class="number"><?=$roi_tot;?>%</span>
</div>





       

                <table class="table table-striped table-sm">
                <thead>
                        <tr>
                        <th>BL</th>


                            <th>СМАРТЛ</th>
                            
                            <th>ГЕО</th>
                            <th>УСТРОЙТВО</th>
                            <th>БРАУЗЕР</th>
                            <th>ISP</th>
                            
                            <th>Click</th>
                            <th>lp_c</th>
                            <th>CTR</th>
                            <th>Leads</th>
                            <th>CR</th>
                           
                            <th>CPI</th>
                            <th>CPM</th>
                            <th>EPM</th>
                            <th>Cost</th>
                            <th>Rev $</th>
                            <th>Proff</th>
                            <th>ROI</th>
                        </tr>
                    </thead>
                    <tbody>
                       <?
           $arr_source = '';
           $arr_trial_source = '';
           $arr_install_source = '';
           $arr_cr_source = '';
           if ($ts_id==999) $where_find_ts='';
           else $where_find_ts='`traffic_offer` = '.$ts_id.' AND ';

           if ($_GET['fast_filter']=='epc0.1')
           {
             $having=' HAVING ((rev_sum/click_count)*1000)>=0.15 ';
           }
           if ($_GET['fast_filter']=='lead_0')
           {
             $having=' HAVING lead_sum>0 ';
           }
           if ($_GET['fast_filter']=='proff')
           {
             $having=' HAVING (rev_sum-cost_sum)>0 ';
           }

           
           //=============
           if ($_GET['app']==0) $where_find_app='';
           else $where_find_app='app_id="'.$app_id.'" AND ';
          // $date_7 = strtotime(date("Y-m-d", strtotime("-7 day")));
          $total_lp_view=0;
         $total_click=0;
         $total_lead=0;
         $total_rev=0;
         $total_cost=0;         
          $total_trial=0;
          $total_api=0;
          $total_active=0;
          $total_paycount=0;
          $total_waitpaycount=0;
          $total_trial_cancel=0;
          $tot_list="";
          $wl_pub="";
          $bl1_pub="";
          $bl2_pub="";
          $bl3_pub="";
          $bl4_pub="";
          $bl5_pub="";
          $bl6_pub="";
          $bl7_pub="";
          $bl8_pub="";
          $bl9_pub="";
          $bl10_pub="";
          $bl11_pub="";
          $bl54_pub="";
          $bl151_pub="";
          $bl1_1_push="";
          $bl1_1_push_ctr="";
          $bl2_1_push_ctr="";
          $bl1_2_push="";
          $bl_poker="";
          $bl_move="";
          $rev_good_pub=0;
          $click_good_pub=0;
          $cost_good_pub=0;


//SELECT COUNT(*) as click_count,`id_job`, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum FROM `click` GROUP BY id_job order by `click_count` desc

         //$query = 'SELECT type_connect,oid,geo,device_type,browser,id_job, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(CASE WHEN lp_view= 1 THEN 1 ELSE 0 END) as lp_view_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" AND `camp_id`="'.$_GET['cmpid'].'" AND `id_job`<>0 GROUP BY `id_job` order by `click_count` desc';
		 
		 if ($_GET['cmpid']==980)
			{
				$query = 'SELECT type_connect,oid,geo,id_job, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(CASE WHEN lp_view= 1 THEN 1 ELSE 0 END) as lp_view_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" AND `camp_id`="'.$_GET['cmpid'].'" AND `id_job`<>0 GROUP BY `id_job` order by `click_count` desc';
			}else
			{	
				$query = 'SELECT oid,geo,id_job, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(CASE WHEN lp_view= 1 THEN 1 ELSE 0 END) as lp_view_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" AND `camp_id`="'.$_GET['cmpid'].'" AND `id_job`<>0 GROUP BY `id_job` order by `click_count` desc';
			}
      
      echo '<textarea>'.$query .'</textarea>';



          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {

            //$token1=$line654['token1'];
            $oid=$line654['oid'];
            $geo=$line654['geo'];
            $device_type=$line654['device_type'];
            $browser=$line654['browser'];
            $browser=$line654['browser'];
            $type_connect=$line654['type_connect'];
            $id_job=$line654['id_job'];


            $query_bl777 = 'SELECT * FROM `offer` WHERE `id` = "'.$oid.'"';
            $result_bl77 = $conn->query($query_bl777);
            if ($result_bl77->num_rows > 0) while($line_bl77 = $result_bl77->fetch_assoc()) 
            {
              $offer_name=$line_bl77['name'];
            }

            $query_bl777888 = 'SELECT * FROM `job_sm` WHERE `id` = "'.$id_job.'"';
            $result_bl7888887 = $conn->query($query_bl777888);
            if ($result_bl7888887->num_rows > 0) while($line_bl788877787 = $result_bl7888887->fetch_assoc()) 
            {
              $type_job=$line_bl788877787['type'];
            }

            $total_click=$total_click+$line654['click_count'];
            $total_lead=$total_lead+$line654['lead_sum'];
            $total_rev=$total_rev+$line654['rev_sum'];
            $total_cost=$total_cost+$line654['cost_sum'];
            $total_lp_view=$total_lp_view+$line654['lp_view_sum'];
            
            if ($line654['cost_sum']>0) $roi=round((($line654['rev_sum']-$line654['cost_sum'])/$line654['cost_sum'])*100,1);
            else $roi=-100;
            $bl=0;
            $wl=0;
            $query_bl = 'SELECT * FROM `black_list_ts` WHERE `pub_name` = "'.$line654['token1'].'" AND `camp_id`="'.$_GET['cmpid'].'"';
            $result_bl = $conn->query($query_bl);
            if ($result_bl->num_rows > 0) while($line_bl = $result_bl->fetch_assoc()) 
            {
              $bl=1;
              if ($_GET['amnist']=='true')
              {
                if ($roi>0)
                {
                  $query2_a = 'DELETE FROM `black_list_ts` WHERE `id`='.$line_bl['id'];
                  $result2_a = $conn->query($query2_a);
                }
              }
            }
            if ($bl==0)
            {
              $rev_good_pub=$rev_good_pub+$line654['rev_sum'];
              $click_good_pub=$click_good_pub+$line654['click_count'];
              $cost_good_pub=$cost_good_pub+$line654['cost_sum'];
            }
           
              $flag_pub=0;
              $query_bl = 'SELECT * FROM `white_list_ts` WHERE `pub_name` = "'.$line654['token1'].'" AND `camp_id`="'.$_GET['cmpid'].'"';
              $result_bl = $conn->query($query_bl);
              if ($result_bl->num_rows > 0) while($line_bl = $result_bl->fetch_assoc()) 
              {
                $wl=1;
                $button_bl.="-FIND";
                $flag_pub=1;
              }
              if ($flag_pub==0 && $_GET['wl']=='add')
              {
                $log_count_bl_camp=$log_count_bl_camp+1;
                $button_bl.="-INSERT-";
                //$button_bl='<b>ADD_BL</b>';
                $query2 = 'INSERT INTO `white_list_ts` (`id`, `pub_name`, `source_id`, `camp_id`, `status_api`) 
                VALUES (NULL, "'.$line654['token1'].'", "'.$source_id.'", "'.$_GET['cmpid'].'", "0");';
                $result2 = $conn->query($query2);
                $button_bl.=$result2;
              }
  
            if ($bl==1) $button_bl='<span class="badge bg-danger" style="color: #ffffff !important;">BL</span>'; 
            elseif ($wl==1) $button_bl='<span class="badge bg-success" style="color: #ffffff !important;">WL</span>'; 
            else $button_bl='';


            if ($roi>=0 && $roi<=20) $bg_color='f4ffed';
            if ($roi>20 && $roi<=50) $bg_color='deffc9';
            if ($roi>50) $bg_color='c4fca2';

            if ($roi>-30 && $roi<0) $bg_color='faf2f2';
            if ($roi>-50 && $roi<-30) $bg_color='ffdede';
            if ($roi<-50) $bg_color='faa7a7';

            $cr=round((($line654['lead_sum']/$line654['click_count'])*100),2);
            $cr2=round((($line654['lead_sum2']/$line654['click_count'])*100),2);
            $cr3=round((($line654['lead_sum3']/$line654['click_count'])*100),2);
            $cr4=round((($line654['lead_sum4']/$line654['click_count'])*100),2);
            $cpi=round($line654['cost_sum']/$line654['lead_sum'],2);
            $cpc=round(($line654['cost_sum']/$line654['click_count'])*1000,3);
            $epc=round(($line654['rev_sum']/$line654['click_count'])*1000,3);

            $ctr=round((($line654['lp_view_sum']/$line654['click_count'])*100),2);
            $prof=round($line654['rev_sum']-$line654['cost_sum'],2);
          
            echo '<tr style="background-color: #'.$bg_color.' !important;">
            <td>'.$button_bl.'</td>

              <td><b>'.$offer_name.'</b></td>
             
              <td><b>'.$geo.'</b></td>';
			   if ($_GET['cmpid']==980) echo '<td><b>'.$line654['type_connect'].'</b></td>';
			   else echo '<td><b></b></td>';
			

              echo '<td><b></b></td>
			  <td><b></b></td>
              <td>'.$line654['click_count'].'</td>
              <td>'.$line654['lp_view_sum'].'</td>
              <td>'.$ctr.'</td>
              <td>'.$line654['lead_sum'].'</td>
              <td>'.$cr.'</td>
              <td>'.$cpi.'</td>
              <td>'.$cpc.'</td>
              <td>'.$epc.'</td>

              <td>'.round($line654['cost_sum'],3).'</td>
              <td>'.round($line654['rev_sum'],3).'</td>
              <td>'.$prof.'</td>
              <td>'.$roi.'%</td>
              <td>'.$type_job.'%</td>
              
              
            </tr>';

          
          

    $query48='UPDATE `job_sm` SET `leads`="'.$line654['lead_sum'].'",`spend`="'.round($line654['cost_sum'],3).'",`rev`="'.round($line654['rev_sum'],3).'",`prof`="'.$prof.'",`roi`="'.$roi.'" WHERE `job_sm`.`id` = '.$id_job;
    $result99 = $conn->query($query48);
  //$id_job=$line654['id_job'];
  //$query3='UPDATE `click` SET `id_job` = "0" WHERE `click`.`id_job` = "'.$id_job.'";';
  //$id_job=$line654['id_job'];
  //$result99 = $conn->query($query3);
  //$query4='DELETE FROM `job_sm` WHERE `job_sm`.`id` = '.$id_job;
  //$id_job=$line654['id_job'];
  //$result777 = $conn->query($query4);

          if ($line654['lead_sum']>0) $wl_pub.=$line654['token1'].'
';
            if ($line654['cost_sum']>0.35 && $roi<-50) $bl1_pub.=$line654['token1'].', ';
            if ($line654['click_count']>300 && $roi<-15) $bl2_pub.=$line654['token1'].'
';

if (($line654['click_count']>50 && $cr2<3.5)) $bl_move.=$line654['token1'].'
';

if (($line654['click_count']>100 && $cr3<0.4)) $bl_poker.=$line654['token1'].'
';
if (($line654['click_count']>10 && $roi<-20) || ($line654['click_count']>100 && $roi<60) ) $bl2_1_push_ctr.=$line654['token1'].'
';

if ($line654['click_count']>50 && $roi<-60) $bl1_1_push.=$line654['token1'].'
';
if ($line654['click_count']>30 && $roi<-50 && $ctr<35) $bl1_1_push_ctr.=$line654['token1'].'
';


if ($line654['click_count']>15 && $roi<-50) $bl1_2_push.=$line654['token1'].'
';

if ($line654['click_count']>600 && $roi<0) $bl3_pub.=$line654['token1'].'
';

if ($line654['click_count']>200 && $roi<5) $bl11_pub.=$line654['token1'].'
';
if ($line654['click_count']>150 && $roi<-15) $bl151_pub.=$line654['token1'].'
';
if ($line654['click_count']>300 && $roi<-25) $bl54_pub.=$line654['token1'].'
';

if ($line654['cost_sum']>0.14 && $roi<-20) $bl4_pub.=$line654['token1'].'
';
if ($line654['cost_sum']>0.30 && $roi<-15) $bl5_pub.=$line654['token1'].', ';
        
if ($roi<0) $bl6_pub.=$line654['token1'].'
';
if ($line654['lead_sum']>0 && $roi>20) $bl7_pub.=$line654['token1'].'
';
if ($line654['cost_sum']>0.14 && $roi<20) $bl8_pub.=$line654['token1'].'
';
if ($line654['click_count']>150 && $roi<0) $bl9_pub.=$line654['token1'].'
';
if ($epc<0.09) $bl10_pub.=$line654['token1'].'
';
$tot_list.=$line654['token1'].'
';

}
if ($total_cost>0) $roi=round((($total_rev-$total_cost)/$total_cost)*100,1);
            else $roi=-100;
$cr=$total_click>0?round((($total_lead/$total_click)*100),2):0;
$cpi=$total_lead>0?round($total_cost/$total_lead,2):0;
$cpc=$total_click>0?round(($total_cost/$total_click)*1000,3):0;
$epc=$total_click>0?round(($total_rev/$total_click)*1000,3):0;
$ctr=round((($total_lp_view/$total_click)*100),2);
$proffff=$total_rev-$total_cost;
          echo '<tr>

          <td>-</td>
          <td>total:</td>
          <td><b>'.$total_click.'</b></td>
          <td>'.$total_lp_view.'</td>
          <td>'.$ctr.'</td>
          <td><b>'.$total_lead.'</b></td>
          <td><b>'.$cr.'</b></td>
          <td><b>'.$cpi.'</b></td>
          <td><b>'.$cpc.'</b></td>
          <td><b>'.$epc.'</b></td>
          <td><b>'.$total_cost.'</b></td>
          <td><b>'.$total_rev.'</b></td>
          <td><b>'.$proffff.'</b></td>
          <td><b>'.$roi.'</b></td>

        </tr>';
          ?>
                    </tbody>
                </table>
                <table class="table table-striped table-sm">
                <thead>
                        <tr>
                         
                            <th>СМАРТЛИНКИ</th>
                            
                            <th><a href="<?=$url_sort_click;?>">Click</a></th>
                            <th><a href="<?=$url_sort_lead;?>">Leads</a></th>
                            <th><a href="<?=$url_sort_cost;?>">Cost</a></th>
                            <th>CR</th>
                            <th>CPI</th>
                            <th>CPM</th>
                            <th>EPM</th>
                            <th>Rev $</th>
                            <th>Proff</th>
                            <th>ROI</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?

           $arr_source = '';
           $arr_trial_source = '';
           $arr_install_source = '';
           $arr_cr_source = '';



       
          // $date_7 = strtotime(date("Y-m-d", strtotime("-7 day")));
         $total_click=0;
         $total_leads=0;
         $total_spend=0;
         $total_rev=0;
          //$query = 'SELECT camp_id, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE click_time >= "0000-00-00 00:00:00" GROUP BY `camp_id` order by `click_count` desc';
  /*
          if (strtotime($date_from)<strtotime('2021-03-30 00:00:00'))
          $query = '(SELECT camp_id, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE '.$where_find_ts.' '.$where_find_group.' click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" GROUP BY `camp_id` order by `'.$sort.'` desc)
          UNION (SELECT camp_id, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click2` WHERE '.$where_find_ts.' '.$where_find_group.' click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" GROUP BY `camp_id` order by `'.$sort.'` desc)
          order by `'.$sort.'` desc
          ';
          else*/
          $query = 'SELECT geo, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE `camp_id`="'.$_GET['cmpid'].'" GROUP BY `geo` order by `click_count` desc';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {          
            $view=0;
          
            $count_bl=0;
            $count_wl=0;
            $count_task=0;
            $wl_bl_label='';
            if  ($cpm_type==1) $button='<span class="badge bg-info text-dark" style="color: #ffffff !important;">CPM</span>';
            if  ($cpm_type==2) $button='<span class="badge bg-warning text-dark" style="color:#fff;">SCPA</span>';

            if  ($cpm_auto==1) 
            {
              
              $query_name_count_bl = 'SELECT * FROM `work_module` WHERE camp_id="'.$line654['camp_id'].'"';
              $result_name_count_bl = $conn->query($query_name_count_bl);
              if ($result_name_count_bl->num_rows > 0) while($line_name_cnt_bl = $result_name_count_bl->fetch_assoc()) 
              {
                $count_task=$count_task+1;
              }
                  $button_auto='<span class="badge bg-success" style="color: #ffffff !important;">auto-'.$count_task.'</span>';
              
            }
            else $button_auto='';

            if  ($cpm_wl_bl==1) 
            {
              $query_name_count_bl = 'SELECT * FROM `black_list_ts` WHERE camp_id="'.$line654['camp_id'].'"';
              $result_name_count_bl = $conn->query($query_name_count_bl);
              if ($result_name_count_bl->num_rows > 0) while($line_name_cnt_bl = $result_name_count_bl->fetch_assoc()) 
              {
                $count_bl=$count_bl+1;
              }
              $wl_bl_label='<span class="badge bg-danger" style="color: #ffffff !important;">BL-'.$count_bl.'</span>';
            }
            elseif  ($cpm_wl_bl==2) 
            {
              $query_name_count_bl = 'SELECT * FROM `white_list_ts` WHERE camp_id="'.$line654['camp_id'].'"';
              $result_name_count_bl = $conn->query($query_name_count_bl);
              if ($result_name_count_bl->num_rows > 0) while($line_name_cnt_bl = $result_name_count_bl->fetch_assoc()) 
              {
                $count_wl=$count_wl+1;
              }
              $wl_bl_label='<span class="badge bg-success" style="color: #ffffff !important;">WL-'.$count_wl.'</span>';
            }
            $name_group="";
            $query_name_count_bl = 'SELECT * FROM `group_cmp` WHERE `id` = "'.$group_id.'"';
            $result_name_count_bl = $conn->query($query_name_count_bl);
            if ($result_name_count_bl->num_rows > 0) while($line_name_cnt_bl = $result_name_count_bl->fetch_assoc()) 
            {
              $name_group=$line_name_cnt_bl['name'];
            }
            
            if ($active=='1' && $status_camp_bd=='1') $view=1;
            if ($active=='2'  && $status_camp_bd=='0')  $view=1;
            if ($active=='0')  $view=1;
            $total_click=$total_click+$line654['click_count'];
            $total_leads=$total_leads+$line654['lead_sum'];
            $total_spend=$total_spend+$line654['cost_sum'];
            $total_rev=$total_rev+$line654['rev_sum'];
            if ($line654['cost_sum']>0) $roi=round((($line654['rev_sum']-$line654['cost_sum'])/$line654['cost_sum'])*100,1);
            else $roi=-100;

            if ($roi>=0 && $roi<=20) $bg_color='f4ffed';
            if ($roi>20 && $roi<=50) $bg_color='deffc9';
            if ($roi>50) $bg_color='c4fca2';

            if ($roi>-30 && $roi<0) $bg_color='faf2f2';
            if ($roi>-50 && $roi<-30) $bg_color='ffdede';
            if ($roi<-50) $bg_color='faa7a7';
            $cr=round((($line654['lead_sum']/$line654['click_count'])*100),2);
            $cpi=round($line654['cost_sum']/$line654['lead_sum'],2);
            $cpc=round(($line654['cost_sum']/$line654['click_count'])*1000,3);
            $epc=round(($line654['rev_sum']/$line654['click_count'])*1000,3);
            
            echo '<tr style="background-color: #'.$bg_color.' !important;">
          
            <td><b>'.$line654['geo'].'<b></a></td>
          
              <td>'.$line654['click_count'].'</td>
              <td>'.$line654['lead_sum'].'</td>
              <td>'.round($line654['cost_sum'],3).'</td>
              <td>'.$cr.'%</td>
              <td>'.$cpi.'</td>
              <td>'.$cpc.'</td>
              <td>'.$epc.'</td>
              <td>'.round($line654['rev_sum'],3).'</td>
              <td>'.round($line654['rev_sum']-$line654['cost_sum'],3).'</td>
              <td>'.$roi.'%</td>
            </tr>';


          }?>
          </table>



            </div>
        </div>
<?
$epc=round($rev_good_pub/$click_good_pub,5);
$epc30roi=round((($rev_good_pub/$click_good_pub)/100)*75,5);
$epm=$epc*1000;

?>

        <h3>EPC=<?=$epc;?> [Используем как CPC для разгона кампании]</h3>
        <h2>EPM=<?=$epm;?> (Доход на 1000 кликов)</h2>

        
        <? echo '[bl_move click_count >50 && $CR2<3.5 <textarea>'.$bl_move.'</textarea><br>'; ?>
        <? echo '[click_count >10 && $CR3<0.5 <textarea>'.$bl_poker.'</textarea><br>'; ?>
        <? echo '[click_count >1000 && $roi<0 <textarea>'.$bl2_1_push_ctr.'</textarea><br>'; ?>
        <? echo '[click> 30 && $CTR < 50 ]BL FOR LP GAME <textarea>'.$bl1_1_push_ctr.'</textarea><br>'; ?>
        <? echo '[click> 50 && $roi<-60%]BL FOR GAME <textarea>'.$bl1_1_push.'</textarea><br>'; ?>
        <? echo '[click> 15 && $roi<-50%]BL FOR PUSH<textarea>'.$bl1_2_push.'</textarea><br>'; ?>
        <? echo 'WL <textarea>'.$wl_pub.'</textarea><br>'; ?>
        <? echo 'BL Spend>0.35, ROI < -50 <textarea>'.$bl1_pub.'</textarea><br>'; ?>

        <? echo 'bl11_pub Click>200, ROI < 5% <textarea>'.$bl11_pub.'</textarea><br>'; ?>
        <? echo 'BL54 Click>300, ROI < -30 <textarea>'.$bl54_pub.'</textarea><br>'; ?>
        <? echo 'BL2 Click>300, ROI < 0 <textarea>'.$bl2_pub.'</textarea><br>'; ?>
        <? echo '(NEW)BL2 Click>150, ROI < -15 <textarea>'.$bl151_pub.'</textarea><br>'; ?>
        <? echo 'BL3 Click>600, ROI < 0 <textarea>'.$bl3_pub.'</textarea><br>'; ?>
        <? echo 'BL4 Cost>0.14, ROI < -20 <textarea>'.$bl4_pub.'</textarea><br>'; ?>
        <? echo 'BL5 Cost>0.30, ROI < -15 <textarea>'.$bl5_pub.'</textarea><br>'; ?>
        <? echo 'BL6 ROI < 0 <textarea>'.$bl6_pub.'</textarea><br>'; ?>
        <? echo 'WL7 ROI > 20, lead > 0<textarea>'.$bl7_pub.'</textarea><br>'; ?>
        <? echo 'BL4 Cost>0.12, ROI < 20 <textarea>'.$bl8_pub.'</textarea><br>'; ?>
        <? echo 'BL2 Click>150, ROI < 0 <textarea>'.$bl9_pub.'</textarea><br>'; ?>
        <? echo 'epm<0.09 add BL <textarea>'.$bl10_pub.'</textarea><br>'; ?>
        <? echo 'Oll pub<textarea>'.$tot_list.'</textarea><br>'; ?>

    </div>
    
</div>
<script>
  setInterval(() => location.reload(), 120000);
  </script>
</main>
