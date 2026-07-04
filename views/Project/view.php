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
                                    <span class="text-muted">Total Income</span>
                                    <span class="fw-bold text-success">Rs. <?php echo number_format($pnl['total_income'], 2); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">General Expenses</span>
                                    <span class="fw-bold text-danger">- Rs. <?php echo number_format($pnl['total_expenses'], 2); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Material Purchases</span>
                                    <span class="fw-bold text-danger">- Rs. <?php echo number_format($pnl['total_materials'], 2); ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                                    <span class="text-muted">Salary Payments</span>
                                    <span class="fw-bold text-danger">- Rs. <?php echo number_format($pnl['total_salaries'], 2); ?></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-uppercase">Net Profit/Loss</span>
                                    <span class="fs-4 fw-bold text-<?php echo $profitColor; ?>">Rs. <?php echo number_format(abs($netProfit), 2); ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Cash Position Card -->
                        <div class="col-md-6">
                            <div class="detail-card border-0 bg-white shadow-sm">
                                <h5 class="fw-bold mb-4 d-flex align-items-center"><div class="icon-circle bg-<?php echo $cashColor; ?>-subtle"><i class="fas fa-wallet"></i></div>Cash Position</h5>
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
                                    <span class="text-muted">Cash Paid (Salaries)</span>
                                    <span class="fw-bold text-danger">- Rs. <?php echo number_format($pnl['total_salaries'], 2); ?></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="fw-bold text-uppercase">Net Cash on Hand</span>
                                    <span class="fs-4 fw-bold text-<?php echo $cashColor; ?>">Rs. <?php echo number_format(abs($cashPos), 2); ?></span>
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
                                    <div>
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
                                                    <th>Material</th>
                                                    <th>Total</th>
                                                    <th>Paid</th>
                                                    <th>Pending</th>
                                                    <th class="text-end">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                    <!-- Salary Payments Tracking -->
                    <div class="row g-4 mb-4">
                        <div class="col-12">
                            <div class="data-card">
                                <div class="data-card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0 fw-bold d-flex align-items-center"><div class="icon-circle bg-warning-subtle"><i class="fas fa-users"></i></div>Salary Payments</h5>
                                    <div>
                                        <button class="btn btn-sm btn-warning text-dark px-3 shadow-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#salaryModal">
                                            <i class="fas fa-plus me-1"></i> Record Salary Payment
                                        </button>
                                    </div>
                                </div>
                                <div class="data-card-body">
                                    <div class="table-responsive">
                                        <table id="salariesTable" class="table table-hover dt-responsive nowrap" style="width:100%">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Date</th>
                                                    <th>Employee</th>
                                                    <th>Role</th>
                                                    <th>Amount</th>
                                                    <th>Period Note</th>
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
                    <div class="modal-header bg-success">
                        <h5 class="modal-title text-white" id="incomeModalLabel">
                            <i class="fas fa-plus-circle me-2"></i>Record Income
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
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
                                    <option value="cheque">Cheque</option>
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
                    <div class="modal-header bg-danger">
                        <h5 class="modal-title text-white" id="expenseModalLabel">
                            <i class="fas fa-minus-circle me-2"></i>Record Expense
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" id="expense_id" name="id">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="expense_amount" class="form-label">Amount (Rs.) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" class="form-control fw-bold text-danger" id="expense_amount" required placeholder="0.00">
                            </div>
                            <div class="col-md-6">
                                <label for="expense_date" class="form-label">Expense Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="expense_date" required>
                            </div>
                            <div class="col-md-12">
                                <label for="expense_category_id" class="form-label">Category <span class="text-danger">*</span></label>
                                <select class="form-select" id="expense_category_id" required>
                                    <option value="">Select Category</option>
                                    <!-- Populated via JS -->
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label for="expense_description" class="form-label">Description</label>
                                <textarea class="form-control" id="expense_description" rows="2" placeholder="What was this expense for?"></textarea>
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
                    <div class="modal-header bg-info text-white">
                        <h5 class="modal-title" id="purchaseModalLabel">
                            <i class="fas fa-plus-circle me-2"></i>Record Material Purchase
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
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
                            
                            <div class="col-md-12">
                                <label for="purchase_notes" class="form-label">Notes</label>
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

    <!-- Salary Payment Modal -->
    <div class="modal fade" id="salaryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="salaryForm" class="needs-validation" novalidate>
                    <div class="modal-header bg-warning">
                        <h5 class="modal-title text-dark" id="salaryModalLabel">
                            <i class="fas fa-money-check-alt me-2"></i>Record Salary Payment
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <input type="hidden" id="salary_id" name="id">
                        
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label for="salary_employee_id" class="form-label">Employee <span class="text-danger">*</span></label>
                                <select class="form-select" id="salary_employee_id" required>
                                    <option value="">Select Employee</option>
                                    <!-- Populated via JS -->
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="salary_amount" class="form-label">Amount (Rs.) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" class="form-control fw-bold" id="salary_amount" required>
                            </div>
                            <div class="col-md-6">
                                <label for="salary_payment_date" class="form-label">Payment Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="salary_payment_date" required>
                            </div>
                            <div class="col-md-12">
                                <label for="salary_period_note" class="form-label">Period / Note</label>
                                <input type="text" class="form-control" id="salary_period_note" placeholder="e.g. Week 1, June 2026">
                            </div>
                            <div class="col-md-12">
                                <label for="salary_notes" class="form-label">Additional Notes</label>
                                <textarea class="form-control" id="salary_notes" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning text-dark" id="saveSalaryBtn">
                            <i class="fas fa-save me-1"></i>Save Record
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <input type="hidden" id="current_project_id" value="<?php echo $project->id; ?>">

    <?php include '../../includes/main-js.php'; ?>
    <script src="<?php echo ajax_asset('js/income.js'); ?>"></script>
    <script src="<?php echo ajax_asset('js/expense.js'); ?>"></script>
    <script src="<?php echo ajax_asset('js/material_purchase.js'); ?>"></script>
    <script src="<?php echo ajax_asset('js/salary_payment.js'); ?>"></script>
</body>
</html>
