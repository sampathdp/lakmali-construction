<?php
require 'config/config.php';
require 'classes/Database.php';

$db = new Database();
$db->prepareExecute("UPDATE pages SET icon = 'fas fa-calendar-check' WHERE page_name = 'Attendance'");
$db->prepareExecute("UPDATE pages SET icon = 'fas fa-hand-holding-usd' WHERE page_name = 'Advances'");
echo "done";
?>
