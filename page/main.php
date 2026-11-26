<link rel="stylesheet" type="text/css" href="/rtb/js/calendar/tcal.css" />
<script type="text/javascript" src="/rtb/js/calendar/tcal.js"></script>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Кампании</h1> 
    <?
error_reporting(E_ERROR | E_WARNING | E_PARSE);
//error_reporting(E_ERROR | E_WARNING | E_PARSE | E_NOTICE);
ini_set('display_errors', 1);

//echo '<h1>'.$ts_id.'</h1>'; 
   $select_custom=$select_hour=$select_today=$select_yesterday=$select_l7d=$select_at=$select_l14d=$select_l30d='';
   $date_from=date('Y-m-d', time());
   //echo ($date_from);
   $date_from.=' 00:00:00';
   
   $date_to=date('Y-m-d', time());
   $date_to.=' 23:59:00';
   if (($_GET['date_from'] ?? '') AND ($_GET['date_to'] ?? '') AND ($_GET['fast_data'] ?? '')=='custom')
   {
     //$_GET['date_from']=$date_from;
     //$_GET['date_to']=$date_today;
     $date_from=$_GET['date_from'];
     $date_to=$_GET['date_to'];
     $select_custom=' selected';
   }
   elseif (($_GET['fast_data'] ?? '')=='hour')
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
   elseif (($_GET['fast_data'] ?? '')=='today')
   {
    $date_from=date('Y-m-d', time());
    $date_from.=' 00:00:00';
    $date_to=date('Y-m-d', time());
    $date_to.=' 23:59:00';
       $select_today=' selected';
   }
   elseif (($_GET['fast_data'] ?? '')=='yesterday')
   {
       $date_from=date('Y-m-d', strtotime("-1 day"));
       $date_from.=' 00:00:00';
       $date_to=date('Y-m-d', strtotime("-1 day"));
       $date_to.=' 23:59:00';
       $select_yesterday=' selected';
   }
   elseif (($_GET['fast_data'] ?? '')=='l7d')
   {
       $date_from=date('Y-m-d', strtotime("-7 day"));
       $date_from.=' 00:00:00';
       $date_to=date('Y-m-d', time());
       $date_to.=' 23:59:00';
       $select_l7d=' selected';
   }
   elseif (($_GET['fast_data'] ?? '')=='l14d')
   {
       $date_from=date('Y-m-d', strtotime("-14 day"));
       $date_from.=' 00:00:00';
       $date_to=date('Y-m-d', time());
       $date_to.=' 23:59:00';
       $select_l14d=' selected';
   }
   elseif (($_GET['fast_data'] ?? '')=='l30d')
   {
       $date_from=date('Y-m-d', strtotime("-30 day"));
       $date_from.=' 00:00:00';
       $date_to=date('Y-m-d', time());
       $date_to.=' 23:59:00';
       $select_l30d=' selected';
   }
   elseif (($_GET['fast_data'] ?? '')=='at')
   {
       $date_from=date('Y-m-d', strtotime("-365 day"));
       $date_from.=' 00:00:00';
       $date_to=date('Y-m-d', time());
       $date_to.=' 23:59:00';
       $select_at=' selected';
   }

   if (!empty($_GET['ts'])) $ts_id=$_GET['ts'];
   else $ts_id=0;

   if (!empty($_GET['group'])) $group_id=$_GET['group'];
   else $group_id=0;
   

   if (!empty($_GET['db'])) $db=$_GET['db'];
   else $db='click';

   if (!empty($_GET['sort'])) $sort=$_GET['sort'];
   else $sort='click_count';

   ?>
    
  
<!-- Выбор приложения и даты -->
        <form>
 <div class="contaner">
 <div class="form-row align-items-center justify-content-end">
 <div class="col-lg-2 col-6">

                <input type="hidden" name="p" value="main" />
                <input type="hidden" name="sort" value="<?=($_GET['sort'] ?? '');?>" />
                
                <select onchange="this.form.submit()"  class="form-control form-control-sm tcal" name="group">
                <?
                if (!empty($_GET['group']) && $_GET['group']==0) $selected=' selected';
                else $selected='';
                echo '<option '.$selected.' value="0">all_group</option>';
          $selected='';
          $query = 'SELECT * FROM `group_cmp`';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc())
          {
            if ($line654['id']==($_GET['group'] ?? -1)) $selected=' selected';
            else $selected='';
            echo '<option '.$selected.' value="'.$line654['id'].'">'.$line654['name'].'</option>';
          }
