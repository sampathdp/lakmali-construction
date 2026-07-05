<?php
require 'config/config.php';
require 'classes/Database.php';
$db = new Database();
$db->prepareExecute("UPDATE employee_advances SET status = 'approved'");
echo "done";
?>
