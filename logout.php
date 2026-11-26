<?
setcookie("log", "", time() - 3600*24*30*12, "/");
setcookie("pass", "", time() - 3600*24*30*12, "/",null,null,true); 
header("Location: login.php"); exit();
?>