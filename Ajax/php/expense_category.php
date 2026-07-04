<?php
require_once '../../classes/Includes.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$response = ['status' => 'error', 'message' => 'Invalid action'];

try {
    $category = new ExpenseCategory();

    switch ($action) {
        case 'list':
            requirePagePermission('View');
            $categories = $category->all();
            $response = ['status' => 'success', 'data' => $categories];
            break;

        case 'list_active':
            // For dropdowns in expenses
            $categories = $category->all();
            $response = ['status' => 'success', 'data' => $categories];
            break;

        case 'get':
            requirePagePermission('View');
            $id = (int)($_GET['id'] ?? 0);
            $cat = new ExpenseCategory($id);
            if ($cat->id) {
                $response = ['status' => 'success', 'data' => $cat->getData()];
            } else {
                $response = ['status' => 'error', 'message' => 'Category not found'];
            }
            break;

        case 'create':
            requirePagePermission('Create');
            $category->company_id = $_SESSION['company_id'];
            $category->name = sanitizeInput($_POST['name'] ?? '');
            
            if (empty($category->name)) {
                throw new Exception("Name is required");
            }
            
            if ($category->create()) {
                $response = ['status' => 'success', 'message' => 'Category created successfully'];
            } else {
                throw new Exception("Failed to create category");
            }
            break;

        case 'update':
            requirePagePermission('Edit');
            $id = (int)($_POST['id'] ?? 0);
            $cat = new ExpenseCategory($id);
            if (!$cat->id) throw new Exception("Category not found");
            
            $cat->name = sanitizeInput($_POST['name'] ?? '');
            
            if (empty($cat->name)) {
                throw new Exception("Name is required");
            }
            
            if ($cat->update()) {
                $response = ['status' => 'success', 'message' => 'Category updated successfully'];
            } else {
                throw new Exception("Failed to update category");
            }
            break;

        case 'delete':
            requirePagePermission('Delete');
            $id = (int)($_POST['id'] ?? 0);
            $cat = new ExpenseCategory($id);
            if (!$cat->id) throw new Exception("Category not found");
            
            if ($cat->delete()) {
                $response = ['status' => 'success', 'message' => 'Category deleted successfully'];
            } else {
                throw new Exception("Failed to delete category");
            }
            break;
    }
} catch (Exception $e) {
    $response = ['status' => 'error', 'message' => $e->getMessage()];
}

echo json_encode($response);