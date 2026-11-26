


<?php
// Получаем данные из POST запроса
if ($_POST)
{
    $click_id = $_POST['click_id'];

}else
{
    $click_id = $_GET['click_id'];

}


// Получаем данные из POST запроса
$servername = "localhost";
$username = "rtb_web";
$password = trim((string) @file_get_contents('/etc/rtb-migration/db_password'));
$dbname = "dsgame";
$conn = new mysqli($servername, $username, $password, $dbname);
try { $conn->query("SET SESSION sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'"); $conn->query("SET SESSION max_execution_time=60000"); $conn->query("SET SESSION tmp_table_size=16777216"); $conn->query("SET SESSION max_heap_table_size=16777216"); } catch (Throwable $rtbSqlModeEx) { error_log("rtb: session setup failed: ".$rtbSqlModeEx->getMessage()); }
$conn->query("SET SESSION time_zone='+03:00'");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}



$query = 'SELECT * FROM `push`.`click` WHERE `click`.`id` = "'.$click_id.'";';
$result = $conn->query($query);
if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
{
	$res3=file_get_contents('https://api.telegram.org/bot356049721:<TELEGRAM_BOT_TOKEN>/sendMessage?chat_id=<TELEGRAM_CHAT_ID>&text=НОВЫЙ_ИГРОК_СТРАНА['.$line654['token3'].']');
    $rev=$line654['rev'];
}

if ($rev>0)
{
    $rev=$rev+0.3;
}else
{
    $rev=0.3;
}




   $conn->query($sql);


    $sql = "UPDATE `push`.`click` SET `lead4` = '1',`rev`='$rev' WHERE `click`.`id` = '$click_id';";
//$sql = "INSERT INTO your_table_name (game_id, event) VALUES ('$game_id', '$event')";
    $conn->query($sql);

$conn->close();
?>