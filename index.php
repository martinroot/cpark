<?
include ('include/config.php');
if($_COOKIE['log']!='OK' && $_COOKIE['pass']!='OK')
{
  header("Location: login.php"); exit();
}

// Backend endpoint for MyBid UI forms and AJAX
if (isset($_GET['route']) && $_GET['route'] === 'mybid_api') {
  // Must return JSON without HTML wrapper
  include('page/mybid_api.php');
  exit;
}
?>
<!doctype html>
<html lang="en">
<? include ('head.php');?>
  <body>
    <nav class="navbar navbar-dark sticky-top bg-dark flex-md-nowrap p-0 shadow">
  <a class="navbar-brand col-md-3 col-lg-2 mr-0 px-3" href="#"><img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAABkAAAAZCAYAAADE6YVjAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAxNpVFh0WE1MOmNvbS5hZG9iZS54bXAAAAAAADw/eHBhY2tldCBiZWdpbj0i77u/IiBpZD0iVzVNME1wQ2VoaUh6cmVTek5UY3prYzlkIj8+IDx4OnhtcG1ldGEgeG1sbnM6eD0iYWRvYmU6bnM6bWV0YS8iIHg6eG1wdGs9IkFkb2JlIFhNUCBDb3JlIDUuNi1jMTQ4IDc5LjE2NDAzNiwgMjAxOS8wOC8xMy0wMTowNjo1NyAgICAgICAgIj4gPHJkZjpSREYgeG1sbnM6cmRmPSJodHRwOi8vd3d3LnczLm9yZy8xOTk5LzAyLzIyLXJkZi1zeW50YXgtbnMjIj4gPHJkZjpEZXNjcmlwdGlvbiByZGY6YWJvdXQ9IiIgeG1sbnM6eG1wTU09Imh0dHA6Ly9ucy5hZG9iZS5jb20veGFwLzEuMC9tbS8iIHhtbG5zOnN0UmVmPSJodHRwOi8vbnMuYWRvYmUuY29tL3hhcC8xLjAvc1R5cGUvUmVzb3VyY2VSZWYjIiB4bWxuczp4bXA9Imh0dHA6Ly9ucy5hZG9iZS5jb20veGFwLzEuMC8iIHhtcE1NOkRvY3VtZW50SUQ9InhtcC5kaWQ6ODg4MDRCRDJDNjA0MTFFQTk2ODlBODg2QzY1RDExOEQiIHhtcE1NOkluc3RhbmNlSUQ9InhtcC5paWQ6ODg4MDRCRDFDNjA0MTFFQTk2ODlBODg2QzY1RDExOEQiIHhtcDpDcmVhdG9yVG9vbD0iQWRvYmUgUGhvdG9zaG9wIDIwMjAgTWFjaW50b3NoIj4gPHhtcE1NOkRlcml2ZWRGcm9tIHN0UmVmOmluc3RhbmNlSUQ9IjA5QjY3N0Q1MDFBQkYwNjk3QkUxMEI3OTFEOTk5ODFGIiBzdFJlZjpkb2N1bWVudElEPSIwOUI2NzdENTAxQUJGMDY5N0JFMTBCNzkxRDk5OTgxRiIvPiA8L3JkZjpEZXNjcmlwdGlvbj4gPC9yZGY6UkRGPiA8L3g6eG1wbWV0YT4gPD94cGFja2V0IGVuZD0iciI/PlXl470AAAL9SURBVHjatFbfSxRRFD6zYyubi7obwW5QgfQURr/JKHqxoujNFyE1I4IoicDHoIKgIAgJ6g8QpaKgoNJiCV8ioo2gHsKkWtI1U9HNXXVNd+fO6dx7Z7bdZu5sUB74hvU6c75zznfPuVdjug7LbT7FWhshRpgi4F+Av9dPaCU4otb+yGQj4R6h/h8C/0BoJgy6kWwgxAnh/1ChH4RdwNgXLCLhj3eETa6fMCZqYhv/bVp11VZVg5bOqjLa4mtrZrYmLW4EWFMNJhEwHkVnB+gDMdC/JqAi/gr8N7tAC4fATM0C1la5kdQLvwcOUpCUCSFGwBJU+tEgnhwBn/Whq6VSiMeaMU/vMB3Q4UPX+/HyhcLu2uaIw2CiJCuuXwU4dESuLSwAPHgI8Omj/DtM8tXVWaV0bYUGaNxfyMQZBUXHI8TRYRl1Jo3mzs24aK/f7UHsuoZL4JpBAWQF4dGhB2mhrYuANpQALbASYGIcctE14kXd+kCzGy0YAPiZc2/E2YzmU+1B7sBMToD2fUwuRKLgf/kC/LsbCjuMv4Ora5UEwkzTo1wkvBD9eKtT8LdxxM4O8X9eOiMcUpcrn/MgsXQRRCdaEL8lnWQDzyWJhy5cE2+SYEAQLVmO8NwZxDevS4lu3RCBKEmy2TIkVDIWDIpo8xYZB146j2jkJcloUmaiIMK5jLcmti7mnh3CUd4qH9/GOD4mSebn0FgfUZYMc16agC77oekw0mhBfPLo9wQ4e5oyMSTJcEJ2vIqkSJMpN9GFDsWWmUEcHCpdu3JRNiTP3ElCc8f0mF0Ew95Z09Pus+tOt8jMUJM85cLbHd9O6HbrJdH5NVXgO3USoJEmKk1mGBkB6HsM+d77suPV477dl0n3FJ8n78udiGidK/YMEl9SADC/qDpPttJYMeyxwo+MJsKMF4lGAfkI3Lle6aeHriJIC39ro0bpRYKxz/Tca0Xgbdy5wbzO+H0o/bleJLhVEI5aN5bthFAZSn7sTFoXh17CbX4aed1WlsV+CTAARZD0qXaiBNIAAAAASUVORK5CYII=">CPA Track</a>
  
    <button class="navbar-toggler position-absolute d-md-none collapsed" type="button" data-toggle="collapse" data-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
    <span class="navbar-toggler-icon"></span>
  </button>
        
  <ul class="navbar-nav px-3 d-none d-lg-block">
    <li class="nav-item text-nowrap">
      <a class="nav-link" href="logout.php">Sign out</a>
    </li>
  </ul>
        
