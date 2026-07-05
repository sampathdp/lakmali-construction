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
$reportType = $_GET['report'] ?? '';
$projectId = (int)($_GET['project_id'] ?? 0);
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';

$db = new Database();

try {
    switch ($reportType) {
        case 'income':
            $params = [$sessionCompanyId];
            $query = "SELECT i.*, p.name as project_name 
                      FROM `incomes` i
                      LEFT JOIN `projects` p ON i.project_id = p.id
                      WHERE i.company_id = ?";
            if ($projectId) {
                $query .= " AND i.project_id = ?";
                $params[] = $projectId;
            }
            if ($startDate) {
                $query .= " AND i.payment_date >= ?";
                $params[] = $startDate;
            }
            if ($endDate) {
                $query .= " AND i.payment_date <= ?";
                $params[] = $endDate;
            }
            $query .= " ORDER BY i.payment_date DESC";
            
            $result = $db->prepareSelect($query, $params);
            $data = [];
            while ($row = $result->fetch()) {
                $data[] = $row;
            }
            $response = ['status' => 'success', 'data' => $data];
            break;

        case 'expense':
            $params = [$sessionCompanyId];
            $query = "SELECT e.*, c.name as category_name, p.name as project_name 
                      FROM `expenses` e
                      LEFT JOIN `expense_categories` c ON e.category_id = c.id
                      LEFT JOIN `projects` p ON e.project_id = p.id
                      WHERE e.company_id = ?";
            if ($projectId) {
                $query .= " AND e.project_id = ?";
                $params[] = $projectId;
            }
            if ($startDate) {
                $query .= " AND e.expense_date >= ?";
                $params[] = $startDate;
            }
            if ($endDate) {
                $query .= " AND e.expense_date <= ?";
                $params[] = $endDate;
            }
            $query .= " ORDER BY e.expense_date DESC";
            
            $result = $db->prepareSelect($query, $params);
            $data = [];
            while ($row = $result->fetch()) {
                $data[] = $row;
            }
            $response = ['status' => 'success', 'data' => $data];
            break;

        case 'salary':
            $params = [$sessionCompanyId];
            $query = "SELECT s.*, e.name as employee_name, p.name as project_name 
                      FROM `salary_payments` s
                      LEFT JOIN `employees` e ON s.employee_id = e.id
                      LEFT JOIN `projects` p ON s.project_id = p.id
                      WHERE s.company_id = ?";
            if ($projectId) {
                $query .= " AND s.project_id = ?";
                $params[] = $projectId;
            }
            if ($startDate) {
                $query .= " AND s.payment_date >= ?";
                $params[] = $startDate;
            }
            if ($endDate) {
                $query .= " AND s.payment_date <= ?";
                $params[] = $endDate;
            }
            $query .= " ORDER BY s.payment_date DESC";
            
            $result = $db->prepareSelect($query, $params);
            $data = [];
            while ($row = $result->fetch()) {
                $data[] = $row;
            }
            $response = ['status' => 'success', 'data' => $data];
            break;

        case 'pnl':
            // Profit & Loss Report
            $params = [$sessionCompanyId];
            $query = "SELECT id, name FROM projects WHERE company_id = ? AND is_active = 1";
            if ($projectId) {
                $query .= " AND id = ?";
                $params[] = $projectId;
            }
            
            $projectsRes = $db->prepareSelect($query, $params);
            $data = [];
            
            while ($proj = $projectsRes->fetch()) {
                $p = new Project($proj['id']);
                $stats = $p->getPnL();
                $data[] = [
                    'project_name' => $proj['name'],
                    'income' => $stats['total_income'],
                    'expense' => $stats['total_expenses'],
                    'materials' => $stats['total_materials'],
                    'sub_orders' => $stats['total_sub_orders'],
                    'net_profit' => $stats['net_profit']
                ];
            }
            $response = ['status' => 'success', 'data' => $data];
            break;

        default:
            $response['message'] = 'Invalid report type.';
            break;
    }
} catch (Exception $e) {
    error_log("Reports AJAX Error: " . $e->getMessage());
    $response['message'] = 'An unexpected error occurred.';
}

echo json_encode($response);
exit;
?>
