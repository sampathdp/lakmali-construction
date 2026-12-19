<?php
require_once __DIR__ . '/../../classes/Includes.php';

// Enforce permission check
requirePagePermission('View');

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    redirect('../../views/Dashboard/');
}

$project = new Project($id);
$sessionCompanyId = $_SESSION['company_id'] ?? 1;

if (!$project->id || (int)$project->company_id !== (int)$sessionCompanyId || !$project->is_active) {
    redirect('../../views/Dashboard/');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Project Details</title>
    <?php include '../../includes/main-css.php'; ?>
        <style>
        :root {
            --primary-color: #4f46e5;
            --primary-hover: #4338ca;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #0ea5e9;
            --border-color: #e2e8f0;
            --bg-light: #f8fafc;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --shadow-sm: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
            --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
        }
        body { background-color: var(--bg-light); font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
        .content { margin-top: 70px; padding: 1.5rem; }
        @media (min-width: 768px) { .content { padding: 2.5rem; } }
        
        .page-header { background: linear-gradient(135deg, #1e1b4b 0%, #4338ca 100%); border-radius: 16px; box-shadow: var(--shadow-md); margin-bottom: 2rem; padding: 2.5rem; color: #fff; position: relative; overflow: hidden; }
        .page-header::after { content: ''; position: absolute; top: 0; right: 0; bottom: 0; left: 0; background: url('data:image/svg+xml;utf8,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><path d="M0 100 Q 50 50 100 100 Z" fill="rgba(255,255,255,0.03)"/></svg>') no-repeat right bottom/cover; pointer-events: none; }
        
        /* Table / Data Card styling */
        .data-card { background: #fff; border: 1px solid rgba(226, 232, 240, 0.8); border-radius: 16px; box-shadow: var(--shadow-sm); overflow: hidden; transition: transform 0.2s, box-shadow 0.2s; }
        .data-card:hover { box-shadow: var(--shadow-md); }
        .data-card-header { padding: 1.5rem 1.75rem; border-bottom: 1px solid rgba(226, 232, 240, 0.8); background-color: #fff; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; }
        .data-card-header h5 { margin: 0; font-size: 1.1rem; font-weight: 700; color: var(--text-dark); letter-spacing: -0.01em; display: flex; align-items: center; }
        
        /* Modern Tables */
        .table { margin-bottom: 0; font-size: 0.875rem; border-collapse: separate; border-spacing: 0; }
        .table thead th { background-color: #f8fafc; border-bottom: 1px solid var(--border-color); font-weight: 600; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); padding: 1rem 1.5rem; white-space: nowrap; border-top: none; }
        .table tbody td { padding: 1.25rem 1.5rem; vertical-align: middle; border-bottom: 1px solid #f1f5f9; color: var(--text-dark); }
        .table tbody tr:last-child td { border-bottom: none; }
        .table tbody tr:hover { background-color: #f8fafc; }
        
        /* Modals and forms */
        .modal-header { background: linear-gradient(135deg, #1e1b4b 0%, #4338ca 100%); color: #fff; border: none; border-radius: 16px 16px 0 0; padding: 1.5rem 2rem; }
        .modal-header .btn-close { filter: brightness(0) invert(1); opacity: 0.8; }
        .modal-content { border-radius: 16px; border: none; box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1); }
        .modal-footer { background-color: var(--bg-light); border-top: 1px solid var(--border-color); border-radius: 0 0 16px 16px; padding: 1.25rem 2rem; }
        .form-label { font-size: 0.8125rem; font-weight: 600; color: var(--text-dark); margin-bottom: 0.5rem; letter-spacing: 0.01em; }
        .form-control, .form-select { font-size: 0.9rem; border-color: #cbd5e1; border-radius: 10px; padding: 0.625rem 1rem; transition: border-color 0.2s, box-shadow 0.2s; }
        .form-control:focus, .form-select:focus { border-color: var(--primary-color); box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1); }
        
        /* Buttons */
        .btn { font-size: 0.875rem; font-weight: 600; padding: 0.625rem 1.25rem; border-radius: 10px; transition: all 0.2s; letter-spacing: 0.01em; }
        .btn-primary { background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%); border: none; color: white; }
        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.3); }
        .btn-success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); border: none; color: white; }
        .btn-success:hover { transform: translateY(-1px); box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.3); }
        .btn-danger { background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); border: none; color: white; }
        .btn-danger:hover { transform: translateY(-1px); box-shadow: 0 4px 6px -1px rgba(239, 68, 68, 0.3); }
        .btn-warning { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); border: none; color: white; }
        .btn-warning:hover { transform: translateY(-1px); box-shadow: 0 4px 6px -1px rgba(245, 158, 11, 0.3); }
        .btn-info { background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%); border: none; color: white; }
        .btn-info:hover { transform: translateY(-1px); box-shadow: 0 4px 6px -1px rgba(14, 165, 233, 0.3); }
        
        /* DataTables Customization */
        .dataTables_wrapper .dataTables_length, .dataTables_wrapper .dataTables_filter, .dataTables_wrapper .dataTables_info, .dataTables_wrapper .dataTables_paginate { padding: 1.25rem 1.5rem; font-size: 0.875rem; color: var(--text-muted); }
        .dataTables_wrapper .dataTables_filter input { border: 1px solid #cbd5e1; border-radius: 10px; padding: 0.5rem 1rem; margin-left: 0.5rem; outline: none; }
        .dataTables_wrapper .dataTables_filter input:focus { border-color: var(--primary-color); box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.1); }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current { background: #4f46e5 !important; border-color: #4f46e5 !important; color: #fff !important; border-radius: 8px; box-shadow: 0 2px 4px rgba(79, 70, 229, 0.2); }
        
        /* Project View Specifics */
        .detail-card { background: #fff; border: 1px solid rgba(226, 232, 240, 0.8); border-radius: 16px; padding: 1.75rem; box-shadow: var(--shadow-sm); height: 100%; transition: box-shadow 0.2s; }
        .detail-card:hover { box-shadow: var(--shadow-md); }
        .detail-label { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.08em; color: #94a3b8; font-weight: 700; margin-bottom: 0.4rem; }
        .detail-value { font-size: 1.05rem; color: var(--text-dark); font-weight: 600; margin-bottom: 1rem; }
        .badge-status { font-size: 0.75rem; padding: 0.5em 1em; border-radius: 20px; font-weight: 700; letter-spacing: 0.05em; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        
        .icon-circle { display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 12px; margin-right: 12px; font-size: 1.2rem; }
        .bg-primary-subtle { background-color: #e0e7ff !important; color: #4338ca !important; }
        .bg-success-subtle { background-color: #d1fae5 !important; color: #047857 !important; }
        .bg-danger-subtle { background-color: #fee2e2 !important; color: #b91c1c !important; }
        .bg-warning-subtle { background-color: #fef3c7 !important; color: #b45309 !important; }
        .bg-info-subtle { background-color: #e0f2fe !important; color: #0369a1 !important; }
        
        .stat-label { font-size: 0.75rem; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; display: block; margin-bottom: 0.25rem; }
        .stat-value { font-size: 1.25rem; font-weight: 700; }
    </style>
</head>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>
        <div class="main-panel">
            <?php include '../../includes/header.php'; ?>
            <div class="content">
                <div class="container-fluid">
                    <div class="page-header d-flex justify-content-between align-items-center">
                        <div>
                            <a href="index.php" class="text-white-50 text-decoration-none mb-2 d-inline-block"><i class="fas fa-arrow-left me-1"></i> Back to Projects</a>
                            <h1 class="h3 fw-bold mb-0 text-white"><?php echo escHtml($project->name); ?></h1>
                        </div>
                        <div>
                            <?php 
                                $statusClass = 'bg-secondary';
                                if ($project->status === 'ongoing') $statusClass = 'bg-primary';
                                elseif ($project->status === 'completed') $statusClass = 'bg-success';
                                elseif ($project->status === 'on_hold') $statusClass = 'bg-warning text-dark';
                            ?>
                            <span class="badge <?php echo $statusClass; ?> badge-status"><?php echo strtoupper(str_replace('_', ' ', $project->status)); ?></span>
                        </div>
                    </div>

                    <?php 
                        $pnl = $project->getPnL();
                        $netProfit = $pnl['net_profit'] ?? 0;
                        $cashPos = $pnl['cash_position'] ?? 0;
                        $profitColor = $netProfit >= 0 ? 'success' : 'danger';
                        $cashColor = $cashPos >= 0 ? 'success' : 'danger';
                    ?>
                    
                    <div class="detail-card mb-4 bg-white shadow-sm"><h5>Project financial overview</h5><div class="row g-3"><div class="col-md-3">Budget<br><b>Rs. <?= number_format((float)$project->budget,2) ?></b></div><div class="col-md-3">Contract value<br><b>Rs. <?= number_format($pnl['contract_value'],2) ?></b></div><div class="col-md-3"><a href="#retentionBillRows">Submitted / approved bills</a><br><b>Rs. <?= number_format($pnl['approved_bills'],2) ?></b></div><div class="col-md-3"><a href="#incomesTable">Payments received</a><br><b>Rs. <?= number_format($pnl['total_income'],2) ?></b></div><div class="col-md-3">Outstanding client receivables<br><b>Rs. <?= number_format($pnl['outstanding_receivables'],2) ?></b></div><div class="col-md-3"><a href="#retentionBillRows">Retention receivable</a><br><b>Rs. <?= number_format($pnl['retention_held'],2) ?></b></div><div class="col-md-3"><a href="#incomingChequeRows">Pending incoming cheques</a><br><b>Rs. <?= number_format($pnl['pending_incoming_cheques'],2) ?></b></div><div class="col-md-3">Budget utilization<br><b><?= $pnl['budget_utilization'] === null ? 'N/A' : number_format($pnl['budget_utilization'],1).'%' ?></b></div><div class="col-md-3"><a href="#purchasesTable">Material cost</a><br><b>Rs. <?= number_format($pnl['total_materials'],2) ?></b></div><div class="col-md-3"><a href="../Employee/attendance.php?project_id=<?= $project->id ?>">Labour cost</a><br><b>Rs. <?= number_format($pnl['total_labour'],2) ?></b></div><div class="col-md-3"><a href="#subOrdersTable">Subcontractor cost</a><br><b>Rs. <?= number_format($pnl['total_sub_orders'],2) ?></b></div><div class="col-md-3"><a href="#expensesTable">Other cost</a><br><b>Rs. <?= number_format($pnl['total_expenses'],2) ?></b></div><div class="col-md-3">Total recognized cost<br><b>Rs. <?= number_format($pnl['total_costs_accrual'],2) ?></b></div><div class="col-md-3">Gross project profit<br><b>Rs. <?= number_format($pnl['net_profit'],2) ?></b></div></div></div>
                    <div class="row g-4 mb-4">
                        <div class="col-md-12">
                            <div class="detail-card mb-3 border-0 bg-white shadow-sm">
                                <h5 class="fw-bold mb-4 border-bottom pb-3 d-flex align-items-center"><div class="icon-circle bg-primary-subtle"><i class="fas fa-info-circle"></i></div>Project Information</h5>
                                <div class="row">
                                    <div class="col-sm-3 mb-3">
                                        <div class="detail-label">Client Name</div>
                                        <div class="detail-value"><?php echo $project->client_name ? escHtml($project->client_name) : 'N/A'; ?></div>
                                    </div>
                                    <div class="col-sm-3 mb-3">
                                        <div class="detail-label">Total Budget</div>
                                        <div class="detail-value fs-5 fw-bold text-dark">Rs. <?php echo number_format((float)$project->budget, 2); ?></div>
                                    </div>
                                    <div class="col-sm-3 mb-3">
                                        <div class="detail-label">Start Date</div>
                                        <div class="detail-value"><?php echo $project->start_date ? date('M d, Y', strtotime($project->start_date)) : 'N/A'; ?></div>
                                    </div>
                                    <div class="col-sm-3 mb-3">
                                        <div class="detail-label">Expected End Date</div>
                                        <div class="detail-value"><?php echo $project->expected_end_date ? date('M d, Y', strtotime($project->expected_end_date)) : 'N/A'; ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- P&L Summary Cards -->
                        <div class="col-md-6">
                            <div class="detail-card border-0 bg-white shadow-sm">
                                <h5 class="fw-bold mb-4 d-flex align-items-center"><div class="icon-circle bg-<?php echo $profitColor; ?>-subtle"><i class="fas fa-chart-pie"></i></div>Profit & Loss (Accrual)</h5>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Approved bills less defect deductions</span>
                                    <span class="fw-bold text-success">Rs. <?php echo number_format($pnl['recognized_revenue'], 2); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">General Expenses</span>
                                    <span class="fw-bold text-danger">- Rs. <?php echo number_format($pnl['total_expenses'], 2); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Material Purchases</span>
                                    <span class="fw-bold text-danger">- Rs. <?php echo number_format($pnl['total_materials'], 2); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Labour (attendance)</span><span class="fw-bold text-danger">- Rs. <?php echo number_format($pnl['total_labour'], 2); ?></span></div>
                                <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                                    <span class="text-muted">Sub-Contractor Costs</span>
                                    <span class="fw-bold text-danger">- Rs. <?php echo number_format($pnl['total_sub_orders'], 2); ?></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-uppercase">Gross Project Profit/Loss</span>
                                    <span class="fs-4 fw-bold text-<?php echo $profitColor; ?>"><?php echo $netProfit < 0 ? '- ' : ''; ?>Rs. <?php echo number_format(abs($netProfit), 2); ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Cash Position Card -->
                        <div class="col-md-6">
                            <div class="detail-card border-0 bg-white shadow-sm">
                                <h5 class="fw-bold mb-4 d-flex align-items-center"><div class="icon-circle bg-<?php echo $cashColor; ?>-subtle"><i class="fas fa-wallet"></i></div>Recorded Project Cash</h5>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Cash Received</span>
                                    <span class="fw-bold text-success">Rs. <?php echo number_format($pnl['total_income'], 2); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Cash Paid (Expenses)</span>
                                    <span class="fw-bold text-danger">- Rs. <?php echo number_format($pnl['total_expenses'], 2); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Cash Paid (Materials)</span>
                                    <span class="fw-bold text-danger">- Rs. <?php echo number_format($pnl['materials_paid'], 2); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                                    <span class="text-muted">Cash Paid (Subcontractors)</span>
                                    <span class="fw-bold text-danger">- Rs. <?php echo number_format($pnl['subcontractor_paid'], 2); ?></span>
                                </div>
                                <small class="text-muted d-block mb-2">Excludes payroll and historical subcontractor payments without payment records.</small>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-uppercase">Net Recorded Cash</span>
                                    <span class="fs-4 fw-bold text-<?php echo $cashColor; ?>"><?php echo $cashPos < 0 ? '- ' : ''; ?>Rs. <?php echo number_format(abs($cashPos), 2); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Incomes & Financial Tracking -->
                    <div class="row g-4 mb-4">
                        <div class="col-12">
                            <div class="data-card">
                                <div class="data-card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0 fw-bold d-flex align-items-center"><div class="icon-circle bg-success-subtle"><i class="fas fa-hand-holding-usd"></i></div>Income Tracking</h5>
                                    <div>
                                        <div class="d-inline-block me-3 text-end">
                                            <span class="stat-label">Total Received</span>
                                            <span class="fw-bold text-success fs-5" id="stat-total-income">Rs. 0.00</span>
                                        </div>
                                        <div class="d-inline-block me-3 text-end">
                                            <span class="stat-label">Pending Balance</span>
                                            <span class="fw-bold fs-5" id="stat-pending-val">Rs. 0.00</span>
                                        </div>
                                        <button class="btn btn-sm btn-primary px-3 shadow-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#incomeModal">
                                            <i class="fas fa-plus me-1"></i> Record Income
                                        </button>
                                    </div>
                                </div>
                                <div class="data-card-body">
                                    <div class="table-responsive">
                                        <table id="incomesTable" class="table table-hover dt-responsive nowrap" style="width:100%">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Date</th>
                                                    <th>Amount</th>
                                                    <th>Method</th>
                                                    <th>Ref. No</th>
                                                    <th>Notes</th>
                                                    <th class="text-end">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>


                    <div class="row g-4 mb-4"><div class="col-12"><div class="data-card"><div class="data-card-header d-flex justify-content-between align-items-center"><h5>Retention management</h5><div><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#retentionSettingsModal">Contract terms</button> <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#retentionBillModal">Add bill</button></div></div><div class="data-card-body"><div class="row g-3 mb-3"><div class="col-sm-4"><div class="border rounded-3 p-3 h-100"><div class="small text-muted">Held</div><div class="fs-5 fw-bold " id="projectRetentionHeld">Rs. 0.00</div></div></div><div class="col-sm-4"><div class="border rounded-3 p-3 h-100"><div class="small text-muted">Received</div><div class="fs-5 fw-bold text-success" id="projectRetentionReceived">Rs. 0.00</div></div></div><div class="col-sm-4"><div class="border rounded-3 p-3 h-100"><div class="small text-muted">Remaining</div><div class="fs-5 fw-bold text-danger" id="projectRetentionRemaining">Rs. 0.00</div></div></div></div><div class="table-responsive"><table class="table align-middle text-nowrap"><thead><tr><th>Bill</th><th>Date</th><th class="text-end">Gross</th><th class="text-end">Retained</th><th class="text-end">Net</th><th>Expected release</th><th class="text-end">Released</th><th class="text-end">Deducted</th><th class="text-end">Remaining</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody id="retentionBillRows"></tbody></table></div></div></div></div></div>
                    <div class="row g-4 mb-4"><div class="col-12"><div class="data-card"><div class="data-card-header d-flex justify-content-between align-items-center"><h5>Incoming client cheques</h5><button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#incomingChequeModal">Register cheque</button></div><div class="data-card-body"><div class="row g-3 mb-3"><div class="col-sm-6"><div class="border rounded-3 p-3 h-100"><div class="small text-muted">Pending incoming</div><div class="fs-5 fw-bold text-warning" id="projectPendingCheques">Rs. 0.00</div></div></div><div class="col-sm-6"><div class="border rounded-3 p-3 h-100"><div class="small text-muted">Realized</div><div class="fs-5 fw-bold text-success" id="projectRealizedCheques">Rs. 0.00</div></div></div></div><div class="table-responsive"><table class="table align-middle text-nowrap"><thead><tr><th>Client</th><th>Cheque</th><th>Bank</th><th>Received</th><th>Expected</th><th>Realized on</th><th class="text-end">Amount</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody id="incomingChequeRows"></tbody></table></div></div></div></div></div>

                    <!-- Expenses Tracking -->
                    <div class="row g-4 mb-4">
                        <div class="col-12">
                            <div class="data-card">
                                <div class="data-card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0 fw-bold d-flex align-items-center"><div class="icon-circle bg-danger-subtle"><i class="fas fa-file-invoice-dollar"></i></div>Expense Tracking</h5>
                                    <div>
                                        <div class="d-inline-block me-3 text-end">
                                            <span class="stat-label">Total Expenses</span>
                                            <span class="fw-bold text-danger fs-5" id="stat-total-expense">Rs. 0.00</span>
                                        </div>
                                        <button class="btn btn-sm btn-danger px-3 shadow-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#expenseModal">
                                            <i class="fas fa-minus me-1"></i> Record Expense
                                        </button>
                                    </div>
                                </div>
                                <div class="data-card-body">
                                    <!-- Filters -->
                                    <div class="row g-2 mb-3 align-items-end bg-light p-3 rounded">
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size: 0.75rem;">Category Filter</label>
                                            <select class="form-select form-select-sm" id="expenseCategoryFilter">
                                                <option value="">All Categories</option>
                                                <!-- Populated via JS -->
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size: 0.75rem;">Date From</label>
                                            <input type="date" class="form-control form-control-sm" id="expenseDateStart">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label" style="font-size: 0.75rem;">Date To</label>
                                            <input type="date" class="form-control form-control-sm" id="expenseDateEnd">
                                        </div>
                                        <div class="col-md-3">
                                            <button class="btn btn-sm btn-outline-secondary w-100" id="clearExpenseFilters">
                                                <i class="fas fa-times me-1"></i> Clear Filters
                                            </button>
                                        </div>
                                    </div>

                                    <div class="table-responsive">
                                        <table id="expensesTable" class="table table-hover dt-responsive nowrap" style="width:100%">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Date</th>
                                                    <th>Category</th>
                                                    <th>Amount</th>
                                                    <th>Description</th>
                                                    <th>Attachment</th>
                                                    <th class="text-end">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Material Purchases Tracking -->
                    <div class="row g-4 mb-4">
                        <div class="col-12">
                            <div class="data-card">
                                <div class="data-card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0 fw-bold d-flex align-items-center"><div class="icon-circle bg-info-subtle"><i class="fas fa-truck-loading"></i></div>Material Purchases</h5>
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-sm btn-outline-primary px-3 shadow-sm rounded-pill" id="openChequeBtn">
                                            <i class="fas fa-hand-holding-usd me-1"></i> Add Payment
                                        </button>
                                        <button class="btn btn-sm btn-info text-white px-3 shadow-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#purchaseModal">
                                            <i class="fas fa-plus me-1"></i> Record Purchase
                                        </button>
                                    </div>
                                </div>
                                <div class="data-card-body">
                                    <div class="table-responsive">
                                        <table id="purchasesTable" class="table table-hover dt-responsive nowrap" style="width:100%">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Date</th>
                                                    <th>Supplier</th>
                                                    <th>Invoice No</th>
                                                    <th>Total</th>
                                                    <th>Paid</th>
                                                    <th>Pending</th>
                                                    <th class="text-end">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                    <div class="data-card mb-4"><div class="data-card-header"><h5>Subcontractor reconciliation</h5><small>Outstanding = sub orders minus advances and payments.</small></div><div class="table-responsive"><table class="table"><thead><tr><th>Subcontractor</th><th>Sub orders</th><th>Advances</th><th>Payments</th><th>Outstanding</th></tr></thead><tbody id="subOverviewRows"></tbody></table></div></div>
                    <!-- Site Stock -->
                    <div class="data-card mb-4"><div class="data-card-header d-flex justify-content-between align-items-center"><h5 class="mb-0 fw-bold"><i class="fas fa-boxes me-2"></i>Stock &amp; machines at this site</h5><div class="btn-group btn-group-sm"><a href="../Stock/" class="btn btn-outline-primary">Stock</a></div></div><div class="data-card-body"><div class="row g-3"><div class="col-md-7"><table class="table table-sm"><thead><tr><th>Item</th><th class="text-end">Available</th></tr></thead><tbody id="siteStockRows"></tbody></table></div><div class="col-md-5"><?php if (hasPagePermission('Create') || hasPagePermission('Edit')): ?><div class="text-end mb-2"><button type="button" class="btn btn-sm btn-primary" id="addSiteMachineBtn"><i class="fas fa-plus me-1"></i>Add machine</button></div><?php endif; ?><table class="table table-sm"><thead><tr><th>Machine</th><th>Status</th></tr></thead><tbody id="siteMachineRows"></tbody></table></div></div></div></div>
                    <!-- Sub Orders Tracking -->
                    <div class="row g-4 mb-4">
                        <div class="col-12">
                            <div class="data-card">
                                <div class="data-card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0 fw-bold d-flex align-items-center"><div class="icon-circle bg-warning-subtle"><i class="fas fa-truck-loading"></i></div>Subcontractor Costs</h5>
                                    <div>
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#contractorModal">Subcontractor</button>
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#subPaymentModal">Advance / payment</button>
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#subLedgerModal">Ledger</button>
                                        <button class="btn btn-sm btn-warning text-dark px-3 shadow-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#subOrderModal">
                                            <i class="fas fa-plus me-1"></i> Add Sub Order / Bill
                                        </button>
                                    </div>
                                </div>
                                <div class="data-card-body">
                                    <div class="table-responsive">
                                        <table id="subOrdersTable" class="table table-hover dt-responsive nowrap" style="width:100%">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Date</th>
                                                    <th>Contractor</th>
                                                    <th>Order Details</th>
                                                    <th>Amount</th>
                                                    <th class="text-end">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Income Modal -->
    <div class="modal fade" id="incomeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="incomeForm" class="needs-validation" novalidate>
                    <div class="modal-header">
                        <h5 class="modal-title" id="incomeModalLabel">
                            <i class="fas fa-plus-circle me-2"></i>Record Income
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" id="income_id" name="id">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="income_amount" class="form-label">Amount (Rs.) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" class="form-control fw-bold text-success" id="income_amount" required placeholder="0.00">
                            </div>
                            <div class="col-md-6">
                                <label for="income_payment_date" class="form-label">Payment Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="income_payment_date" required>
                            </div>
                            <div class="col-md-6">
                                <label for="income_payment_method" class="form-label">Payment Method <span class="text-danger">*</span></label>
                                <select class="form-select" id="income_payment_method" required>
                                    <option value="cash">Cash</option>
                                    <option value="bank">Bank Transfer</option>
                                    <option value="online">Online/Card</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="income_reference_no" class="form-label">Reference / Cheque No.</label>
                                <input type="text" class="form-control" id="income_reference_no" placeholder="Optional">
                            </div>
                            <div class="col-md-12">
                                <label for="income_notes" class="form-label">Notes</label>
                                <textarea class="form-control" id="income_notes" rows="2" placeholder="Any additional details..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success" id="saveIncomeBtn">
                            <i class="fas fa-save me-1"></i>Save Record
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Expense Modal -->
    <div class="modal fade" id="expenseModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="expenseForm" class="needs-validation" novalidate enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title" id="expenseModalLabel">
                            <i class="fas fa-minus-circle me-2"></i>Record Expense
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" id="expense_id" name="id">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="expense_amount" class="form-label">Amount (Rs.) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" class="form-control fw-bold text-danger" id="expense_amount" name="amount" required placeholder="0.00">
                            </div>
                            <div class="col-md-6">
                                <label for="expense_date" class="form-label">Expense Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="expense_date" name="expense_date" required>
                            </div>
                            <div class="col-md-12">
                                <label for="expense_category_id" class="form-label">Category <span class="text-danger">*</span></label>
                                <select class="form-select" id="expense_category_id" name="category_id" required>
                                    <option value="">Select Category</option>
                                    <!-- Populated via JS -->
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label for="expense_description" class="form-label">Description</label>
                                <textarea class="form-control" id="expense_description" name="description" rows="2" placeholder="What was this expense for?"></textarea>
                            </div>
                            <div class="col-md-12">
                                <label for="expense_attachment" class="form-label">Attachment / Bill</label>
                                <input class="form-control" type="file" id="expense_attachment" name="attachment" accept=".jpg,.jpeg,.png,.pdf">
                                <div class="form-text">Optional. Max 5MB. Accepted formats: JPG, PNG, PDF.</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger" id="saveExpenseBtn">
                            <i class="fas fa-save me-1"></i>Save Record
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Material Purchase Modal -->
    <div class="modal fade" id="purchaseModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form id="purchaseForm" class="needs-validation" novalidate>
                    <div class="modal-header">
                        <h5 class="modal-title" id="purchaseModalLabel">
                            <i class="fas fa-plus-circle me-2"></i>Record Material Purchase
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" id="purchase_id" name="id">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="purchase_supplier_id" class="form-label">Supplier <span class="text-danger">*</span></label>
                                <select class="form-select" id="purchase_supplier_id" required>
                                    <option value="">Select Supplier</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="purchase_date" class="form-label">Purchase Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="purchase_date" required>
                            </div>
                            
                            <div class="col-md-6"><label class="form-label">Invoice number *</label><input id="purchase_invoice_number" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label">Invoice / receipt</label><input type="file" id="purchase_invoice_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png"></div>
                            <div class="col-md-12">
                                <label for="purchase_material_name" class="form-label">Material Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="purchase_material_name" required placeholder="e.g. Cement (Ambuja)">
                            </div>
                            
                            <div class="col-md-4">
                                <label for="purchase_quantity" class="form-label">Quantity <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" class="form-control" id="purchase_quantity" required>
                            </div>
                            <div class="col-md-4">
                                <label for="purchase_unit" class="form-label">Unit <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="purchase_unit" required placeholder="Bags, Tons, etc.">
                            </div>
                            <div class="col-md-4">
                                <label for="purchase_unit_price" class="form-label">Unit Price (Rs.) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" class="form-control" id="purchase_unit_price" required>
                            </div>
                            
                            <div class="col-12"><button type="button" id="addPurchaseItem" class="btn btn-outline-primary btn-sm">Add item</button><div id="extraPurchaseItems"></div></div>
                            <hr class="my-4">
                            <div class="col-md-4">
                                <label for="purchase_total_amount" class="form-label">Total Amount</label>
                                <input type="text" class="form-control fw-bold bg-light" id="purchase_total_amount" readonly value="0.00">
                            </div>
                            <div class="col-md-4">
                                <label for="purchase_advance_paid" class="form-label">Amount Paid Now <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" class="form-control fw-bold text-success" id="purchase_advance_paid" required value="0">
                            </div>
                            <div class="col-md-4">
                                <label for="purchase_pending_amount" class="form-label">Pending Amount</label>
                                <input type="text" class="form-control fw-bold text-danger bg-light" id="purchase_pending_amount" readonly value="0.00">
                            </div>
                            
                            <div class="col-md-6"><label class="form-label">Payment method</label><select id="purchase_payment_method" class="form-select"><option value="cash">Cash</option><option value="bank">Bank</option><option value="cheque">Cheque</option></select></div>
                            <div id="purchaseChequeFields" class="col-12 d-none"><div class="row g-2"><div class="col-md-6"><label class="form-label">Cheque number</label><input id="purchase_cheque_number" class="form-control"></div><div class="col-md-6"><label class="form-label">Cheque type</label><select id="purchase_cheque_type" class="form-select"><option value="cash">Cash cheque</option><option value="post_dated">Post dated cheque</option></select></div><div class="col-md-6"><label class="form-label">Cheque date</label><input type="date" id="purchase_cheque_date" class="form-control"></div><div class="col-md-6"><label class="form-label">Expected realization</label><input type="date" id="purchase_expected_realization_date" class="form-control"></div></div></div>
                            <div class="col-md-12">
                                <label for="purchase_notes" class="form-label">Remarks</label>
                                <textarea class="form-control" id="purchase_notes" rows="2" placeholder="Optional notes..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-info text-white" id="savePurchaseBtn">
                            <i class="fas fa-save me-1"></i>Save Record
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Cheque to Purchase Invoice Modal -->
    <div class="modal fade" id="addChequeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form id="addChequeForm">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-money-check-alt me-2"></i>Add Payment to Purchase Invoice</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label">Payment method</label><select id="chq_method" class="form-select"><option value="cash">Cash</option><option value="bank">Bank</option><option value="cheque">Cheque</option></select></div>
                            <div class="col-md-6"><label class="form-label">Total amount (Rs.) <span class="text-danger">*</span></label><input type="number" step="0.01" min="0.01" id="chq_total" class="form-control fw-bold text-success" placeholder="0.00" required></div>
                            <div class="col-md-6"><label class="form-label">Date <span class="text-danger">*</span></label><input type="date" id="chq_payment_date" class="form-control" required></div>
                            <div class="col-12 chq-only d-none"><div class="row g-3">
                            <div class="col-md-6"><label class="form-label">Cheque number <span class="text-danger">*</span></label><input id="chq_number" class="form-control"></div>
                            <div class="col-md-6"><label class="form-label">Cheque type</label><select id="chq_type" class="form-select"><option value="cash">Cash cheque</option><option value="post_dated">Post dated cheque</option></select></div>
                            <div class="col-md-6"><label class="form-label">Cheque date <span class="text-danger">*</span></label><input type="date" id="chq_date" class="form-control"></div>
                            <div class="col-md-6"><label class="form-label">Expected realization <span class="text-danger">*</span></label><input type="date" id="chq_expected" class="form-control"></div>
                            </div></div>
                            <div class="col-12"><label class="form-label">Apply to purchase invoices <span class="text-danger">*</span> <small class="text-muted">(select one or more, same supplier)</small></label>
                                <div class="table-responsive border rounded" style="max-height:240px;overflow:auto"><table class="table table-sm align-middle mb-0"><thead class="table-light"><tr><th style="width:34px"></th><th>Invoice</th><th>Supplier</th><th class="text-end">Pending</th><th style="width:130px">Apply amount</th></tr></thead><tbody id="chq_invoice_rows"></tbody></table></div>
                                <div class="small mt-1">Allocated: Rs. <b id="chq_allocated">0.00</b> &middot; Remaining: Rs. <b id="chq_remaining">0.00</b></div></div>
                            <div class="col-12"><label class="form-label">Notes</label><textarea id="chq_notes" class="form-control" rows="2"></textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="saveChequeBtn"><i class="fas fa-check me-1"></i>Save Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Supplier Payment Modal -->
    <div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="paymentForm" class="needs-validation" novalidate>
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title" id="paymentModalLabel">
                            <i class="fas fa-hand-holding-usd me-2"></i>Make Payment
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" id="payment_purchase_id">
                        
                        <div class="alert alert-warning mb-3">
                            <i class="fas fa-exclamation-triangle me-2"></i>Pending Balance: Rs. <span id="payment_max_amount" class="fw-bold">0.00</span>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-12">
                                <label for="payment_amount" class="form-label">Payment Amount (Rs.) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" class="form-control fw-bold text-success" id="payment_amount" required>
                            </div>
                            <div class="col-md-12">
                                <label for="payment_date" class="form-label">Payment Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="payment_date" required>
                            </div>
                            <div class="col-md-12"><label class="form-label">Method</label><select id="payment_method" class="form-select"><option value="cash">Cash</option><option value="bank">Bank</option><option value="cheque">Cheque</option></select></div>
                            <div id="chequeFields" class="col-12 d-none"><div class="row g-2"><div class="col-md-6"><input id="cheque_number" class="form-control" placeholder="Cheque number"></div><div class="col-md-6"><select id="cheque_type" class="form-select"><option value="cash">Cash cheque</option><option value="post_dated">Post dated cheque</option></select></div><div class="col-md-6"><label>Cheque date</label><input type="date" id="cheque_date" class="form-control"></div><div class="col-md-6"><label>Expected realization</label><input type="date" id="expected_realization_date" class="form-control"></div></div></div>
                            <div class="col-md-12">
                                <label for="payment_notes" class="form-label">Notes</label>
                                <textarea class="form-control" id="payment_notes" rows="2" placeholder="Cheque no, transfer ref..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success" id="savePaymentBtn">
                            <i class="fas fa-check me-1"></i>Confirm Payment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Invoice Payments Modal (view / edit / delete) -->
    <div class="modal fade" id="paymentsListModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-list me-2"></i>Payments &mdash; <span id="pl_invoice"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="small text-muted mb-2" id="pl_summary"></div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>Date</th><th>Method</th><th>Reference</th><th class="text-end">Amount</th><th>Status</th><th>Notes</th><th class="text-end">Actions</th></tr></thead>
                            <tbody id="pl_rows"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editPaymentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="editPaymentForm" novalidate>
                    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <input type="hidden" id="ep_id">
                        <div class="row g-3">
                            <div class="col-md-6"><label class="form-label">Amount (Rs.)</label><input type="number" step="0.01" min="0.01" id="ep_amount" class="form-control" required></div>
                            <div class="col-md-6"><label class="form-label">Payment date</label><input type="date" id="ep_date" class="form-control" required></div>
                            <div id="ep_cheque" class="col-12 d-none"><div class="row g-2">
                                <div class="col-md-6"><label class="form-label">Cheque number</label><input id="ep_cheque_number" class="form-control"></div>
                                <div class="col-md-6"><label class="form-label">Type</label><select id="ep_cheque_type" class="form-select"><option value="cash">Cash cheque</option><option value="post_dated">Post dated cheque</option></select></div>
                                <div class="col-md-6"><label class="form-label">Cheque date</label><input type="date" id="ep_cheque_date" class="form-control"></div>
                                <div class="col-md-6"><label class="form-label">Expected realization</label><input type="date" id="ep_expected" class="form-control"></div>
                            </div></div>
                            <div class="col-12"><label class="form-label">Notes</label><textarea id="ep_notes" class="form-control" rows="2"></textarea></div>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary" id="saveEditPaymentBtn">Save</button></div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="contractorModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form id="contractorForm"><div class="modal-header"><h5 class="modal-title">Subcontractor details</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="mb-2"><label>Edit existing</label><select id="contractorManageSelect" class="form-select contractor-select"></select></div><input type="hidden" name="id" id="contractorEditId"><div class="mb-2"><label>Name</label><input name="name" class="form-control" required></div><div class="mb-2"><label>Phone</label><input name="phone" class="form-control"></div><div class="mb-2"><label>Address</label><textarea name="address" class="form-control"></textarea></div><div class="mb-2"><label>Notes</label><textarea name="notes" class="form-control"></textarea></div><div class="mb-2"><label>Status</label><select name="status" class="form-select"><option value="active">Active</option><option value="inactive">Inactive</option></select></div></div><div class="modal-footer"><button type="submit" class="btn btn-primary">Save subcontractor</button></div></form></div></div></div>
    <div class="modal fade" id="subPaymentModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form id="subPaymentForm"><div class="modal-header"><h5 class="modal-title">Subcontractor advance / payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="mb-2"><label>Subcontractor</label><select name="subcontractor_id" class="form-select contractor-select" required></select></div><div class="mb-2"><label>Type</label><select name="action" class="form-select"><option value="advance">Advance</option><option value="payment">Other payment</option></select></div><div class="mb-2"><label>Date</label><input type="date" name="payment_date" class="form-control" required></div><div class="mb-2"><label>Amount</label><input type="number" name="amount" min="0.01" step="0.01" class="form-control" required></div><div class="mb-2"><label>Method</label><select name="payment_method" class="form-select"><option value="cash">Cash</option><option value="bank">Bank</option></select></div><div class="mb-2"><label>Reference</label><input name="reference_number" class="form-control"></div><div class="mb-2"><label>Remarks</label><textarea name="remarks" class="form-control"></textarea></div><div class="mb-2"><label>Attachment</label><input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="form-control"></div></div><div class="modal-footer"><button class="btn btn-primary">Record payment</button></div></form></div></div></div>
    <div class="modal fade" id="subLedgerModal" tabindex="-1"><div class="modal-dialog modal-xl"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Subcontractor ledger</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-2"><div class="col-md-3"><select id="ledgerContractor" class="form-select contractor-select"></select></div><div class="col-md-3"><select id="ledgerProject" class="form-select"><option value="">All projects</option></select></div><div class="col-md-2"><input type="date" id="ledgerFrom" class="form-control"></div><div class="col-md-2"><input type="date" id="ledgerTo" class="form-control"></div><div class="col-md-2"><button id="loadSubLedger" class="btn btn-primary">Filter</button></div></div><p class="mt-3">Sub orders: Rs. <b id="subBillTotal">0.00</b> &middot; Advances: Rs. <b id="subAdvanceTotal">0.00</b> &middot; Payments: Rs. <b id="subOtherTotal">0.00</b> &middot; Outstanding: Rs. <b id="subOutstanding">0.00</b></p><div class="table-responsive"><table class="table"><thead><tr><th>Date</th><th>Project</th><th>Type</th><th>Reference</th><th>Amount</th><th>Paid</th><th>Balance</th><th>Attachment</th></tr></thead><tbody id="subLedgerRows"></tbody></table></div></div></div></div></div>


    <div class="modal fade" id="retentionSettingsModal"><div class="modal-dialog modal-lg"><div class="modal-content"><form id="retentionSettingsForm"><div class="modal-header"><h5>Project retention terms</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-2"><div class="col-md-6"><label>Client</label><input name="client_name" class="form-control" required></div><div class="col-md-6"><label>Original project value</label><input name="original_value" type="number" min="0" step="0.01" class="form-control"></div><div class="col-md-6"><label>Project start</label><input name="project_start_date" type="date" class="form-control"></div><div class="col-md-6"><label>Completion date</label><input name="completion_date" type="date" class="form-control"></div><div class="col-md-6"><label>Default retention %</label><input name="default_percentage" type="number" min="0" max="100" step="0.0001" class="form-control" required></div><div class="col-md-6"><label>Defects period (months)</label><input name="default_defects_months" type="number" min="0" max="240" class="form-control" required></div><div class="col-12"><label>Release conditions</label><textarea name="release_conditions" class="form-control"></textarea></div><div class="col-12"><label>Remarks</label><textarea name="remarks" class="form-control"></textarea></div></div></div><div class="modal-footer"><button class="btn btn-primary">Save terms</button></div></form></div></div></div>
    <div class="modal fade" id="retentionBillModal"><div class="modal-dialog modal-lg"><div class="modal-content"><form id="retentionBillForm"><div class="modal-header"><h5>Submitted bill retention</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-2"><div class="col-md-6"><label>Bill reference</label><input name="bill_reference" class="form-control" required></div><div class="col-md-6"><label>Bill label</label><input name="bill_label" class="form-control" placeholder="First, second, final?"></div><div class="col-md-4"><label>Bill date</label><input name="bill_date" type="date" class="form-control" required></div><div class="col-md-4"><label>Gross amount</label><input name="gross_amount" type="number" min="0.01" step="0.01" class="form-control" required></div><div class="col-md-4"><label>Retention %</label><input name="retention_percentage" type="number" min="0" max="100" step="0.0001" class="form-control" required></div><div class="col-md-4"><label>Retained</label><input id="retentionCalculated" class="form-control" readonly></div><div class="col-md-4"><label>Net before other deductions</label><input id="retentionNet" class="form-control" readonly></div><div class="col-md-4"><label>Defects period (months)</label><input name="defects_months" type="number" min="0" max="240" class="form-control" required></div><div class="col-md-6"><label>Expected release date</label><input name="expected_release_date" type="date" class="form-control"></div><div class="col-md-6"><label>Remarks</label><input name="remarks" class="form-control"></div></div><small>Expected date defaults to project completion plus the selected defects period.</small></div><div class="modal-footer"><button class="btn btn-primary">Save bill retention</button></div></form></div></div></div>
    <div class="modal fade" id="retentionEventModal"><div class="modal-dialog"><div class="modal-content"><form id="retentionEventForm"><div class="modal-header"><h5>Retention release / defect deduction</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><input type="hidden" name="retention_bill_id"><div class="mb-2"><label>Type</label><select name="event_type" class="form-select"><option value="release">Cash received</option><option value="deduction">Defect deduction</option></select></div><div class="mb-2"><label>Amount</label><input name="amount" type="number" min="0.01" step="0.01" class="form-control" required></div><div class="mb-2"><label>Receipt method</label><select name="payment_method" class="form-select"><option value="bank">Bank</option><option value="cash">Cash</option></select></div><div class="mb-2"><label>Actual received / deduction date</label><input name="event_date" type="date" class="form-control" required></div><div class="mb-2"><label>Description</label><textarea name="description" class="form-control"></textarea></div><div class="mb-2"><label>Supporting document</label><input name="attachment" type="file" accept=".pdf,.jpg,.jpeg,.png" class="form-control"></div></div><div class="modal-footer"><button class="btn btn-primary">Record event</button></div></form></div></div></div>
    <div class="modal fade" id="incomingChequeModal"><div class="modal-dialog modal-lg"><div class="modal-content"><form id="incomingChequeForm"><div class="modal-header"><h5>Incoming client cheque</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="alert alert-info">A received cheque is pending money. Project income updates only when marked realized.</div><div class="row g-2"><div class="col-md-6"><label>Client</label><input name="client_name" class="form-control" required></div><div class="col-md-6"><label>Retention bill (optional)</label><select name="retention_bill_id" id="chequeRetentionBill" class="form-select"><option value="">Regular project payment</option></select></div><div class="col-md-6"><label>Cheque number</label><input name="cheque_number" class="form-control" required></div><div class="col-md-6"><label>Bank</label><input name="bank_name" class="form-control" required></div><div class="col-md-6"><label>Amount</label><input name="amount" type="number" min="0.01" step="0.01" class="form-control" required></div><div class="col-md-4"><label>Cheque date</label><input name="cheque_date" type="date" class="form-control" required></div><div class="col-md-4"><label>Received date</label><input name="received_date" type="date" class="form-control" required></div><div class="col-md-4"><label>Expected realization</label><input name="expected_realization_date" type="date" class="form-control" required></div><div class="col-12"><label>Remarks</label><textarea name="remarks" class="form-control"></textarea></div><div class="col-12"><label>Cheque image</label><input name="attachment" type="file" accept=".jpg,.jpeg,.png,.pdf" class="form-control"></div></div></div><div class="modal-footer"><button class="btn btn-primary">Register cheque</button></div></form></div></div></div>

    <!-- Sub Order Modal -->
    <div class="modal fade" id="subOrderModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="subOrderForm" class="needs-validation" novalidate>
                    <div class="modal-header">
                        <h5 class="modal-title" id="subOrderModalLabel">
                            <i class="fas fa-truck-loading me-2"></i>Add Sub Order / Bill
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" id="suborder_id" name="id">
                        
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label for="suborder_contractor_id" class="form-label">Subcontractor <span class="text-danger">*</span></label>
                                <select class="form-select contractor-select" id="suborder_contractor_id" name="subcontractor_id" required><option value="">Select subcontractor</option></select>
                            </div>
                            <div class="col-md-6">
                                <label for="suborder_amount" class="form-label">Amount (Rs.) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" class="form-control fw-bold" id="suborder_amount" name="amount" required>
                            </div>
                            <div class="col-md-6">
                                <label for="suborder_date" class="form-label">Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="suborder_date" name="date" required>
                            </div>
                            <div class="col-md-12">
                                <label for="suborder_details" class="form-label">Order Details / Notes</label>
                                <textarea class="form-control" id="suborder_details" name="order_details" rows="3" required></textarea>
                            </div>
                            <div class="col-md-6">
                                <label for="suborder_bill_ref" class="form-label">Bill / invoice no.</label>
                                <input type="text" class="form-control" id="suborder_bill_ref" name="reference_number" maxlength="100" placeholder="Optional">
                            </div>
                            <div class="col-md-6">
                                <label for="suborder_attachment" class="form-label">Bill copy</label>
                                <input type="file" class="form-control" id="suborder_attachment" name="attachment" accept=".pdf,.jpg,.jpeg,.png">
                            </div>
                            <div class="col-12 form-text">Saves the project cost and the subcontractor bill together. Outstanding = this amount minus advances and payments.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning text-dark" id="saveSubOrderBtn">
                            <i class="fas fa-save me-1"></i>Save Sub Order
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add machine to this site: bring an existing one here, or register a new one at this site -->
    <div class="modal fade" id="siteMachineModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <form id="siteMachineForm">
                <div class="modal-header"><h5 class="modal-title">Add machine to this project</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="btn-group w-100 mb-3" role="group">
                        <input type="radio" class="btn-check" name="mode" id="siteMachineModeMove" value="move" checked><label class="btn btn-outline-primary" for="siteMachineModeMove">Existing machine</label>
                        <input type="radio" class="btn-check" name="mode" id="siteMachineModeNew" value="new"><label class="btn btn-outline-primary" for="siteMachineModeNew">New machine</label>
                    </div>
                    <div id="siteMachineMoveFields">
                        <div class="mb-3"><label class="form-label">Machine *</label><select name="machine_id" class="form-select"></select></div>
                        <div class="row g-2">
                            <div class="col"><label class="form-label">Date *</label><input type="date" name="move_date" class="form-control"></div>
                            <div class="col"><label class="form-label">Notes</label><input name="notes" maxlength="255" class="form-control" placeholder="Optional"></div>
                        </div>
                    </div>
                    <div id="siteMachineNewFields" style="display:none">
                        <div class="row g-2 mb-3">
                            <div class="col-4"><label class="form-label">Code *</label><input name="code" maxlength="50" class="form-control" placeholder="MX-01"></div>
                            <div class="col-8"><label class="form-label">Name *</label><input name="name" maxlength="150" class="form-control" placeholder="Concrete mixer"></div>
                        </div>
                        <label class="form-label">Status</label><select name="status" class="form-select"><option value="working">Working</option><option value="repair">Under repair</option></select>
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Add to project</button></div>
            </form>
        </div></div>
    </div>

    <input type="hidden" id="current_project_id" value="<?php echo $project->id; ?>">
    <script>window.PROJECT_STOCK_CAN = { create: <?php echo hasPagePermission('Create') ? 'true' : 'false'; ?>, edit: <?php echo hasPagePermission('Edit') ? 'true' : 'false'; ?> };</script>

    <?php include '../../includes/main-js.php'; ?>
    <script src="<?php echo ajax_asset('js/income.js'); ?>"></script>
    <script src="<?php echo ajax_asset('js/expense.js'); ?>"></script>
    <script src="<?php echo ajax_asset('js/material_purchase.js'); ?>"></script>
    <script src="<?php echo ajax_asset('js/project_suborder.js'); ?>"></script>
    <script src="<?php echo ajax_asset('js/project_stock.js'); ?>"></script>
    <script src="<?php echo ajax_asset('js/receivables.js'); ?>"></script>
</body>
</html>
