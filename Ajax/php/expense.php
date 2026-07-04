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

// Helper function for secure file upload
function handleFileUpload($fileInputName) {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES[$fileInputName];
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("File upload error code: " . $file['error']);
    }

    // Validate size (5MB max)
    $maxSize = 5 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        throw new Exception("File exceeds the maximum size of 5MB.");
    }

    // Validate MIME type
    $allowedMimes = ['image/jpeg', 'image/png', 'application/pdf'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedMimes)) {
        throw new Exception("Invalid file type. Only JPG, PNG, and PDF are allowed.");
    }

    // Validate extension just to be doubly sure
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'pdf'];
    if (!in_array($ext, $allowedExts)) {
        throw new Exception("Invalid file extension.");
    }

    // Secure randomized filename to prevent path traversal
    $uploadDir = BASE_PATH . '/uploads/expenses/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $newFilename = 'exp_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $destination = $uploadDir . $newFilename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new Exception("Failed to move uploaded file.");
    }

    return 'uploads/expenses/' . $newFilename;
}

try {
    switch ($action) {
        case 'list':
            $expense = new Expense();
            $expense->company_id = $sessionCompanyId;
            $expenses = $expense->getAll();
            $response = ['status' => 'success', 'data' => $expenses];
            break;

        case 'create':
            $expense = new Expense();
            $expense->company_id = $sessionCompanyId;
            $expense->project_id = (int)($_POST['project_id'] ?? 0);
            $expense->category_id = (int)($_POST['category_id'] ?? 0);
            $expense->amount = (float)($_POST['amount'] ?? 0);
            $expense->expense_date = trim($_POST['expense_date'] ?? '');
            $expense->description = trim($_POST['description'] ?? '') ?: null;
            
            if (!$expense->project_id || !$expense->category_id || $expense->amount <= 0 || empty($expense->expense_date)) {
                $response['message'] = 'Project, Category, valid amount, and date are required.';
                break;
            }

            // Verify project belongs to company
            $project = new Project($expense->project_id);
            if (!$project->id || (int)$project->company_id !== (int)$sessionCompanyId) {
                $response['message'] = 'Invalid project.';
                break;
            }

            // Handle file upload
            try {
                $expense->attachment_path = handleFileUpload('attachment');
            } catch (Exception $e) {
                $response['message'] = $e->getMessage();
                break;
            }

            if ($expense->create()) {
                AuditLog::logCreate($sessionCompanyId, 'expenses', $expense->id, 'Expense recorded for project ID: ' . $expense->project_id);
                $response = ['status' => 'success', 'message' => 'Expense recorded successfully', 'id' => $expense->id];
            } else {
                $response['message'] = 'Failed to record expense.';
            }
            break;

        case 'update':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                $response['message'] = 'Invalid expense ID';
                break;
            }
            $expense = new Expense($id);
            if (!$expense->id || (int)$expense->company_id !== (int)$sessionCompanyId) {
                $response['message'] = 'Expense record not found';
                break;
            }

            // Update core fields
            $expense->category_id = (int)($_POST['category_id'] ?? $expense->category_id);
            $expense->amount = (float)($_POST['amount'] ?? $expense->amount);
            $expense->expense_date = trim($_POST['expense_date'] ?? $expense->expense_date);
            $expense->description = trim($_POST['description'] ?? '') ?: null;

            if (!$expense->category_id || $expense->amount <= 0 || empty($expense->expense_date)) {
                $response['message'] = 'Category, valid amount, and date are required.';
                break;
            }

            // Handle optional new file upload (replaces old)
            try {
                $newAttachment = handleFileUpload('attachment');
                if ($newAttachment) {
                    $expense->attachment_path = $newAttachment;
                }
            } catch (Exception $e) {
                $response['message'] = $e->getMessage();
                break;
            }

            if ($expense->update()) {
                AuditLog::logUpdate($sessionCompanyId, 'expenses', $expense->id, 'Expense updated for project ID: ' . $expense->project_id);
                $response = ['status' => 'success', 'message' => 'Expense updated successfully'];
            } else {
                $response['message'] = 'Failed to update expense record.';
            }
            break;

        case 'get':
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) {
                $response['message'] = 'Invalid expense ID';
                break;
            }
            $expense = new Expense($id);
            if ($expense->id && (int)$expense->company_id === (int)$sessionCompanyId) {
                $response = [
                    'status' => 'success',
                    'data' => $expense->getData()
                ];
            } else {
                $response['message'] = 'Expense record not found';
            }
            break;

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                $response['message'] = 'Invalid expense ID';
                break;
            }
            $expense = new Expense($id);

            if (!$expense->id || (int)$expense->company_id !== (int)$sessionCompanyId) {
                $response['message'] = 'Expense record not found';
                break;
            }
            
            if ($expense->delete()) {
                AuditLog::logDelete($sessionCompanyId, 'expenses', $expense->id, 'Expense deleted for project ID: ' . $expense->project_id);
                $response = ['status' => 'success', 'message' => 'Expense record deleted successfully'];
            } else {
                $response['message'] = 'Failed to delete expense record.';
            }
            break;

        case 'list_by_project':
            $projectId = (int)($_GET['project_id'] ?? 0);
            $categoryId = (int)($_GET['category_id'] ?? 0) ?: null;
            $startDate = trim($_GET['start_date'] ?? '') ?: null;
            $endDate = trim($_GET['end_date'] ?? '') ?: null;

            if (!$projectId) {
                $response['message'] = 'Project ID is required.';
                break;
            }
            
            $expense = new Expense();
            $expenses = $expense->getByProject($projectId, $categoryId, $startDate, $endDate);
            $response = ['status' => 'success', 'data' => $expenses];
            break;

        case 'get_project_stats':
            $projectId = (int)($_GET['project_id'] ?? 0);
            if (!$projectId) {
                $response['message'] = 'Project ID is required.';
                break;
            }
            
            $expense = new Expense();
            $stats = $expense->getProjectStats($projectId);
            $response = ['status' => 'success', 'data' => $stats];
            break;
            
        case 'get_categories':
            $cat = new ExpenseCategory();
            $categories = $cat->all();
            $response = ['status' => 'success', 'data' => $categories];
            break;

        default:
            $response['message'] = 'Invalid action specified.';
            break;
    }
} catch (Exception $e) {
    error_log("Expense AJAX Error: " . $e->getMessage());
    $response['message'] = 'An unexpected error occurred: ' . $e->getMessage();
}

echo json_encode($response);
exit;
?>
