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
$action = $_GET['action'] ?? '';

try {
    if ($action === 'get_stats') {
        $db = new Database();
        $currentMonth = date('Y-m');
        
        // 1. Active Projects Count
        $projQuery = "SELECT COUNT(*) as count FROM projects WHERE company_id = ? AND is_active = 1 AND status IN ('planned', 'ongoing')";
        $res = $db->prepareSelect($projQuery, [$sessionCompanyId]);
        $activeProjects = ($res && $row = $res->fetch()) ? (int)$row['count'] : 0;
        
        // 2. Total Income (This Month)
        $incQuery = "SELECT SUM(amount) as total FROM incomes WHERE company_id = ? AND DATE_FORMAT(payment_date, '%Y-%m') = ?";
        $res = $db->prepareSelect($incQuery, [$sessionCompanyId, $currentMonth]);
        $totalIncomeThisMonth = ($res && $row = $res->fetch()) ? (float)$row['total'] : 0.0;
        
        // 3. Total Expenses (This Month) - including materials and salaries paid this month?
        // Let's keep it simple: general expenses this month
        $expQuery = "SELECT SUM(amount) as total FROM expenses WHERE company_id = ? AND DATE_FORMAT(expense_date, '%Y-%m') = ?";
        $res = $db->prepareSelect($expQuery, [$sessionCompanyId, $currentMonth]);
        $totalExpensesThisMonth = ($res && $row = $res->fetch()) ? (float)$row['total'] : 0.0;
        
        // 4. Pending Supplier Payments Total
        $matQuery = "SELECT SUM(pending_amount) as total_pending FROM material_purchases WHERE company_id = ?";
        $res = $db->prepareSelect($matQuery, [$sessionCompanyId]);
        $totalMatPending = ($res && $row = $res->fetch()) ? (float)$row['total_pending'] : 0.0;
        
        // 5. Overall Net Profit (Global)
        $allIncQ = "SELECT SUM(amount) as total FROM incomes WHERE company_id = ?";
        $res = $db->prepareSelect($allIncQ, [$sessionCompanyId]);
        $globalIncome = ($res && $row = $res->fetch()) ? (float)$row['total'] : 0.0;

        $allExpQ = "SELECT SUM(amount) as total FROM expenses WHERE company_id = ?";
        $res = $db->prepareSelect($allExpQ, [$sessionCompanyId]);
        $globalExp = ($res && $row = $res->fetch()) ? (float)$row['total'] : 0.0;

        $allMatQ = "SELECT SUM(total_amount) as total FROM material_purchases WHERE company_id = ?";
        $res = $db->prepareSelect($allMatQ, [$sessionCompanyId]);
        $globalMat = ($res && $row = $res->fetch()) ? (float)$row['total'] : 0.0;

        $allSalQ = "SELECT SUM(amount) as total FROM salary_payments WHERE company_id = ?";
        $res = $db->prepareSelect($allSalQ, [$sessionCompanyId]);
        $globalSal = ($res && $row = $res->fetch()) ? (float)$row['total'] : 0.0;

        $globalNetProfit = $globalIncome - ($globalExp + $globalMat + $globalSal);

        // 6. Ongoing Projects Table List
        $ongoingQuery = "SELECT id, name, budget FROM projects WHERE company_id = ? AND status = 'ongoing' AND is_active = 1 ORDER BY start_date DESC";
        $ongoingRes = $db->prepareSelect($ongoingQuery, [$sessionCompanyId]);
        $ongoingProjects = [];
        
        while ($pRow = $ongoingRes->fetch()) {
            $p = new Project($pRow['id']);
            $stats = $p->getPnL();
            $spent = $stats['total_costs_accrual'];
            
            $ongoingProjects[] = [
                'id' => $pRow['id'],
                'name' => $pRow['name'],
                'budget' => (float)$pRow['budget'],
                'spent' => $spent,
                'income' => $stats['total_income'],
                'net_profit' => $stats['net_profit']
            ];
        }

        // 7. Last 6 Months Trend
        $trendData = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = date('Y-m', strtotime("-$i months"));
            $mLabel = date('M Y', strtotime("-$i months"));
            
            // Income for $m
            $q = "SELECT SUM(amount) as t FROM incomes WHERE company_id = ? AND DATE_FORMAT(payment_date, '%Y-%m') = ?";
            $res = $db->prepareSelect($q, [$sessionCompanyId, $m]);
            $inc = ($res && $r = $res->fetch()) ? (float)$r['t'] : 0;
            
            // Expense for $m (General)
            $q = "SELECT SUM(amount) as t FROM expenses WHERE company_id = ? AND DATE_FORMAT(expense_date, '%Y-%m') = ?";
            $res = $db->prepareSelect($q, [$sessionCompanyId, $m]);
            $exp = ($res && $r = $res->fetch()) ? (float)$r['t'] : 0;
            
            // Materials for $m
            $q = "SELECT SUM(total_amount) as t FROM material_purchases WHERE company_id = ? AND DATE_FORMAT(purchase_date, '%Y-%m') = ?";
            $res = $db->prepareSelect($q, [$sessionCompanyId, $m]);
            $mat = ($res && $r = $res->fetch()) ? (float)$r['t'] : 0;
            
            // Salaries for $m
            $q = "SELECT SUM(amount) as t FROM salary_payments WHERE company_id = ? AND DATE_FORMAT(payment_date, '%Y-%m') = ?";
            $res = $db->prepareSelect($q, [$sessionCompanyId, $m]);
            $sal = ($res && $r = $res->fetch()) ? (float)$r['t'] : 0;
            
            $trendData[] = [
                'month' => $mLabel,
                'income' => $inc,
                'expense' => $exp + $mat + $sal
            ];
        }

        $response = [
            'status' => 'success',
            'data' => [
                'active_projects' => $activeProjects,
                'income_this_month' => $totalIncomeThisMonth,
                'expenses_this_month' => $totalExpensesThisMonth,
                'pending_payables' => $totalMatPending,
                'global_net_profit' => $globalNetProfit,
                'global_expenses_breakdown' => [
                    'general' => $globalExp,
                    'materials' => $globalMat,
                    'salaries' => $globalSal
                ],
                'ongoing_projects' => $ongoingProjects,
                'trend' => $trendData
            ]
        ];
    } else {
        $response['message'] = 'Invalid action.';
    }
} catch (Exception $e) {
    error_log("Dashboard AJAX Error: " . $e->getMessage());
    $response['message'] = 'An unexpected error occurred.';
}

echo json_encode($response);
exit;
?>
