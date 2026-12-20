<!DOCTYPE html>
<?php
require_once("language.php");
require_once("tools.php");
session_start();
global $display_name;
$carid = GetDefaultCarId();
if (isset($_REQUEST["carid"]))
{
	$_SESSION["carid"] = $_REQUEST["carid"];
	$carid = $_REQUEST["carid"];
}
else
{
	$_SESSION["carid"] = $carid;
}
?>
<html lang="<?php echo $json_data["Language"]; ?>">
  <head>
    <?php PageHeader("SuperChargeBingo"); ?>
    </head>
  	<body>
	
	<?php 
    include "menu.php";
    echo(menu("SuperChargeBingo"));

    $current_carid = $_SESSION["carid"];
    if (!isset($current_carid))
        $current_carid = 1;

    $sucbingoinfo = file_get_contents(GetTeslaloggerURL("sucbingo/$current_carid/info"),0, stream_context_create(["http"=>["timeout"=>2]]));
    $jsucbingo = json_decode($sucbingoinfo);
    $sucBingo_user = $jsucbingo->{"sucBingo_user"};
    $sucBingo_apiKey = $jsucbingo->{"sucBingo_apiKey"};

    echo("<!-- Response of sucbingo/$current_carid/info:\n"); 
    var_dump($sucbingoinfo);
    echo ("-->\n");
?>

<script>
    function Save()
    {
        var j = {
            "sucBingo_user" : $("#user").val(),
            "sucBingo_apiKey" : $("#apikey").val()
        };

        var jsonstring = JSON.stringify(j);

        var url = "sucbingo/<?= $current_carid ?>/set";
        console.log("url: " + url);
        var jqxhr = $.post("teslaloggerstream.php", {url: url, data: jsonstring}).always(function (r) {
            console.log("Response of:"+ url + ":" + r);

            alert(r);
            
            if (r === "OK")
                location.href = document.referrer;
        });
    }

    $( function() {	 
        
    });
</script>

<div id="content" class='tl-content'>
<h1><?php t("SuperChargeBingo"); ?></h1>
<?php t("SuperChargeBingoComment"); ?>
</div>
<h1><?php t("Setup"); ?></h1>
<ul>
    <li><a href="https://supercharge.bingo/#/register?pk_campaign=integration&pk_kwd=teslalogger" target="_blank"><?php t("Create a SuperChargeBingo account"); ?></a></li>
	<li><?php t("Create API key (must be secure)"); ?></li>
	<li><?php t("Copy Username and API key and insert it in TeslaLogger"); ?></li>
	<li><?php t("Save and restart TeslaLogger"); ?></li>
</ul>
<h1><?php t("Settings"); ?></h1>
<table>
<tr>
    <td><?php t("Username"); ?>: </td><td><input id="user" size="40" value="<?= $sucBingo_user ?>"/></td>
</tr>
<tr>
    <td><?php t("API key"); ?>: </td><td><input id="apikey" size="100" value="<?= $sucBingo_apiKey ?>"/></td>
</tr>
<tr>    
    <td></td><td><button onClick="javascript:Save();"><?php t("Save"); ?></button></td>
</tr>
