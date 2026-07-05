<?php
require 'config/config.php';
require 'classes/Database.php';
$db = new Database();
print_r($db->prepareSelect('SELECT id, name, status FROM employees')->fetchAll(PDO::FETCH_ASSOC));
?>
