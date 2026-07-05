<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Database.php';

try {
    $db = new Database();
    $sql = "CREATE TABLE IF NOT EXISTS `project_sub_orders` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `project_id` int(11) NOT NULL,
        `company_id` int(11) NOT NULL,
        `contractor_name` varchar(255) NOT NULL,
        `order_details` text NOT NULL,
        `amount` decimal(15,2) NOT NULL DEFAULT '0.00',
        `date` date NOT NULL,
        `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `project_id` (`project_id`),
        KEY `company_id` (`company_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    
    $stmt = $db->pdo->prepare($sql);
    $stmt->execute();
    echo "Table project_sub_orders created successfully.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
