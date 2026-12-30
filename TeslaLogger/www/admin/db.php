<?php
require_once "tools.php";

if (isDocker()) $mysqlhost="database";
else $mysqlhost="localhost";
$mysqluser="root"; 
$mysqlpwd="teslalogger"; 
$mysqldb="teslalogger"; 

try
{
    $mysqli=new mysqli($mysqlhost, $mysqluser, $mysqlpwd, $mysqldb);
}
catch (Exception $e)
{
    printf("Connect failed: %s\n", $e->getMessage());
    exit();
}
if (mysqli_connect_errno())
{
    printf("Connect failed: %s\n", mysqli_connect_error());
    exit();
}
?>