<?php
session_start();
require_once '../../classes/Includes.php';

header('Content-Type: application/json');

if (!isset($_SESSION['id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$companyId = $_SESSION['company_id'] ?? 1;
$advanceObj = new Advance();

try {
    if ($action === 'list') {
        $advances = $advanceObj->getEmployeeAdvances($companyId);
        echo json_encode(['status' => 'success', 'data' => $advances]);
    } 
    elseif ($action === 'add') {
        requirePagePermission('Edit');
        
        $employeeId = $_POST['employee_id'] ?? 0;
        $amount = (float)($_POST['amount'] ?? 0);
        $date = $_POST['date'] ?? '';
        $notes = $_POST['notes'] ?? '';
        
        if (!$employeeId || !$date || $amount <= 0) {
            throw new Exception("Invalid parameters");
        }
        
        $success = $advanceObj->addAdvance($companyId, $employeeId, $amount, $date, $notes);
        if ($success) {
            echo json_encode(['status' => 'success', 'message' => 'Advance saved']);
        } else {
            throw new Exception("Failed to save advance");
        }
    } 
    elseif ($action === 'delete') {
        requirePagePermission('Delete');
        $id = $_POST['id'] ?? 0;
        
        if($advanceObj->deleteAdvance($companyId, $id)) {
            echo json_encode(['status' => 'success', 'message' => 'Advance deleted']);
        } else {
            throw new Exception("Failed to delete advance (might already be deducted)");
        }
    } else {
        throw new Exception("Invalid action");
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
