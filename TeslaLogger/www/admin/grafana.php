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

if (isset($_REQUEST["dashboardid"]))
{
    $dashboardInfo = explode("|", explode("\r\n", file_get_contents("/tmp/dashboardlinks.txt"))[intval($_REQUEST["dashboardid"])]);
}
else
{
    header('Location: index.php');
    exit;
}

// Build grafana URL parameters
$additionalFlags = "";
foreach($_GET as $key => $value)
{
    if(in_array($key, array("dashboardid", "carid", "orgId", "var-Car"))) continue;
    $additionalFlags .= "&$key=$value";
}
?>
<html lang="<?php echo $json_data["Language"]; ?>">
  <head>
    <?php PageHeader($dashboardInfo[0]); ?>
    <style>
    body {
        background: #111217;
    }
    .site-header {
        max-width: 100%;
    }
    .grafana-content {
      display: flex;
      flex-direction: column;
      height: calc(100vh - 48px);
      padding-top: 48px;
    }
    .grafana-container {
      flex: 1;
      width: 100%;
      overflow: hidden;
    }
    .grafana-container iframe {
      width: 100%;
      height: 100%;
      border: none;
      display: block;
    }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const iframe = document.getElementById('grafanaiframe');
            iframe.addEventListener('load', () => {
              iframe.contentWindow.document.addEventListener('click', (e) => {
                const link = e.target.closest('a');
                if (link && link.href && !link.target && !link.pathname.startsWith('/grafana/')) {
                  e.preventDefault();
                  window.location.href = link.href;
                }
              });
            });
        });
    </script>
</head>
<body>
	<?php
    include "menu.php";
    menu($dashboardInfo[0]);
    ?>
    <div class="grafana-content">
        <div class="grafana-container">
            <iframe id='grafanaiframe' src="<?php echo $dashboardInfo[1]; ?>?orgId=1&var-Car=<?php echo $carid; ?>&kiosk=true&hideLogo=true<?php echo $additionalFlags; ?>" frameborder="0"></iframe>
        </div>
    </div>
</body>
</html>