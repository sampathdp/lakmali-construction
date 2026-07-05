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
$attendance = new Attendance();

try {
    if ($action === 'get_grid') {
        $month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
        $year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
        
        $grid = $attendance->getMonthlyAttendance($companyId, $month, $year);
        echo json_encode(['status' => 'success', 'data' => $grid]);
    } 
    elseif ($action === 'mark') {
        requirePagePermission('Edit');
        
        $employeeId = $_POST['employee_id'] ?? 0;
        $date = $_POST['date'] ?? '';
        $status = $_POST['status'] ?? 'present';
        $otHours = (float)($_POST['ot_hours'] ?? 0);
        
        if (!$employeeId || !$date || !in_array($status, ['present', 'half_day', 'absent'])) {
            throw new Exception("Invalid parameters");
        }
        
        $success = $attendance->markAttendance($companyId, $employeeId, $date, $status, '', $otHours);
        if ($success) {
            echo json_encode(['status' => 'success', 'message' => 'Attendance saved']);
        } else {
            throw new Exception("Failed to save attendance");
        }
    } else {
        throw new Exception("Invalid action");
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
