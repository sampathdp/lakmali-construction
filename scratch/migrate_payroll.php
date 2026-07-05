<?php
require 'config/config.php';
require 'classes/Database.php';

$db = new Database();

try {
    // 1. Create employee_attendance
    $sql1 = "CREATE TABLE IF NOT EXISTS `employee_attendance` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `company_id` bigint(20) unsigned NOT NULL,
        `employee_id` int(11) NOT NULL,
        `date` date NOT NULL,
        `status` enum('present', 'half_day', 'absent') NOT NULL DEFAULT 'present',
        `notes` varchar(255) DEFAULT NULL,
        `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `emp_date_unique` (`employee_id`, `date`),
        KEY `idx_company` (`company_id`),
        KEY `idx_date` (`date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    $db->prepareExecute($sql1);

    // 2. Create employee_advances
    $sql2 = "CREATE TABLE IF NOT EXISTS `employee_advances` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `company_id` bigint(20) unsigned NOT NULL,
        `employee_id` int(11) NOT NULL,
        `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
        `date` date NOT NULL,
        `notes` text,
        `status` enum('pending', 'deducted') NOT NULL DEFAULT 'pending',
        `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_emp` (`employee_id`),
        KEY `idx_company` (`company_id`),
        KEY `idx_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    $db->prepareExecute($sql2);

    // 3. Modify salary_payments
    // First, check if columns exist before adding them to avoid errors on re-runs
    $stmt = $db->prepareSelect("SHOW COLUMNS FROM `salary_payments` LIKE 'month'");
    if (empty($stmt->fetchAll())) {
        // Add new payroll tracking columns
        $sql3 = "ALTER TABLE `salary_payments` 
                 ADD COLUMN `month` int(2) DEFAULT NULL AFTER `payment_date`,
                 ADD COLUMN `year` int(4) DEFAULT NULL AFTER `month`,
                 ADD COLUMN `total_days_worked` decimal(5,2) DEFAULT '0.00' AFTER `year`,
                 ADD COLUMN `gross_amount` decimal(12,2) DEFAULT '0.00' AFTER `total_days_worked`,
                 ADD COLUMN `advance_deducted` decimal(12,2) DEFAULT '0.00' AFTER `gross_amount`,
                 ADD COLUMN `net_amount` decimal(12,2) DEFAULT '0.00' AFTER `advance_deducted`;";
        $db->prepareExecute($sql3);

        // Migrate existing 'amount' to 'gross_amount' and 'net_amount' for legacy records
        $sql4 = "UPDATE `salary_payments` SET 
                 `gross_amount` = `amount`,
                 `net_amount` = `amount`";
        $db->prepareExecute($sql4);
    }
    
    // We will leave `project_id` in `salary_payments` for historical records, but we will make it optional/ignore it moving forward.
    
    echo "Migration completed successfully!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
