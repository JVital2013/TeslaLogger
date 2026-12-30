<!DOCTYPE html>
<?php
require_once("language.php");
require_once("tools.php");

// Find Journey Dasboard ID
$DashboardIndex = 0;
$JourneyIndex = -1;
$TimelineIndex = -1;
$LadestatistikIndex = -1;
$TripIndex = -1;
foreach(explode("\r\n", file_get_contents("/tmp/dashboardlinks.txt")) as $dashboardLine)
{
    $lineContents = explode("|", $dashboardLine);
    if ($lineContents[0] == get_text("Journey")) $JourneyIndex = $DashboardIndex;
    if ($lineContents[0] == get_text("Timeline Plugin")) $TimelineIndex = $DashboardIndex;
    if ($lineContents[0] == get_text("Ladestatistik")) $LadestatistikIndex = $DashboardIndex;
    if ($lineContents[0] == get_text("Trip")) $TripIndex = $DashboardIndex;
    $DashboardIndex++;
}

if($JourneyIndex == -1)         die("Unable to locate journey dashboard");
if($TimelineIndex == -1)        die("Unable to locate timeline plugin dashboard");
if($LadestatistikIndex == -1)   die("Unable to locate charging statistics dashboard");
if($TripIndex == -1)            die("Unable to locate trip dashboard");