</nav>

<div class="container-fluid">
  <div class="row">
      <? include ('menu.php'); ?>
      
  <?
  if (!$_GET['p']) include ('page/main.php'); 
  elseif($_GET['p']=='main') include ('page/main.php');
  elseif($_GET['p']=='pubs_ts') include ('page/pubs_ts.php');
  elseif($_GET['p']=='camp_stat_det') include ('page/camp_det_stat.php');
  elseif($_GET['p']=='total_pubs_source') include ('page/total_pubs_source.php');
  elseif($_GET['p']=='edit_camp') include ('page/edit_camp.php');
  elseif($_GET['p']=='hours') include ('page/hours.php');
  elseif($_GET['p']=='hours_camp') include ('page/hours_camp.php');
  elseif($_GET['p']=='days') include ('page/days.php');
  elseif($_GET['p']=='bl_camp') include ('page/bl_camp.php');
  elseif($_GET['p']=='auto_camp') include ('page/auto_camp.php');
  elseif($_GET['p']=='prognoz_camp') include ('page/prognoz_camp.php');  
  elseif($_GET['p']=='logauto') include ('page/logauto.php'); 
  elseif($_GET['p']=='get_proffit') include ('page/get_proffit.php');
  elseif($_GET['p']=='get_proffit_api') include ('page/get_proffit_api.php');
  elseif($_GET['p']=='camp_det_geo') include ('page/camp_det_geo.php');
  elseif($_GET['p']=='days_camp') include ('page/days_camp.php');
  elseif($_GET['p']=='camp_list') include ('page/camp_list.php');
  elseif($_GET['p']=='offer_list') include ('page/offer_list.php');
  elseif($_GET['p']=='lp_list') include ('page/lp_list.php');
  elseif($_GET['p']=='group') include ('page/group.php');
  elseif($_GET['p']=='dashboard') include ('page/dashboard.php');
  elseif($_GET['p']=='ts_list') include ('page/ts_list.php');
  elseif($_GET['p']=='rep_ts') include ('page/rep_ts.php');
  elseif($_GET['p']=='rep_oid') include ('page/rep_oid.php');
  elseif($_GET['p']=='edit_split') include ('page/edit_split.php');
  elseif($_GET['p']=='camp_split') include ('page/camp_split.php');
  elseif($_GET['p']=='autosetup_task') include ('page/autosetup_task.php');
  elseif($_GET['p']=='autolist') include ('page/autolist.php');
  elseif($_GET['p']=='geo_rate') include ('page/geo_rate.php');
  elseif($_GET['p']=='camp_job') include ('page/camp_job.php');
  elseif($_GET['p']=='camp_det_bot') include ('page/camp_det_bot.php');
  elseif($_GET['p']=='camp_det_isp') include ('page/camp_det_isp.php');
  elseif($_GET['p']=='camp_det_device') include ('page/camp_det_device.php');
  elseif($_GET['p']=='camp_det_bro') include ('page/camp_det_bro.php');
  elseif($_GET['p']=='job_list_prof') include ('page/job_list_prof.php');
  elseif($_GET['p']=='camp_smart') include ('page/camp_smart.php');
  elseif($_GET['p']=='buy') include ('page/buy.php');
  elseif($_GET['p']=='geo_all') include ('page/geo_all.php');
  elseif($_GET['p']=='all_pubs') include ('page/all_pubs.php');
  elseif($_GET['p']=='ref_domains') include ('page/ref_domains.php');
  elseif($_GET['p']=='os_all') include ('page/os_all.php');
  elseif($_GET['p']=='geo_all_analyze') include ('page/geo_all_analyze.php');
  elseif($_GET['p']=='api_sources_mybid') include ('page/mybid/index.php');
  elseif($_GET['p']=='qwen_pilot') include ('page/qwen_pilot.php');
  elseif($_GET['p']=='offer_geo_select') 
  {
    echo 'GO offer_geo_select';
    include ('page/offer_geo_select.php');
  }
  
  ?>
  </div>
</div>
<footer class="container py-3">
  <ul class="nav justify-content-center">
    <li class="nav-item"><a class="nav-link" href="https://velvetflux.click/rtb/map.php" target="_blank" rel="noopener">Карта скриптов</a></li>
  </ul>
</footer>
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js" integrity="sha384-DfXdz2htPH0lsSSs5nCTpuj/zy4C+OGpamoFVy38MVBnE+IbbVYUew+OrCXaRkfj" crossorigin="anonymous"></script>
      <script>window.jQuery || document.write('<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.5.1/jquery.slim.min.js"><\/script>')</script>
      <script src="js/bootstrap.bundle.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/feather-icons/4.9.0/feather.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.7.3/Chart.min.js"></script>
        <script src="js/dashboard.js"></script></body>
</html>