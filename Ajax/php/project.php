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
        case 'create':
            $project = new Project();
            $project->company_id = $sessionCompanyId;
            $project->name = trim($_POST['name'] ?? '');
            $project->client_name = trim($_POST['client_name'] ?? '') ?: null;
            $project->client_phone = trim($_POST['client_phone'] ?? '') ?: null;
            $project->location = trim($_POST['location'] ?? '') ?: null;
            $project->budget = (float)($_POST['budget'] ?? 0);
            $project->start_date = trim($_POST['start_date'] ?? '') ?: null;
            $project->expected_end_date = trim($_POST['expected_end_date'] ?? '') ?: null;
            $project->status = trim($_POST['status'] ?? 'planned');
            $project->notes = trim($_POST['notes'] ?? '') ?: null;

            if (empty($project->name)) {
                $response['message'] = 'Project name is required';
                break;
            }

            if ($project->create()) {
                AuditLog::logCreate($sessionCompanyId, 'projects', $project->id, 'Project created: ' . $project->name);
                $response = ['status' => 'success', 'message' => 'Project created successfully', 'id' => $project->id];
            } else {
                $response['message'] = 'Failed to create project.';
            }
            break;

        case 'update':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                $response['message'] = 'Invalid project ID';
                break;
            }
            $project = new Project($id);
            if (!$project->id || (int)$project->company_id !== (int)$sessionCompanyId) {
                $response['message'] = 'Project not found';
                break;
            }

            $project->name = trim($_POST['name'] ?? $project->name);
            $project->client_name = trim($_POST['client_name'] ?? '') ?: null;
            $project->client_phone = trim($_POST['client_phone'] ?? '') ?: null;
            $project->location = trim($_POST['location'] ?? '') ?: null;
            $project->budget = (float)($_POST['budget'] ?? 0);
            $project->start_date = trim($_POST['start_date'] ?? '') ?: null;
            $project->expected_end_date = trim($_POST['expected_end_date'] ?? '') ?: null;
            $project->status = trim($_POST['status'] ?? $project->status);
            $project->notes = trim($_POST['notes'] ?? '') ?: null;

            if (empty($project->name)) {
                $response['message'] = 'Project name is required';
                break;
            }

            if ($project->update()) {
                AuditLog::logUpdate($sessionCompanyId, 'projects', $project->id, 'Project updated: ' . $project->name);
                $response = ['status' => 'success', 'message' => 'Project updated successfully'];
            } else {
                $response['message'] = 'Failed to update project.';
            }
            break;

        case 'get':
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) {
                $response['message'] = 'Invalid project ID';
                break;
            }
            $project = new Project($id);
            if ($project->id && (int)$project->company_id === (int)$sessionCompanyId) {
                $response = [
                    'status' => 'success',
                    'data' => $project->getData()
                ];
            } else {
                $response['message'] = 'Project not found';
            }
            break;

        case 'delete':
            $id = (int)($_POST['id'] ?? 0);
            if (!$id) {
                $response['message'] = 'Invalid project ID';
                break;
            }
            $project = new Project($id);

            if (!$project->id || (int)$project->company_id !== (int)$sessionCompanyId) {
                $response['message'] = 'Project not found';
                break;
            }
            
            // Soft delete
            if ($project->delete()) {
                AuditLog::logDelete($sessionCompanyId, 'projects', $project->id, 'Project deleted: ' . $project->name);
                $response = ['status' => 'success', 'message' => 'Project deleted successfully'];
            } else {
                $response['message'] = 'Failed to delete project.';
            }
            break;

        case 'get_stats':
            $project = new Project();
            $stats = $project->getStats();
            $response = ['status' => 'success', 'data' => $stats];
            break;

        case 'list':
        default:
            $project = new Project();
            $projects = $project->all();
            $response = ['status' => 'success', 'data' => $projects];
            break;
    }
} catch (Exception $e) {
    error_log("Project AJAX Error: " . $e->getMessage());
    $response['message'] = 'An unexpected error occurred: ' . $e->getMessage();
}

echo json_encode($response);
exit;
?>