?>
                </select>
            </div>
            <div class="col-lg-2 col-6">
                
                <select class="form-control form-control-sm tcal" name="oid">
                <?
                if (isset($_GET['oid']) && $_GET['oid']==0) $selected=' selected';
                else $selected='';
                
                echo '<option '.$selected.' value="0">ALL OID</option>';
            
          $selected='';
          $query = 'SELECT * FROM `offer`';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            if ($line654['id']==($_GET['oid'] ?? -1)) $selected=' selected';
            else $selected='';
            echo '<option '.$selected.' value="'.$line654['id'].'">'.$line654['name'].'</option>';
          }
?>
                </select>
            </div>
    <div class="col-lg-2 col-6">
                <input type="hidden" name="p" value="main" />
                <select class="form-control form-control-sm tcal" name="ts">
                <?
                if (isset($_GET['ts']) && $_GET['ts']==0) $selected=' selected';
                else $selected='';
                
                echo '<option '.$selected.' value="0">ALL TS</option>';
            
          $selected='';
          $query = 'SELECT * FROM `source`';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            if ($line654['id']==$ts_id) $selected=' selected';
            else $selected='';
            echo '<option '.$selected.' value="'.$line654['id'].'">'.$line654['name'].'</option>';
          }
?>
                </select>
            </div>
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
              <h5>Кампании</h5>
         
            <div class="table-responsive">
           
         <?
         $actual_link = 'https://'.$_SERVER['HTTP_HOST'].$_SERVER['PHP_SELF'];
        // echo $actual_link;
         if (strpos('?',$actual_link)===false)
         {
           $url_sort_click=$actual_link.'?sort=click_count';
           $url_sort_lead=$actual_link.'?sort=lead_sum';
           $url_sort_cost=$actual_link.'?sort=cost_sum';
         }else
         {
          $url_sort_click=$actual_link.'&sort=click_count';
          $url_sort_lead=$actual_link.'&sort=lead_sum';
          $url_sort_cost=$actual_link.'&sort=cost_sum';
         }


         ?>
                <table class="table table-striped table-sm">
                <thead>
                        <tr>
                            <th>type</th>
                            <th>auto</th>
                            <th>WL/BL</th>
                            <th>group</th>
                            <th>SH%</th>
                            <th>kadam_id</th>
                            <th>Camp</th>
                            <th>epc</th>
                            <th>edit</th>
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

           $where_find_oid=0;

           if ($group_id==0) $where_find_group='';
           else 
           {
              //=============================
              $query_name = 'SELECT * FROM `campaings` WHERE `group_id` ="'.$group_id.'"';
              $result_name = $conn->query($query_name);
              $where_find_group='(';
              if ($result_name->num_rows > 0) while($line_name = $result_name->fetch_assoc()) 
              {
                if ($where_find_group=='(') $where_find_group.='`camp_id` = '.$line_name['id'];
                else  $where_find_group.=' OR `camp_id` = '.$line_name['id'];                
              }
              $where_find_group.=') AND ';
           }

           if ($ts_id==0) $where_find_ts='';
           else $where_find_ts='`source_id` = '.$ts_id.' AND ';

           if (($_GET['oid'] ?? 0)==0) $where_find_oid='';
           else $where_find_oid='`oid` = '.$_GET['oid'].' AND ';
          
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
          $query = 'SELECT camp_id, COUNT(*) as click_count, SUM(CASE WHEN `lead`= 1 THEN 1 ELSE 0 END) as lead_sum, SUM(cpc) as cost_sum, SUM(rev) as rev_sum FROM `click` WHERE '.$where_find_oid.' '.$where_find_ts.' '.$where_find_group.' click_time >= "'.$date_from.'" AND click_time <= "'.$date_to.'" GROUP BY `camp_id` order by `'.$sort.'` desc';
          //echo '<textarea>'.$date_from.'</textarea>';
         // echo '<textarea>'.$query.'</textarea>';
          //$query = 'SELECT traffic_offer,SUM(CASE WHEN paymentState = 0 AND sub_update = 1 THEN 1 ELSE 0 END) as trial_waitpay, SUM(CASE WHEN cancelReason = 0  AND sub_update = 1 THEN 1 ELSE 0 END) as trial_cancel, SUM(CASE WHEN paymentState = 2  AND sub_update = 1 AND cancelReason = 5  THEN 1 ELSE 0 END) as trial_active, SUM(CASE WHEN paymentState = 1 THEN 1 ELSE 0 END) as pay_count,SUM(CASE WHEN sub_update = 1 THEN 1 ELSE 0 END) as api,SUM(trial) as t_trial FROM `event_click` WHERE '.$where_find_app.' geo_cc <> "" AND '.$where_find_ts.' data >= "'.$date_from.'" AND data <= "'.$date_to.'" AND trial=1 GROUP BY `traffic_offer` order by `t_trial` desc';
          //echo '<textarea>'.$query.'</textarea>';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          { 
            if ($line654['camp_id']!=0 &&  $line654['camp_id']!='')
            {
              $view=0;
            $query_name = 'SELECT * FROM `campaings` WHERE id="'.$line654['camp_id'].'"';
            $result_name = $conn->query($query_name);
            if ($result_name->num_rows > 0) while($line_name = $result_name->fetch_assoc()) 
            {
              $group_id=$line_name['group_id'];
              $camp_name=$line_name['name'];
              $status_camp_bd=$line_name['active'];
              $cpm_type=$line_name['type'];
              $cpm_auto=$line_name['auto'];
              $cpm_wl_bl=$line_name['wl_bl'];
              $shave=$line_name['shave_lead_pec'];
              $source_c_id=$line_name['source_campaing_id'];
            }
            $count_bl=0;
            $count_wl=0;
            $count_task=0;
            $wl_bl_label='';
            if  ($cpm_type==1) $button='<span class="badge bg-info text-dark" style="color: #ffffff !important;">SMART</span>';
            if  ($cpm_type==2) $button='<span class="badge bg-warning text-dark" style="color:#fff;">NORMAL</span>';
            if  ($cpm_type==3) $button='<span class="badge bg-success text-white" style="color:#000;">CPA</span>';
            if  ($cpm_type==4) $button='<span class="badge bg-success text-white" style="color:#000;">PUSH</span>';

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
            
            if (($active ?? '')=='1' && $status_camp_bd=='1') $view=1;
            if (($active ?? '')=='2'  && $status_camp_bd=='0')  $view=1;
            if (($active ?? '')=='0')  $view=1;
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
            if ($line654['lead_sum']>0) $cpi=round($line654['cost_sum']/$line654['lead_sum'],2);
            else $cpi=0;
            $cpc=round(($line654['cost_sum']/$line654['click_count'])*1000,3);
            $epc=round(($line654['rev_sum']/$line654['click_count'])*1000,3);

            $out_epc=0;
            $query_name_coun567567 = 'SELECT * FROM `ecp_source` WHERE campid="'.$line654['camp_id'].'"';
            //echo '<textarea>'.$query_name_coun567567.'</textarea>';
            $result_name_count87987= $conn->query($query_name_coun567567);
            if ($result_name_count87987->num_rows > 0) while($line_name_8709908 = $result_name_count87987->fetch_assoc()) 
            {
              $out_epc=$line_name_8709908['epc'];
            }


            
            echo '<tr style="background-color: #'.$bg_color.' !important;">
            <td>'.$button.'</td>
            <td>'.$button_auto.'</td>
            <td>'.$wl_bl_label.'</td>
            <td>'.$name_group.'</td>
            
      
            <td>'.$shave.'%</td>
            <td><a style="color: #000;" href="?p=camp_stat_det&cmpid='.$line654['camp_id'].'">'.$camp_name.'</a></td>
            <td>'.$source_c_id.'</td>
            <td>'.round($out_epc,5).'</td>
              <td><a href="?p=edit_camp&cmpid='.$line654['camp_id'].'">edit</a></td>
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

            }     
            
          }
    //      <th>CR</th>
   //       <th>CPI</th>
    //      <th>CPC/th>
   //       <th>EPC</th>
          if ($total_spend>0)  $roi_total=round((($total_rev-$total_spend)/$total_spend)*100,1);
          else $roi_total=-100;
          echo '<tr>
          <td></td>
          <td></td>
          <td></td>
          <td></td>
          <td></td>
          <td></td>
          <td>total:</td>
          <td></td>
          <td><b>'.$total_click.'</b></td>
          <td><b>'.$total_leads.'</b></td>
          <td><b>'.round($total_spend,3).'</b></td>
          <td>-</td>
          <td>-</td>
          <td>-</td>
          <td>-</td>
          <td><b>'.round($total_rev,3).'</b></td>
          <td><b>'.round($total_rev-$total_spend,3).'</b></td>
          <td>'.$roi_total.'%</td>
        </tr>';
          ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
</div>
</main>