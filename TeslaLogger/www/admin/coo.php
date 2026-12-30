<?php
//Initialize
require_once "language.php";
require_once "db.php";
session_start();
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

if(isset($_POST['IdToRemove']) && filter_var($_POST['IdToRemove'], FILTER_VALIDATE_INT) !== false)
{
    $stmt = $mysqli->prepare('DELETE FROM extracosts WHERE id = ?');
    $stmt->bind_param("i", $_POST['IdToRemove']);
    $stmt->execute();
    $stmt->close();
    header('Location: coo.php', true, 303);
    exit();
}

if(isset($_POST['NewStartDate']) && isset($_POST['NewEndDate']) && isset($_POST['NewDescription']) && isset($_POST['NewAmount']))
{
    $dbCost = round((float)$_POST['NewAmount'] * 100);
    $stmt = $mysqli->prepare('INSERT INTO extracosts (StartDate, EndDate, Description, Cost, CarID) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param("sssii", $_POST['NewStartDate'], $_POST['NewEndDate'], $_POST['NewDescription'], $dbCost, $carid);
    $stmt->execute();
    $stmt->close();
    header('Location: coo.php', true, 303);
    exit();
}

// Miles Since Purchase
$stmt = $mysqli->prepare('select (max(EndKm) - min(StartKm)) / 1.609344 as TotalMiles from trip where CarID = ?');
$stmt->bind_param("i", $carid);
$stmt->execute();
$result = $stmt->get_result();
$TotalMiles = $result->fetch_column();
$result->free();
$stmt->close();

// Get Charging Costs
$stmt = $mysqli->prepare('select sum(cost_total), UNIX_TIMESTAMP(min(StartDate)) as StartDate, UNIX_TIMESTAMP(max(EndDate)) as EndDate from chargingstate where CarID = ?');
$stmt->bind_param("i", $carid);
$stmt->execute();
$result = $stmt->get_result();
$charging_stats = $result->fetch_assoc();
$result->free();
$stmt->close();

// Get Additional Costs from DB
$stmt = $mysqli->prepare('select id, UNIX_TIMESTAMP(StartDate) as StartDate, UNIX_TIMESTAMP(EndDate) as EndDate, Description, Cost / 100 as Cost from extracosts where CarID = ?');
$stmt->bind_param("i", $carid);
$stmt->execute();
$result = $stmt->get_result();
$extra_costs = $result->fetch_all(MYSQLI_ASSOC);
$result->free();
$stmt->close();

$total = $toDate = $charging_stats["sum(cost_total)"];
$now = time();
foreach ($extra_costs as $row)
{
    $totalDuration = $row["EndDate"] - $row["StartDate"];
    $elapsedDuration = $now - $row["StartDate"];
    
    $total += $row["Cost"];
    
    if ($now > $row["EndDate"]) $toDate += $row["Cost"];
    else if ($now > $row["StartDate"])
    {
        $toDate += $row["Cost"] * ($elapsedDuration / $totalDuration);
    }
}

$CostPerMile = $toDate/$TotalMiles;
?>

<!DOCTYPE html>
<html lang="<?php echo $json_data["Language"]; ?>">
    <head>
    <?php PageHeader("Cost of Ownership"); ?>
    <style>
        .summaryTable {
          border-collapse: collapse;
        }
        
        .costs-content {
            margin-left: 20px;
            margin-right: 20px;
        }
        
        .summaryTable th:nth-child(4), table td:nth-child(4) {
            text-align: right;
        }
        
        .statsTable td {
            padding-right: 8px;
        }

        .summaryTable tr:last-child td:empty {
          border: none;
        }
        
        .summaryTable button {
            vertical-align: middle;
        }
        
        .removeButton {
            background-color: #aa0000;
        }
        
        .removeButton:hover {
            background-color: #bb0000;
        }
        
        .removeButton:active {
            background-color: #cc0000;
        }
        
        .summaryTable input[type="number"], .summaryTable input[type="text"] {
            width: 100%;
        }
        
        .tableHolder {
            max-width: calc(100vw - 48px);
            overflow-x: auto;
        }
        
        .removeButton::after {
            content: "-";
        }
        
        .addButton::after {
            content: "+";
        }
        
        @media (min-width: 768px) {
            .summaryTable th, .summaryTable td {
                border: 1px solid #000000;
                padding: 8px;
            }
        }
        
        @media (max-width: 768px) {
            input[type="range"] {
                width: 100%;
            }
            
            table {
                width: 100%;
                font-size: 10pt;
            }
            
            thead {
                display: none;
            }
            
            tbody {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
                gap: 1rem;
            }
            
            tbody tr {
                display: block;
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                padding: 1rem;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            }
            
            tbody td {
                display: flex;
                justify-content: space-between;
                padding: 0.5rem 0;
                border-bottom: 1px solid #f1f5f9;
                text-align: right;
            }
            
            tbody td:last-child {
                border-bottom: none;
            }
            
            tbody td::before {
              content: attr(data-label);
              font-weight: 600;
              color: #64748b;
              padding-right: 10px;
            }
            
            .tableHolder {
                max-width: none;
                overflow-x: visible;
            }
            
            .removeButton::after {
                content: "Remove";
            }
            
            .addButton::after {
                content: "Add";
            }
        }
    </style>
    <script>
        function removeEntry(entryId)
        {
            if(!confirm("Are you sure you want delete this entry?")) return;
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = "coo.php";
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'IdToRemove';
            input.value = entryId;
            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
        }
        
        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('mpgInput').addEventListener('input', (event) => {
                document.getElementById('efficencyDisplay').innerHTML = event.target.value;
                document.getElementById('gasPrice').innerHTML = "$" + (<?php echo $CostPerMile; ?> * event.target.value).toFixed(2) + "/gal";
            });
        });
    </script>
    </head>
    <body>
        <?php 
        include "menu.php";
        menu("Cost of Ownership");
        ?>
        <div class='tl-content'>
            <div class='costs-content'>
                <h3>Summary of costs</h3>
                <p>
                    Tracks EV-related data - taxes gas cars do not pay, charging, and related costs. General service is not listed here.
                </p>
                <div class='tableHolder'>
                    <table class='summaryTable'>
                        <thead>
                            <tr>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th style='width: 400px;'>Description</th>
                                <th>Amount</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style='font-style: oblique;'>
                                <td data-label="Start Date"><?php echo date('Y-m-d', $charging_stats['StartDate']); ?></td>
                                <td data-label="End Date"><?php echo date('Y-m-d', $charging_stats['EndDate']); ?></td>
                                <td data-label="Description">Tracked Charging</td>
                                <td data-label="Amount">$<?php echo number_format($charging_stats["sum(cost_total)"], 2); ?></td>
                                <td></td>
                            </tr>
                            <?php foreach ($extra_costs as $row): ?>
                            <tr>
                                <td data-label="Start Date"><?php echo date('Y-m-d', $row["StartDate"]); ?></td>
                                <td data-label="End Date"><?php echo date('Y-m-d', $row["EndDate"]); ?></td>
                                <td data-label="Description"><?php echo $row["Description"]; ?></td>
                                <td data-label="Amount">$<?php echo number_format($row["Cost"], 2); ?></td>
                                <td>
                                    <button onclick='removeEntry(<?php echo $row["id"]; ?>)' class='removeButton'></button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <tr>
                                <form method="POST" action="coo.php">
                                    <td data-label="Start Date"><input type='date' name='NewStartDate' required /></td>
                                    <td data-label="End Date"><input type='date' name='NewEndDate' required /></td>
                                    <td data-label="Description"><input type='text' name='NewDescription' required /></td>
                                    <td data-label="Amount"><input type='number' name='NewAmount' min="0.00" step="0.01" placeholder="0.00" required /></td>
                                    <td><button type="submit" class='addButton'></button></td>
                                </form>
                            </tr>
                            <tr>
                                <td></td>
                                <td></td>
                                <td><b>Total</b></td>
                                <td>$<?php echo number_format($total, 2); ?></td>
                                <td></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <h3>Statistics</h3>
                <table class='statsTable'>
                    <tr>
                        <td>Miles Driven since Purchase:</td>
                        <td><?php echo number_format($TotalMiles); ?></td>
                    </tr>
                    <tr>
                        <td>Cost To Date</td>
                        <td>$<?php echo number_format($toDate, 2); ?></td>
                    </tr>
                    <tr>
                        <td>Cost/mi</td>
                        <td>$<?php echo number_format($CostPerMile, 5); ?></td>
                    </tr>
                </table>
                
                <h3>Gas Comparison</h3>
                <p style='margin-bottom: 10px;'>For a gas car to be cheaper at <b id='efficencyDisplay'>30</b> MPG, gas would need to cost less than <b id='gasPrice'>$<?php echo number_format($CostPerMile * 30, 2); ?>/gal</b>.</p>
                Efficency: <input type='range' min=3 max=80 step=1 value=30 id='mpgInput' style='vertical-align: middle;' /><br /><br />
            </div>
        </div>
    </body>
</html>