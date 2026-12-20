<!DOCTYPE html>
<?php
require_once("language.php");
require_once("tools.php");
session_start();
global $display_name;
$carid = GetDefaultCarId();
if (isset($_REQUEST["carid"]))
{
	$_SESSION["carid"] = intval($_REQUEST["carid"]);
	$carid = intval($_REQUEST["carid"]);
}
else
{
	$_SESSION["carid"] = $carid;
}
?>
<html lang="<?php echo $json_data["Language"]; ?>">
  <head>
    <?php PageHeader("CarNameTitle"); ?>
</head>
<body>
	<?php
    include "menu.php";
    menu("Credentials");

    $current_carid = $_SESSION["carid"];
    if (!isset($current_carid))
        $current_carid = 1;

    $carinfo = file_get_contents(GetTeslaloggerURL("carname/$current_carid/info"),0, stream_context_create(["http"=>["timeout"=>2]]));
    $jcarinfo = json_decode($carinfo);
    $car_name = $jcarinfo->{"car_name"};

    echo("<!-- Response of carname/$current_carid/info:\n");
    var_dump($abrpinfo);
    echo ("-->\n");
?>

<script>
    function Save()
    {
        var j = {
            "car_name" : $("#car_name").val()
        };

        var jsonstring = JSON.stringify(j);

        var url = "carname/<?= $current_carid ?>/set";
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
<h1><?php t("CarNameTitle"); ?></h1>
<?php t("TextCarName"); ?>
</div>
<table>
<tr>
	<td><?php t("CarName"); ?>:</td><td><input id="car_name" size="40" value="<?= $car_name ?>"/></td>
</tr>
<h5><?php t("RebootAfterSave"); ?><h5>
<tr>
	<td></td><td><button onClick="javascript:Save();"><?php t("Save"); ?></button></td>
</tr>
</body>
</html>