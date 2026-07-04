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
            $income->project_id = (int)($_POST['project_id'] ?? 0);
            $income->amount = (float)($_POST['amount'] ?? 0);
            $income->payment_date = trim($_POST['payment_date'] ?? '');
            $income->payment_method = trim($_POST['payment_method'] ?? 'cash');
            $income->reference_no = trim($_POST['reference_no'] ?? '') ?: null;
            $income->notes = trim($_POST['notes'] ?? '') ?: null;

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
            $income->reference_no = trim($_POST['reference_no'] ?? '') ?: null;
            $income->notes = trim($_POST['notes'] ?? '') ?: null;

            if ($income->amount <= 0 || empty($income->payment_date)) {
                $response['message'] = 'Valid amount and payment date are required.';
                break;
            }

            if ($income->update()) {
                AuditLog::logUpdate($sessionCompanyId, 'incomes', $income->id, 'Income updated for project ID: ' . $income->project_id);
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
            
            // Hard delete as per standard financial records if needed, or soft delete if we change schema
            if ($income->delete()) {
                AuditLog::logDelete($sessionCompanyId, 'incomes', $income->id, 'Income deleted for project ID: ' . $income->project_id);
                $response = ['status' => 'success', 'message' => 'Income record deleted successfully'];
            } else {
                $response['message'] = 'Failed to delete income record.';
            }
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
