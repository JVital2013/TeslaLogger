<!DOCTYPE html>
<?php
require_once("language.php");
require_once("tools.php");
?>
<html lang="<?php echo $json_data["Language"]; ?>">
  <head>
    <?php PageHeader("Teslalogger Tesla Credentials"); ?>
	<script>
	<?php
	if (isset($_REQUEST["id"]))
        echo("var dbid=".$_REQUEST["id"].";\n");
    else
        echo("var dbid=-1;\n");
	?>
	$(document).ready(function(){
        setTimeout(updateInfo, 1000);

        $("#MFA").on("keydown keyup change", function(){
            var value = $(this).val();
            if (value.length == 6)
            {
                $("#MFA" ).prop( "disabled", true );
                console.log("MFA entered");
                var url = "mfa/"+dbid+"/"+value;
                console.log("url: " + url);
                var jqxhr = $.post("teslaloggerstream.php", {url: url, data: ''}).always(function () {
                    setTimeout(updateInfo, 500);
				});
            }
        });

	});

    function updateInfo()
    {
        var d = {
					id: dbid	
				};

        var jqxhr = $.post("teslaloggerstream.php", {url: "passwortinfo", data: JSON.stringify(d)})
        .done(function(data) {
            $("#info").html(data);
            if (data.includes("Wait for MFA code"))
            {
                $("#mfapanel").show();           
                $("#captchapanel").hide();           
            }
            
            setTimeout(updateInfo, 1000);
        })
        .fail(function(data) {
            $("#info").html("Error");
        });
		
    }

    function btn_ok_click()
    {
        var info = $("#info").text();
        if (info.includes("Everything is OK"))
            window.location.href='index.php';
        else
            window.location.href='password.php';
    }

    function btn_captcha_click()
    {
        $("#captcha" ).prop( "disabled", true );
        var value = $("#captcha").val();
        console.log("captcha entered");
        var url = "captcha/"+dbid+"/"+value;
        console.log("url: " + url);
        var jqxhr = $.post("teslaloggerstream.php", {url: url, data: ''}).always(function () {
            
        });
    }

</script>
</head>
<body>
<?php
include "menu.php";
menu("Credentials");
?>
<div class='tl-content'>
<h1><?php t("Credentials Info"); ?>:</h1>
<div id="captchapanel">
    <h2>Captcha:<h2> <br>
    <img src="teslaloggerstream_svg.php?url=captchapic/<?php
	if (isset($_REQUEST["id"]))
        echo($_REQUEST["id"]);
    else
        echo("-1");
?>" alt=""/>
    <input id="captcha" type="text" /> <button onclick="btn_captcha_click();"><?php t("OK"); ?>
</div>
<div id="mfapanel" style="display: none;">
    <h2>MFA:</h2> 
    <input id="MFA" type="text" autocomplete="new-password" />
</div>
<h1>Info:</h1>
<div id="info" style="overflow: auto; height: 400px; max-width: 1260px;">
</div>
<button onclick="btn_ok_click();" style="float: right;"><?php t("OK"); ?>
</body>
</html>

