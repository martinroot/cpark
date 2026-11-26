<?

?>
<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2">Автозапуск кампаний</h1>
        <div class="btn-toolbar mb-2 mb-md-0">
          
        </div>
      </div>
      <a href="/auto/autosetup/autosetup.php" target="_blank">запустить скрипт автостарта</a><br>
      <a href="/page/mass_change_offer.php" target="_blank">Массовая замена оффера в кампаниях</a>
      <div class="table-responsive">
        <table class="table table-striped table-sm">
          <thead>
            <tr>
              <th>AutoSetup_ID</th>
              <th>Источник</th>
              <th>Оффер</th>
              <th>LP</th>
              <th>Авто_Старт каждые Х минут.</th>
              <th>Всего_связок</th>
              <th>Запущенно</th>
              <th>Recejt/Error</th>
              <th>профит</th>
              <th>ROI</th>

            </tr>
          </thead>
          <tbody>
          <?
          $query = 'SELECT * FROM `autosetup_project` ORDER BY `id` desc LIMIT 200';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            $count_start=0;
            $count_total=0;
            $count_reject=0;
            $query_87687 = 'SELECT * FROM `autosetup_task_list` WHERE prj_id='.$line654['id'].' ORDER BY `id` desc';
            $result_87687 = $conn->query($query_87687);
            if ($result_87687->num_rows > 0) while($line_87687 = $result_87687->fetch_assoc()) 
            {
              $count_total=$count_total+1;
              //=================================
              if ($line_87687['status']==2)
              {
                $count_start=$count_start+1;
              }
              //==================================
              if ($line_87687['status']==3)
              {
                $count_reject=$count_reject+1;
              }
              
            }
            echo '<tr>
              <td>'.$line654['id'].'</td>
              <td>'.$line654['source_id'].'</td>
              <td>'.$line654['offer_id'].'</td>
              <td>'.$line654['lp_id'].'</td>
              <td>'.$line654['periop_start'].'</td>
              <td>'.$count_total.'</td>
              <td>'.$count_start.'</td>
              <td>'.$count_reject.'</td>
              <td>-</td>
              <td>-</td>
            </tr>';
 


          }
            ?>
          </tbody>
        </table>
      </div>
    </main>