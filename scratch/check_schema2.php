<?php
require 'config/config.php';
require 'classes/Database.php';

$db = new Database();

$stmt = $db->prepareSelect("DESCRIBE user_permissions");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

?>
