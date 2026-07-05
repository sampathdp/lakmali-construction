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

$salaryObj = new SalaryPayment();
$empObj = new Employee();
$attObj = new Attendance();
$advObj = new Advance();

try {
    if ($action === 'generate_payroll') {
        $month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
        $year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
        
        $employees = $empObj->all();
        $payroll = [];

        foreach ($employees as $emp) {
            if ($emp['status'] !== 'active') continue;
            
            // Calculate days worked and OT
            $attSummary = $attObj->getEmployeeAttendanceSummary($companyId, $emp['id'], $month, $year);
            $daysWorked = $attSummary['total_days'];
            $otHours = $attSummary['total_ot_hours'];
            $otRate = (float)$emp['ot_rate'];
            $otPay = $otHours * $otRate;
            
            // Calculate Gross
            $gross = 0;
            if ($emp['salary_type'] === 'daily') {
                $gross = ($daysWorked * $emp['rate']) + $otPay;
            } else {
                $gross = $emp['rate'] + $otPay; // Fixed monthly + OT
            }

            // Net
            $net = $gross;
            if ($net < 0) $net = 0;

            // Check if already paid this month
            $db = new Database();
            $stmt = $db->prepareSelect("SELECT * FROM salary_payments WHERE employee_id = ? AND month = ? AND year = ? AND company_id = ?", [$emp['id'], $month, $year, $companyId]);
            $paymentData = $stmt->fetch(PDO::FETCH_ASSOC);
            $isPaid = $paymentData ? true : false;
            
            if ($isPaid) {
                $gross = (float)$paymentData['gross_amount'];
                $net = (float)$paymentData['net_amount'];
            }

            $payroll[] = [
                'employee_id' => $emp['id'],
                'name' => $emp['name'],
                'type' => $emp['salary_type'],
                'rate' => $emp['rate'],
                'days_worked' => $daysWorked,
                'ot_amount' => $otPay,
                'gross' => $gross,
                'net' => $net,
                'is_paid' => $isPaid
            ];
        }

        echo json_encode(['status' => 'success', 'data' => $payroll]);
    }
    elseif ($action === 'pay') {
        requirePagePermission('Edit');
        
        $salaryObj->company_id = $companyId;
        $salaryObj->employee_id = $_POST['employee_id'] ?? 0;
        $salaryObj->month = $_POST['month'] ?? 0;
        $salaryObj->year = $_POST['year'] ?? 0;
        $salaryObj->total_days_worked = $_POST['total_days_worked'] ?? 0;
        $salaryObj->gross_amount = $_POST['gross_amount'] ?? 0;
        $salaryObj->advance_deducted = 0;
        $salaryObj->net_amount = $_POST['net_amount'] ?? 0;
        $salaryObj->payment_date = $_POST['payment_date'] ?? date('Y-m-d');
        $salaryObj->period_note = date("F", mktime(0, 0, 0, $salaryObj->month, 1)) . ' ' . $salaryObj->year;
        $salaryObj->notes = $_POST['notes'] ?? '';

        if (!$salaryObj->employee_id) throw new Exception("Invalid employee");

        $db = new Database();
        $db->beginTransaction();
        try {
            if ($salaryObj->create()) {
                $db->commit();
                echo json_encode(['status' => 'success', 'message' => 'Salary paid successfully']);
            } else {
                throw new Exception("Failed to save payment");
            }
        } catch(Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }
    elseif ($action === 'history') {
        $salaryObj->company_id = $companyId;
        $history = $salaryObj->getAll();
        echo json_encode(['status' => 'success', 'data' => $history]);
    }
    else {
        throw new Exception("Invalid action");
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
