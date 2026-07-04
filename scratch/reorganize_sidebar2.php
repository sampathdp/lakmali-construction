<?php
require 'config/config.php';
require 'classes/Database.php';

$db = new Database();

// Update Categories
$db->prepareExecute("UPDATE pages SET page_category = 'Project' WHERE page_name IN ('Projects', 'Suppliers')");
$db->prepareExecute("UPDATE pages SET page_category = 'Exp' WHERE page_name IN ('Incomes', 'Expenses', 'Salaries')");
$db->prepareExecute("UPDATE pages SET page_category = 'Employee' WHERE page_name = 'Employees'");
$db->prepareExecute("UPDATE pages SET page_category = 'Report' WHERE page_name = 'Reports'");
$db->prepareExecute("UPDATE pages SET page_category = 'System' WHERE page_category = 'System Admin'");

// Update order within categories
$db->prepareExecute("UPDATE pages SET display_order = 1 WHERE page_name = 'Projects'");
$db->prepareExecute("UPDATE pages SET display_order = 2 WHERE page_name = 'Suppliers'");

echo "Categories updated in DB.\n";
?>
