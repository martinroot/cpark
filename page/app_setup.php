<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
      <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
     
      
        <h1 class="h2">Приложения</h1>
      </div>
      <div class="table-responsive">
      <table class="table table-striped table-sm">
          <thead>
          <tr>
          <th>APP ID</th>
          <th>Название приложения</th>
          </tr>
          </thead>
          <tbody>
          <?
          $query = 'SELECT * FROM `apps`';
          $result = $conn->query($query);
          if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
          {
            
            echo '<tr>
              <td>'.$line654['id'].'</td>
              <td>'.$line654['name'].'</td>            </tr>';
          }
            ?>
          </tbody>
        </table>
      </div>
    </main>