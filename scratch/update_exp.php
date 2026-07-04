<?php
require 'config/config.php';
require 'classes/Database.php';

$db = new Database();
$db->prepareExecute("UPDATE pages SET page_category = 'Expenses' WHERE page_category = 'Exp'");
echo 'done';
?>
