<?php
session_start();
require_once '../../classes/Includes.php';


requirePagePermission('View');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?php echo APP_NAME; ?></title>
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
        .btn-primary { background: linear-gradient(135deg, #0f172a 0%, #334155 100%); border: none; }
        .btn-primary:hover { background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); }
        .btn-icon { width: 36px; height: 36px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; }
        .dataTables_wrapper .dataTables_length, .dataTables_wrapper .dataTables_filter, .dataTables_wrapper .dataTables_info, .dataTables_wrapper .dataTables_paginate { padding: 1rem 1.5rem; font-size: 0.875rem; }
        .dataTables_wrapper .dataTables_filter input { border: 1px solid var(--border-color); border-radius: 8px; padding: 0.5rem 0.75rem; }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current { background: #0f172a !important; border-color: #0f172a !important; color: #fff !important; border-radius: 8px; }
        .modal-header { background: linear-gradient(135deg, #0f172a 0%, #334155 100%); color: #fff; border: none; border-radius: 12px 12px 0 0; }
        .modal-header .btn-close { filter: brightness(0) invert(1); }
        .modal-content { border-radius: 12px; border: none; }
        .modal-footer { background-color: var(--bg-light); border-top: 1px solid var(--border-color); }
        .form-label { font-size: 0.8125rem; font-weight: 600; color: var(--text-dark); margin-bottom: 0.5rem; }
        .form-control, .form-select { font-size: 0.875rem; border-color: var(--border-color); border-radius: 8px; padding: 0.625rem 0.875rem; }
        .form-control:focus, .form-select:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.15); }
    </style>
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.bootstrap5.min.css">
</head>
<body>
    <div class="wrapper">
        <?php include '../../includes/sidebar.php'; ?>

        <div class="main-panel">
            <?php include '../../includes/header.php'; ?>

            <div class="content">
                <div class="container-fluid p-0">
                    <!-- Page Header -->
                    <div class="page-header">
                        <div class="d-flex justify-content-between align-items-end w-100">
                            <div class="title-section">
                                <h1><i class="fas fa-chart-line me-2"></i>Financial Reports</h1>
                                <p class="text-white-50 mb-0 mt-1">Exportable reports for incomes, expenses, salaries, and profit & loss.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Filters -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body bg-light rounded">
                            <div class="row g-3 align-items-end">
                                <div class="col-md-3">
                                    <label class="form-label">Report Type</label>
                                    <select class="form-select fw-bold" id="report_type">
                                        <optgroup label="Projects"><option value="pnl">Project profit/loss</option><option value="project_budget">Budget utilization</option><option value="project_cost_breakdown">Cost breakdown</option><option value="project_expense">All project costs</option><option value="project_income">Project receipts</option></optgroup>
                                        <optgroup label="Suppliers"><option value="supplier_ledger">Supplier ledger</option><option value="supplier_outstanding">Supplier outstanding</option><option value="purchase">Purchase history</option><option value="supplier_payments">Supplier payments</option><option value="outgoing_cheques">Outgoing cheques</option></optgroup>
                                        <optgroup label="Employees"><option value="attendance">Attendance</option><option value="labour">Labour costs</option><option value="salary">Monthly payroll</option><option value="employee_advances">Employee advances</option></optgroup>
                                        <optgroup label="Subcontractors"><option value="subcontractor_ledger">Subcontractor ledger</option><option value="subcontractor_advances">Advance history</option><option value="subcontractor_payments">Payment history</option><option value="subcontractor_bills">Bill summaries</option><option value="subcontractor_outstanding">Outstanding balances</option></optgroup>
                                        <optgroup label="Financial"><option value="income">Realized receipts</option><option value="expense">Other expenses</option><option value="incoming_cheques">Incoming cheques</option><option value="retention">Retention</option><option value="monthly">Monthly income and costs</option><option value="overall_summary">Overall summary</option></optgroup>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Project</label>
                                    <select class="form-select" id="filter_project">
                                        <option value="">All Projects</option>
                                        <!-- Populated via JS -->
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Start Date</label>
                                    <input type="date" class="form-control" id="filter_start_date">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">End Date</label>
                                    <input type="date" class="form-control" id="filter_end_date">
                                </div>
                                <div class="col-md-2">
                                    <button class="btn btn-primary w-100" id="generateReportBtn">
                                        <i class="fas fa-sync me-1"></i> Generate
                                    </button>
                                </div>
                                <div class="col-md-3"><label class="form-label">Supplier</label><select id="filter_supplier" class="form-select"><option value="">All suppliers</option></select></div><div class="col-md-3"><label class="form-label">Subcontractor</label><select id="filter_subcontractor" class="form-select"><option value="">All subcontractors</option></select></div><div class="col-md-3"><label class="form-label">Employee</label><select id="filter_employee" class="form-select"><option value="">All employees</option></select></div><div class="col-md-3"><label class="form-label">Cheque date basis</label><select id="filter_date_basis" class="form-select"><option value="received">Received date</option><option value="realized">Realized date</option></select></div>
                            </div>
                        </div>
                    </div>
                    <p class="text-muted small">Project profit uses recorded approved bills less defect deductions and recognized costs. Received payments are shown separately. Payroll and advance payments do not add project costs. CSV opens in Excel; Print can be saved as PDF.</p>
                    <!-- Report Table Container -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table id="reportsTable" class="table table-hover dt-responsive nowrap" style="width:100%">
                                    <thead>
                                        <!-- Dynamic headers -->
                                    </thead>
                                    <tbody></tbody>
                                    <tfoot>
                                        <!-- Dynamic footer for totals -->
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>

    <?php include '../../includes/main-js.php'; ?>
    <script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.print.min.js"></script>
    <script src="<?php echo ajax_asset('js/reports.js'); ?>"></script>
</body>
</html>