?>
<html lang="<?php echo $json_data["Language"]; ?>">
  <head>
    <?php PageHeader("Journeys"); ?>
	<script src="static/jquery/datatables/1.13.4/datatables.min.js"></script>
	<link rel='stylesheet' href="static/jquery/datatables/1.13.4/datatables.min.css">
    <style>
        input.newJourney {
            width: 300px;
        }
        
        select.newJourney {
            width: 500px;
        }
        
        .tl-content {
            max-width: 1260px;
        }
        
        .journeys-content {
            margin-left: 20px;
            margin-right: 20px;
        }
        
        .dataTables_wrapper .dataTables_filter {
            margin-top: 0;
        }
        
        .dataTables_wrapper .dataTables_length {
            float: left;
            text-align: left;
        }
        
        .dataTables_wrapper .dataTables_filter {
            float: right;
            text-align: right;
        }
        
        @media (max-width: 1280px) {
            input.newJourney {
                width: 100%;
            }
            select.newJourney {
                width: 100%;
            }
            #myDT {
                width: 100% !important;
                padding-top: 20px;
            }
            
            #myDT thead {
                display: none;
            }
            
            #myDT tbody {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
                gap: 1rem;
            }
            
            #myDT tbody tr {
                display: block;
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                padding: 1rem;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            }
            
            #myDT tbody td {
                display: flex;
                justify-content: space-between;
                padding: 0.5rem 0;
                border-bottom: 1px solid #f1f5f9;
                text-align: right;
            }
            
            #myDT tbody td:last-child {
                border-bottom: none;
            }
            
            #myDT tbody td::before {
              content: attr(data-label);
              font-weight: 600;
              color: #64748b;
              padding-right: 10px;
            }
            
            table.dataTable.no-footer {
                border-bottom: none;
            }
        }
    </style>

    <script>
        function escapeHtml(unsafe)
        {
            var el = document.createElement("div");
            el.innerText = el.textContent = unsafe;
            s = el.innerHTML;
            return s;
        }

        <?php
        if (isset($_REQUEST["carid"]))
            echo("var carid=".$_REQUEST["carid"].";\n");
        else
            echo("var carid=-1;\n");
        ?>

        $(document).ready(function(){
            var loc;
            if (navigator.languages != undefined) loc = navigator.languages[0];
                else loc = navigator.language;
            var d = {
                        load: "1",
                        carid: carid
                    };
            var url = "journeys/list";

            var dt = $("#myDT").DataTable({
                "language": {
                    "lengthMenu": "<?php t("Per page: _MENU_"); ?>",
                    "zeroRecords": "<?php t("Nothing found"); ?>",
                    "info": "<?php t("Showing _START_ to _END_ of _TOTAL_ entries"); ?>",
                    "infoEmpty": "<?php t("No records available"); ?>",
                    "infoFiltered": "<?php t("(filtered from _MAX_ total records)"); ?>",
                    "search": "<?php t("Search"); ?>",
                    paginate: {
                        first: "<?php t("First"); ?>",
                        last: "<?php t("Last"); ?>",
                        next: "<?php t("Next"); ?>",
                        previous: "<?php t("Previous"); ?>"
                    }
                },
                "order": [[3, "desc"]],
                "pageLength": 25,
                "columns": [
                    {
                        data: "Id",
                        render: function(data, type, row, meta){
                            if(type === 'display'){
                                return GetGrafanaLink(row, <?php echo $TimelineIndex; ?>, row["Id"], "");
                            }

                            return row["Id"];
                        },
                        createdCell: function (td) {
                            $(td).attr('data-label', "ID");
                        }
                    },
                    {
                        data: "name",
                        render: function(data, type, row, meta){
                            if(type === 'display'){
                                return GetGrafanaLink(row,<?php echo $JourneyIndex; ?>, row["name"], "&var-Charger=ON");
                            }

                            return row["name"];
                        },
                        createdCell: function (td) {
                            $(td).attr('data-label', "Journey");
                        }
                    },
                    {
                        data: "Start_address",
                        createdCell: function (td) {
                            $(td).attr('data-label', "Start Address");
                        }
                    },
                    {
                        data: "StartDate",
                        render: function(data, type, row, meta){
                            if(type === 'display'){
                                var sdd = new Date(row["StartDate"]);
                                return sdd.toLocaleTimeString(loc,{ day: '2-digit', month: '2-digit', year: 'numeric' });
                            }
                            else if (type === 'sort')
                            {
                                return new Date(row["StartDate"]).getTime();
                            }

                            return "";
                        },
                        createdCell: function (td) {
                            $(td).attr('data-label', "Start Date");
                        }
                    },

                    {
                        data: "End_address",
                        createdCell: function (td) {
                            $(td).attr('data-label', "End Address");
                        }
                    },

                    {
                        data: "EndDate",
                        render: function(data, type, row, meta){
                            if(type === 'display'){
                                var sdd = new Date(row["EndDate"]);
                                return sdd.toLocaleTimeString(loc,{ day: '2-digit', month: '2-digit', year: 'numeric' });
                            }
                            else if (type === 'sort')
                            {
                                return new Date(row["EndDate"]).getTime();
                            }
                            return "";
                        },
                        createdCell: function (td) {
                            $(td).attr('data-label', "End Date");
                        }
                    },
                    {
                        data: 'consumption_kwh',
                        className: 'dt-right',
                        render: function(data, type, row, meta){
                            if(type === 'display' || type === 'sort'){
                                var distance = row["distance"];
                                var consumption_kwh = row["consumption_kwh"];
                                var avg_consumption = consumption_kwh / distance;

                                if ("<?= $LengthUnit ?>" == "mile")
                                    avg_consumption *= 1609.344;
                                else
                                    avg_consumption *= 100;

                                return type === "display" || type === "filter" ? avg_consumption.toLocaleString(loc,{maximumFractionDigits:1, minimumFractionDigits: 1}) : avg_consumption;
                            }
                            return row["charged_kwh"];
                        },
                        createdCell: function (td) {
                            $(td).attr('data-label', "Efficency Wh/mi");
                        }
                    },

                    {
                        data: "consumption_kwh",
                        className: 'dt-right',
                        render: function(data, type, row, meta){
                            if (data == null) {
                                data = 0;
                            }
                            if ((isNaN(data)) || (data === "")) {
                                data = 0;
                            }
                            if (typeof(data) === "number") {
                                var output = data.toLocaleString(loc,{maximumFractionDigits:1, minimumFractionDigits: 1});
                                return type === "display" || type === "filter" ? output : data;
                            }
                            return "";
                        },
                        createdCell: function (td) {
                            $(td).attr('data-label', "Consumed kWh");
                        }
                    },

                    {
                        data: "charged_kwh",
                        className: 'dt-right',
                        render: function(data, type, row, meta){
                            if (data == null) {
                                data = 0;
                            }
                            if ((isNaN(data)) || (data === "")) {
                                data = 0;
                            }
                            if (typeof(data) === "number") {
                                var output = data.toLocaleString(loc,{maximumFractionDigits:1, minimumFractionDigits: 1});
                                if(type === 'display'){
                                    output = GetGrafanaLink(row, <?php echo $LadestatistikIndex; ?>, output, "")
                                    return type === "display" || type === "filter" ? output : data;
                                }
                            }
                            return type === "display" || type === "filter" ? data : data;
                        },
                        createdCell: function (td) {
                            $(td).attr('data-label', "Charged kWh");
                        }
                    },

                    {
                        data: 'drive_duration_minutes',
                        className: 'dt-right',
                        render: function(data, type, row, meta){
                            if(type === 'display'){
                                var MINUTES = row["drive_duration_minutes"];
                                return minutesToHHMM(MINUTES);
                            }
                            else if (type === 'sort')
                            {
                                return row["drive_duration_minutes"];
                            }

                            return "";
                        },
                        createdCell: function (td) {
                            $(td).attr('data-label', "Drive Time");
                        }
                    },

                    {
                        data: 'charge_duration_minutes',
                        className: 'dt-right',
                        render: function(data, type, row, meta){
                            if(type === 'display'){
                                var MINUTES = row["charge_duration_minutes"];
                                return minutesToHHMM(MINUTES);
                            }
                            else if (type === 'sort')
                            {
                                return row["charge_duration_minutes"];
                            }

                            return "";
                        },
                        createdCell: function (td) {
                            $(td).attr('data-label', "Charge Time");
                        }
                    },

                    {
                        data: 'distance',
                        className: 'dt-right',
                        render: function(data, type, row, meta){
                            var distance = row["distance"] / <?= $LengthFactor ?>;
                            var output = distance.toLocaleString(loc,{maximumFractionDigits:1, minimumFractionDigits: 1});

                            if (type === 'display'){
                                output = GetGrafanaLink(row, <?php echo $TripIndex; ?>, output, "");
                                return type === "display" || type === "filter" ? output : distance;
                            }
                            else if (type === 'sort')
                                return type === "display" || type === "filter" ? output : distance;

                            return "";
                        },
                        createdCell: function (td) {
                            $(td).attr('data-label', "Distance (mi)");
                        }
                    },

                    {
                        data: "cost_total",
                        className: 'dt-right',
                        render: function(data, type, row, meta){
                            if (data == null) {
                                data = 0;
                            }
                            if ((isNaN(data)) || (data === "")) {
                                data = 0;
                            }
                            if (typeof(data) === "number") {
                                var output = "$" + data.toLocaleString(loc,{maximumFractionDigits:2, minimumFractionDigits: 2});
                                return output;
                            }
                            return "";
                        },
                        createdCell: function (td) {
                            $(td).attr('data-label', "Charging Cost");
                        }
                    },

                    {
                        data: "CO2kg",
                        className: 'dt-right',
                        render: function(data, type, row, meta){
                            if (data == null) {
                                data = 0;
                            }
                            if ((isNaN(data)) || (data === "")) {
                                data = 0;
                            }
                            if (typeof(data) === "number") {
                                var output = data.toLocaleString(loc,{maximumFractionDigits:1, minimumFractionDigits: 1});
                                return output;
                            }
                            return "";
                        },
                        createdCell: function (td) {
                            $(td).attr('data-label', "CO₂ [kg]");
                        }
                    },

                    { "render": function(data, type, row, meta){
                        if(type === 'display'){
                            return "<a href='javascript:delJourney("+row["Id"] +",\""+row["name"] + "\")'><?php t('Delete'); ?></a>";
                        }
                        return "";
                    }}
                ],
                "ajax":
                {
                    "url": "teslaloggerstream.php",
                    "type": "POST",
                    "data": {url: url, data: JSON.stringify(d)}
                }
            });

            var url = "journeys/create/start";
            var d = {
                        carid: carid
                    };
            var jqxhr = $.post("teslaloggerstream.php", {url: url, data: JSON.stringify(d)}).always(function (data) {
                $("#start").empty();
                var json = JSON.parse(data);
                var dDate;
                var sLocation;
                $.each(json, function(){
                    if (this.Value=="Please Select") {
                        sValue = "<?php t("Please select"); ?>";
                    } else {
                        dDate = new Date(this.Value.substring(0,this.Value.search(" - ")));
                        sLocation = this.Value.slice(this.Value.search(" - ")+3);
                        sValue = dDate.toLocaleTimeString(loc,{ day: '2-digit', month: '2-digit', year: 'numeric' }) + " - " + sLocation;
                    }
                    $("#start").append('<option value="'+ this.Key +'">'+ sValue +'</option>');
                });
            });

            $('#start').on('change', function()
            {
                $("#end").empty();
                $("#end").append('<option><?php t("Please wait"); ?></option>');

                var d = {
                        carid: carid,
                        StartPosID: this.value
                    };
                var url = "journeys/create/end";
                $.post("teslaloggerstream.php", {url: url, data: JSON.stringify(d)}).always(function (data) {
                    $("#end").empty();
                    var json = JSON.parse(data);
                    var sValue;
                    $.each(json, function(){
                        if (this.Value=="Please Select") {
                            sValue = "<?php t("Please select"); ?>";
                        } else {
                            dDate = new Date(this.Value.substring(0,this.Value.search(" - ")));
                            sLocation = this.Value.slice(this.Value.search(" - ")+3);
                            sValue = dDate.toLocaleTimeString(loc,{ day: '2-digit', month: '2-digit', year: 'numeric' }) + " - " + sLocation;
                        }
                        $("#end").append('<option value="'+ this.Key +'">'+ sValue +'</option>');
                    });
                });
            });

            $("#btnSave").click(function() {
                if ($("#name").val().length == 0)
                {
                    alert("<?php t('Journey name missing!'); ?>");
                    return;
                }
                else if ($("#start").val() == "")
                {
                    alert("<?php t('Please select start point!'); ?>");
                    return;
                }
                else if ($("#end").val() == "")
                {
                    alert("<?php t('Please select end point!'); ?>");
                    return;
                }

                var d = {
                        CarID: carid,
                        StartPosID: $("#start").val(),
                        EndPosID: $("#end").val(),
                        name: $("#name").val()
                    };
                var url = "journeys/create/create";
                $.post("teslaloggerstream.php", {url: url, data: JSON.stringify(d)}).always(function (data) {
                    location.reload();
                });
            });
        });

        function delJourney(id,name)
        {
            var text = "<?php t('DelJourney'); ?>";
            text = text.replace("{id}",id + " (" + name + ")");
            if (confirm(text))
            {
                var url = "journeys/delete/delete";
                var d = {
                            load: "1",
                            id: id
                        };
                var jqxhr = $.post("teslaloggerstream.php", {url: url, data: JSON.stringify(d)}).always(function (data) {
                    location.reload();
                });
            }
        }

        function minutesToHHMM(MINUTES)
        {
            var m = MINUTES % 60;
            var h = (MINUTES-m)/60;
            var HHMM = h.toString() + ":" + (m<10?"0":"") + m.toString();
            return HHMM;
        }

        function GetGrafanaLink(row, uid, text, parameters)
        {
            var start = new Date(row["StartDate"]);
            var ustart = start.getTime();

            var end = new Date(row["EndDate"]);
            var uend = end.getTime();
            var temp = "<a href='";
            temp += "grafana.php?dashboardid=" + uid + "&from=";
            temp += ustart +"&to="+ uend + parameters+ "'>";
            temp += escapeHtml(text);
            temp += "</a>";

            return temp;
        }
    </script>
    </head>
    <body>
