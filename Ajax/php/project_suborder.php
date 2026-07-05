<?php
session_start();
header('Content-Type: application/json');

require_once '../../config/database.php';
require_once '../../classes/Database.php';
require_once '../../classes/ProjectSubOrder.php';

if (!isset($_SESSION['id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    $subOrder = new ProjectSubOrder();

    switch ($action) {
        case 'get':
            $project_id = $_GET['project_id'] ?? 0;
            $items = $subOrder->getByProject($project_id);
            echo json_encode(['status' => 'success', 'data' => $items]);
            break;

        case 'save':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }

            $id = $_POST['id'] ?? '';
            $subOrder->project_id = $_POST['project_id'] ?? 0;
            $subOrder->company_id = $_SESSION['company_id'] ?? 1;
            $subOrder->contractor_name = $_POST['contractor_name'] ?? '';
            $subOrder->amount = $_POST['amount'] ?? 0;
            $subOrder->date = $_POST['date'] ?? date('Y-m-d');
            $subOrder->order_details = $_POST['order_details'] ?? '';

            if (empty($subOrder->contractor_name) || empty($subOrder->amount)) {
                throw new Exception('Contractor name and amount are required');
            }

            if ($id) {
                // We don't have an update method implemented for sub orders yet, but we could add it
                // For now just error if trying to update
                throw new Exception('Updating sub orders is not implemented yet. Please delete and recreate.');
            } else {
                if ($subOrder->create()) {
                    echo json_encode(['status' => 'success', 'message' => 'Sub order saved successfully']);
                } else {
                    throw new Exception('Failed to save sub order');
                }
            }
            break;

        case 'delete':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Invalid request method');
            }
            $subOrder->id = $_POST['id'] ?? 0;
            if ($subOrder->delete()) {
                echo json_encode(['status' => 'success', 'message' => 'Sub order deleted successfully']);
            } else {
                throw new Exception('Failed to delete sub order');
            }
            break;

        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
