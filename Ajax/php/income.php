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
        case 'list':
            $income = new Income();
            $income->company_id = $sessionCompanyId;
            $incomes = $income->getAll();
            $response = ['status' => 'success', 'data' => $incomes];
            break;

        case 'create':
            $income = new Income();
            $income->company_id = $sessionCompanyId;
            $income->request_key = $_POST['request_key'] ?? null;
            if (!$income->request_key) { $response['message']='Submission key required.'; break; }
            if ($income->request_key !== null && !preg_match('/^[a-f0-9]{32}$/', $income->request_key)) { $response['message']='Invalid submission key.'; break; }
            $income->project_id = (int)($_POST['project_id'] ?? 0);
            $income->amount = (float)($_POST['amount'] ?? 0);
            $income->payment_date = trim($_POST['payment_date'] ?? '');
            $income->payment_method = trim($_POST['payment_method'] ?? 'cash');
            $income->reference_no = trim($_POST['reference_no'] ?? '') ?: null;
            $income->notes = trim($_POST['notes'] ?? '') ?: null;

            if (!in_array($income->payment_method,['cash','bank','online'],true)) { $response['message']='Register incoming cheques through the cheque register.'; break; }
            $d=DateTimeImmutable::createFromFormat('!Y-m-d', $income->payment_date);
            if (!$d || $d->format('Y-m-d')!==$income->payment_date || !is_finite((float)$income->amount)) { $response['message']='Invalid date or amount.'; break; }
            if (!$income->project_id || $income->amount <= 0 || empty($income->payment_date)) {
                $response['message'] = 'Project, valid amount, and payment date are required.';
                break;
            }

            // Verify project belongs to company
            $project = new Project($income->project_id);
            if (!$project->id || (int)$project->company_id !== (int)$sessionCompanyId) {
                $response['message'] = 'Invalid project.';
                break;
            }

            if ($income->create()) {
                AuditLog::logCreate($sessionCompanyId, 'incomes', $income->id, 'Income recorded for project ID: ' . $income->project_id);
                $response = ['status' => 'success', 'message' => 'Income recorded successfully', 'id' => $income->id];
            } else {
                $response['message'] = 'Failed to record income.';
            }
            break;

        case 'update':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                $response['message'] = 'Invalid income ID';
                break;
            }
            $income = new Income($id);
            if (!$income->id || (int)$income->company_id !== (int)$sessionCompanyId) {
                $response['message'] = 'Income record not found';
                break;
            }
            $previous=$income->getData();

            if ($income->source_type) { $response['message']='Linked income is managed by its cheque or retention record.'; break; }
            // Project ID cannot be changed once created (usually), but if they send it, verify it
            $projectId = (int)($_POST['project_id'] ?? $income->project_id);
            if ($projectId !== $income->project_id) {
                $project = new Project($projectId);
                if (!$project->id || (int)$project->company_id !== (int)$sessionCompanyId) {
                    $response['message'] = 'Invalid project.';
                    break;
                }
                $income->project_id = $projectId;
            }

            $income->amount = (float)($_POST['amount'] ?? $income->amount);
            $income->payment_date = trim($_POST['payment_date'] ?? $income->payment_date);
            $income->payment_method = trim($_POST['payment_method'] ?? $income->payment_method);
            if ($income->payment_method === 'cheque' && (new Income($id))->payment_method !== 'cheque') { $response['message']='Register cheques through the cheque register.'; break; }
            $income->reference_no = trim($_POST['reference_no'] ?? '') ?: null;
            $income->notes = trim($_POST['notes'] ?? '') ?: null;

            if ($income->amount <= 0 || empty($income->payment_date)) {
                $response['message'] = 'Valid amount and payment date are required.';
                break;
            }

            if ($income->update()) {
                AuditLog::logUpdate($sessionCompanyId, 'incomes', $income->id, 'record', $previous, $income->getData(), 'Income corrected');
                $response = ['status' => 'success', 'message' => 'Income updated successfully'];
            } else {
                $response['message'] = 'Failed to update income record.';
            }
            break;

        case 'get':
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) {
                $response['message'] = 'Invalid income ID';
                break;
            }
            $income = new Income($id);
            if ($income->id && (int)$income->company_id === (int)$sessionCompanyId) {
                $response = [
                    'status' => 'success',
                    'data' => $income->getData()
                ];
            } else {
                $response['message'] = 'Income record not found';
            }
            break;

        case 'delete':
            $response['message']='Financial records cannot be deleted. Correct the record with an authorized edit.';
            break;

        case 'list_by_project':
            $projectId = (int)($_GET['project_id'] ?? 0);
            if (!$projectId) {
                $response['message'] = 'Project ID is required.';
                break;
            }
            
            $income = new Income();
            $incomes = $income->getByProject($projectId);
            $response = ['status' => 'success', 'data' => $incomes];
            break;

        case 'get_project_stats':
            $projectId = (int)($_GET['project_id'] ?? 0);
            if (!$projectId) {
                $response['message'] = 'Project ID is required.';
                break;
            }
            
            $income = new Income();
            $stats = $income->getProjectStats($projectId);
            $response = ['status' => 'success', 'data' => $stats];
            break;

        default:
            $response['message'] = 'Invalid action specified.';
            break;
    }
} catch (Exception $e) {
    error_log("Income AJAX Error: " . $e->getMessage());
    $response['message'] = 'An unexpected error occurred: ' . $e->getMessage();
}

echo json_encode($response);
exit;
?>
