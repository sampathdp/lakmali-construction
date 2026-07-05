<?php
require 'config/config.php';
require 'classes/Database.php';

$db = new Database();
echo "Advances:\n";
print_r($db->prepareSelect('SELECT * FROM employee_advances')->fetchAll(PDO::FETCH_ASSOC));
echo "\nSalaries:\n";
print_r($db->prepareSelect('SELECT * FROM salary_payments')->fetchAll(PDO::FETCH_ASSOC));
?>