<div>
<?php
	include "menu.php";
	menu("Journeys");
?>
<div class='tl-content'>
    <div class='journeys-content'>
        <h1><?php t("Journeys"); ?></h1>
        <p><?php t("TextJourneys"); ?></p>
        <table id="myDT" style='font-size: 10pt;'>
            <thead>
                <tr>
                    <th><?php t("ID"); ?></th>
                    <th><?php t("Journey"); ?></th>
                    <th><?php t("Start address"); ?></th>
                    <th><?php t("Start"); ?></th>
                    <th><?php t("Target address"); ?></th>
                    <th><?php t("End"); ?></th>
                    <th><?php t("Ø Consumption"); ?> <?php if ($LengthUnit == "mile") t("Wh/mi"); else t("kWh"); ?></th>
                    <th><?php t("Consumed kWh"); ?></th>
                    <th><?php t("Charged kWh"); ?></th>
                    <th><?php t("Drive time [h]"); ?></th>
                    <th><?php t("Charge time [h]"); ?></th>
                    <th><?php if ($LengthUnit == "mile") t("Distance [mi]"); else t("Distance [km]"); ?></th>
                    <th><?php t("Charging costs"); ?></th>
                    <th><?php echo str_replace("CO2","CO<sub>2</sub>",get_text("CO2 [kg]")); ?></th>
                    <th></th>
                </tr>
            </thead>
        </table>

        <h2><?php t("New Journey"); ?></h2>
        <table>
            <tr><td><?php t("Journey name"); ?>:&nbsp;</td><td><input class="newJourney" id="name"></td></tr>
            <tr><td><?php t("Start"); ?>: </td><td><select class="newJourney" id="start"><option><?php t("Please wait"); ?></option></select></td></tr>
            <tr><td><?php t("End"); ?>: </td><td><select class="newJourney" id="end"><option><?php t("Please select start first"); ?></option></select></td></tr>
            <tr><td></td><td><button id="btnSave"><?php t("Save"); ?></button></td></tr>
        </table>
    </div>
</div>
</div>
</body>
</html>
