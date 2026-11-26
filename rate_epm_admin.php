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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DS TRACK SMARTLINK RATE</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .container {
            max-width: 800px;
            margin-top: 50px;
        }
        .table-striped tbody tr:nth-of-type(odd) {
            background-color: #e9ecef;
        }
        th {
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="container text-center">
        <h1 class="mb-4">DS TRACK SMARTLINK RATE 24h</h1>
        <table class="table table-bordered table-striped text-center" id="data-table">
            <thead class="table-dark">
                <tr>
                    <th onclick="sortTable(0)">Streams</th>
                    <th onclick="sortTable(1)">Country</th>
                    <th onclick="sortTable(2)">CC</th>
                    <th onclick="sortTable(3)">Volume</th>
                    <th onclick="sortTable(4)">EPM</th>
                    <th onclick="sortTable(5)">BEST EPM</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $count=0;
                $count_geo=0;
                $count_null=0;
                $count_work=0;
                $all_rev=0;
                $query = 'SELECT `cc`,`country`, count(*) as potok,MAX(ecpm) AS max_ecpm, SUM(`volume`) as all_clicl,  SUM(`rev`) as all_rev FROM `ecp_geo_offer_volume` where `volume`>1 GROUP BY `cc` order by `volume` desc';
                $result = $conn->query($query);
                if ($result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        $count_geo=$count_geo+1;
                        $count=$count+$row['all_clicl'];
                        $all_rev=$all_rev+$row['all_rev'];
                        $epm = round(($row['all_rev'] / $row['all_clicl']) * 1000, 3);
                        if ($row['max_ecpm']>0.15)
                        {
                            $style="style='background-color:rgb(225, 255, 181);'";
                            $count_work=$count_work+1;
                        }else
                        {
                            $style="";
                        }
                        if ($epm==0)
                        {
                            $count_null=$count_null+1;

                        }
                        echo '<tr>
                            <td><b><a href="https://gaka.io/rtb/rate_epm_geo.php?cc='.$row['cc'].'">'.$row['potok'].'</a></b></td>
                            <td '.$style.'><b>' . $row['country'] . '</b></td>
                            <td><b>' . $row['cc'] . '</b></td>
                            <td><b>' . $row['all_clicl'] . '</b></td>
                            <td><b>' . round($epm*1,3) . '</b></td>
                            <td><b style="color: green;">' . round($row['max_ecpm'], 3) . '</b></td>
                        </tr>';
                    }
                }
                ?>
            </tbody>
        </table>
    </div>
    
    <script>
        let sortDirections = {};
        function sortTable(colIndex) {
            let table = document.getElementById("data-table");
            let tbody = table.getElementsByTagName("tbody")[0];
            let rows = Array.from(tbody.getElementsByTagName("tr"));
            
            sortDirections[colIndex] = !sortDirections[colIndex];
            let ascending = sortDirections[colIndex];
            
            rows.sort((rowA, rowB) => {
                let valA = rowA.cells[colIndex].innerText.trim();
                let valB = rowB.cells[colIndex].innerText.trim();
                
                if (!isNaN(valA) && !isNaN(valB)) {
                    return ascending ? valA - valB : valB - valA;
                }
                return ascending ? valA.localeCompare(valB) : valB.localeCompare(valA);
            });
            
            rows.forEach(row => tbody.appendChild(row));
        }
    </script>
    <h2><?=$count;?></h2>
    <h3><?=$all_rev;?></h3>
    <h3><?=($all_rev/$count)*1000;?></h3>
    <h3><?=$count_geo;?></h3>
    <h3><?=$count_null;?></h3>
    <h3><?=$count_work;?></h3>
    
    
</body>
</html>