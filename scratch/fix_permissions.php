<?php
require 'config/config.php';
require 'classes/Database.php';

$db = new Database();

// Fix page_route and add pages if missing
$pagesToAdd = [
    ['name' => 'Attendance', 'route' => 'views/Employee/attendance.php', 'order' => 3],
    ['name' => 'Advances', 'route' => 'views/Employee/advances.php', 'order' => 4],
];

foreach ($pagesToAdd as $p) {
    $stmt = $db->prepareSelect("SELECT id FROM pages WHERE page_name = ?", [$p['name']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $db->prepareExecute("UPDATE pages SET page_route = ?, page_category = 'Employee', display_order = ? WHERE id = ?", [$p['route'], $p['order'], $row['id']]);
    } else {
        $db->prepareExecute("INSERT IGNORE INTO pages (page_name, page_route, page_category, display_order) VALUES (?, ?, 'Employee', ?)", [$p['name'], $p['route'], $p['order']]);
    }
}

// Get all permission IDs (View, Edit, Delete, Add)
$stmt = $db->prepareSelect("SELECT id, permission_name FROM permissions");
$perms = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get page IDs for Attendance and Advances
$stmt = $db->prepareSelect("SELECT id, page_name FROM pages WHERE page_name IN ('Attendance', 'Advances')");
$newPages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all users
$stmt = $db->prepareSelect("SELECT id, company_id FROM users");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($users as $user) {
    foreach ($newPages as $page) {
        foreach ($perms as $perm) {
            $db->prepareExecute(
                "INSERT IGNORE INTO user_permissions (company_id, user_id, page_id, permission_id, is_granted) VALUES (?, ?, ?, ?, 1)
                 ON DUPLICATE KEY UPDATE is_granted = 1",
                [$user['company_id'], $user['id'], $page['id'], $perm['id']]
            );
        }
    }
}

echo "Permissions fixed successfully!";
?>
