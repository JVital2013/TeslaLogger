<!DOCTYPE html>
<?php
require("language.php");
?>
<html lang="<?php echo $json_data["Language"]; ?>">
  <head>
    <?php PageHeader("Teslalogger Restore Database"); ?>  </head>
<body>
<?php 
    include "menu.php";
    echo(menu("Restore"));
?>
<div class='tl-content'>
	<h1><?php t("Restore"); ?></h1>
	<p><?php t("TextRestore1"); ?></p>
	<p><?php t("TextRestore2"); ?></p>
	<p><?php t("TextRestore3"); ?></p>
	
<form action="restore_upload.php" method="post" enctype="multipart/form-data">
    <input type="file" name="fileToUpload" id="fileToUpload"><br><br>
    <input type="submit" value="<?php t("Restore"); ?>" name="submit">
</form>
</div>
</body>
</html>