<?
include ('../include/config.php');
function get_offer_by_id($conn,$id)
{
  $query_ts = 'SELECT * FROM `offer` WHERE id='.$id;
  $result_ts = $conn->query($query_ts);
  if ($result_ts->num_rows > 0) while($line654_ts = $result_ts->fetch_assoc()) 
  {
    return $line654_ts['name'];
  }
}
function get_name_lp_by_id($conn,$id)
{
  $query_ts = 'SELECT * FROM `lp_list` WHERE id='.$id;
  $result_ts = $conn->query($query_ts);
  if ($result_ts->num_rows > 0) while($line654_ts = $result_ts->fetch_assoc()) 
  {
    return $line654_ts['name'];
  }
}
if ($_POST)
{
  var_dump($_POST);
  //offer_id
  $query_camp = 'SELECT * FROM `campaings` WHERE `group_id` = '.$_POST['group_id'];
  $result_camp = $conn->query($query_camp);
  if ($result_camp->num_rows > 0) while($line_camp = $result_camp->fetch_assoc()) 
  {
    echo $line_camp['name'].'<br>';
    $query = 'SELECT * FROM `split_offer` WHERE `camp_id` = '.$line_camp['id'].' ORDER BY `id` DESC';
    $result = $conn->query($query);
    if ($result->num_rows > 0) while($line654 = $result->fetch_assoc()) 
    {
      //echo '<h4>'.get_offer_by_id($conn,$line654['offer_id']).'['.$line654['split_pecent'].'%]</h4>';
      $query2='UPDATE `split_offer` SET `offer_id` = "'.$_POST['offer_id'].'" WHERE `split_offer`.`id` = '.$line654['id'];
      $result2 = $conn->query($query2);
         
    }
  }
  $res3=file_get_contents('http://safephoneway.ru/get_url.php');
}
echo '
<form method="POST">
<table>
<tr>
  <td>param</td>
  <td>value</td>
</tr>
';
echo '
<tr>
<td>
Новый оффер
</td>
<td>
<select name="offer_id">';
$selected='';
$query_ts = 'SELECT * FROM `offer`';
$result_ts = $conn->query($query_ts);
if ($result_ts->num_rows > 0) while($line654_ts = $result_ts->fetch_assoc()) 
{
  
  echo '<option value="'.$line654_ts['id'].'">'.$line654_ts['name'].'</option>';
}
echo '</select>';

echo '</td></tr>';
echo '
<tr>
<td>
Группа автоматизации
</td>
<td>';
echo '<select name="group_id">';
$query_ts = 'SELECT * FROM `group_cmp`';
$result_ts = $conn->query($query_ts);
if ($result_ts->num_rows > 0) while($line654_ts = $result_ts->fetch_assoc()) 
{

  echo '<option value="'.$line654_ts['id'].'">'.$line654_ts['name'].'</option>';
}
echo '</select>';
echo '<button type="submit" class="btn btn-outline-dark btn-sm">UPDATE</button>
    </form>';
?>
