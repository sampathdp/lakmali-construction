<?php
session_start();
require_once '../../classes/Includes.php';
requirePagePermission('View');

$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll & Salaries - <?php echo APP_NAME; ?></title>
    <?php include '../../includes/main-css.php'; ?>
    <style>
        :root {
            --primary-color: #059669;
            --primary-hover: #047857;
            --secondary-color: #64748b;
            --success-color: #059669;
            --warning-color: #d97706;
            --danger-color: #dc2626;
            --info-color: #0891b2;
            --border-color: #e2e8f0;
            --bg-light: #f8fafc;
            --text-dark: #1e293b;
            --text-muted: #64748b;
            --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
        }
        body { background-color: var(--bg-light); font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
        .content { margin-top: 70px; padding: 1.5rem; }
        @media (min-width: 768px) { .content { padding: 2rem; } }
        .page-header { background: linear-gradient(135deg, #0f172a 0%, #334155 100%); border-radius: 12px; box-shadow: var(--shadow-sm); margin-bottom: 1.5rem; padding: 1.5rem 2rem; color: #fff; }
        .page-header-content { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; }
        .page-header .title-section h1 { font-size: 1.5rem; font-weight: 700; margin: 0; }
        .page-header .title-section p { font-size: 0.9rem; opacity: 0.9; margin: 0.25rem 0 0; }
        .data-card { background: #fff; border: 1px solid var(--border-color); border-radius: 12px; box-shadow: var(--shadow-sm); overflow: hidden; }
        .data-card-header { padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color); background-color: #fff; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; }
        .data-card-header h5 { margin: 0; font-size: 1rem; font-weight: 600; color: var(--text-dark); }
        .table { margin-bottom: 0; font-size: 0.875rem; }
        .table thead th { background-color: var(--bg-light); border-bottom: 2px solid var(--border-color); font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); padding: 1rem; white-space: nowrap; }
        .table tbody td { padding: 1rem; vertical-align: middle; border-bottom: 1px solid var(--border-color); color: var(--text-dark); }
        .table tbody tr:hover { background-color: var(--bg-light); }
        .badge { font-size: 0.75rem; font-weight: 500; padding: 0.4rem 0.75rem; border-radius: 6px; }
        .btn { font-size: 0.875rem; font-weight: 500; padding: 0.625rem 1.25rem; border-radius: 8px; }
        .nav-tabs { border-bottom-color: var(--border-color); }
        .nav-tabs .nav-link { color: var(--text-muted); padding: 1rem 1.5rem; border: none; border-bottom: 2px solid transparent; }
        .nav-tabs .nav-link:hover { color: var(--text-dark); border-color: transparent; }
        .nav-tabs .nav-link.active { color: var(--primary-color); background: transparent; border-color: transparent; border-bottom-color: var(--primary-color); }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../../includes/header.php'; ?>
            <div class="content">
                <div class="container-fluid p-0">
                    <div class="page-header">
                        <div class="page-header-content">
                            <div class="title-section">
                                <h1>Payroll Management</h1>
                                <p>Process salaries and view payment history</p>
                            </div>
                            <div class="action-section">
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#paymentModal" onclick="openManualPaymentModal()">
                                    <i class="fas fa-plus me-2"></i> Add Manual Salary
                                </button>
                            </div>
                        </div>
                    </div>

                    <ul class="nav nav-tabs mb-4" id="payrollTabs" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active fw-bold" id="process-tab" data-bs-toggle="tab" data-bs-target="#process" type="button">Process Payroll</button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-bold" id="history-tab" data-bs-toggle="tab" data-bs-target="#history" type="button">Payment History</button>
                        </li>
                    </ul>

                    <div class="tab-content" id="payrollTabsContent">
                        <!-- Process Payroll Tab -->
                        <div class="tab-pane fade show active" id="process" role="tabpanel">
                            <div class="data-card mb-4">
                                <div class="data-card-header d-flex justify-content-between align-items-center">
                                    <h5 class="m-0">Generate Payroll for Month</h5>
                                    <form method="GET" class="d-flex align-items-center gap-2">
                                        <select name="month" class="form-select form-select-sm" onchange="this.form.submit()">
                                            <?php for($i=1; $i<=12; $i++): ?>
                                                <option value="<?= $i ?>" <?= $i == $month ? 'selected' : '' ?>><?= date("F", mktime(0, 0, 0, $i, 1)) ?></option>
                                            <?php endfor; ?>
                                        </select>
                                        <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                                            <?php for($i=date('Y')-2; $i<=date('Y')+1; $i++): ?>
                                                <option value="<?= $i ?>" <?= $i == $year ? 'selected' : '' ?>><?= $i ?></option>
                                            <?php endfor; ?>
                                        </select>
                                    </form>
                                </div>
                                <div class="data-card-body p-0">
                                    <table class="table table-hover mb-0" id="payrollTable">
                                        <thead>
                                            <tr>
                                                <th>Employee</th>
                                                <th>Type</th>
                                                <th>Rate (Rs)</th>
                                                <th>Days Worked</th>
                                                <th>OT (Rs)</th>
                                                <th>Gross (Rs)</th>
                                                <th>Net Pay (Rs)</th>
                                                <th class="text-end">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Populated by JS -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Payment History Tab -->
                        <div class="tab-pane fade" id="history" role="tabpanel"><div class="data-card p-3 mb-3"><div class="row g-2"><div class="col-md-3"><input type="date" id="salaryFrom" class="form-control"></div><div class="col-md-3"><input type="date" id="salaryTo" class="form-control"></div><div class="col-md-4"><select id="salaryEmployee" class="form-select"><option value="">All employees</option></select></div><div class="col-md-2"><button id="filterSalaryHistory" class="btn btn-primary">Filter</button></div></div></div>
                            <div class="data-card">
                                <div class="data-card-body p-0">
                                    <table class="table table-hover mb-0" id="historyTable">
                                        <thead>
                                            <tr>
                                                <th>Date Paid</th>
                                                <th>Employee</th>
                                                <th>Period</th>
                                                <th>Gross (Rs)</th>
                                                <th>Net Paid (Rs)</th>
                                                <th>Notes</th>
                                                <th class="text-end">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Populated by JS -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Modal -->
    <div class="modal fade" id="paymentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="paymentModalTitle">Confirm Salary Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="paymentForm">
                        <input type="hidden" name="employee_id" id="payEmpId">
                        <input type="hidden" name="month" value="<?= $month ?>" id="payMonth">
                        <input type="hidden" name="year" value="<?= $year ?>" id="payYear">
                        <input type="hidden" name="total_days_worked" id="payDays">
                        
                        <div id="autoPayInfo" class="alert alert-info">
                            <strong>Employee:</strong> <span id="payEmpName"></span><br>
                            <strong>Month:</strong> <?= date("F", mktime(0, 0, 0, $month, 1)) ?> <?= $year ?>
                        </div>

                        <div id="manualPaySelect" class="mb-3 d-none">
                            <label class="form-label">Select Employee</label>
                            <select class="form-select" id="manualEmpSelect" onchange="document.getElementById('payEmpId').value = this.value">
                                <option value="">Select Employee...</option>
                                <!-- Populated via JS if needed, or we can just fetch all employees -->
                            </select>
                        </div>

                        <div class="row mb-3" id="autoPayAmounts">
                            <div class="col-md-12">
                                <label class="form-label">Gross Salary (Rs)</label>
                                <input type="number" step="0.01" class="form-control" name="gross_amount" id="payGross" readonly>
                            </div>
                        </div>

                        <div class="mb-3"><label>Advances to deduct</label><input id="payAdvances" class="form-control" readonly></div><div class="mb-3"><label>Other deductions</label><input type="number" name="other_deductions" id="payOther" class="form-control" min="0" step="0.01" value="0"></div>
                        <div class="mb-3">
                            <label class="form-label text-success fw-bold">Amount paid now (Rs)</label>
                            <input type="number" step="0.01" class="form-control fw-bold text-success" name="amount_paid" id="payNet" required>
                            <small class="text-muted">Gross less advances and other deductions; any unpaid balance remains payable.</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Payment Date</label>
                            <input type="date" class="form-control" name="payment_date" value="<?= date('Y-m-d') ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Notes (Optional)</label>
                            <textarea class="form-control" name="notes" rows="2"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="confirmPayment()">Record Payment</button>
                </div>
            </div>
        </div>
    </div>

    <?php include '../../includes/main-js.php'; ?>
    <script>
        const CURRENT_MONTH = <?= $month ?>;
        const CURRENT_YEAR = <?= $year ?>;
    </script>
    <script src="<?= BASE_URL ?>Ajax/js/salary.js?v=<?= time() ?>"></script>
</body>
</html>
