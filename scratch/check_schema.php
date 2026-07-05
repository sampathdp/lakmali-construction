<?php
require 'config/config.php';
require 'classes/Database.php';

$db = new Database();

$stmt = $db->prepareSelect("DESCRIBE permissions");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

$stmt = $db->prepareSelect("DESCRIBE pages");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
?>
