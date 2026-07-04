<?php
require_once 'c:\xampp\htdocs\construction\config\config.php';
require_once 'c:\xampp\htdocs\construction\classes\Includes.php';

$db = new Database();

$queries = [
    "INSERT INTO pages (page_name, page_route, page_category, description, icon, display_order, is_active)
     VALUES ('Incomes', 'views/Income/', 'Construction', 'Manage Incomes', 'fas fa-hand-holding-usd', 6, 1)
     ON DUPLICATE KEY UPDATE icon = 'fas fa-hand-holding-usd', page_category='Construction'",
    
    "SET @page_id = (SELECT id FROM pages WHERE page_route = 'views/Income/')",
    
    "INSERT IGNORE INTO user_permissions (company_id, user_id, page_id, permission_id, is_granted, created_by)
     SELECT 1, 1, @page_id, id, 1, 1 FROM permissions",
     
    "INSERT INTO pages (page_name, page_route, page_category, description, icon, display_order, is_active)
     VALUES ('Expenses', 'views/Expense/', 'Construction', 'Manage Expenses', 'fas fa-money-bill-wave', 7, 1)
     ON DUPLICATE KEY UPDATE icon = 'fas fa-money-bill-wave', page_category='Construction'",
     
    "SET @page_id = (SELECT id FROM pages WHERE page_route = 'views/Expense/')",
    
    "INSERT IGNORE INTO user_permissions (company_id, user_id, page_id, permission_id, is_granted, created_by)
     SELECT 1, 1, @page_id, id, 1, 1 FROM permissions",
     
    "INSERT INTO pages (page_name, page_route, page_category, description, icon, display_order, is_active)
     VALUES ('Salaries', 'views/Salary/', 'Construction', 'Manage Salaries', 'fas fa-money-check-alt', 8, 1)
     ON DUPLICATE KEY UPDATE icon = 'fas fa-money-check-alt', page_category='Construction'",
     
    "SET @page_id = (SELECT id FROM pages WHERE page_route = 'views/Salary/')",
    
    "INSERT IGNORE INTO user_permissions (company_id, user_id, page_id, permission_id, is_granted, created_by)
     SELECT 1, 1, @page_id, id, 1, 1 FROM permissions",
     
    "UPDATE pages SET icon = 'fas fa-brush', page_category='Construction' WHERE page_route = 'views/Project/'",
    "UPDATE pages SET icon = 'fas fa-users', page_category='Construction' WHERE page_route = 'views/Employee/'",
    "UPDATE pages SET icon = 'fas fa-truck-loading', page_category='Construction' WHERE page_route = 'views/Supplier/'",
    "UPDATE pages SET icon = 'fas fa-chart-line', page_category='Construction' WHERE page_route = 'views/Reports/'",
    "UPDATE pages SET icon = 'fas fa-chart-pie', page_category='Construction' WHERE page_route = 'views/Dashboard/'"
];

foreach ($queries as $q) {
    try {
        $db->pdo->exec($q);
        echo "Executed: " . substr($q, 0, 50) . "...\n";
    } catch(Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
echo "Done.\n";
