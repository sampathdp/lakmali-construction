<?php
require 'config/config.php';
require 'classes/Database.php';

$db = new Database();

// Make Dashboard independent
$db->prepareExecute("UPDATE pages SET page_category = 'Dashboard', display_order = 1 WHERE page_name = 'Dashboard'");

// Organize Construction
$db->prepareExecute("UPDATE pages SET display_order = 1 WHERE page_name = 'Projects'");
$db->prepareExecute("UPDATE pages SET display_order = 2 WHERE page_name = 'Incomes'");
$db->prepareExecute("UPDATE pages SET display_order = 3 WHERE page_name = 'Expenses'");
$db->prepareExecute("UPDATE pages SET display_order = 4 WHERE page_name = 'Salaries'");
$db->prepareExecute("UPDATE pages SET display_order = 5 WHERE page_name = 'Suppliers'");
$db->prepareExecute("UPDATE pages SET display_order = 6 WHERE page_name = 'Employees'");
$db->prepareExecute("UPDATE pages SET display_order = 7 WHERE page_name = 'Reports'");

// Organize System Admin
$db->prepareExecute("UPDATE pages SET display_order = 1 WHERE page_name = 'Company Profile'");
$db->prepareExecute("UPDATE pages SET display_order = 2 WHERE page_name = 'Branch'");
$db->prepareExecute("UPDATE pages SET display_order = 3 WHERE page_name = 'Expense Categories'");
$db->prepareExecute("UPDATE pages SET display_order = 4 WHERE page_name = 'Users'");
$db->prepareExecute("UPDATE pages SET display_order = 5 WHERE page_name = 'Roles'");
$db->prepareExecute("UPDATE pages SET display_order = 6 WHERE page_name = 'Permissions'");
$db->prepareExecute("UPDATE pages SET display_order = 7 WHERE page_name = 'Pages'");
$db->prepareExecute("UPDATE pages SET display_order = 8 WHERE page_name = 'User Permissions'");

echo "Sidebar organized successfully.\n";
?>
