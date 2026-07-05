<?php
require 'config/config.php';
require 'classes/Database.php';

$db = new Database();

// 1. Add Attendance
$stmt = $db->prepareSelect("SELECT id FROM pages WHERE page_name = 'Attendance'");
if (!$stmt->fetch()) {
    $db->prepareExecute("INSERT INTO pages (page_name, page_category, display_order) VALUES ('Attendance', 'Employee', 3)");
}

// 2. Add Advances
$stmt = $db->prepareSelect("SELECT id FROM pages WHERE page_name = 'Advances'");
if (!$stmt->fetch()) {
    $db->prepareExecute("INSERT INTO pages (page_name, page_category, display_order) VALUES ('Advances', 'Employee', 4)");
}

// 3. Move Salaries to Employee category
$db->prepareExecute("UPDATE pages SET page_category = 'Employee', display_order = 5 WHERE page_name = 'Salaries'");
$db->prepareExecute("UPDATE pages SET page_category = 'Employee', display_order = 1 WHERE page_name = 'Employees'");

// 4. Give permission to Admin role (role_id = 1) for the new pages
$pages = ['Attendance', 'Advances'];
foreach($pages as $p) {
    $stmt = $db->prepareSelect("SELECT id FROM pages WHERE page_name = ?", [$p]);
    if ($row = $stmt->fetch()) {
        $pageId = $row['id'];
        $db->prepareExecute("INSERT IGNORE INTO permissions (role_id, page_id, can_view, can_add, can_edit, can_delete) VALUES (1, ?, 1, 1, 1, 1)", [$pageId]);
    }
}

echo "Pages registered successfully!";
?>
