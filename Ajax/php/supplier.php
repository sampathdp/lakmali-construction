<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');

require_once '../../classes/Includes.php';

$response = ['status' => 'error', 'message' => 'Unauthorized access'];

if (!isset($_SESSION['id'])) {
    echo json_encode($response);
    exit;
}

// Get session company_id
$sessionCompanyId = $_SESSION['company_id'] ?? 1;

$action = $_POST['action'] ?? $_GET['action'] ?? '';
requirePagePermission(in_array($action, ['create','update','delete'], true) ? 'Edit' : 'View');

try {
    switch ($action) {
        case 'create':
            $supplier = new Supplier();
            $supplier->company_id = $sessionCompanyId;
            $supplier->name = trim($_POST['name'] ?? '');
            $supplier->phone = trim($_POST['phone'] ?? '') ?: null;
            $supplier->address = trim($_POST['address'] ?? '') ?: null;
            $supplier->notes = trim($_POST['notes'] ?? '') ?: null;

            if (empty($supplier->name)) {
                $response['message'] = 'Supplier name is required.';
                break;
            }

            if ($supplier->create()) {
                AuditLog::logCreate($sessionCompanyId, 'suppliers', $supplier->id, 'Supplier created: ' . $supplier->name);
                $response = ['status' => 'success', 'message' => 'Supplier created successfully', 'id' => $supplier->id];
            } else {
                $response['message'] = 'Failed to create supplier.';
            }
            break;

        case 'update':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                $response['message'] = 'Invalid supplier ID';
                break;
            }
            $supplier = new Supplier($id);
            if (!$supplier->id || (int)$supplier->company_id !== (int)$sessionCompanyId) {
                $response['message'] = 'Supplier not found';
                break;
            }

            $supplier->name = trim($_POST['name'] ?? $supplier->name);
            $supplier->phone = trim($_POST['phone'] ?? '') ?: null;
            $supplier->address = trim($_POST['address'] ?? '') ?: null;
            $supplier->notes = trim($_POST['notes'] ?? '') ?: null;

            if (empty($supplier->name)) {
                $response['message'] = 'Supplier name is required.';
                break;
            }

            if ($supplier->update()) {
                AuditLog::logUpdate($sessionCompanyId, 'suppliers', $supplier->id, 'Supplier updated: ' . $supplier->name);
                $response = ['status' => 'success', 'message' => 'Supplier updated successfully'];
            } else {
                $response['message'] = 'Failed to update supplier.';
            }
            break;

        case 'get':
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) {
                $response['message'] = 'Invalid supplier ID';
                break;
            }
            $supplier = new Supplier($id);
            if ($supplier->id && (int)$supplier->company_id === (int)$sessionCompanyId) {
                $response = [
                    'status' => 'success',
                    'data' => $supplier->getData()
                ];
            } else {
                $response['message'] = 'Supplier not found';
            }
            break;

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                $response['message'] = 'Invalid supplier ID';
                break;
            }
            $supplier = new Supplier($id);

            if (!$supplier->id || (int)$supplier->company_id !== (int)$sessionCompanyId) {
                $response['message'] = 'Supplier not found';
                break;
            }
            
            // Check if there are material purchases linked to this supplier
            $db = new Database();
            $check = $db->prepareSelect("SELECT COUNT(*) as count FROM material_purchases WHERE supplier_id = ? AND company_id = ?", [$id, $sessionCompanyId]);
            if ($check && $row = $check->fetch()) {
                if ($row['count'] > 0) {
                    $response['message'] = 'Cannot delete supplier. They have active material purchases linked.';
                    break;
                }
            }
            
            if ($supplier->delete()) {
                AuditLog::logDelete($sessionCompanyId, 'suppliers', $supplier->id, 'Supplier deleted: ' . $supplier->name);
                $response = ['status' => 'success', 'message' => 'Supplier deleted successfully'];
            } else {
                $response['message'] = 'Failed to delete supplier.';
            }
            break;

        case 'list_with_balance':
            $supplier = new Supplier();
            $suppliers = $supplier->getAllWithBalance();
            $response = ['status' => 'success', 'data' => $suppliers];
            break;
            
        case 'list_all':
            $supplier = new Supplier();
            $suppliers = $supplier->all();
            $response = ['status' => 'success', 'data' => $suppliers];
            break;

        default:
            $response['message'] = 'Invalid action specified.';
            break;
    }
} catch (Exception $e) {
    error_log("Supplier AJAX Error: " . $e->getMessage());
    $response['message'] = 'An unexpected error occurred.';
}

echo json_encode($response);
exit;
?>
