<?php
require '../config/database.php';
require '../classes/Database.php';
$db = new Database();
echo "EMPLOYEES:\n";
print_r($db->prepareSelect('DESCRIBE employees')->fetchAll(PDO::FETCH_ASSOC));
echo "\nATTENDANCE:\n";
print_r($db->prepareSelect('DESCRIBE employee_attendance')->fetchAll(PDO::FETCH_ASSOC));
?>
