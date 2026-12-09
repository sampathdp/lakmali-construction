<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');

require_once '../../classes/Includes.php';

$response = ['status' => 'error', 'message' => 'Unauthorized access'];

if (!isset($_SESSION['id'])) {
    echo json_encode($response);
    exit;
}

$sessionCompanyId = $_SESSION['company_id'] ?? 1;
$action = $_POST['action'] ?? $_GET['action'] ?? '';
requirePagePermission(in_array($action, ['create','update','delete'], true) ? 'Edit' : 'View');

try {
    switch ($action) {
        case 'create':
            $emp = new Employee();
            $emp->company_id = $sessionCompanyId;
            $emp->name = trim($_POST['name'] ?? '');
            $emp->phone = trim($_POST['phone'] ?? '') ?: null;
            $emp->nic = trim($_POST['nic'] ?? '') ?: null;
            $emp->role = trim($_POST['role'] ?? '') ?: null;
            $emp->category = trim($_POST['category'] ?? 'other');
            $emp->daily_rate = isset($_POST['daily_rate']) && $_POST['daily_rate'] !== '' ? (float)$_POST['daily_rate'] : null;
            $emp->salary_type = trim($_POST['salary_type'] ?? 'monthly');
            $emp->rate = (float)($_POST['rate'] ?? 0);
            $emp->ot_rate = (float)($_POST['ot_rate'] ?? 0);
            $emp->status = trim($_POST['status'] ?? 'active');

            if (empty($emp->name)) {
                $response['message'] = 'Employee name is required.';
                break;
            }

            if ($emp->create()) {
                AuditLog::logCreate($sessionCompanyId, 'employees', $emp->id, 'Employee created: ' . $emp->name);
                $response = ['status' => 'success', 'message' => 'Employee created successfully', 'id' => $emp->id];
            } else {
                $response['message'] = 'Failed to create employee.';
            }
            break;

        case 'update':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                $response['message'] = 'Invalid employee ID';
                break;
            }
            $emp = new Employee($id);
            if (!$emp->id || (int)$emp->company_id !== (int)$sessionCompanyId) {
                $response['message'] = 'Employee not found';
                break;
            }

            $emp->name = trim($_POST['name'] ?? $emp->name);
            $emp->phone = trim($_POST['phone'] ?? '') ?: null;
            $emp->nic = trim($_POST['nic'] ?? '') ?: null;
            $emp->role = trim($_POST['role'] ?? '') ?: null;
            $emp->category = trim($_POST['category'] ?? 'other');
            $emp->daily_rate = isset($_POST['daily_rate']) && $_POST['daily_rate'] !== '' ? (float)$_POST['daily_rate'] : null;
            $emp->salary_type = trim($_POST['salary_type'] ?? $emp->salary_type);
            $emp->rate = (float)($_POST['rate'] ?? $emp->rate);
            $emp->ot_rate = (float)($_POST['ot_rate'] ?? $emp->ot_rate);
            $emp->status = trim($_POST['status'] ?? $emp->status);

            if (empty($emp->name)) {
                $response['message'] = 'Employee name is required.';
                break;
            }

            if ($emp->update()) {
                AuditLog::logUpdate($sessionCompanyId, 'employees', $emp->id, 'general', '', '', 'Employee updated: ' . $emp->name);
                $response = ['status' => 'success', 'message' => 'Employee updated successfully'];
            } else {
                $response['message'] = 'Failed to update employee.';
            }
            break;

        case 'get':
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) {
                $response['message'] = 'Invalid employee ID';
                break;
            }
            $emp = new Employee($id);
            if ($emp->id && (int)$emp->company_id === (int)$sessionCompanyId) {
                $response = [
                    'status' => 'success',
                    'data' => $emp->getData()
                ];
            } else {
                $response['message'] = 'Employee not found';
            }
            break;

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                $response['message'] = 'Invalid employee ID';
                break;
            }
            $emp = new Employee($id);

            if (!$emp->id || (int)$emp->company_id !== (int)$sessionCompanyId) {
                $response['message'] = 'Employee not found';
                break;
            }
            
            // Check if there are salary payments linked
            $db = new Database();
            $check = $db->prepareSelect("SELECT COUNT(*) as count FROM salary_payments WHERE employee_id = ? AND company_id = ?", [$id, $sessionCompanyId]);
            if ($check && $row = $check->fetch()) {
                if ($row['count'] > 0) {
                    $response['message'] = 'Cannot delete employee. They have salary payment records.';
                    break;
                }
            }
            
            foreach (['employee_attendance','employee_advances'] as $table) {
                $q=$db->prepareSelect("SELECT id FROM $table WHERE employee_id=? AND company_id=? LIMIT 1",[$id,$sessionCompanyId]);
                if ($q && $q->fetch()) { $response['message']='Employee has attendance or advance history.'; break 2; }
            }
            if ($emp->delete()) {
                AuditLog::logDelete($sessionCompanyId, 'employees', $emp->id, 'Employee deleted: ' . $emp->name);
                $response = ['status' => 'success', 'message' => 'Employee deleted successfully'];
            } else {
                $response['message'] = 'Failed to delete employee.';
            }
            break;

        case 'list_all':
            $emp = new Employee();
            $employees = $emp->all();
            $response = ['status' => 'success', 'data' => $employees];
            break;

        default:
            $response['message'] = 'Invalid action specified.';
            break;
    }
} catch (Exception $e) {
    error_log("Employee AJAX Error: " . $e->getMessage());
    $response['message'] = 'An unexpected error occurred.';
}

echo json_encode($response);
exit;
?>
