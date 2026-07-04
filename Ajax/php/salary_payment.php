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

try {
    switch ($action) {
        case 'list':
            $pay = new SalaryPayment();
            $pay->company_id = $sessionCompanyId;
            $salaries = $pay->getAll();
            $response = ['status' => 'success', 'data' => $salaries];
            break;

        case 'create':
            $pay = new SalaryPayment();
            $pay->company_id = $sessionCompanyId;
            $pay->employee_id = (int)($_POST['employee_id'] ?? 0);
            $pay->project_id = (int)($_POST['project_id'] ?? 0) ?: null;
            $pay->amount = (float)($_POST['amount'] ?? 0);
            $pay->payment_date = trim($_POST['payment_date'] ?? '');
            $pay->period_note = trim($_POST['period_note'] ?? '') ?: null;
            $pay->notes = trim($_POST['notes'] ?? '') ?: null;

            if (!$pay->employee_id || $pay->amount <= 0 || empty($pay->payment_date)) {
                $response['message'] = 'Employee, valid amount, and date are required.';
                break;
            }

            if ($pay->create()) {
                AuditLog::logCreate($sessionCompanyId, 'salary_payments', $pay->id, 'Salary payment recorded for employee ID: ' . $pay->employee_id);
                $response = ['status' => 'success', 'message' => 'Salary payment recorded successfully', 'id' => $pay->id];
            } else {
                $response['message'] = 'Failed to record salary payment.';
            }
            break;

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                $response['message'] = 'Invalid payment ID';
                break;
            }
            $pay = new SalaryPayment($id);

            if (!$pay->id || (int)$pay->company_id !== (int)$sessionCompanyId) {
                $response['message'] = 'Payment record not found';
                break;
            }
            
            if ($pay->delete()) {
                AuditLog::logDelete($sessionCompanyId, 'salary_payments', $pay->id, 'Salary payment deleted');
                $response = ['status' => 'success', 'message' => 'Payment record deleted successfully'];
            } else {
                $response['message'] = 'Failed to delete payment record.';
            }
            break;

        case 'list_by_project':
            $projectId = (int)($_GET['project_id'] ?? 0);
            if (!$projectId) {
                $response['message'] = 'Project ID is required.';
                break;
            }
            $pay = new SalaryPayment();
            $payments = $pay->getByProject($projectId);
            $response = ['status' => 'success', 'data' => $payments];
            break;

        default:
            $response['message'] = 'Invalid action specified.';
            break;
    }
} catch (Exception $e) {
    error_log("Salary Payment AJAX Error: " . $e->getMessage());
    $response['message'] = 'An unexpected error occurred.';
}

echo json_encode($response);
exit;
?>
