<!DOCTYPE html>
<?php
require_once("language.php");
require_once("tools.php");
session_start();
global $display_name;
?>
<html lang="<?php echo $json_data["Language"]; ?>">
  <head>
    <?php PageHeader("KomootSettings"); ?>
</head>
<body>
	
	<?php 
    include "menu.php";
    echo(menu("Komoot"));
    $komoot_carid = -1;
    $komoot_user = "Kommot_User";
    $komoot_passwd = "secretPassword";
    $komoot_displayname = "MyBike";
    $komootinfo = file_get_contents(GetTeslaloggerURL("komoot/listSettings"),0, stream_context_create(["http"=>["timeout"=>2]]));
    // echo("<!-- komootinfo:\n"); 
    // var_dump($komootinfo);
    // echo ("-->\n");
    $jkomoot = json_decode($komootinfo); 
    // echo("<!-- jkomoot:\n"); 
    // var_dump($jkomoot);
    // echo ("-->\n");
    foreach($jkomoot as $item) { 
        // echo("<!-- item:\n"); 
        // var_dump($item);
        // echo ("-->\n");
        $komoot_carid = $item->carid;
        // echo("<!-- komoot_carid:\n"); 
        // var_dump($komoot_carid);
        // echo ("-->\n");
        $komoot_user = str_replace("KOMOOT:", "", $item->user);
        // echo("<!-- komoot_user:\n"); 
        // var_dump($komoot_user);
        // echo ("-->\n");
        $komoot_passwd = $item->passwd;
        // echo("<!-- komoot_passwd:\n"); 
        // var_dump($komoot_passwd);
        // echo ("-->\n");
        $komoot_displayname = $item->displayname;
        // echo("<!-- komoot_displayname:\n"); 
        // var_dump($komoot_displayname);
        // echo ("-->\n");
        break;
        // TODO enable for multiple accounts
    }
    // echo("<!-- Response of komoot/listSettings:\n"); 
    // var_dump($komootinfo);
    // echo ("-->\n");
    ?>

<script>
    function Save()
    {
        // TODO enable for multiple accounts
        var j = [ {
            "komoot_carid" : $("#carid").val(),
            "komoot_user" : $("#user").val(),
            "komoot_passwd" : $("#passwd").val(),
            "komoot_displayname" : $("#bikename").val()
        }];

        var jsonstring = JSON.stringify(j);

        var url = "komoot/saveSettings";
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
<h1><?php t("KomootSettings"); ?></h1>
<?php t("KomootSettingsInfo"); ?>
</div>
<table>
<tr>
    <td><?php t("Username"); ?>: </td><td><input id="user" size="40" value="<?= $komoot_user ?>"/></td>
</tr>
<tr>
    <td>
        <?php t("Password"); ?>: </td><td><input id="passwd" type="password" size="40" value="<?= $komoot_passwd ?>"/>
        <input type="hidden" id="carid" value="<?= $komoot_carid ?>">
    </td>
</tr>
<tr>
    <td><?php t("DisplayName"); ?>: </td><td><input id="bikename" size="40" value="<?= $komoot_displayname ?>"/></td>
</tr>
<tr>    
    <td></td><td><button onClick="javascript:Save();"><?php t("Save"); ?></button></td>
</tr>
</table>
</body>
</html>